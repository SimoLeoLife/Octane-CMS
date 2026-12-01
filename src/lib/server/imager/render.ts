import type { FigureData, FigureMap } from './figureData';
import type { FigureLibrary, Sprite } from './library';
import type { RgbaImage } from './png';
import { DIRECTION_IS_FLIPPED, DIRECTION_TO_ANGLE, type ActionDefinition, type AnimationFrame, type AvatarStructure } from './structure';

/**
 * Draws one avatar as the renderer does (Octane-Renderer AvatarImage + AvatarStructure.getParts +
 * AvatarImageCache.collectBodyPartData, AIR's own placement): the figure's parts per body part, body parts back to
 * front for the direction, each part's asset by name with its offset, mirrored for directions 4-6, tinted with its
 * palette colour. Only the large ("h") sprites are drawn; small and big sizes are scaled from them by the caller.
 */

export type FigureParts = Map<string, { setId: number; colors: number[] }>;

export interface ActionRequest {
	/** An action state of HabboAvatarActions (std, mv, sit, lay, wave, sml, cri, usei, sign, talk, Sleep, ...). */
	state: string;
	parameter: string;
}

export interface RenderRequest {
	figure: FigureParts;
	direction: number;
	headDirection: number;
	actions: ActionRequest[];
	headOnly: boolean;
	frame: number;
}

export interface Assets {
	structure: AvatarStructure;
	figureData: FigureData;
	figureMap: FigureMap;
	/** The loaded libraries this figure needs, searched in order for an asset. */
	libraries: FigureLibrary[];
}

interface ActiveAction {
	definition: ActionDefinition;
	parameter: string;
}

interface PartContainer {
	partType: string;
	flippedPartType: string;
	partId: string;
	color: number | null;
	isColorable: boolean;
	/** Frame indexes, or the action's frames with their own asset part definition. */
	frames: (number | AnimationFrame)[];
}

export interface PlacedSprite {
	sprite: Sprite;
	x: number;
	y: number;
	flipH: boolean;
	color: number | null;
}

const RIGHT_HAND = 'rh';
const LEFT_HAND = 'lh';

const findSprite = (libraries: FigureLibrary[], name: string): Sprite | null => {
	let resolved = name;
	for (const library of libraries) {
		const target = library.resolveName(name);
		if (target !== name) {
			resolved = target;
			break;
		}
	}
	for (const library of libraries) {
		const sprite = library.getSprite(resolved);
		if (sprite) return sprite;
	}
	return null;
};

const hasAsset = (libraries: FigureLibrary[], name: string): boolean => libraries.some((library) => library.hasAsset(library.resolveName(name)));

/** The libraries a figure (and the item an action carries) needs, by FigureMap, plus the face library the client always loads. */
export const librariesFor = (figure: FigureParts, actions: ActionRequest[], assets: Pick<Assets, 'figureData' | 'figureMap' | 'structure'>): { name: string; revision: number }[] => {
	const found = new Map<string, number>();
	const add = (type: string, id: number | string) => {
		const library = assets.figureMap.getLibrary(type, id);
		if (library) found.set(library.name, library.revision);
	};

	for (const [type, part] of figure) {
		const set = assets.figureData.getSetType(type)?.sets.get(part.setId);
		for (const figurePart of set?.parts ?? []) {
			add(figurePart.type, figurePart.id);
			const flipped = assets.structure.partDefinition(figurePart.type)?.flippedSetType;
			if (flipped && flipped !== figurePart.type) add(flipped, figurePart.id);
		}
	}

	for (const action of actions) {
		const definition = assets.structure.actionByState(action.state);
		if (!definition || !action.parameter) continue;
		for (const type of assets.structure.activeParts(definition)) {
			if (assets.structure.partDefinition(type)?.appendToFigure) add(type, action.parameter);
		}
	}

	if (!found.has('hh_human_face')) found.set('hh_human_face', 0);
	return [...found].map(([name, revision]) => ({ name, revision }));
};

