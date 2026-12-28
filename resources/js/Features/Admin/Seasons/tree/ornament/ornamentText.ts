import { trans as $t } from 'laravel-vue-i18n';
import { inject, type InjectionKey, type Ref } from 'vue';

export interface EmblemText {
  name: string;
  description: string;
  hung: string | null;
}

export type EmblemTexts = Record<string, EmblemText>;

type OrnamentTextField = 'kind' | 'desc' | 'hung';

export const emblemTextsKey: InjectionKey<Readonly<Ref<EmblemTexts>>> = Symbol('emblemTexts');

export function ornamentText(kind: string, field: OrnamentTextField, emblems: EmblemTexts): string {
  if (!kind.startsWith('logo-')) {
    return $t(`season.tree.${field}_${kind}`);
  }

  const emblem = emblems[kind];
  switch (field) {
    case 'kind':
      return emblem?.name ?? kind;
    case 'desc':
      return emblem?.description ?? '';
    case 'hung':
      return emblem?.hung ?? $t('season.tree.hung_ornament');
  }
}

export function useOrnamentText() {
  const emblems = inject(emblemTextsKey, null);

  return (kind: string, field: OrnamentTextField) =>
    ornamentText(kind, field, emblems?.value ?? {});
}
