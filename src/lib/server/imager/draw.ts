import type { AvatarSize } from './params';
import type { RgbaImage } from './png';
import type { Sprite } from './library';
import { compose, placeSprites, spriteImage, tintAvatar, type ActionRequest, type Assets, type FigureParts, type PlacedAvatar, type PlacedSprite } from './render';
import { double, halve, place } from './scale';

/**
 * One avatar picture, or every frame of its animation: the placed sprites of each frame (render.ts) laid on Habbo's
 * canvas, an effect's sprites behind and in front of the (tinted) avatar, scaled to the size asked for.
 */

/** The canvas Habbo uses for each picture, and where the avatar's feet go on it. */
const CANVAS = {
	full: { width: 64, height: 110, x: 33, y: 100 },
	lay: { width: 110, height: 64, x: 25, y: 52 },
	head: { width: 54, height: 62, x: 28, y: 93 }
};
/** Habbo's small pictures and where the halved normal picture sits on them. */
const SMALL = {
	full: { width: 33, height: 56, x: -1, y: 1 },
	lay: { width: 56, height: 33, x: -3, y: 1 },
	head: { width: 27, height: 30, x: -1, y: -1 }
};

/** The most frames looked at for an animation without an effect (a frame counter past this repeats in every action). */
const ACTION_FRAMES = 24;
/** The most frames drawn for an effect's animation. */
export const MAX_FRAMES = 240;

export interface DrawRequest {
	figure: FigureParts;
	direction: number;
	headDirection: number;
	actions: ActionRequest[];
	headOnly: boolean;
	/** One frame, or null: every frame of the animation. */
	frame: number | null;
	size: AvatarSize;
}

const gcd = (a: number, b: number): number => (b ? gcd(b, a % b) : a);

const sameImage = (a: RgbaImage, b: RgbaImage) => a.width === b.width && a.height === b.height && Buffer.compare(Buffer.from(a.data.buffer, a.data.byteOffset, a.data.byteLength), Buffer.from(b.data.buffer, b.data.byteOffset, b.data.byteLength)) === 0;

/** The shortest repeating run of frames: [a, b, a, b, ...] gives [a, b]; a still picture gives one frame. */
export const loopOf = (frames: RgbaImage[]): RgbaImage[] => {
	for (let period = 1; period < frames.length; period++) {
		if (frames.every((frame, index) => sameImage(frame, frames[index % period]))) return frames.slice(0, period);
	}
	return frames;
};

/** The frames to draw: enough for every animation running to come round again (at most MAX_FRAMES). */
const frameCount = (request: DrawRequest, assets: Assets): number => {
	let count = ACTION_FRAMES;
	for (const action of request.actions) {
		const animation = assets.animations?.get(`${action.state}.${action.parameter || '1'}`);
		if (!animation) continue;
		const states = request.actions.map((other) => assets.structure.actionByState(other.state)?.state ?? other.state);
		const frames = animation.frameCount(animation.overrideFor(states));
		if (frames > 1) count = Math.min(MAX_FRAMES, (count * frames) / gcd(count, frames));
	}
	return count;
};

/** The bounds (left, top, right, bottom) of placed sprites around the origin. */
const boundsOf = (sprites: PlacedSprite[], into: number[]) => {
	for (const placed of sprites) {
		into[0] = Math.min(into[0], placed.x);
		into[1] = Math.min(into[1], placed.y);
		into[2] = Math.max(into[2], placed.x + placed.sprite.width);
		into[3] = Math.max(into[3], placed.y + placed.sprite.height);
	}
};

/** A picture used as a sprite (drawn whole, at its place). */
const wholeSprite = (image: RgbaImage): Sprite => ({ sheet: image, x: 0, y: 0, width: image.width, height: image.height, trimX: 0, trimY: 0, cropWidth: image.width, cropHeight: image.height, offsetX: 0, offsetY: 0, flipH: false });

/** Half-size sprites, made once per sprite, mirroring and grid padding (the sheets live as long as their library). */
const halves = new WeakMap<Sprite, Map<number, RgbaImage>>();

