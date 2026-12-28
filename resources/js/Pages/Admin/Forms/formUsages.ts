import { trans as $t } from 'laravel-vue-i18n';

/** A page, news item or homepage that embeds the form; mirrors `GetFormUsages`. */
export interface FormUsage {
  type: 'page' | 'news' | 'homepage';
  id: number;
  title: string;
  public_url: string | null;
  edit_url: string | null;
}

export const formUsageType = (usage: FormUsage): string =>
  $t(`files.usage.models.${usage.type === 'homepage' ? 'tenant' : usage.type}`);
