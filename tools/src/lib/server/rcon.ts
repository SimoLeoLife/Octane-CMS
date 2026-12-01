import { connect, type Socket } from 'node:net';
import { env } from './env';
import { settings } from './settings';

/**
 * The emulator's RCON, as AtomCMS' RconService speaks it: one JSON request per TCP connection
 * ({"key", "data", "secret"?}), the emulator answers {"status", "message"} and closes. Host and port come from
 * the website settings rcon_ip / rcon_port; RCON_SECRET is sent when set (Polaris' rcon.secret).
 */
export class RconError extends Error {}
/** Nothing reached the emulator: the command certainly did not run. */
export class RconUnreachableError extends RconError {}
/** Sent, but no (valid) answer: the command may have run. */
export class RconOutcomeUnknownError extends RconError {}
/** The emulator refused a take because the balance is too low (Polaris status 5). */
export class RconInsufficientFundsError extends RconError {}

export interface RconResponse {
	status: number;
	message: string;
}

export const STATUS_INSUFFICIENT_FUNDS = 5;

export interface RconEndpoint {
	host: string;
	port: number;
}

export const rconEndpoint = async (): Promise<RconEndpoint | null> => {
	const values = await settings();
	const host = (values.get('rcon_ip') ?? '').trim();
	const port = Number(values.get('rcon_port'));

	return host && Number.isInteger(port) && port > 0 && port < 65536 ? { host, port } : null;
};

const open = (endpoint: RconEndpoint): Promise<Socket> =>
	new Promise((resolve, reject) => {
		const socket = connect({ host: endpoint.host, port: endpoint.port });
		const timer = setTimeout(() => {
			socket.destroy();
			reject(new RconUnreachableError('Unable to connect to RCON: timed out'));
		}, env.rconConnectTimeout * 1000);

		socket.once('connect', () => {
			clearTimeout(timer);
			resolve(socket);
		});
		socket.once('error', (error) => {
			clearTimeout(timer);
			reject(new RconUnreachableError(`Unable to connect to RCON: ${error.message}`));
		});
	});

export const parseRconResponse = (command: string, text: string): RconResponse => {
	let decoded: unknown;

	try {
		decoded = JSON.parse(text);
	} catch {
		throw new RconOutcomeUnknownError(`RCON command '${command}' returned malformed JSON`);
	}

	const response = decoded as Partial<RconResponse> | null;

	if (!response || !Number.isInteger(response.status) || typeof response.message !== 'string') {
		throw new RconOutcomeUnknownError(`RCON command '${command}' returned an invalid response`);
	}

	if (response.status !== 0 && response.message === 'unauthorized') {
		console.error(`The emulator refused RCON command '${command}': its rcon.secret is set and RCON_SECRET is missing or different.`);
	}

	return { status: response.status as number, message: response.message };
};

export const sendCommand = async (command: string, data: Record<string, unknown> | null = null, endpoint?: RconEndpoint | null): Promise<RconResponse> => {
	const target = endpoint ?? (await rconEndpoint());

	if (!target) throw new RconUnreachableError('RCON host or port is not configured correctly');

	const request: Record<string, unknown> = { key: command, data };

	if (env.rconSecret) request.secret = env.rconSecret;

	const socket = await open(target);

	return new Promise<RconResponse>((resolve, reject) => {
		const chunks: Buffer[] = [];
		const timer = setTimeout(() => {
			socket.destroy();
			reject(new RconOutcomeUnknownError(`RCON command '${command}' timed out waiting for a response`));
		}, env.rconReadTimeout * 1000);

		socket.on('data', (chunk) => chunks.push(chunk));
		socket.once('error', (error) => {
			clearTimeout(timer);
			reject(new RconOutcomeUnknownError(`RCON command '${command}' failed: ${error.message}`));
		});
		socket.once('end', () => {
			clearTimeout(timer);
			const text = Buffer.concat(chunks).toString('utf8').trim();

			if (!text) {
				reject(new RconOutcomeUnknownError(`RCON command '${command}' returned an empty response`));
				return;
			}

			try {
				resolve(parseRconResponse(command, text));
			} catch (error) {
				reject(error);
			}
		});

		socket.end(JSON.stringify(request));
	});
};

export const rconReachable = async (): Promise<boolean> => {
	const target = await rconEndpoint();

	if (!target) return false;

	try {
		(await open(target)).destroy();
		return true;
	} catch {
		return false;
	}
};

/** Users_currency types and credits (-1), as AtomCMS' CurrencyTypes. */
/** -1 is credits; any other number is that hotel currency (0 duckets, 5 diamonds, seasonal types). */
export type CurrencyType = number;

/** The command that changes a balance by a signed amount (Polaris' take commands for a debit). */
export const currencyCommand = (userId: number, type: CurrencyType, amount: number, take = false): [string, Record<string, number>] => {
	const debit = take && amount < 0;
	const value = debit ? -amount : amount;

	return type === -1
		? [debit ? 'takecredits' : 'givecredits', { user_id: userId, credits: value }]
		: [debit ? 'takepoints' : 'givepoints', { user_id: userId, points: value, type }];
};

/** Changes a balance and checks the answer (AtomCMS' adjustCurrencyNow). */
export const adjustCurrencyNow = async (userId: number, type: CurrencyType, amount: number, take = true): Promise<void> => {
	if (amount === 0) return;

	const [command, data] = currencyCommand(userId, type, amount, take);
	const response = await sendCommand(command, data);

	if (response.status === 0) return;

	if (take && amount < 0 && (response.status === STATUS_INSUFFICIENT_FUNDS || response.message.trim().toLowerCase() === 'insufficient funds')) {
		throw new RconInsufficientFundsError(`RCON command '${command}' was refused: ${response.message}`);
	}

	throw new RconError(`RCON command '${command}' was rejected: ${response.message}`);
};

/** Fire and forget, as AtomCMS' typed helpers: failures are logged, never thrown. */
export const dispatchCommand = async (command: string, data: Record<string, unknown> | null = null): Promise<void> => {
	try {
		const response = await sendCommand(command, data);

		if (response.status !== 0) console.warn('RCON command was rejected by the emulator', { command, status: response.status, message: response.message });
	} catch (error) {
		console.error('RCON command failed', { command, message: (error as Error).message });
	}
};

export const alertUser = (userId: number, message: string): Promise<void> => dispatchCommand('alertuser', { user_id: userId, message });
