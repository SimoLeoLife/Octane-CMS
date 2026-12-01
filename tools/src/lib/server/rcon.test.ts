import { createServer, type AddressInfo } from 'node:net';
import { afterEach, describe, expect, it } from 'vitest';
import { currencyCommand, RconOutcomeUnknownError, RconUnreachableError, sendCommand } from './rcon';

const servers: ReturnType<typeof createServer>[] = [];

/** A fake emulator: records the request, answers like Polaris (in two pieces) and closes. */
const emulator = (answer: (request: Record<string, unknown>) => string | null) =>
	new Promise<{ port: number; requests: Record<string, unknown>[] }>((resolve) => {
		const requests: Record<string, unknown>[] = [];
		const server = createServer({ allowHalfOpen: true }, (socket) => {
			let text = '';
			socket.on('data', (chunk) => (text += chunk));
			socket.on('end', () => {
				const request = JSON.parse(text) as Record<string, unknown>;
				requests.push(request);
				const reply = answer(request);
				if (reply === null) return; // never answers
				socket.write(reply.slice(0, 5));
				setTimeout(() => socket.end(reply.slice(5)), 10);
			});
		});
		servers.push(server);
		server.listen(0, '127.0.0.1', () => resolve({ port: (server.address() as AddressInfo).port, requests }));
	});

afterEach(() => {
	for (const server of servers.splice(0)) server.close();
	delete process.env.RCON_SECRET;
	delete process.env.RCON_READ_TIMEOUT;
});

describe('RCON', () => {
	it('sends one JSON request per connection and reads a split answer', async () => {
		const fake = await emulator(() => JSON.stringify({ status: 0, message: 'ok' }));

		expect(await sendCommand('alertuser', { user_id: 1, message: 'hi' }, { host: '127.0.0.1', port: fake.port })).toEqual({ status: 0, message: 'ok' });
		expect(fake.requests).toEqual([{ key: 'alertuser', data: { user_id: 1, message: 'hi' } }]);
	});

	it('adds the shared secret when RCON_SECRET is set', async () => {
		process.env.RCON_SECRET = '  long-secret  ';
		const fake = await emulator(() => JSON.stringify({ status: 0, message: '' }));

		await sendCommand('disconnect', null, { host: '127.0.0.1', port: fake.port });
		expect(fake.requests[0]).toEqual({ key: 'disconnect', data: null, secret: 'long-secret' });
	});

	it('tells "never sent" apart from "sent, no answer"', async () => {
		const closed = createServer();
		await new Promise<void>((resolve) => closed.listen(0, '127.0.0.1', resolve));
		const port = (closed.address() as AddressInfo).port;
		closed.close();

		await expect(sendCommand('x', null, { host: '127.0.0.1', port })).rejects.toBeInstanceOf(RconUnreachableError);

		process.env.RCON_READ_TIMEOUT = '0.2';
		const silent = await emulator(() => null);
		await expect(sendCommand('x', null, { host: '127.0.0.1', port: silent.port })).rejects.toBeInstanceOf(RconOutcomeUnknownError);
	});

	it('builds the currency commands as AtomCMS does', () => {
		expect(currencyCommand(7, -1, 50)).toEqual(['givecredits', { user_id: 7, credits: 50 }]);
		expect(currencyCommand(7, -1, -50, true)).toEqual(['takecredits', { user_id: 7, credits: 50 }]);
		expect(currencyCommand(7, 5, -3, true)).toEqual(['takepoints', { user_id: 7, points: 3, type: 5 }]);
		expect(currencyCommand(7, 0, -3, false)).toEqual(['givepoints', { user_id: 7, points: -3, type: 0 }]);
	});
});
