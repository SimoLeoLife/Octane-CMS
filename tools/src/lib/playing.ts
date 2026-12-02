/**
 * The "Playing" pages (what is the hotel, how to play, the hotel way, help) as data: blocks of English text that are
 * translated through the lang files (:hotel is the hotel's name). Text may hold **bold** and [links](/path); only links
 * inside the site are made. A theme renders the blocks (see habbo-template's pages/Playing.svelte).
 */
export type Block =
	| { h: 1 | 2 | 3 | 4; text: string }
	| { p: string }
	| { img: string; side?: 'right' | 'full' }
	| { hr: true }
	| { ul: string[] }
	| { ol: string[] }
	| { quote: Block[] };

export type BoxKey = 'howToPlay' | 'hotelWay' | 'parents' | 'safety' | 'needHelp' | 'helplines';

export interface PlayingPage {
	slug: string;
	tab: string;
	title: string;
	blocks: Block[];
	boxes: BoxKey[];
}

/** The tabs of the Playing section, in order; "safety" is its own page (/safety). */
export const PLAYING_TABS: { href: string; label: string }[] = [
	{ href: '/playing/about', label: 'What is :hotel?' },
	{ href: '/playing/how-to-play', label: 'How to play' },
	{ href: '/playing/hotel-way', label: ':hotel Way' },
	{ href: '/safety', label: 'Safety' },
	{ href: '/playing/help', label: 'Help' }
];

const img = (file: string, side: 'right' | 'full' = 'right'): Block => ({ img: `/images/playing/${file}`, side });

