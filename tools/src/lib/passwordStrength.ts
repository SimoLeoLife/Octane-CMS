/**
 * The password rules (Laravel's Password::min(12)->mixedCase()->numbers()->symbols(), as AtomCMS requires) and a
 * strength score for the bar under the password field. Shared by the server checks and the forms, so the bar never
 * calls a password fine that the server refuses.
 */
export const passwordProblems = (password: string): string[] => {
	const problems: string[] = [];

	if (password.length < 12) problems.push('The password field must be at least 12 characters.');
	if (!/\p{Lu}/u.test(password) || !/\p{Ll}/u.test(password)) problems.push('The password field must contain at least one uppercase and one lowercase letter.');
	if (!/\p{N}/u.test(password)) problems.push('The password field must contain at least one number.');
	if (!/[\p{P}\p{S}]/u.test(password)) problems.push('The password field must contain at least one symbol.');

	return problems;
};

export type PasswordRating = 'weak' | 'ok' | 'strong';

/**
 * 0..100 and a rating: weak while a rule is unmet (at most 60, growing with each rule met), ok once all rules hold
 * (70 at 12 characters), strong from 18 characters (each character past 12 adds 5, up to 100).
 */
export const passwordStrength = (password: string): { score: number; rating: PasswordRating; problems: string[] } => {
	const problems = passwordProblems(password);

	if (problems.length > 0) {
		const lengthPart = Math.min(password.length, 12) / 12;
		const rulesMet = 3 - problems.filter((problem) => !problem.includes('12 characters')).length;
		return { score: Math.round(10 + lengthPart * 20 + rulesMet * 10), rating: 'weak', problems };
	}

	const score = Math.min(100, 70 + (password.length - 12) * 5);
	return { score, rating: score >= 100 ? 'strong' : 'ok', problems };
};
