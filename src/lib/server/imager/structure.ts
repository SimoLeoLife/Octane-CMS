/**
 * The avatar structure the renderer builds from AIR's data (Octane-Renderer packages/avatar/src: geometry/, structure/,
 * actions/): body parts and their drawing order per direction, which part types an action draws, the left/right swap
 * for mirrored directions, actions and their precedence, and per-frame body part offsets.
 */

import actionsData from './data/actions.json';
import animationsData from './data/animations.json';
import geometryData from './data/geometry.json';
import partSetsData from './data/partsets.json';

/** Directions 0..7 as the angle the body part order is worked out at (AvatarDirectionAngle). */
export const DIRECTION_TO_ANGLE = [45, 90, 135, 180, 225, 270, 315, 0];
export const DIRECTION_IS_FLIPPED = [false, false, false, false, true, true, true, false];

type Vector = { x: number; y: number; z: number };

/** Matrix4x4.getYRotationMatrix(degrees) applied to a point (only the y rotation is ever used). */
const rotateY = (point: Vector, degrees: number): Vector => {
	const radians = (degrees * Math.PI) / 180;
	const cos = Math.cos(radians);
	const sin = Math.sin(radians);
	return { x: point.x * cos + point.z * -sin, y: point.y, z: point.x * sin + point.z * cos };
};

/** GeometryItem / GeometryBodyPart getDistance after the rotation: the nearer edge of its sphere to the camera. */
const distance = (point: Vector, radius: number, degrees: number, camera: Vector): number => {
	const moved = point.x !== 0 || point.y !== 0 || point.z !== 0 ? rotateY(point, degrees) : { x: 0, y: 0, z: 0 };
	return Math.min(Math.abs(camera.z - moved.z - radius), Math.abs(camera.z - moved.z + radius));
};

interface GeometryItem {
	id: string;
	point: Vector;
	radius: number;
}

interface GeometryBodyPart extends GeometryItem {
	items: GeometryItem[];
}

export interface Canvas {
	id: string;
	width: number;
	height: number;
	dx: number;
	dy: number;
}

const num = (value: unknown): number => Number.parseFloat(String(value)) || 0;

class Geometry {
	private readonly camera: Vector;
	private readonly avatarSets = new Map<string, { bodyParts: string[]; main: boolean }>();
	private readonly types = new Map<string, Map<string, GeometryBodyPart>>();
	private readonly itemToBodyPart = new Map<string, Map<string, GeometryBodyPart>>();
	private readonly canvases = new Map<string, Map<string, Canvas>>();
	private readonly orderBefore = new Map<string, string>();
	private readonly orderAfter = new Map<string, string>();

	constructor(data: typeof geometryData) {
		const raw = data as unknown as {
			camera?: Vector;
			canvases?: { scale: string; geometries: Canvas[] }[];
			avatarSets: AvatarSetData[];
			types: { id: string; bodyParts: (Vector & { id: string; radius: number; orderBefore?: string; orderAfter?: string; items?: (Vector & { id: string; radius: number })[] })[] }[];
		};
		this.camera = { x: num(raw.camera?.x), y: num(raw.camera?.y), z: raw.camera ? num(raw.camera.z) : 10 };

		for (const canvas of raw.canvases ?? []) {
			this.canvases.set(canvas.scale, new Map(canvas.geometries.map((geometry) => [geometry.id, geometry])));
		}

		type AvatarSetData = { id: string; main?: boolean; bodyParts?: { id: string }[]; avatarSets?: AvatarSetData[] };
		const addSet = (set: AvatarSetData): { bodyParts: string[]; main: boolean } => {
			const children = (set.avatarSets ?? []).map(addSet);
			const result = {
				bodyParts: [...(set.bodyParts ?? []).map((part) => part.id), ...children.flatMap((child) => child.bodyParts)],
				main: !!set.main || children.some((child) => child.main)
			};
			this.avatarSets.set(set.id, result);
			return result;
		};
		addSet(raw.avatarSets[0]);

		for (const type of raw.types) {
			const bodyParts = new Map<string, GeometryBodyPart>();
			const items = new Map<string, GeometryBodyPart>();

			for (const part of type.bodyParts) {
				const bodyPart: GeometryBodyPart = {
					id: part.id,
					point: { x: num(part.x), y: num(part.y), z: num(part.z) },
					radius: num(part.radius),
					items: (part.items ?? []).map((item) => ({ id: item.id, point: { x: num(item.x), y: num(item.y), z: num(item.z) }, radius: num(item.radius) }))
				};
				bodyParts.set(bodyPart.id, bodyPart);
				if (part.orderBefore) this.orderBefore.set(bodyPart.id, part.orderBefore);
				if (part.orderAfter) this.orderAfter.set(bodyPart.id, part.orderAfter);
				for (const item of bodyPart.items) items.set(item.id, bodyPart);
			}

			this.types.set(type.id, bodyParts);
			this.itemToBodyPart.set(type.id, items);
		}
	}

