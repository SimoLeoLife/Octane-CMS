/**
 * The kinds of hotel event (housekeeping: Community → Events): a label (English, through t()), an icon and a colour.
 * Another key is shown with its own word, capitalised.
 */
export const EVENT_CATEGORIES: Record<string, { label: string; icon: string; color: string }> = {
	event: { label: 'Event', icon: '★', color: '#8edb32' },
	party: { label: 'Party', icon: '♫', color: '#ff5c8a' },
	competition: { label: 'Competition', icon: '🏆', color: '#ffcb45' },
	quiz: { label: 'Quiz', icon: '?', color: '#4da3ff' },
	building: { label: 'Building', icon: '▦', color: '#ff8a3d' },
	games: { label: 'Games', icon: '♞', color: '#b07cff' },
	official: { label: 'Official', icon: '◆', color: '#1fc8c3' }
};

/** The kind of a room event a player runs in the game (the navigator's "Promote room"); not one staff can choose. */
export const ROOM_EVENT = 'room-event';

export const eventCategory = (key: string, t: (text: string) => string) => {
	if (key === ROOM_EVENT) return { label: t('Player event'), icon: '⌂', color: '#ffffff' };
	const known = EVENT_CATEGORIES[key];
	return known ? { label: t(known.label), icon: known.icon, color: known.color } : { label: key.charAt(0).toUpperCase() + key.slice(1), icon: '•', color: '#8edb32' };
};
