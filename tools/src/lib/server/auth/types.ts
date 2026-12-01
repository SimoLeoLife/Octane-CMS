/** The signed-in user as every page sees it (never the password or two-factor columns). */
export interface SessionUser {
	id: number;
	username: string;
	look: string;
	motto: string;
	rank: number;
	credits: number;
	pixels: number;
	points: number;
	online: boolean;
	twoFactorEnabled: boolean;
}
