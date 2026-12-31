import {
  Bookmark,
  BookOpen,
  Box,
  Building2,
  Calendar,
  ClipboardList,
  Files,
  FileText,
  GraduationCap,
  Image,
  LayoutGrid,
  Library,
  List,
  ListChecks,
  ListTodo,
  Mails,
  Menu,
  MessageCircleWarning,
  MessageSquare,
  Newspaper,
  NotebookPen,
  Presentation,
  Puzzle,
  ShieldCheck,
  SquareUser,
  Tag,
  Tags,
  Target,
  User,
  UserRoundCheck,
  UserSearch,
  UsersRound,
  Workflow,
} from '@lucide/vue';
import type { Component } from 'vue';

import { ModelEnum } from '@/Types/enums';

export type EntityCategory = 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8;

/** What a colour means: related records share one, so a menu group or a result list reads as a few families. */
export const FAMILY = {
  messages: 1,
  reservations: 2,
  representation: 3,
  people: 4,
  website: 5,
  tasks: 6,
  documents: 7,
  structure: 8,
} as const satisfies Record<string, EntityCategory>;

/** Toned towards the text grey: the full hues belong to charts, and many marks in one list shout. */
export const familyColor = (category: EntityCategory): string =>
  `color-mix(in oklab, var(--cat-${category}) 70%, var(--muted-foreground))`;

export const familySurface = (category: EntityCategory): string =>
  `color-mix(in oklab, ${familyColor(category)} 12%, var(--background))`;

/** A small icon square in its family's colour; grey for what belongs to none. */
export const familyStyle = (
  category: EntityCategory | undefined,
): { color: string; backgroundColor: string } =>
  category
    ? { color: familyColor(category), backgroundColor: familySurface(category) }
    : { color: 'var(--status-neutral)', backgroundColor: 'var(--status-neutral-surface)' };

export interface EntityTypeDefinition {
  type: ModelEnum;
  label: string;
  pluralLabel: string;
  icon: Component;
  category: EntityCategory;
}

