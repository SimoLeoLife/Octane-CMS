import { accessSync, constants, statSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { env } from './env';

export interface FolderProblem {
	variable: string;
	path: string;
	problem: string;
}

/**
 * Checks ASSETS_DIR / STORAGE_DIR / PUBLIC_DIR at startup: a folder that is missing, not a folder or not readable by
 * the user the site runs as (STORAGE_DIR also not writable), and for ASSETS_DIR one that does not look like AtomCMS' public/assets. Every image of the
 * site would otherwise just 404 without saying why.
 */
export const folderProblems = (): FolderProblem[] => {
	const problems: FolderProblem[] = [];
	const check = (variable: string, value: string, probe?: string, writable = false) => {
		if (!value) return;

		const path = resolve(value);

		try {
			if (!statSync(path).isDirectory()) {
				problems.push({ variable, path, problem: 'is not a folder' });
				return;
			}

			accessSync(path, constants.R_OK | constants.X_OK);
		} catch (error) {
			const code = (error as NodeJS.ErrnoException).code;
			problems.push({ variable, path, problem: code === 'ENOENT' ? 'does not exist' : `cannot be read (${code ?? 'error'}) by this user` });
			return;
		}

		if (writable) {
			try {
				accessSync(path, constants.W_OK);
			} catch {
				problems.push({ variable, path, problem: 'cannot be written by this user: uploads (news images, the logo creator) will fail' });
			}
		}

		if (probe) {
			try {
				accessSync(join(path, probe), constants.R_OK);
			} catch {
				problems.push({ variable, path, problem: `has no ${probe}: point it at AtomCMS' public/assets folder` });
			}
		}
	};

	check('ASSETS_DIR', env.assetsDir);
	check('STORAGE_DIR', env.storageDir, undefined, true);
	check('PUBLIC_DIR', env.publicDir);

	return problems;
};
