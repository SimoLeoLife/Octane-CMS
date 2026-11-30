#!/usr/bin/env node
// npm run theme:new -- My-Theme [--copy pages/Home.svelte Layout.svelte ...]
// Creates themes/My-Theme with a theme.json and a theme.css that builds on Atom-Theme. Files named after --copy
// are copied from Atom-Theme so they can be changed; everything else keeps coming from Atom-Theme.
import { copyFileSync, existsSync, mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join, normalize, resolve, sep } from 'node:path';

const [name, ...rest] = process.argv.slice(2);
const root = resolve(import.meta.dirname, '..');
const base = join(root, 'themes', 'Atom-Theme');

if (!name || !/^[A-Za-z0-9][A-Za-z0-9_-]*$/.test(name)) {
	console.error('Usage: npm run theme:new -- <Theme-Name> [--copy <file> ...]   (letters, digits, - and _)');
	process.exit(1);
}

const target = join(root, 'themes', name);

if (existsSync(target)) {
	console.error(`themes/${name} already exists.`);
	process.exit(1);
}

mkdirSync(target, { recursive: true });
writeFileSync(
	join(target, 'theme.json'),
	JSON.stringify({ name, description: 'A theme for Octane CMS', author: '', extends: 'Atom-Theme' }, null, '\t') + '\n'
);
writeFileSync(
	join(target, 'theme.css'),
	`/* ${name}: starts as Atom-Theme. Add or override styles below. */\n@import "../Atom-Theme/theme.css";\n\n/* Example: another accent colour.\n.nav-item:hover { border-bottom-color: #4cb8ec !important; }\n*/\n`
);

const copies = rest[0] === '--copy' ? rest.slice(1) : [];

for (const file of copies) {
	const from = normalize(join(base, file));

	if (!from.startsWith(base + sep) || !existsSync(from)) {
		console.error(`Skipped ${file}: not a file of Atom-Theme.`);
		continue;
	}

	const to = join(target, file);
	mkdirSync(dirname(to), { recursive: true });
	copyFileSync(from, to);
	console.log(`Copied ${file}`);
}

console.log(`\nCreated themes/${name}. Build with it:\n  THEME=${name} npm run build\n(or put THEME=${name} in .env)`);