	getCanvas(scale: string, geometryType: string): Canvas | null {
		return this.canvases.get(scale)?.get(geometryType) ?? null;
	}

	bodyPartIdsInSet(avatarSet: string): string[] {
		return this.avatarSets.get(avatarSet)?.bodyParts ?? [];
	}

	isMainAvatarSet(avatarSet: string): boolean {
		return this.avatarSets.get(avatarSet)?.main ?? false;
	}

	hasBodyPart(geometryType: string, bodyPartId: string): boolean {
		return !!this.types.get(geometryType)?.has(bodyPartId);
	}

	bodyPartOfItem(geometryType: string, itemId: string): GeometryBodyPart | null {
		return this.itemToBodyPart.get(geometryType)?.get(itemId) ?? null;
	}

	/** getBodyPartsAtAngle: the set's body parts nearest-the-camera-last, then AIR's order-before / order-after. */
	bodyPartsAtAngle(avatarSet: string, angle: number, geometryType: string): string[] {
		const parts = this.types.get(geometryType);
		if (!parts) return [];

		const ids = this.bodyPartIdsInSet(avatarSet)
			.map((id) => parts.get(id))
			.filter((part): part is GeometryBodyPart => !!part)
			.map((part) => ({ id: part.id, distance: distance(part.point, part.radius, angle, this.camera) }))
			.sort((a, b) => a.distance - b.distance)
			.map((part) => part.id);

		const place = (bodyPartId: string, targetId: string, offset: number) => {
			const index = ids.indexOf(bodyPartId);
			if (index === -1) return;
			ids.splice(index, 1);
			const target = ids.indexOf(targetId);
			if (target !== -1) ids.splice(target + offset, 0, bodyPartId);
		};
		for (const [id, target] of this.orderBefore) place(id, target, 0);
		for (const [id, target] of this.orderAfter) place(id, target, 1);

		return ids;
	}

	/**
	 * AvatarModelGeometry.getParts: the body part's items in drawing order. As in AIR (and the renderer), the items
	 * are turned by the direction number itself, not its angle.
	 */
	partsOf(geometryType: string, bodyPartId: string, direction: number, added: string[] = []): string[] {
		const bodyPart = this.types.get(geometryType)?.get(bodyPartId);
		if (!bodyPart) return [];

		// Parts an effect adds sit at the body part's centre (GeometryBodyPart.addPart: a point with radius 0.01).
		const items = added.length ? [...bodyPart.items, ...added.map((id) => ({ id, point: { x: 0, y: 0, z: 0 }, radius: 0.01 }))] : bodyPart.items;
		return items
			.map((item) => ({ id: item.id, distance: distance(item.point, item.radius, direction, this.camera) }))
			.sort((a, b) => a.distance - b.distance)
			.map((item) => item.id);
	}
}

