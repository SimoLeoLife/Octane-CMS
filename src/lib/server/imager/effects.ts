import type { ActionDefinition } from './structure';

/**
 * Avatar effects and dances (Octane-Renderer packages/avatar/src/animation + EffectAssetDownloadManager): the effect
 * map that names each effect's libraries, and an effect library's animation — per frame which body parts take which
 * action, frame and offset, the extra sprites drawn around the avatar, parts added to or removed from the figure, a
 * direction offset and a colour for the whole avatar.
 */

const LIBRARY_NAME = /^[A-Za-z0-9_-]{1,96}$/;
const MAX_FRAMES = 512;
const MAX_REPEATS = 64;

const text = (value: unknown): string => (typeof value === 'string' ? value : typeof value === 'number' ? String(value) : '');
const int = (value: unknown): number => {
	const number = Number(value);
	return Number.isFinite(number) ? Math.trunc(number) : 0;
};

/** effectmap.json: `{ effects: [{ id, lib, type, revision }] }`, looked up as `fx.<id>` or `dance.<id>`. */
export class EffectMap {
	private readonly libraries = new Map<string, string[]>();

	constructor(data: unknown) {
		const root = data as { effects?: { id?: unknown; lib?: unknown; type?: unknown }[] };
		if (!root || !Array.isArray(root.effects)) throw new Error('effectmap has no effects');

		for (const effect of root.effects) {
			const id = text(effect?.id);
			const lib = text(effect?.lib);
			// Library names become file names: only plain names are accepted.
			if (!id || !LIBRARY_NAME.test(lib)) continue;
			const type = text(effect.type) || 'fx';
			const key = id.includes('.') ? id : `${type}.${id}`;
			const list = this.libraries.get(key) ?? [];
			if (!list.includes(lib)) list.push(lib);
			this.libraries.set(key, list);
		}
	}

	/** The libraries of `fx.<id>` or `dance.<id>`; an empty list for an unknown effect. */
	librariesOf(key: string): string[] {
		return this.libraries.get(key) ?? [];
	}
}

export interface EffectLayer {
	id: string;
	type: 'bodypart' | 'fx';
	/** The action this body part shows in this frame (by its id: Default, Wave, Talk, ...), or null. */
	action: ActionDefinition | null;
	/** That action's parameter (the layer's base). */
	parameter: string;
	frame: number;
	usesFrameCounter: boolean;
	dx: number;
	dy: number;
	dd: number;
	/** Part type to item id: these figure parts are drawn as the item instead. */
	items: Map<string, string>;
}

export interface EffectSprite {
	id: string;
	member: string;
	ink: number;
	hasDirections: boolean;
	dx: number[];
	dy: number[];
	dz: number[];
}

export interface EffectAdd {
	id: string;
	align: string;
	base: string;
	ink: number;
	blend: number;
}

export interface EffectAvatarData {
	ink: number;
	/** 0xRRGGBB */
	foreground: number;
	background: number;
}

type RawLayer = { id?: unknown; action?: unknown; frame?: unknown; frameSource?: unknown; dx?: unknown; dy?: unknown; dd?: unknown; base?: unknown; items?: { id?: unknown; base?: unknown }[] };
type RawFrame = { repeats?: unknown; bodyparts?: RawLayer[]; fxs?: RawLayer[]; directions?: { offset?: unknown }[] };

export class EffectAnimation {
	readonly name: string;
	readonly sprites: EffectSprite[] = [];
	readonly adds: EffectAdd[] = [];
	readonly removes: string[] = [];
	readonly avatarData: EffectAvatarData | null = null;
	private readonly frames: EffectLayer[][] = [];
	private readonly frameDirections: (number | null)[] = [];
	private readonly directionOffset: number;
	/** Frames that replace an action while the effect runs (ice skating's walk): by the action's state (mv). */
	private readonly overrides = new Map<string, { name: string; frames: EffectLayer[][]; frameDirections: (number | null)[] }>();

