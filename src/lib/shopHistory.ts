/** How a line of the shop history reads, shared by the themes. */
export interface HistoryLine {
	kind: 'purchase' | 'gift-sent' | 'gift-received' | 'voucher' | 'topup';
	name: string;
	other: string | null;
	status: string | null;
}

type Translate = (text: string, replacements?: Record<string, string | number>) => string;

/** PayPal top-up states as website_paypal_transactions stores them. */
const TOPUP_STATES: Record<string, string> = { COMPLETED: 'Completed', CREATED: 'Not finished', CANCELLED: 'Cancelled', VOIDED: 'Cancelled', REVIEW: 'In review', REFUNDED: 'Refunded' };

export const historyLabel = (t: Translate, entry: HistoryLine): string => {
	switch (entry.kind) {
		case 'purchase':
			return t('Bought :name', { name: entry.name });
		case 'gift-sent':
			return t('Bought :name for :username', { name: entry.name, username: entry.other ?? '?' });
		case 'gift-received':
			return t(':username gave you :name', { name: entry.name, username: entry.other ?? '?' });
		case 'voucher':
			return t('Redeemed a voucher');
		case 'topup':
			return `${t('Top up')} (${t(TOPUP_STATES[(entry.status ?? '').toUpperCase()] ?? 'Not finished')})`;
	}
};
