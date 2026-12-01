import type { FigureParts } from './render';

/**
 * A figure string ("hd-180-1.ch-210-66.lg-270-82") read as AvatarFigureContainer does: one entry per part type, the
 * last one winning. Only two-letter part types and numeric ids and colours are accepted, with fixed limits, so the
 * text can never reach a file name or grow the work done for it.
 */

export const MAX_FIGURE_LENGTH = 512;
const MAX_PARTS = 24;
const MAX_COLORS = 4;
const PART = /^([a-z]{2})-(\d{1,9})((?:-\d{1,9}){0,4})$/;

export const parseFigure = (value: string): FigureParts | null => {
	if (!value || value.length > MAX_FIGURE_LENGTH) return null;

	const parts: FigureParts = new Map();
	const pieces = value.split('.');
	if (pieces.length > MAX_PARTS) return null;

	for (const piece of pieces) {
		if (!piece) continue;
		const match = PART.exec(piece);
		if (!match) return null;
		const colors = match[3] ? match[3].slice(1).split('-').map(Number).slice(0, MAX_COLORS) : [];
		parts.delete(match[1]);
		parts.set(match[1], { setId: Number(match[2]), colors });
	}

	return parts.size ? parts : null;
};

/** The figure written back in one fixed form (the cache key): same parts, same order, no stray dots or extra colours. */
export const figureString = (parts: FigureParts): string =>
	[...parts].map(([type, part]) => [type, part.setId, ...part.colors].join('-')).join('.');