/** The figure's sprites in drawing order (back to front), placed around the avatar's origin. */
export const placeSprites = (request: RenderRequest, assets: Assets): { sprites: PlacedSprite[]; geometryType: string } => {
	const { structure, figureData, libraries } = assets;

	// AvatarImage.appendAction / sortActions (filterActions: what an action prevents is left out).
	let mainDirection = request.direction;
	let headDirection = request.headDirection;
	const appended: ActiveAction[] = [];
	for (const action of request.actions) {
		const definition = structure.actionByState(action.state);
		if (!definition || definition.isAnimation) continue;
		let parameter = action.parameter;
		if (definition.state === 'lay') mainDirection = headDirection = mainDirection === 0 ? 4 : 2;
		if ((definition.state === 'cri' || definition.state === 'usei') && definition.params.size) parameter = definition.params.get(parameter) ?? definition.defaultParameter;
		if (!appended.some((other) => other.definition === definition && other.parameter === parameter)) appended.push({ definition, parameter });
	}
	const prevented = new Set(appended.flatMap((action) => action.definition.prevents));
	const actions = appended.filter((action) => !prevented.has(action.definition.state)).sort((a, b) => b.definition.precedence - a.definition.precedence);
	if (actions.some((action) => action.definition.preventHeadTurn)) headDirection = mainDirection;

	// AvatarImageCache: every body part starts on the default action; each action then takes over the body parts of its
	// active part set (the last one wins), and a main action decides the geometry.
	let mainAction: ActiveAction = { definition: structure.defaultAction, parameter: '' };
	const bodyPartActions = new Map<string, ActiveAction>();
	for (const action of actions) {
		if (action.definition.assetPartDefinition === '') continue;
		if (action.definition.isMain) mainAction = action;
		const geometryType = action.definition.geometryType || mainAction.definition.geometryType || 'vertical';
		for (const partType of structure.activeParts(action.definition)) {
			const bodyPart = structure.geometry.bodyPartOfItem(geometryType, partType);
			if (bodyPart) bodyPartActions.set(bodyPart.id, action);
		}
	}

	const geometryType = mainAction.definition.geometryType || 'vertical';
	const defaultState = geometryType === 'horizontal' ? 'lay' : 'std';
	const avatarSet = request.headOnly ? 'head' : 'full';
	const headParts = new Set(structure.geometry.bodyPartIdsInSet('head'));
	const bodyParts = structure.geometry.bodyPartsAtAngle(avatarSet, DIRECTION_TO_ANGLE[mainDirection], geometryType);
	const sprites: PlacedSprite[] = [];

	for (let index = bodyParts.length - 1; index >= 0; index--) {
		const bodyPartId = bodyParts[index];
		const action = bodyPartActions.get(bodyPartId) ?? { definition: structure.defaultAction, parameter: '' };
		const direction = headParts.has(bodyPartId) ? headDirection : mainDirection;
		const containers = partsOf(bodyPartId, action, geometryType, direction, request.figure, assets);
		const first = sprites.length;

		collectBodyPartData(direction, containers, request.frame, action, defaultState, libraries, sprites);

		const offset = structure.animationOf(action.definition)?.bodyPartOffset(direction, request.frame, bodyPartId) ?? { dx: 0, dy: 0 };
		for (let at = first; at < sprites.length; at++) {
			sprites[at].x = Math.trunc(sprites[at].x + offset.dx);
			sprites[at].y = Math.trunc(sprites[at].y + offset.dy);
		}
	}

	return { sprites, geometryType };

	function partsOf(bodyPartId: string, active: ActiveAction, geometry: string, dir: number, figure: FigureParts, all: Assets): PartContainer[] {
		const activeTypes = structure.activeParts(active.definition);
		const visibleTypes = structure.geometry.partsOf(geometry, bodyPartId, dir);
		const animation = structure.animationOf(active.definition);
		const containers: PartContainer[] = [];
		let removes: string[] = [];
		let partColor: number | null = null;

		for (const [type, figurePart] of figure) {
			const setType = figureData.getSetType(type);
			const set = setType?.sets.get(figurePart.setId);
			if (!setType || !set) continue;
			removes = removes.concat(set.hiddenLayers);

			for (const part of set.parts) {
				if (!visibleTypes.includes(part.type)) continue;

				const animationFrames = animation?.parts.get(part.type);
				const frames = animationFrames ?? figurePartFrames(active.definition.assetPartDefinition, part.type, part.id, dir, all.libraries);
				const definition = structure.partDefinition(part.type);
				const flipped = definition?.flippedSetType || part.type;

				// As the renderer: a part whose colour index is past the figure's colours keeps the previous part's colour.
				if (figurePart.colors.length > part.colorLayerIndex - 1) partColor = figureData.getColor(setType.paletteId, figurePart.colors[part.colorLayerIndex - 1]);

				containers.push({ partType: part.type, flippedPartType: flipped, partId: String(part.id), color: partColor, isColorable: part.colorLayerIndex > 0 && part.type !== 'ey', frames });
			}
		}

		const sorted: PartContainer[] = [];
		for (const visibleType of visibleTypes) {
			let found = false;
			for (const container of containers) {
				if (container.partType !== visibleType) continue;
				found = true;
				if (!removes.includes(visibleType)) sorted.push(container);
			}

			// An item the action holds (ri / li): drawn with the action's parameter as its id.
			if (!found && activeTypes.includes(visibleType)) {
				const owner = structure.geometry.bodyPartOfItem(geometry, visibleType);
				const definition = structure.partDefinition(visibleType);
				if (owner?.id === bodyPartId && definition?.appendToFigure) {
					sorted.push({ partType: visibleType, flippedPartType: visibleType, partId: active.parameter || '1', color: null, isColorable: false, frames: animation?.parts.get(visibleType) ?? [0] });
				}
			}
		}

		return sorted;
	}
};

