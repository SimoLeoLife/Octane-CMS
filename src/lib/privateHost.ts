/**
 * A private address: this computer (localhost, 127.x, ::1), the local network (10.x, 172.16-31.x, 192.168.x,
 * 169.254.x, *.local, fc00::/7, fe80::) or 0.0.0.0. A public page that fetches from one makes the browser ask the
 * visitor for "access to devices on your local network", so the preload leaves those out (a wrong ORIGIN or a
 * client configured with an internal address).
 */
export const isPrivateHost = (host: string): boolean => {
	const name = host.replace(/^\[|\]$/g, '').toLowerCase();
	if (name === 'localhost' || name.endsWith('.localhost') || name.endsWith('.local') || name === '0.0.0.0' || name === '::' || name === '::1') return true;
	const ip = name.match(/^(\d+)\.(\d+)\.(\d+)\.(\d+)$/);
	if (ip) {
		const [a, b] = [Number(ip[1]), Number(ip[2])];
		return a === 10 || a === 127 || (a === 172 && b >= 16 && b <= 31) || (a === 192 && b === 168) || (a === 169 && b === 254) || a === 0;
	}
	return /^(fc|fd|fe8|fe9|fea|feb)[0-9a-f]*:/.test(name);
};