export const PLAYING_PAGES: Record<string, PlayingPage> = {
	about: {
		slug: 'about',
		tab: 'What is :hotel?',
		title: 'What is :hotel?',
		boxes: ['howToPlay', 'hotelWay', 'parents'],
		blocks: [
			{ p: '**:hotel** is an online pixel-art virtual world where you can **create your own avatar, make friends, chat, build rooms, design and play games** and much more!' },
			{ h: 2, text: 'More than just a game' },
			img('ill_15.png'),
			{ p: 'Dressing up your avatar is only the start. Want to **build amazing rooms**? Grab some furni and get creative. Like a challenge? **Build your own games** with wired and invite your friends to play.' },
			{ h: 2, text: 'Find your community' },
			{ p: 'Love to chat and hang out? **Groups, forums and roleplay communities** are a great place to start. Run a café, join a police force or work in a hospital: the possibilities are endless!' },
			{ h: 2, text: 'Express yourself' },
			img('ill_16.png'),
			{ p: 'Creativity is always welcome in :hotel. Look out for **competitions and events** where you can win badges and prizes. Check the [news](/community/articles) to see what is going on!' },
			{ h: 2, text: 'Play for free' },
			{ p: ':hotel is **free to play**: explore rooms, complete quests, chat and win prizes without paying anything. Some extras can be bought in the [shop](/shop).' },
			{ h: 2, text: 'Always here to help' },
			img('ill_17.png'),
			{ p: 'Our staff keep an eye on the hotel, and you can do a lot yourself to stay safe online. Read our [safety tips](/safety) to find out how.' },
			{ h: 2, text: 'Join :hotel!' },
			{ p: 'Become part of our community. [Create your free account](/register) now!' },
			img('ill_14.png', 'full')
		]
	},
	'how-to-play': {
		slug: 'how-to-play',
		tab: 'How to play',
		title: 'How to play',
		boxes: ['hotelWay', 'safety', 'needHelp'],
		blocks: [
			{ p: "You've made your avatar and found your way around your first room… so what's next? Here are some ideas:" },
			img('navigator.png'),
			{ h: 3, text: 'Explore rooms' },
			{ p: 'Open the Navigator and pick a public room or a popular player room to chat with others.' },
			{ hr: true },
			img('askfriend.png'),
			{ h: 3, text: 'Make friends' },
			{ p: 'Click on another player, send them a friend request or give them a respect!' },
			{ hr: true },
			img('citizenship.png'),
			{ h: 3, text: 'Become a citizen' },
			{ p: 'Complete the welcome tasks to learn the basics and earn your first badges.' },
			{ hr: true },
			img('gamehub.png'),
			{ h: 3, text: 'Play games' },
			{ p: 'Look for game rooms in the Navigator, or build your own with wired and challenge your friends.' },
			{ hr: true },
			img('shop.png'),
			{ h: 3, text: 'Go shopping' },
			{ p: 'Open the catalogue and see what you can get with your credits and duckets.' },
			{ hr: true },
			{ h: 3, text: 'Check out the latest activities' },
			{ p: 'Visit the [news](/community/articles) to find out about the latest events, competitions and updates in :hotel.' },
			{ p: "Once you've done a few of these, you're well on your way to becoming a real :hotel regular!" },
			{ quote: [{ h: 3, text: 'Join :hotel!' }, { p: 'Not registered yet? [Join now](/register)!' }] }
		]
	},
	'hotel-way': {
		slug: 'hotel-way',
		tab: ':hotel Way',
		title: ':hotel Way',
		boxes: ['safety', 'parents'],
		blocks: [
			{ p: 'The :hotel Way is our code of conduct. It keeps the hotel safe, fair and fun for everyone. By playing, you agree to follow these rules.' },
			{ p: '**In a nutshell:** keep it safe, keep it fair and treat others with respect. No hate, scams, cheating, harassment or sharing real-life personal details.' },
			img('web_habboway_1.png', 'full'),
			{ h: 2, text: "The do's" },
			{
				ul: [
					'**Chat and connect:** be welcoming, respectful and friendly to other players.',
					'**Trade fairly:** build your rooms and collections through honest trading.',
					'**Play and create:** build great rooms, host games and show your style.',
					'**Help out:** guide new players and help build a positive community.',
					'**Stay secure:** keep your password to yourself, even from friends.',
					'**Report problems:** see something unsafe? Report it to our moderators.',
					"**Respect limits:** keep your personal details private and respect other people's privacy."
				]
			},
			img('web_habboway_2.png', 'full'),
			{ hr: true },
			{ h: 2, text: "The don'ts" },
			{ p: 'The following is not allowed. Breaking these rules can lead to a warning, a mute, a ban or, in serious cases, a report to the police.' },
			{ h: 3, text: '1. Sexual content and harassment' },
			{ ul: ['No sexual talk, explicit content or links to adult material.', 'No cybersex, webcam requests or sexual harassment of any kind.'] },
			{ h: 3, text: '2. Privacy and personal safety' },
			{
				ul: [
					'Never share your full name, address, e-mail, phone number, social media or bank details.',
					"Do not ask for or share other people's personal details or photos.",
					"Do not share accounts or ask for someone's password.",
					'Do not arrange to meet players in real life.'
				]
			},
			{ h: 3, text: '3. Bullying, threats and impersonation' },
			{
				ul: [
					'No bullying, stalking, blackmail or group attacks on players or staff.',
					'No threats of violence, online or offline.',
					'Do not pretend to be another player or a staff member.',
					'Do not use extra accounts to get around a ban, or tricks to get around the word filter.'
				]
			},
			{ h: 3, text: '4. Hate speech and discrimination' },
			{ ul: ['No hate, discrimination or violence against anyone because of who they are, such as their age, origin, religion, gender, sexuality, disability or health.'] },
			{ h: 3, text: '5. Scams and trading' },
			{ ul: ['No scams, fake giveaways, misleading trades or phishing links.', 'Do not buy or sell accounts, credits or furni for real money.'] },
			{ h: 3, text: '6. Cheating and disruption' },
			{
				ul: [
					'No bots, scripts, hacks or other software that gives you an unfair advantage.',
					'Found a bug? Report it instead of using it.',
					'No raids, spam, flooding or advertising, and do not link to other hotels or suspicious sites.'
				]
			},
			{ h: 3, text: '7. Protecting minors' },
			{ ul: ['Any grooming, sexualisation of minors or sharing of abuse material leads to a permanent ban and a report to the police.'] },
			{ h: 3, text: '8. Self-harm' },
			{ ul: ['Do not encourage self-harm, suicide or dangerous challenges. If you or someone you know needs help, see our [help page](/playing/help).'] },
			{ h: 3, text: '9. Illegal activity and abuse of our services' },
			{ ul: ['No promotion of drugs, extremism or violence.', 'No fraud, hacking or keyloggers.', 'No gambling or casinos run by players.', 'Do not spam our moderators or send false reports.'] },
			{ h: 2, text: 'Sanctions and appeals' },
			{ p: 'We work with warnings, mutes, temporary bans and permanent bans. Serious violations can lead to a permanent ban straight away. Think a ban was a mistake? Contact us through the [help center](/help-center).' },
			img('web_habboway_3.png', 'full'),
			{ quote: [{ h: 4, text: 'How to play' }, { p: 'Get creative, get constructive, get social! See our [tips on what to do in :hotel](/playing/how-to-play).' }] }
		]
	},
	help: {
		slug: 'help',
		tab: 'Help',
		title: 'How to deal with a problem in :hotel',
		boxes: ['helplines'],
		blocks: [
			{ p: "Sometimes you'll run into a player who misbehaves. Don't worry, help is at hand! Here's what works best in tricky situations." },
			{ h: 2, text: 'In a room' },
			{ p: 'When another player is out of line, click on their avatar. A menu appears where you can ignore, moderate or report them.' },
			img('report_4.png'),
			{ h: 4, text: 'Ignoring a player' },
			{ p: 'If **someone says things that make you feel uncomfortable**, you can ignore them. Ideal for teasing or spam.' },
			{ ol: ['Click on their avatar.', 'Choose **Ignore**.', 'You no longer see what they say. Changed your mind? Click the avatar again and choose **Listen**.'] },
			{ h: 4, text: 'Moderating a player' },
			{ p: '**In your own rooms, or where you have rights**, you decide who may visit, and you can mute, kick or ban players.' },
			{ h: 4, text: 'Reporting a player' },
			{ p: 'If **things get serious**, for example someone wants to meet in real life, asks for personal details or a webcam, or is badly bullying someone, report them. Please only report players who really cause harm.' },
			{ ol: ["Click on the player's avatar.", 'Choose **Report**.', 'Pick the topic that best matches your problem.', 'Tell our moderators what happened.', 'Send it, and our moderators will look into it.'] },
			img('help_button.png'),
			{ hr: true },
			{ h: 2, text: 'In private chat' },
			{ p: 'If **someone in a private chat makes you feel uncomfortable**:' },
			{ ol: ['Click **Report** in the chat window.', 'Tell us what happened.', 'Our moderators will take action.'] },
			img('report_im.png', 'full'),
			{ h: 2, text: 'In a group forum' },
			img('flag_3.png'),
			{ p: 'You can **report a thread or post** that is not OK:' },
			{ ol: ['Click the flag icon in the forum.', 'Tell us what is wrong.', 'Our moderators will take action.'] },
			{ h: 2, text: 'On the website' },
			img('reportroom.png'),
			{ p: 'Found a **photo, room or profile page** that is not OK? Use the report option on that page and tell us what is wrong. Our moderators will take action.' },
			{ hr: true },
			{ h: 2, text: 'Safety tips' },
			{ p: 'On our [safety tips](/safety) page you will find **ways to have fun without putting yourself at risk**.' },
			{ h: 2, text: ':hotel Way' },
			{ p: "Haven't read [the :hotel Way](/playing/hotel-way) yet? Please do! It's **a set of simple rules** that keep the hotel fun for everyone." },
			{ h: 2, text: 'How to play' },
			{ p: 'Looking for **ideas on what to do**? Read our [guide on how to play](/playing/how-to-play)!' },
			{ h: 2, text: 'Help center' },
			{ p: 'Having a **problem with your account, a purchase or a ban**? Open a ticket in our [help center](/help-center) and our staff will help you.' }
		]
	}
};