/**
 * Small pictures as the renderer makes them from libraries without small ("sh") sprites (AvatarImageCache
 * getSmallScaleFallbackAsset): every part halved on its own, before its colour, its 2x2 blocks on the canvas' even
 * grid, and then coloured and laid on the half-size canvas. Halving the finished picture instead mixes neighbouring
 * parts (eyes into the face) and finds outlines in coloured pixels.
 */
const halvePlaced = (sprites: PlacedSprite[], originX: number, originY: number): PlacedSprite[] =>
	sprites.map((placed) => {
		const left = originX + placed.x;
		const top = originY + placed.y;
		const padX = ((left % 2) + 2) % 2;
		const padY = ((top % 2) + 2) % 2;
		const key = (placed.flipH ? 4 : 0) + padX * 2 + padY;
		let byKey = halves.get(placed.sprite);
		if (!byKey) halves.set(placed.sprite, (byKey = new Map()));
		let half = byKey.get(key);
		if (!half) byKey.set(key, (half = halve(spriteImage(placed.sprite, placed.flipH), padX, padY)));
		return { ...placed, sprite: wholeSprite(half), x: (left - padX) / 2, y: (top - padY) / 2, flipH: false };
	});

export const drawAvatar = (request: DrawRequest, assets: Assets): RgbaImage[] => {
	const placeAt = (frame: number): PlacedAvatar =>
		placeSprites({ figure: request.figure, direction: request.direction, headDirection: request.headDirection, actions: request.actions, headOnly: request.headOnly, frame }, assets);

	const animated = request.frame === null && request.actions.length > 0;
	const frames = animated ? Array.from({ length: frameCount(request, assets) }, (_, frame) => placeAt(frame)) : [placeAt(request.frame ?? 0)];

	const kind = request.headOnly ? 'head' : frames[0].geometryType === 'horizontal' ? 'lay' : 'full';
	const standard = CANVAS[kind];

	// An effect's sprites can reach past Habbo's canvas: the canvas then grows to hold every frame of them.
	const bounds = [-standard.x, -standard.y, standard.width - standard.x, standard.height - standard.y];
	const hasEffect = frames.some((frame) => frame.behind.length || frame.front.length || frame.avatarData);
	if (hasEffect) for (const frame of frames) boundsOf([...frame.behind, ...frame.sprites, ...frame.front], bounds);
	const canvas = { width: bounds[2] - bounds[0], height: bounds[3] - bounds[1], x: -bounds[0], y: -bounds[1] };
	const grown = canvas.width !== standard.width || canvas.height !== standard.height;

	// Small: every part halved on its own onto a half-size canvas (origin 0, the parts' places already halved).
	const small = request.size === 's';
	const out = small ? { width: Math.ceil(canvas.width / 2), height: Math.ceil(canvas.height / 2), x: 0, y: 0 } : canvas;
	const ready = (sprites: PlacedSprite[]) => (small ? halvePlaced(sprites, canvas.x, canvas.y) : sprites);

	const images = frames.map((placed) => {
		if (!placed.behind.length && !placed.front.length && !placed.avatarData) return compose(ready(placed.sprites), out.width, out.height, out.x, out.y);

		// The effect's colour is for the avatar only: drawn on its own, tinted, then laid between the effect's sprites.
		let avatar = compose(ready(placed.sprites), out.width, out.height, out.x, out.y);
		if (placed.avatarData) avatar = tintAvatar(avatar, placed.avatarData);
		const avatarSprite: PlacedSprite = { sprite: wholeSprite(avatar), x: -out.x, y: -out.y, flipH: false, color: null };
		return compose([...ready(placed.behind), avatarSprite, ...ready(placed.front)], out.width, out.height, out.x, out.y);
	});

	const sized = (image: RgbaImage): RgbaImage => {
		if (request.size === 'l') return double(image);
		if (small) {
			if (grown) return image;
			const offset = SMALL[kind];
			return place(image, offset.width, offset.height, offset.x, offset.y);
		}
		return image;
	};

	return (animated ? loopOf(images) : images).map(sized);
};