	constructor(raw: unknown, actionById: (id: string) => ActionDefinition | null, actionByState: (state: string) => ActionDefinition | null = () => null) {
		const data = (raw ?? {}) as {
			name?: unknown;
			sprites?: { id?: unknown; member?: unknown; ink?: unknown; directions?: unknown; directionList?: { id?: unknown; dx?: unknown; dy?: unknown; dz?: unknown }[] }[];
			avatars?: { ink?: unknown; foreground?: unknown; background?: unknown }[];
			directions?: { offset?: unknown }[];
			removes?: { id?: unknown }[];
			adds?: { id?: unknown; align?: unknown; base?: unknown; ink?: unknown; blend?: unknown }[];
			frames?: RawFrame[];
			overrides?: { name?: unknown; override?: unknown; frames?: RawFrame[] }[];
		};
		this.name = text(data.name);

		for (const sprite of Array.isArray(data.sprites) ? data.sprites : []) {
			const id = text(sprite?.id);
			const member = text(sprite?.member);
			if (!id) continue;
			const entry: EffectSprite = { id, member, ink: int(sprite.ink), hasDirections: !!sprite.directions, dx: [], dy: [], dz: [] };
			for (const direction of Array.isArray(sprite.directionList) ? sprite.directionList : []) {
				const at = int(direction?.id);
				if (at < 0 || at > 7) continue;
				entry.dx[at] = int(direction.dx);
				entry.dy[at] = int(direction.dy);
				entry.dz[at] = int(direction.dz);
			}
			this.sprites.push(entry);
		}

		const avatar = Array.isArray(data.avatars) ? data.avatars[0] : null;
		if (avatar) {
			const colour = (value: unknown) => Number.parseInt(text(value).replace('#', ''), 16) & 0xffffff || 0;
			this.avatarData = { ink: int(avatar.ink), foreground: colour(avatar.foreground), background: colour(avatar.background) };
		}

		this.directionOffset = Array.isArray(data.directions) && data.directions.length ? int(data.directions[0]?.offset) : 0;
		for (const remove of Array.isArray(data.removes) ? data.removes : []) if (text(remove?.id)) this.removes.push(text(remove.id));
		for (const add of Array.isArray(data.adds) ? data.adds : []) {
			const id = text(add?.id);
			if (!id) continue;
			let blend = Number.parseFloat(text(add.blend));
			if (!Number.isFinite(blend)) blend = 1;
			else if (blend > 1) blend /= 100;
			this.adds.push({ id, align: text(add.align), base: text(add.base), ink: int(add.ink), blend });
		}

		const parseFrames = (rawFrames: RawFrame[] | undefined, frames: EffectLayer[][], directions: (number | null)[]) => {
			for (const frame of Array.isArray(rawFrames) ? rawFrames : []) {
				const layers: EffectLayer[] = [];
				const read = (layer: RawLayer, type: EffectLayer['type']) => {
					const id = text(layer?.id);
					if (!id) return;
					const items = new Map<string, string>();
					for (const item of Array.isArray(layer.items) ? layer.items : []) if (text(item?.id)) items.set(text(item.id), text(item.base));
					const actionId = text(layer.action);
					layers.push({
						id,
						type,
						// By id (Move, Default), or by state as some effects name them (std).
						action: actionId ? (actionById(actionId) ?? actionByState(actionId)) : null,
						parameter: text(layer.base),
						frame: int(layer.frame),
						usesFrameCounter: layer.frameSource === 'counter',
						dx: int(layer.dx),
						dy: int(layer.dy),
						dd: int(layer.dd),
						items
					});
				};
				for (const layer of Array.isArray(frame?.bodyparts) ? frame.bodyparts : []) read(layer, 'bodypart');
				for (const layer of Array.isArray(frame?.fxs) ? frame.fxs : []) read(layer, 'fx');

				const direction = Array.isArray(frame?.directions) && frame.directions.length ? int(frame.directions[0]?.offset) : null;
				const repeats = Math.min(MAX_REPEATS, Math.max(1, int(frame?.repeats)));
				for (let repeat = 0; repeat < repeats && frames.length < MAX_FRAMES; repeat++) {
					frames.push(layers);
					directions.push(direction);
				}
			}
		};

		parseFrames(data.frames, this.frames, this.frameDirections);
		for (const override of Array.isArray(data.overrides) ? data.overrides : []) {
			const name = text(override?.name);
			const state = text(override?.override);
			if (!name || !state) continue;
			const entry = { name, frames: [] as EffectLayer[][], frameDirections: [] as (number | null)[] };
			parseFrames(override.frames, entry.frames, entry.frameDirections);
			this.overrides.set(state, entry);
		}
	}

	/** A spinning effect: it turns the avatar by its direction offsets. */
	get hasDirectionData(): boolean {
		return (
			this.directionOffset !== 0 ||
			this.frameDirections.some((direction) => direction !== null) ||
			[...this.overrides.values()].some((entry) => entry.frameDirections.some((direction) => direction !== null))
		);
	}

	/** Which of these action states the effect replaces with its own frames (the client's overridingAction), or null. */
	overrideFor(states: string[]): string | null {
		for (const state of states) if (this.overrides.has(state)) return state;
		return null;
	}

	private framesOf(override: string | null): { frames: EffectLayer[][]; frameDirections: (number | null)[] } {
		return (override ? this.overrides.get(override) : undefined) ?? { frames: this.frames, frameDirections: this.frameDirections };
	}

	frameCount(override: string | null = null): number {
		return this.framesOf(override).frames.length;
	}

	private frame(counter: number, override: string | null): EffectLayer[] {
		const { frames } = this.framesOf(override);
		if (!frames.length) return [];
		return frames[Math.max(0, counter) % frames.length];
	}

	/** How far the whole avatar is turned in this frame (a spinning effect). */
	directionOffsetAt(counter: number, override: string | null = null): number {
		const { frameDirections } = this.framesOf(override);
		if (frameDirections.length) {
			const direction = frameDirections[Math.max(0, counter) % frameDirections.length];
			if (direction !== null) return direction;
		}
		return this.directionOffset;
	}

	/** Animation.getAnimatedBodyPartIds: the body parts this animation moves (an added part counts as its align). */
	animatedBodyParts(counter: number, override: string | null = null): string[] {
		const ids: string[] = [];
		for (const layer of this.frame(counter, override)) {
			if (layer.type === 'bodypart') ids.push(layer.id);
			else for (const add of this.adds) if (add.id === layer.id) ids.push(add.align);
		}
		return ids;
	}

	/** Animation.getLayerData: the layer of this body part or sprite in this frame, or null. */
	layer(counter: number, id: string, override: string | null = null): EffectLayer | null {
		for (const layer of this.frame(counter, override)) {
			if (layer.id === id) return layer;
			if (layer.type === 'fx' && this.adds.some((add) => add.align === id && add.id === layer.id)) return layer;
		}
		return null;
	}
}
