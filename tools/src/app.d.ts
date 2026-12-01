import type { SessionUser } from '#lib/server/auth/types.ts';

declare global {
	namespace App {
		interface Locals {
			user: SessionUser | null;
			sessionId: string | null;
			locale: string;
		}
		interface PageData {
			user?: SessionUser | null;
		}
	}
}

export {};