export interface ActionDefinition {
	id: string;
	state: string;
	precedence: number;
	activePartSet: string;
	assetPartDefinition: string;
	geometryType: string;
	isMain: boolean;
	isDefault: boolean;
	isAnimation: boolean;
	prevents: string[];
	preventHeadTurn: boolean;
	params: Map<string, string>;
	defaultParameter: string;
	canvasOffsets: Map<string, number[]>;
	/** Per parameter (an effect id): what else it prevents, and whether the head may still turn. */
	types: Map<string, { prevents: string[]; preventHeadTurn: boolean }>;
}

const readAction = (raw: Record<string, unknown>): ActionDefinition => {
	const params = new Map<string, string>();
	let defaultParameter = '';
	for (const param of (raw.params as { id: string; value: string }[] | undefined) ?? []) {
		if (param?.id === 'default') defaultParameter = String(param.value);
		else if (param) params.set(String(param.id), String(param.value));
	}
	return {
		id: String(raw.id),
		state: String(raw.state),
		precedence: Number(raw.precedence) || 0,
		activePartSet: String(raw.activePartSet ?? ''),
		assetPartDefinition: String(raw.assetPartDefinition ?? ''),
		geometryType: String(raw.geometryType ?? ''),
		isMain: !!raw.main,
		isDefault: !!raw.isDefault,
		isAnimation: !!raw.animation,
		prevents: Array.isArray(raw.prevents) ? raw.prevents.map(String) : [],
		preventHeadTurn: !!raw.preventHeadTurn,
		params,
		defaultParameter,
		canvasOffsets: new Map(),
		types: new Map(
			((raw.types as { id?: unknown; prevents?: unknown; preventHeadTurn?: unknown }[] | undefined) ?? [])
				.filter((type) => type?.id !== undefined)
				.map((type) => [String(type.id), { prevents: Array.isArray(type.prevents) ? type.prevents.map(String) : [], preventHeadTurn: !!type.preventHeadTurn }])
		)
	};
};

/** AnimationAction: per-part animation frames and per-frame body part offsets of an action (Wave, Sign, ...). */
export interface AnimationFrame {
	number: number;
	assetPartDefinition: string | null;
}

class AnimationAction {
	readonly parts = new Map<string, AnimationFrame[]>();
	private readonly offsets = new Map<number, Map<number, Map<string, { dx: number; dy: number }>>>();
	private readonly frameIndexes: number[] = [];

	constructor(raw: { parts?: { setType: string; frames?: { number: number; assetPartDefinition?: string; repeats?: number }[] }[]; offsets?: { frames?: { id: number; repeats?: number; directions?: { id: number; bodyParts?: { id: string; dx?: number; dy?: number }[] }[] }[] } }) {
		for (const part of raw.parts ?? []) {
			const frames: AnimationFrame[] = [];
			for (const frame of part.frames ?? []) {
				const entry = { number: Number(frame.number) || 0, assetPartDefinition: frame.assetPartDefinition || null };
				frames.push(entry);
				for (let repeats = frame.repeats || 0; repeats > 1; repeats--) frames.push(entry);
			}
			this.parts.set(part.setType, frames);
		}

		for (const frame of raw.offsets?.frames ?? []) {
			const directions = new Map<number, Map<string, { dx: number; dy: number }>>();
			for (const direction of frame.directions ?? []) {
				directions.set(direction.id, new Map((direction.bodyParts ?? []).map((part) => [part.id, { dx: part.dx ?? 0, dy: part.dy ?? 0 }])));
			}
			this.offsets.set(frame.id, directions);
			this.frameIndexes.push(frame.id);
			for (let repeats = frame.repeats || 0; repeats > 1; repeats--) this.frameIndexes.push(frame.id);
		}
	}

	bodyPartOffset(direction: number, frame: number, bodyPartId: string): { dx: number; dy: number } {
		if (!this.frameIndexes.length) return { dx: 0, dy: 0 };
		const id = this.frameIndexes[frame % this.frameIndexes.length];
		return this.offsets.get(id)?.get(direction)?.get(bodyPartId) ?? { dx: 0, dy: 0 };
	}
}