/** The side boxes: a title and a text (with links) each. */
export const PLAYING_BOXES: Record<Exclude<BoxKey, 'helplines'>, { title: string; text: string }> = {
	howToPlay: { title: 'How to play', text: 'Get creative, get constructive, get social! See our [tips on what to do in :hotel](/playing/how-to-play).' },
	hotelWay: { title: ':hotel Way', text: 'Follow the [:hotel Way](/playing/hotel-way): a few simple rules that keep the fun going for everyone!' },
	parents: { title: "Parents' guide", text: 'Curious how we keep :hotel fun and safe for everyone? [Read the hotel rules](/help-center/rules).' },
	safety: { title: 'Safety tips', text: 'Protect yourself with awareness! [Learn how to stay safe on the internet](/safety).' },
	needHelp: { title: 'Need help?', text: 'Learn how to help yourself or get help on our [help page](/playing/help). It also lists helplines if you need someone to talk to.' }
};

export const HELPLINES_INTRO = [
	'If you feel sad, are being bullied, are hurting yourself or just want to talk to someone about things outside :hotel, contact one of these helplines.',
	'For questions about :hotel itself, contact us through the [help center](/help-center).'
];

/** Free helplines for young people, per country (names, numbers and sites are not translated). */
export const HELPLINES: { country: string; name: string; phone: string; site: string }[] = [
	{ country: 'Nederland', name: 'De Kindertelefoon', phone: '0800-0432', site: 'https://www.kindertelefoon.nl' },
	{ country: 'België', name: 'Awel', phone: '102', site: 'https://www.awel.be' },
	{ country: 'Deutschland', name: 'Nummer gegen Kummer', phone: '116 111', site: 'https://www.nummergegenkummer.de' },
	{ country: 'United Kingdom', name: 'Childline', phone: '0800 1111', site: 'https://www.childline.org.uk' },
	{ country: 'United States', name: '988 Suicide & Crisis Lifeline', phone: '988', site: 'https://988lifeline.org' },
	{ country: 'Canada', name: 'Kids Help Phone', phone: '1-800-668-6868', site: 'https://kidshelpphone.ca' },
	{ country: 'Australia', name: 'Kids Helpline', phone: '1800 55 1800', site: 'https://kidshelpline.com.au' },
	{ country: 'France', name: 'Fil Santé Jeunes', phone: '0 800 235 236', site: 'https://www.filsantejeunes.com' },
	{ country: 'España', name: 'Fundación ANAR', phone: '900 20 20 10', site: 'https://www.anar.org' },
	{ country: 'Italia', name: 'Telefono Azzurro', phone: '19696', site: 'https://azzurro.it' },
	{ country: 'Brasil', name: 'CVV', phone: '188', site: 'https://cvv.org.br' },
	{ country: 'Danmark', name: 'BørneTelefonen', phone: '116 111', site: 'https://bornetelefonen.dk' },
	{ country: 'Suomi', name: 'MLL Lasten ja nuorten puhelin', phone: '116 111', site: 'https://www.nuortennetti.fi' },
	{ country: 'Norge', name: 'Kors på halsen', phone: '800 33 321', site: 'https://www.korspahalsen.no' },
	{ country: 'Sverige', name: 'BRIS', phone: '116 111', site: 'https://www.bris.se' },
	{ country: 'Türkiye', name: 'ALO 183', phone: '183', site: 'https://www.aile.gov.tr' }
];

