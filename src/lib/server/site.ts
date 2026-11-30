import { settings } from './settings';

/** The website_settings every page shows (header, logo, hotel name, links). */
export interface Site {
	hotelName: string;
	header: string;
	logo: string;
	discord: string;
	avatarImager: string;
	/** Where badge images are (website setting badges_path), ending in a slash. */
	badgesPath: string;
}

export const site = async (): Promise<Site> => {
	const values = await settings();

	return {
		hotelName: values.get('hotel_name') ?? 'Hotel',
		header: values.get('cms_header') ?? '',
		logo: values.get('cms_logo') ?? '',
		discord: values.get('discord_invitation_link') ?? '',
		avatarImager: values.get('avatar_imager') ?? 'https://www.habbo.com/habbo-imaging/avatarimage?figure=',
		badgesPath: (values.get('badges_path') ?? '/c_images/album1584/').replace(/\/?$/, '/')
	};
};