/** AvatarStructure.getFigurePartFrames: how many frames of this part exist (at most 24), for the frame counter. */
const figurePartFrames = (assetPartDefinition: string, partType: string, partId: number, direction: number, libraries: FigureLibrary[]): number[] => {
	const assetDirection = direction > 3 && direction < 7 ? 6 - direction : direction;
	const base = `h_${assetPartDefinition}_${partType}_${partId}_${assetDirection}_`;
	if (!hasAsset(libraries, `${base}0`)) return [0];
	let count = 1;
	while (count < 24 && hasAsset(libraries, `${base}${count}`)) count++;
	return Array.from({ length: count }, (_, index) => index);
};

/** AvatarImageCache.collectBodyPartData: the body part's parts as placed sprites, back to front. */
const collectBodyPartData = (direction: number, containers: PartContainer[], frameCount: number, action: ActiveAction, defaultState: string, libraries: FigureLibrary[], target: PlacedSprite[]): void => {
	const isFlipped = DIRECTION_IS_FLIPPED[direction];
	let assetPartDefinition = action.definition.assetPartDefinition;

	for (let index = containers.length - 1; index >= 0; index--) {
		const container = containers[index];
		if (direction === 7 && (container.partType === 'fc' || container.partType === 'ey')) continue;
		if (container.partType === 'ri' && !container.partId) continue;

		const frame = container.frames.length ? container.frames[frameCount % container.frames.length] : 0;
		let frameNumber = 0;
		if (typeof frame === 'object') {
			frameNumber = frame.number;
			if (frame.assetPartDefinition) assetPartDefinition = frame.assetPartDefinition;
		} else frameNumber = frame;

		let partType = container.partType;
		let assetDirection = direction;
		let flipH = false;

		if (isFlipped) {
			const handFlip =
				(assetPartDefinition === 'wav' && (partType === LEFT_HAND || partType === 'ls' || partType === 'lc')) ||
				(assetPartDefinition === 'drk' && (partType === RIGHT_HAND || partType === 'rs' || partType === 'rc')) ||
				(assetPartDefinition === 'blw' && partType === RIGHT_HAND) ||
				(assetPartDefinition === 'sig' && partType === LEFT_HAND) ||
				(assetPartDefinition === 'respect' && partType === LEFT_HAND) ||
				partType === 'ri' ||
				partType === 'li' ||
				partType === 'cp';
			if (handFlip) flipH = true;
			else {
				assetDirection = direction === 4 ? 2 : direction === 5 ? 1 : direction === 6 ? 0 : direction;
				if (container.flippedPartType !== partType) partType = container.flippedPartType;
			}
		}

		const id = container.partId;
		const candidates = [
			`h_${assetPartDefinition}_${partType}_${id}_${assetDirection}_${frameNumber}`,
			`h_${assetPartDefinition}_${partType}_${id}_${assetDirection}_0`,
			`h_${defaultState}_${partType}_${id}_${assetDirection}_${frameNumber}`,
			`h_${defaultState}_${partType}_${id}_${assetDirection}_0`
		];

		let sprite: Sprite | null = null;
		for (const name of candidates) {
			sprite = findSprite(libraries, name);
			if (sprite) break;
		}
		if (!sprite) continue;

		// GraphicAsset keeps the manifest offset negated; the renderer negates it back here.
		let offsetX = sprite.offsetX;
		const offsetY = sprite.offsetY;
		if (flipH) offsetX += 65;

		let x = Math.trunc(-offsetX - 33);
		const y = Math.trunc(-offsetY);
		let drawFlipped = flipH !== sprite.flipH;

		if (assetPartDefinition === 'lay') x += 53;
		if (isFlipped) {
			drawFlipped = !drawFlipped;
			if (!flipH) x = Math.trunc(-x - sprite.width);
			else x += 65;
		}

		target.push({ sprite, x, y, flipH: drawFlipped, color: container.isColorable ? container.color : null });
	}
};