export type Inline = { kind: 'text' | 'bold'; value: string } | { kind: 'link'; value: string; href: string };

/** Splits a translated line into text, **bold** and [label](/path) parts; a link that leaves the site stays text. */
export const inline = (text: string): Inline[] => {
	const parts: Inline[] = [];
	const pattern = /\*\*(.+?)\*\*|\[([^\]]+)\]\(([^)\s]+)\)/g;
	let last = 0;

	for (const match of text.matchAll(pattern)) {
		if (match.index > last) parts.push({ kind: 'text', value: text.slice(last, match.index) });
		if (match[1] !== undefined) parts.push({ kind: 'bold', value: match[1] });
		else if (/^\/(?!\/)/.test(match[3])) parts.push({ kind: 'link', value: match[2], href: match[3] });
		else parts.push({ kind: 'text', value: match[2] });
		last = match.index + match[0].length;
	}

	if (last < text.length) parts.push({ kind: 'text', value: text.slice(last) });
	return parts;
};

/** Every text of the Playing pages (to check that the lang files have them). */
export const playingTexts = (): string[] => {
	const texts = new Set<string>();
	const walk = (blocks: Block[]) => {
		for (const block of blocks) {
			if ('h' in block) texts.add(block.text);
			else if ('p' in block) texts.add(block.p);
			else if ('ul' in block) block.ul.forEach((line) => texts.add(line));
			else if ('ol' in block) block.ol.forEach((line) => texts.add(line));
			else if ('quote' in block) walk(block.quote);
		}
	};

	for (const page of Object.values(PLAYING_PAGES)) {
		texts.add(page.title);
		walk(page.blocks);
	}
	for (const tab of PLAYING_TABS) texts.add(tab.label);
	for (const box of Object.values(PLAYING_BOXES)) {
		texts.add(box.title);
		texts.add(box.text);
	}
	for (const line of HELPLINES_INTRO) texts.add(line);
	texts.add('Teen helplines');
	texts.add('Playing :hotel');
	return [...texts];
};
