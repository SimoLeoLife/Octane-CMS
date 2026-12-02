import { fail, redirect, type RequestEvent } from '@sveltejs/kit';
import { audit } from './audit';
import { saveArticle, slugify, type ArticleInput } from './articles';
import { storeImage, UploadError } from '../uploads';
import { setArticleTags } from '../articleTags';
import { validCategoryId } from '../articleCategories';

/** The article form (new and edit): fields, an optional image, saved and logged. */
export const handleArticleForm = async (event: RequestEvent, id?: number) => {
	const user = event.locals.user!;
	const form = await event.request.formData();
	const title = String(form.get('title') ?? '').trim();
	const input: ArticleInput = {
		title,
		slug: String(form.get('slug') ?? '').trim() || slugify(title),
		shortStory: String(form.get('short_story') ?? '').trim(),
		body: String(form.get('full_story') ?? ''),
		canComment: form.has('can_comment'),
		image: null,
		categoryId: await validCategoryId(form.get('category_id'))
	};
	const tags = form.getAll('tags').map((value) => Number(value));
	const values = { title: input.title, slug: input.slug, short_story: input.shortStory, full_story: input.body, can_comment: input.canComment, tags, category_id: input.categoryId };
	const file = form.get('image');

	if (file instanceof File && file.size > 0) {
		try {
			input.image = await storeImage(file, 'website_news_images');
		} catch (error) {
			if (error instanceof UploadError) return fail(422, { values, errors: { image: error.message } as Record<string, string> });
			throw error;
		}
	}

	const result = await saveArticle(user.id, input, id);

	if ('errors' in result) return fail(422, { values, errors: result.errors });

	await setArticleTags(result.id, tags);
	await audit(event, id === undefined ? 'article.create' : 'article.update', result.id, { title: input.title, slug: input.slug, category: input.categoryId, tags });
	redirect(303, `/housekeeping/articles/${result.id}?saved`);
};