/** Draws the placed sprites onto a canvas with the avatar's origin at (originX, originY). Colour is AIR's multiply. */
export const compose = (sprites: PlacedSprite[], width: number, height: number, originX: number, originY: number): RgbaImage => {
	const data = new Uint8Array(width * height * 4);

	for (const placed of sprites) {
		const { sprite } = placed;
		const sheet = sprite.sheet.data;
		const sheetWidth = sprite.sheet.width;
		const r = placed.color === null ? 255 : (placed.color >> 16) & 0xff;
		const g = placed.color === null ? 255 : (placed.color >> 8) & 0xff;
		const b = placed.color === null ? 255 : placed.color & 0xff;
		const left = originX + placed.x;
		const top = originY + placed.y;

		for (let sy = 0; sy < sprite.height; sy++) {
			const ty = top + sy;
			if (ty < 0 || ty >= height) continue;
			for (let sx = 0; sx < sprite.width; sx++) {
				const tx = left + (placed.flipH ? sprite.width - 1 - sx : sx);
				if (tx < 0 || tx >= width) continue;
				const from = ((sprite.y + sy) * sheetWidth + sprite.x + sx) * 4;
				const alpha = sheet[from + 3];
				if (!alpha) continue;

				const to = (ty * width + tx) * 4;
				const red = (sheet[from] * r) / 255;
				const green = (sheet[from + 1] * g) / 255;
				const blue = (sheet[from + 2] * b) / 255;

				if (alpha === 255 || data[to + 3] === 0) {
					data[to] = Math.round(red);
					data[to + 1] = Math.round(green);
					data[to + 2] = Math.round(blue);
					data[to + 3] = alpha;
					continue;
				}

				const a = alpha / 255;
				const below = data[to + 3] / 255;
				const out = a + below * (1 - a);
				data[to] = Math.round((red * a + data[to] * below * (1 - a)) / out);
				data[to + 1] = Math.round((green * a + data[to + 1] * below * (1 - a)) / out);
				data[to + 2] = Math.round((blue * a + data[to + 2] * below * (1 - a)) / out);
				data[to + 3] = Math.round(out * 255);
			}
		}
	}

	return { width, height, data };
};
