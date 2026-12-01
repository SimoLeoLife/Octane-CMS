import { readHab } from './hab';
import { decodePng, type RgbaImage } from './png';

/**
 * One figure library (hh_human_body, shirt_U_..., ...) out of its .hab bundle: the manifest's assets (offsets, the
 * sprite another asset reuses, flips), its aliases and the sprite sheet they are cut from.
 */

export interface Sprite {
	sheet: RgbaImage;
	/** Where the sprite sits on the sheet. */
	x: number;
	y: number;
	width: number;
	height: number;
	/** The asset's offset from the manifest (the registration point inside the sprite). */
	offsetX: number;
	offsetY: number;
	flipH: boolean;
}

interface Frame {
	x: number;
	y: number;
	w: number;
	h: number;
}

interface AssetEntry {
	x: number;
	y: number;
	source?: string;
	flipH?: boolean;
}

const NAME = /^[A-Za-z0-9_.-]{1,128}$/;

export class FigureLibrary {
	readonly name: string;
	/** Bytes this library keeps in memory (the decoded sheet), for the library cache's budget. */
	readonly size: number;
	/** An effect library's animations (by name), as the manifest has them; null for clothes. */
	readonly animations: Record<string, unknown> | null;
	private readonly sheet: RgbaImage;
	private readonly frames = new Map<string, Frame>();
	private readonly assets = new Map<string, AssetEntry>();
	private readonly aliases = new Map<string, string>();
	private readonly sprites = new Map<string, Sprite | null>();

	constructor(bundle: Buffer) {
		const { name, entries } = readHab(bundle);
		const json = entries.find((entry) => entry.name.endsWith('.json'));
		const png = entries.find((entry) => entry.name.endsWith('.png'));
		// An effect library can be only an animation (the dances): no sprite sheet then.
		if (!json) throw new Error('library without manifest');

		const manifest = JSON.parse(json.bytes.toString('utf8')) as {
			documentClass?: string;
			assets?: Record<string, { x?: number; y?: number; source?: string; flipH?: boolean }>;
			aliases?: Record<string, { link?: string }>;
			spritesheet?: { frames?: Record<string, { frame?: Frame; rotated?: boolean }> };
			animations?: Record<string, unknown>;
		};

		this.name = String(manifest.documentClass || name);
		this.sheet = png ? decodePng(png.bytes) : { width: 0, height: 0, data: new Uint8Array(0) };
		this.animations = manifest.animations && typeof manifest.animations === 'object' ? manifest.animations : null;
		this.size = this.sheet.data.length;

		const prefix = `${this.name}_`;
		for (const [key, value] of Object.entries(manifest.spritesheet?.frames ?? {})) {
			const frame = value?.frame;
			if (!frame || value.rotated || !key.startsWith(prefix)) continue;
			const { x, y, w, h } = frame;
			if (![x, y, w, h].every(Number.isInteger) || x < 0 || y < 0 || w <= 0 || h <= 0 || x + w > this.sheet.width || y + h > this.sheet.height) continue;
			this.frames.set(key.slice(prefix.length), { x, y, w, h });
		}

		for (const [key, value] of Object.entries(manifest.assets ?? {})) {
			if (!value || !NAME.test(key)) continue;
			this.assets.set(key, { x: Number(value.x) || 0, y: Number(value.y) || 0, source: typeof value.source === 'string' ? value.source : undefined, flipH: !!value.flipH });
		}

		for (const [key, value] of Object.entries(manifest.aliases ?? {})) {
			if (value && typeof value.link === 'string') this.aliases.set(key, value.link);
		}
	}

	/** The asset's own name after following aliases (at most six hops, as the renderer). */
	resolveName(name: string): string {
		let resolved = name;
		for (let hops = 0; hops < 6 && this.aliases.has(resolved); hops++) resolved = this.aliases.get(resolved) as string;
		return resolved;
	}

	/** The asset with this exact name, or null. An asset with a source is cut from the source's sprite, at its own offset. */
	getSprite(name: string): Sprite | null {
		const cached = this.sprites.get(name);
		if (cached !== undefined) return cached;

		let sprite: Sprite | null = null;
		const asset = this.assets.get(name);
		if (asset) {
			const source = asset.source || name;
			const frame = this.frames.get(source);
			if (frame) {
				sprite = {
					sheet: this.sheet,
					x: frame.x,
					y: frame.y,
					width: frame.w,
					height: frame.h,
					offsetX: asset.x,
					offsetY: asset.y,
					flipH: !!(asset.flipH && asset.source)
				};
			}
		}

		this.sprites.set(name, sprite);
		return sprite;
	}

	hasAsset(name: string): boolean {
		return this.assets.has(name);
	}
}
