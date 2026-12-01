import type { RgbaImage } from './png';

/** Large avatars: every pixel twice as wide and tall (Habbo's size=l is exactly the normal image at 2x). */
export const double = (image: RgbaImage): RgbaImage => {
	const width = image.width * 2;
	const height = image.height * 2;
	const data = new Uint8Array(width * height * 4);
	for (let y = 0; y < height; y++) {
		for (let x = 0; x < width; x++) {
			const from = ((y >> 1) * image.width + (x >> 1)) * 4;
			data.set(image.data.subarray(from, from + 4), (y * width + x) * 4);
		}
	}
	return { width, height, data };
};

const OUTLINE_MAX_LIGHT = 72;
const OUTLINE_CONTRAST = 60;

/**
 * Small avatars, as the renderer makes small sprites from the large ones when a library has none (Octane-Renderer
 * HalfSizeTexture.halvePixels): every 2x2 block becomes one pixel, a block keeps its darkest pixel when it holds a 1px
 * outline, others are averaged, and a block with one pixel of four is left out.
 */
export const halve = (image: RgbaImage, padX = 0, padY = 0): RgbaImage => {
	// padX / padY transparent pixels in front, so the 2x2 blocks line up with even positions on the canvas.
	const width = Math.ceil((image.width + padX) / 2);
	const height = Math.ceil((image.height + padY) / 2);
	const data = new Uint8Array(width * height * 4);
	const source = image.data;
	const block: number[] = [];

	for (let y = 0; y < height; y++) {
		for (let x = 0; x < width; x++) {
			block.length = 0;
			for (let dy = 0; dy < 2; dy++) {
				const sy = y * 2 + dy - padY;
				if (sy < 0 || sy >= image.height) continue;
				for (let dx = 0; dx < 2; dx++) {
					const sx = x * 2 + dx - padX;
					if (sx < 0 || sx >= image.width) continue;
					const index = (sy * image.width + sx) * 4;
					if (source[index + 3] > 0) block.push(index);
				}
			}
			if (block.length < 2) continue;

			const target = (y * width + x) * 4;
			let darkest = block[0];
			let minLight = 256;
			let maxLight = -1;
			let darkPixels = 0;
			for (const index of block) {
				const light = 0.299 * source[index] + 0.587 * source[index + 1] + 0.114 * source[index + 2];
				if (light < minLight) {
					minLight = light;
					darkest = index;
				}
				if (light > maxLight) maxLight = light;
				if (light < OUTLINE_MAX_LIGHT) darkPixels++;
			}

			if (darkPixels >= 2 && maxLight - minLight > OUTLINE_CONTRAST) {
				data.set(source.subarray(darkest, darkest + 4), target);
				continue;
			}

			let r = 0;
			let g = 0;
			let b = 0;
			let a = 0;
			for (const index of block) {
				r += source[index];
				g += source[index + 1];
				b += source[index + 2];
				a += source[index + 3];
			}
			data[target] = Math.round(r / block.length);
			data[target + 1] = Math.round(g / block.length);
			data[target + 2] = Math.round(b / block.length);
			data[target + 3] = Math.round(a / block.length);
		}
	}

	return { width, height, data };
};

/** The image moved onto a canvas of another size, (dx, dy) from its top left corner; what falls outside is cut. */
export const place = (image: RgbaImage, width: number, height: number, dx: number, dy: number): RgbaImage => {
	const data = new Uint8Array(width * height * 4);
	for (let y = 0; y < image.height; y++) {
		const ty = y + dy;
		if (ty < 0 || ty >= height) continue;
		for (let x = 0; x < image.width; x++) {
			const tx = x + dx;
			if (tx < 0 || tx >= width) continue;
			const from = (y * image.width + x) * 4;
			data.set(image.data.subarray(from, from + 4), (ty * width + tx) * 4);
		}
	}
	return { width, height, data };
};
