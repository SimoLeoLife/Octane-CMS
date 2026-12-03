/**
 * How the changelog shows its change types and release statuses (as the Prime original): a label (English, through
 * t()), an icon and a class. Other types and statuses are shown with their own word, capitalised.
 */
export const CHANGE_TYPES: Record<string, { label: string; icon: string; class: string }> = {
	new: { label: 'New', icon: '+', class: 'is-new' },
	feature: { label: 'Feature', icon: '◆', class: 'is-feature' },
	design: { label: 'Design', icon: '✦', class: 'is-design' },
	improvement: { label: 'Improved', icon: '↑', class: 'is-improvement' },
	change: { label: 'Changed', icon: '↻', class: 'is-change' },
	fix: { label: 'Fixed', icon: '✓', class: 'is-fix' },
	security: { label: 'Security', icon: '▣', class: 'is-security' },
	accessibility: { label: 'Accessibility', icon: '◎', class: 'is-improvement' },
	prime: { label: 'Prime', icon: '★', class: 'is-prime' }
};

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