/** Canvas offsets AIR keeps in action_offset_*.xml when the actions file has none (AvatarActionManager). */
const DEFAULT_ACTION_OFFSETS: [string, string, number, number, number, number][] = [
	['lay', 'h', 4, -17, 17, -0.9],
	['lay', 'h', 2, 22, 17, -0.9],
	['lay', 'sh', 4, -5, 16, -0.9],
	['lay', 'sh', 2, 9, 16, -0.9]
];

export class AvatarStructure {
	readonly geometry = new Geometry(geometryData);
	private readonly partDefinitions = new Map<string, { flippedSetType: string | null; appendToFigure: boolean }>();
	private readonly activePartSets = new Map<string, string[]>();
	private readonly actions = new Map<string, ActionDefinition>();
	private readonly actionsById = new Map<string, ActionDefinition>();
	private readonly animations = new Map<string, AnimationAction>();
	readonly defaultAction: ActionDefinition;

	/** `hotelActions`: the hotel's own HabboAvatarActions.json, merged over the bundled one by state, as the client does. */
	constructor(hotelActions?: unknown) {
		const partSets = partSetsData as unknown as { partSet: { setType: string; flippedSetType?: string }[]; activePartSets: { id: string; activeParts: { setType: string }[] }[] };
		for (const part of partSets.partSet) this.partDefinitions.set(part.setType, { flippedSetType: part.flippedSetType || null, appendToFigure: false });
		for (const set of partSets.activePartSets) this.activePartSets.set(set.id, set.activeParts.map((part) => part.setType));
		for (const type of ['ri', 'li']) {
			const definition = this.partDefinitions.get(type);
			if (definition) definition.appendToFigure = true;
		}

		this.loadActions(actionsData);
		if (hotelActions) this.loadActions(hotelActions);
		for (const [state, size, direction, x, y, z] of DEFAULT_ACTION_OFFSETS) {
			const action = this.actionByState(state);
			if (action && !action.canvasOffsets.has(`${size}:${direction}`)) action.canvasOffsets.set(`${size}:${direction}`, [x, y, z]);
		}

		const fallback = [...this.actions.values()].find((action) => action.isDefault) ?? this.actionByState('std');
		if (!fallback) throw new Error('no default avatar action');
		this.defaultAction = fallback;

		for (const animation of animationsData as unknown as { id: string }[]) this.animations.set(animation.id, new AnimationAction(animation as never));
	}

	private loadActions(data: unknown): void {
		const root = data as { actions?: Record<string, unknown>[]; actionOffsets?: { action: string; offsets?: { size?: string; direction?: number; x?: number; y?: number; z?: number }[] }[] };
		for (const raw of root?.actions ?? []) {
			if (!raw?.state) continue;
			const action = readAction(raw);
			// The hotel file has no isDefault flag: the std action stays the default.
			if (action.state === 'std') action.isDefault = true;
			this.actions.set(action.state, action);
			this.actions.set(action.state.toLowerCase(), action);
			this.actionsById.set(action.id, action);
		}
		for (const entry of root?.actionOffsets ?? []) {
			const action = this.actionByState(entry.action);
			if (!action) continue;
			for (const offset of entry.offsets ?? []) {
				if (offset.size && offset.direction !== undefined) action.canvasOffsets.set(`${offset.size}:${offset.direction}`, [offset.x ?? 0, offset.y ?? 0, offset.z ?? 0]);
			}
		}
	}

	actionByState(state: string): ActionDefinition | null {
		return this.actions.get(state) ?? this.actions.get(state.toLowerCase()) ?? null;
	}

	/** An action by its id (Default, Wave, CarryItem, ...), as effect animations name them. */
	actionById(id: string): ActionDefinition | null {
		return this.actionsById.get(id) ?? null;
	}

	activeParts(action: ActionDefinition): string[] {
		return this.activePartSets.get(action.activePartSet) ?? [];
	}

	partDefinition(partType: string) {
		return this.partDefinitions.get(partType) ?? null;
	}

	animationOf(action: ActionDefinition): AnimationAction | null {
		return this.animations.get(action.id) ?? null;
	}
}
