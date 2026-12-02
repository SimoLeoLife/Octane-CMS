import { describe, expect, it } from 'vitest';
import { chunksOf } from './clientPreload';

describe('client preload', () => {
	it('lists the hashed chunks, the entry imports first, never the entry itself', () => {
		const manifest = {
			'_vendor-react-Ef56Gh78.js': { file: 'assets/vendor-react-Ef56Gh78.js' },
			'src/views/Catalog.tsx': { file: 'assets/Catalog-Mn34Op56.js', isDynamicEntry: true },
			'src/bootstrap.ts': { file: 'assets/app.js', isEntry: true, imports: ['_octane-renderer-Ab12Cd34.js', '_vendor-react-Ef56Gh78.js'], css: ['src/assets/app-Zz99Yy88.css'] },
			'_octane-renderer-Ab12Cd34.js': { file: 'assets/octane-renderer-Ab12Cd34.js', imports: ['_vendor-pixi-Ij90Kl12.js'] },
			'_vendor-pixi-Ij90Kl12.js': { file: 'assets/vendor-pixi-Ij90Kl12.js' },
			'src/assets/logo.png': { file: 'src/assets/logo-Qr12St34.png' }
		};

		expect(chunksOf(manifest)).toEqual(['assets/octane-renderer-Ab12Cd34.js', 'assets/vendor-pixi-Ij90Kl12.js', 'assets/vendor-react-Ef56Gh78.js', 'assets/Catalog-Mn34Op56.js']);
	});

	it('skips anything that is not a plain file of the build', () => {
		expect(chunksOf({ a: { file: '../../etc/passwd-abcdefgh.js' }, b: { file: 'https://evil.example/x-abcdefgh.js' }, c: { file: 42 } })).toEqual([]);
	});
});
