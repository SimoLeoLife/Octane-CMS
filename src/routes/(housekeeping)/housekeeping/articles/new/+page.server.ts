import { handleArticleForm } from '#lib/server/housekeeping/articleForm.ts';
import { allArticleTags } from '#lib/server/articleTags.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => ({ tags: await allArticleTags() });

export const actions: Actions = { default: (event) => handleArticleForm(event) };
