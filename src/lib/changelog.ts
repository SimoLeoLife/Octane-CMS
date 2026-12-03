/**
 * How the changelog shows its change types and release statuses: a label (English, through t()), an icon and a class.
 * The types are the usual release-note kinds (GitHub release notes, Keep a Changelog: Added, Changed, Deprecated,
 * Removed, Fixed, Security, plus breaking changes, features, performance, documentation and dependencies), in the
 * order the housekeeping offers them. Other types and statuses are shown with their own word, capitalised.
 */
export const CHANGE_TYPES: Record<string, { label: string; icon: string; class: string }> = {
	breaking: { label: 'Breaking change', icon: '⚠', class: 'is-security' },
	new: { label: 'Added', icon: '+', class: 'is-new' },
	feature: { label: 'Feature', icon: '◆', class: 'is-feature' },
	improvement: { label: 'Improved', icon: '↑', class: 'is-improvement' },
	change: { label: 'Changed', icon: '↻', class: 'is-change' },
	performance: { label: 'Performance', icon: '⚡', class: 'is-improvement' },
	fix: { label: 'Fixed', icon: '✓', class: 'is-fix' },
	security: { label: 'Security', icon: '▣', class: 'is-security' },
	deprecated: { label: 'Deprecated', icon: '⌛', class: 'is-change' },
	removed: { label: 'Removed', icon: '−', class: 'is-change' },
	design: { label: 'Design', icon: '✦', class: 'is-design' },
	accessibility: { label: 'Accessibility', icon: '◎', class: 'is-improvement' },
	docs: { label: 'Documentation', icon: '✎', class: '' },
	dependencies: { label: 'Dependencies', icon: '⬆', class: '' },
	prime: { label: 'Highlight', icon: '★', class: 'is-prime' }
};

/** The types the housekeeping offers, in this order ('prime', a highlight, is kept for imported releases, not offered). */
export const OFFERED_TYPES = Object.keys(CHANGE_TYPES).filter((type) => type !== 'prime');

export const RELEASE_STATUSES: Record<string, { label: string; class: string }> = {
	stable: { label: 'Stable', class: 'is-stable' },
	rc: { label: 'Release candidate', class: 'is-rc' },
	beta: { label: 'Beta', class: 'is-beta' },
	hotfix: { label: 'Hotfix', class: 'is-hotfix' },
	development: { label: 'Development', class: '' }
};

const capital = (word: string) => word.charAt(0).toUpperCase() + word.slice(1).replace(/-/g, ' ');

/** A change type as shown: known ones translated (pass t), others capitalised. */
export const changeType = (type: string, t: (text: string) => string) => {
	const known = CHANGE_TYPES[type];
	return known ? { label: t(known.label), icon: known.icon, class: known.class } : { label: capital(type), icon: '•', class: '' };
};

export const releaseStatus = (status: string, t: (text: string) => string) => {
	const known = RELEASE_STATUSES[status];
	return known ? { label: t(known.label), class: known.class } : { label: capital(status), class: '' };
};
