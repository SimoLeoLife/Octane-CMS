import { db } from './database';
import { forgetSettings, settings } from './settings';

/**
 * Per-theme settings: each theme lists in its theme.json what a hotel may change (pictures, colours, texts, on/off), with a
 * default; the housekeeping's Theme settings page changes them. Values are kept in website_settings as
 * `theme:<theme>:<key>`; an empty value means the theme's default.
 */

/** toggle: '1' (on) or '0' (off). */
export type ThemeSettingType = 'image' | 'color' | 'text' | 'toggle';

export interface ThemeSettingDefinition {
	key: string;
	label: string;
	type: ThemeSettingType;
	default: string;
	help?: string;
}

export interface ThemeManifest {
	name: string;
	description: string;
	settings: ThemeSettingDefinition[];
}

const KEY = /^[a-z0-9_]{1,64}$/;
const COLOR = /^#[0-9a-fA-F]{6}$/;
/** A picture: a path on this site or an http(s) address, nothing that could break out of a CSS url() or an attribute. */
const IMAGE = /^(\/(?!\/)|https?:\/\/)[^\s"'()<>\\]{0,500}$/;

const manifests = import.meta.glob<{ name?: string; description?: string; settings?: unknown[] }>('/themes/*/theme.json', { eager: true, import: 'default' });

const readSetting = (raw: unknown): ThemeSettingDefinition | null => {
	const value = raw as Partial<ThemeSettingDefinition> | null;
	if (!value || typeof value.key !== 'string' || !KEY.test(value.key)) return null;
	const type = value.type === 'image' || value.type === 'color' || value.type === 'text' || value.type === 'toggle' ? value.type : null;
	if (!type) return null;
	return { key: value.key, label: typeof value.label === 'string' ? value.label : value.key, type, default: typeof value.default === 'string' ? value.default : '', help: typeof value.help === 'string' ? value.help : undefined };
};

/** Every theme with its settings, by the folder it is in. */
export const themeManifests = (): ThemeManifest[] =>
	Object.entries(manifests)
		.map(([path, manifest]) => ({
			name: path.split('/').at(-2) ?? '',
			description: typeof manifest?.description === 'string' ? manifest.description : '',
			settings: (Array.isArray(manifest?.settings) ? manifest.settings : []).map(readSetting).filter((setting): setting is ThemeSettingDefinition => !!setting)
		}))
		.filter((theme) => theme.name)
		.sort((a, b) => a.name.localeCompare(b.name));

export const settingKey = (theme: string, key: string) => `theme:${theme}:${key}`;

/** Whether a value fits its setting ('' always does: the default). */
export const validThemeValue = (type: ThemeSettingType, value: string): boolean =>
	value === '' || (type === 'toggle' ? value === '0' || value === '1' : type === 'color' ? COLOR.test(value) : type === 'image' ? IMAGE.test(value) : value.length <= 500 && !/[<>]/.test(value));

/** The settings of every theme as the pages use them: the hotel's value, else the theme's default. */
export const themeValues = async (): Promise<Record<string, Record<string, string>>> => {
	const values = await settings();
	return Object.fromEntries(
		themeManifests().map((theme) => [
			theme.name,
			Object.fromEntries(
				theme.settings.map((setting) => {
					const stored = values.get(settingKey(theme.name, setting.key)) ?? '';
					return [setting.key, stored && validThemeValue(setting.type, stored) ? stored : setting.default];
				})
			)
		])
	);
};

/** The hotel's own values (without defaults), for the housekeeping form. */
export const storedThemeValues = async (theme: string): Promise<Record<string, string>> => {
	const values = await settings();
	const manifest = themeManifests().find((entry) => entry.name === theme);
	return Object.fromEntries((manifest?.settings ?? []).map((setting) => [setting.key, values.get(settingKey(theme, setting.key)) ?? '']));
};

/** Saves one theme's values; returns what changed. Values must already be checked with validThemeValue. */
export const saveThemeValues = async (theme: string, values: Record<string, string>): Promise<{ key: string; from: string; to: string }[]> => {
	const before = await storedThemeValues(theme);
	const changed: { key: string; from: string; to: string }[] = [];
	for (const [key, value] of Object.entries(values)) {
		if ((before[key] ?? '') === value) continue;
		const name = settingKey(theme, key);
		await db()
			.insertInto('website_settings')
			.values({ key: name, value, comment: `Theme setting of ${theme} (housekeeping: Theme settings)` })
			.onDuplicateKeyUpdate({ value })
			.execute();
		changed.push({ key: name, from: before[key] ?? '', to: value });
	}
	if (changed.length) forgetSettings();
	return changed;
};