export const entityTypeRegistry: Record<ModelEnum, EntityTypeDefinition> = {
  [ModelEnum.LEARNING_STEP]: entry(
    ModelEnum.LEARNING_STEP,
    'learning.entity.singular',
    'learning.entity.plural',
    BookOpen,
    FAMILY.tasks,
  ),
  [ModelEnum.KNOWLEDGE_ITEM]: entry(
    ModelEnum.KNOWLEDGE_ITEM,
    'learning.pages.knowledge_item',
    'learning.wiki.articles',
    Library,
    FAMILY.tasks,
  ),
  [ModelEnum.AGENDA_ITEM]: entry(
    ModelEnum.AGENDA_ITEM,
    'Darbotvarkės klausimas',
    'Darbotvarkės klausimai',
    FileText,
    FAMILY.representation,
  ),
  [ModelEnum.BANNER]: entry(ModelEnum.BANNER, 'Skydelis', 'Skydeliai', Image, FAMILY.website),
  [ModelEnum.CALENDAR]: entry(
    ModelEnum.CALENDAR,
    'Renginys',
    'Renginiai',
    Calendar,
    FAMILY.website,
  ),
  [ModelEnum.COMMENT]: entry(
    ModelEnum.COMMENT,
    'Komentaras',
    'Komentarai',
    MessageSquare,
    FAMILY.messages,
  ),
  [ModelEnum.DOCUMENT]: entry(
    ModelEnum.DOCUMENT,
    'Dokumentas',
    'Dokumentai',
    Files,
    FAMILY.documents,
  ),
  [ModelEnum.DUTIABLE]: entry(
    ModelEnum.DUTIABLE,
    'Pareigybės laikotarpis',
    'Pareigybių laikotarpiai',
    UserRoundCheck,
    FAMILY.people,
  ),
  [ModelEnum.DUTY]: entry(ModelEnum.DUTY, 'Pareigybė', 'Pareigybės', Puzzle, FAMILY.people),
  [ModelEnum.EVENT_TYPE]: entry(
    ModelEnum.EVENT_TYPE,
    'Renginio tipas',
    'Renginių tipai',
    List,
    FAMILY.website,
  ),
  [ModelEnum.FILE]: entry(ModelEnum.FILE, 'Failas', 'Failai', Files, FAMILY.documents),
  [ModelEnum.FORM]: entry(ModelEnum.FORM, 'Forma', 'Formos', ClipboardList, FAMILY.messages),
  [ModelEnum.GOAL]: entry(ModelEnum.GOAL, 'Tikslas', 'Tikslai', Target, FAMILY.representation),
  [ModelEnum.INSTITUTION]: entry(
    ModelEnum.INSTITUTION,
    'Institucija',
    'Institucijos',
    UsersRound,
    FAMILY.structure,
  ),
  [ModelEnum.MAILING_LIST]: entry(
    ModelEnum.MAILING_LIST,
    'Konferencija',
    'Konferencijos',
    Mails,
    FAMILY.messages,
  ),
  [ModelEnum.MEETING]: entry(
    ModelEnum.MEETING,
    'Posėdis',
    'Posėdžiai',
    Presentation,
    FAMILY.representation,
  ),
  [ModelEnum.NAVIGATION]: entry(
    ModelEnum.NAVIGATION,
    'Navigacijos nuoroda',
    'Navigacijos nuorodos',
    Menu,
    FAMILY.website,
  ),
  [ModelEnum.NEWS]: entry(ModelEnum.NEWS, 'Naujiena', 'Naujienos', Newspaper, FAMILY.website),
  [ModelEnum.QUICK_LINK]: entry(
    ModelEnum.QUICK_LINK,
    'Greitoji nuoroda',
    'Greitosios nuorodos',
    LayoutGrid,
    FAMILY.website,
  ),
  [ModelEnum.PAGE]: entry(ModelEnum.PAGE, 'Puslapis', 'Puslapiai', Files, FAMILY.website),
  [ModelEnum.PERMISSION]: entry(
    ModelEnum.PERMISSION,
    'Leidimas',
    'Leidimai',
    ShieldCheck,
    FAMILY.people,
  ),
  [ModelEnum.PROBLEM]: entry(
    ModelEnum.PROBLEM,
    'Problema',
    'Problemos',
    MessageCircleWarning,
    FAMILY.representation,
  ),
  [ModelEnum.RELATIONSHIP]: entry(
    ModelEnum.RELATIONSHIP,
    'Ryšys',
    'Ryšiai',
    Workflow,
    FAMILY.structure,
  ),
  [ModelEnum.RESERVATION]: entry(
    ModelEnum.RESERVATION,
    'Rezervacija',
    'Rezervacijos',
    Bookmark,
    FAMILY.reservations,
  ),
  [ModelEnum.RESERVATION_RESOURCE]: entry(
    ModelEnum.RESERVATION_RESOURCE,
    'Rezervuojamas išteklius',
    'Rezervuojami ištekliai',
    Box,
    FAMILY.reservations,
  ),
  [ModelEnum.RESOURCE]: entry(
    ModelEnum.RESOURCE,
    'Išteklius',
    'Ištekliai',
    Box,
    FAMILY.reservations,
  ),
  [ModelEnum.ROLE]: entry(
    ModelEnum.ROLE,
    'responsibilities.entity.singular',
    'responsibilities.entity.plural',
    SquareUser,
    FAMILY.people,
  ),
  [ModelEnum.STUDY_PROGRAM]: entry(
    ModelEnum.STUDY_PROGRAM,
    'Studijų programa',
    'Studijų programos',
    GraduationCap,
    FAMILY.structure,
  ),
  [ModelEnum.STUDY_SET]: entry(
    ModelEnum.STUDY_SET,
    'Studijų komplektas',
    'Studijų komplektai',
    NotebookPen,
    FAMILY.structure,
  ),
  [ModelEnum.SURVEY]: entry(
    ModelEnum.SURVEY,
    'surveys.singular',
    'surveys.title',
    ListTodo,
    FAMILY.messages,
  ),
  [ModelEnum.TAG]: entry(ModelEnum.TAG, 'Žyma', 'Žymos', Tag, FAMILY.website),
  [ModelEnum.TASK]: entry(ModelEnum.TASK, 'Užduotis', 'Užduotys', ListChecks, FAMILY.tasks),
  [ModelEnum.TENANT]: entry(
    ModelEnum.TENANT,
    'forms.fields.tenant',
    'forms.fields.tenants',
    UserSearch,
    FAMILY.structure,
  ),
  [ModelEnum.INSTITUTION_TYPE]: entry(
    ModelEnum.INSTITUTION_TYPE,
    'types.institutionType.singular',
    'types.institutionType.title',
    Building2,
    FAMILY.structure,
  ),
  [ModelEnum.DUTY_TYPE]: entry(
    ModelEnum.DUTY_TYPE,
    'types.dutyType.singular',
    'types.dutyType.title',
    Tags,
    FAMILY.people,
  ),
  [ModelEnum.USER]: entry(ModelEnum.USER, 'Narys', 'Nariai', User, FAMILY.people),
};

function entry(
  type: ModelEnum,
  label: string,
  pluralLabel: string,
  icon: Component,
  category: EntityCategory,
): EntityTypeDefinition {
  return { type, label, pluralLabel, icon, category };
}

export function getEntityTypeDefinition(
  type: ModelEnum | keyof typeof ModelEnum | string,
): EntityTypeDefinition | null {
  if (type in ModelEnum) {
    return entityTypeRegistry[ModelEnum[type as keyof typeof ModelEnum]];
  }

  // Pages also name types by their translation key (`eventType`, `studyProgram`).
  const snake = type.replace(/([a-z])([A-Z])/g, '$1_$2').toLowerCase();

  return entityTypeRegistry[type as ModelEnum] ?? entityTypeRegistry[snake as ModelEnum] ?? null;
}
