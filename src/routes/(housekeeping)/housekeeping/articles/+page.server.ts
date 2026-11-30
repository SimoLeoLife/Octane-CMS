import { audit } from '#lib/server/housekeeping/audit.ts';
import { articleList, setArticleDeleted } from '#lib/server/housekeeping/articles.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => ({ articles: await articleList() });

export const actions: Actions = {
	toggle: async (event) => {
		const form = await event.request.formData();
		const id = Number(form.get('id'));
		const hide = form.get('hide') === '1';

		if (Number.isInteger(id) && id > 0) {
			await setArticleDeleted(id, hide);
			await audit(event, hide ? 'article.hide' : 'article.restore', id);
		}
	}
};
