import {
  DocumentStatus,
  KnowledgeItemKind,
  KnowledgeSectionKind,
  LearningAudienceType,
  LearningImportance,
  LearningStage,
  LearningStepKind,
} from '@/Types/enums';
import type {
  KnowledgeItemData,
  KnowledgeLibraryItem,
  LearningCoordinator,
  LearningDocumentsData,
  LearningInstitutionContacts,
  LearningPathData,
  LearningStepData,
  WikiIndexEntry,
  WikiMaterial,
  WikiPageSummary,
  WikiSection,
  WikiSubject,
} from '@/Types/learning';
import type { LearningSectionOption, LearningSectionScopes } from '@/Features/Admin/Learning/types';

import { at, dayAt } from './adminCollectionFixtures';
import { dutyTypes, institutionTypes, tenants, text } from './formFixtures';

export const wikiSections: WikiSection[] = [
  {
    id: 'section-governance',
    kind: KnowledgeSectionKind.Topic,
    title: 'Savivalda ir valdymas',
    description: 'Kaip priimami sprendimai universitete ir VU SA.',
    date: null,
    order: 0,
  },
  {
    id: 'section-studies',
    kind: KnowledgeSectionKind.Topic,
    title: 'Studijų procesas',
    description: 'Pagrindinės taisyklės, tvarkos ir sąvokos apie studijas.',
    date: null,
    order: 1,
  },
  {
    id: 'section-autumn',
    kind: KnowledgeSectionKind.Collection,
    title: 'Rudens atstovų mokymai',
    description: 'Skaidrės ir atmintinės naujai išrinktiems studentų atstovams.',
    date: dayAt(-45),
    order: 0,
  },
];

export const learningCoordinators: LearningCoordinator[] = [
  {
    id: 'coord-1',
    name: 'Ieva Petrauskaitė',
    email: 'atstovavimas@mif.vusa.lt',
    profile_photo_path: null,
    duty: 'Akademinio proceso koordinatorė',
    pronouns: { lt: 'ji/jos', en: 'she/her' },
    use_original_duty_name: false,
    institutions: ['MIF taryba', 'Informatikos SPK'],
  },
];

export const learningInstitutionContacts: LearningInstitutionContacts[] = [
  {
    id: 'inst-1',
    title: 'MIF taryba',
    contacts: [
      { name: 'Prof. dr. Vytautas Kazlauskas', role: 'Pirmininkas', email: 'pirmininkas@mif.vu.lt' },
      { name: 'Rūta Balčiūnaitė', role: 'Sekretorė', email: 'sekretore@mif.vu.lt' },
    ],
  },
];

export const wikiSummaries: Record<string, WikiPageSummary> = {
  'item-kvorumas': {
    id: 'item-kvorumas',
    kind: KnowledgeItemKind.Term,
    title: 'Kvorumas',
    abbreviation: '',
    summary: 'Kvorumas — mažiausias posėdyje dalyvaujančių narių skaičius, būtinas teisėtiems sprendimams priimti.',
    summaryHtml: '<strong>Kvorumas</strong> — mažiausias posėdyje dalyvaujančių narių skaičius, būtinas teisėtiems sprendimams priimti.',
    url: '/mano/knowledge/items/item-kvorumas',
    thumbnailUrl: null,
  },
  'item-spk': {
    id: 'item-spk',
    kind: KnowledgeItemKind.Term,
    title: 'Studijų programos komitetas',
    abbreviation: 'SPK',
    summary: 'Studijų programos komitetas (SPK) — fakulteto darinio kolegialus organas, prižiūrintis studijų programos kokybę.',
    summaryHtml: '<strong>Studijų programos komitetas</strong> (SPK) — fakulteto darinio kolegialus organas, prižiūrintis studijų programos kokybę.',
    url: '/mano/knowledge/items/item-spk',
    thumbnailUrl: null,
  },
  'item-darbotvarke': {
    id: 'item-darbotvarke',
    kind: KnowledgeItemKind.Term,
    title: 'Darbotvarkė',
    abbreviation: '',
    summary: 'Darbotvarkė — iš anksto patvirtintas posėdyje svarstomų klausimų sąrašas.',
    summaryHtml: '<strong>Darbotvarkė</strong> — iš anksto patvirtintas posėdyje svarstomų klausimų sąrašas.',
    url: '/mano/knowledge/items/item-darbotvarke',
    thumbnailUrl: null,
  },
  'item-reglamentas': {
    id: 'item-reglamentas',
    kind: KnowledgeItemKind.Material,
    title: 'SPK darbo reglamentas',
    abbreviation: '',
    summary: 'Pagrindinės taisyklės, kaip organizuojami SPK posėdžiai ir priimami nutarimai.',
    summaryHtml: 'Pagrindinės taisyklės, kaip organizuojami SPK posėdžiai ir priimami nutarimai.',
    url: '/mano/knowledge/items/item-reglamentas',
    thumbnailUrl: null,
  },
  'item-skaidres': {
    id: 'item-skaidres',
    kind: KnowledgeItemKind.Material,
    title: 'Pirmųjų mėnesių atstovo atmintinė',
    abbreviation: '',
    summary: 'Trumpa atmintinė, kaip pasiruošti pirmajam posėdžiui ir surinkti studentų nuomonę.',
    summaryHtml: 'Trumpa atmintinė, kaip pasiruošti pirmajam posėdžiui ir surinkti studentų nuomonę.',
    url: '/mano/knowledge/items/item-skaidres',
    thumbnailUrl: null,
  },
};

export const wikiIndex: WikiIndexEntry[] = [
  { ...wikiSummaries['item-darbotvarke']!, sectionId: 'section-governance', countsInProgress: true, updatedAt: at(-14) },
  { ...wikiSummaries['item-kvorumas']!, sectionId: 'section-governance', countsInProgress: true, updatedAt: at(-5) },
  { ...wikiSummaries['item-skaidres']!, sectionId: 'section-autumn', countsInProgress: false, updatedAt: at(-20) },
  { ...wikiSummaries['item-reglamentas']!, sectionId: 'section-studies', countsInProgress: true, updatedAt: at(-3) },
  { ...wikiSummaries['item-spk']!, sectionId: 'section-studies', countsInProgress: true, updatedAt: at(-1) },
];

export const primaryKnowledgeItem: KnowledgeItemData = {
  id: 'item-spk',
  kind: KnowledgeItemKind.Term,
  title: 'Studijų programos komitetas',
  abbreviation: 'SPK',
  summary: wikiSummaries['item-spk']!.summary,
  summaryHtml: wikiSummaries['item-spk']!.summaryHtml,
  description: '<p>Komitetas vertina dėstomų dalykų kokybę, studentų apklausų rezultatus ir siūlo programos atnaujinimus. Sprendimai priimami tik esant <a data-wiki-link="item-kvorumas" href="/mano/knowledge/items/item-kvorumas">kvorumui</a>.</p><p>Prieš posėdį atstovas susipažįsta su <a data-wiki-link="item-darbotvarke" href="/mano/knowledge/items/item-darbotvarke">darbotvarke</a> ir pasitaria su kurso studentais.</p>',
  audienceLabel: 'Studentų atstovai SPK',
  audienceNotes: [
    { label: 'VU SA MIF', description: 'MIF SPK posėdžiai įprastai vyksta kartą per semestrą; klausimus darbotvarkei pateik likus 5 darbo dienoms.' },
  ],
  importance: LearningImportance.Essential,
  section: { id: 'section-studies', title: 'Studijų procesas' },
  source: {
    type: 'document',
    url: '/mano/documents/41',
    documentId: 41,
    documentStatus: DocumentStatus.Published,
    title: 'VU studijų programų komitetų nuostatai',
    private: false,
    thumbnailUrl: null,
  },
  state: 'pending',
  autoCompleted: false,
  completedAt: null,
  skippable: false,
  insightsCount: 2,
  reviewedAt: dayAt(-12),
};

export const secondaryKnowledgeItem: KnowledgeItemData = {
  id: 'item-reglamentas',
  kind: KnowledgeItemKind.Material,
  title: 'SPK darbo reglamentas',
  abbreviation: '',
  summary: wikiSummaries['item-reglamentas']!.summary,
  summaryHtml: wikiSummaries['item-reglamentas']!.summaryHtml,
  description: '<p>Reglamente nustatyta posėdžių šaukimo tvarka, balsavimo taisyklės ir protokolavimo reikalavimai.</p>',
  audienceLabel: 'Studentų atstovai SPK',
  audienceNotes: [],
  importance: LearningImportance.Recommended,
  section: { id: 'section-studies', title: 'Studijų procesas' },
  source: {
    type: 'document',
    url: '/mano/knowledge/items/item-reglamentas/open',
    documentId: 42,
    documentStatus: DocumentStatus.Hidden,
    title: 'SPK darbo reglamentas (vidinis)',
    private: true,
    thumbnailUrl: null,
  },
  state: 'done',
  autoCompleted: false,
  completedAt: at(-6),
  skippable: true,
  insightsCount: 0,
  reviewedAt: dayAt(-30),
};

export const knowledgeOverview: LearningDocumentsData = {
  sections: wikiSections.slice(0, 2),
  items: [primaryKnowledgeItem, secondaryKnowledgeItem],
  selfLearned: [],
  stats: { pathDone: 1, pathTotal: 2, selfLearned: 0 },
};

export const knowledgeSubjects: WikiSubject[] = [
  { id: '3', type: 'institution_type', title: 'Studijų programos komitetas', url: '/mano/institutionTypes/3' },
  { id: '1', type: 'duty_type', title: 'Studentų atstovai', url: '/mano/dutyTypes/1' },
];

export const knowledgeMaterials: WikiMaterial[] = [
  {
    ...wikiSummaries['item-reglamentas']!,
    tenant: 'VU SA MIF',
    mine: true,
  },
  {
    ...wikiSummaries['item-skaidres']!,
    tenant: 'VU SA',
    mine: false,
  },
];

export const knowledgeSubjectOptions = {
  institutionTypes,
  dutyTypes,
  terms: [
    { id: 'item-darbotvarke', title: 'Darbotvarkė' },
    { id: 'item-kvorumas', title: 'Kvorumas' },
    { id: 'item-spk', title: 'Studijų programos komitetas' },
  ],
};

export const knowledgeLibraryItems = (editable = true): KnowledgeLibraryItem[] => [
  {
    id: 'item-spk',
    kind: KnowledgeItemKind.Term,
    title: 'Studijų programos komitetas',
    abbreviation: 'SPK',
    hasSource: true,
    linkBroken: false,
    audiences: [
      { id: 'aud-1', type: LearningAudienceType.InstitutionType, label: 'Studijų programos komitetas', importance: LearningImportance.Essential, stage: null },
    ],
    audienceTypes: [LearningAudienceType.InstitutionType],
    section: { id: 'section-studies', title: 'Studijų procesas' },
    order: 1,
    isActive: true,
    canUpdate: editable,
    flags: [],
  },
  {
    id: 'item-reglamentas',
    kind: KnowledgeItemKind.Material,
    title: 'SPK darbo reglamentas',
    abbreviation: '',
    hasSource: true,
    linkBroken: false,
    audiences: [
      { id: 'aud-2', type: LearningAudienceType.DutyType, label: 'Studentų atstovai', importance: LearningImportance.Recommended, stage: null },
    ],
    audienceTypes: [LearningAudienceType.DutyType],
    section: { id: 'section-studies', title: 'Studijų procesas' },
    order: 2,
    isActive: true,
    canUpdate: editable,
    flags: editable ? ['updated_document'] : [],
  },
  {
    id: 'item-skaidres',
    kind: KnowledgeItemKind.Material,
    title: 'Pirmųjų mėnesių atstovo atmintinė',
    abbreviation: '',
    hasSource: true,
    linkBroken: true,
    audiences: [
      { id: 'aud-3', type: LearningAudienceType.Everyone, label: 'Visi atstovai', importance: LearningImportance.Optional, stage: null },
    ],
    audienceTypes: [LearningAudienceType.Everyone],
    section: { id: 'section-autumn', title: 'Rudens atstovų mokymai' },
    order: 3,
    isActive: true,
    canUpdate: editable,
    flags: editable ? ['broken_link'] : [],
  },
  {
    id: 'item-juodrastis',
    kind: KnowledgeItemKind.Term,
    title: 'Akademinė etika',
    abbreviation: '',
    hasSource: false,
    linkBroken: false,
    audiences: [],
    audienceTypes: [],
    section: null,
    order: 4,
    isActive: false,
    canUpdate: editable,
    flags: [],
  },
];

export const learningSectionOptions: LearningSectionOption[] = [
  { id: 'section-governance', kind: KnowledgeSectionKind.Topic, title: text('Savivalda ir valdymas', 'Governance'), description: text('Kaip priimami sprendimai universitete.'), date: null, tenant_id: null, tenant: null, order: 0, itemsCount: 2, canUpdate: true, canDelete: true },
  { id: 'section-studies', kind: KnowledgeSectionKind.Topic, title: text('Studijų procesas', 'Studies'), description: text('Pagrindinės taisyklės apie studijas.'), date: null, tenant_id: null, tenant: null, order: 1, itemsCount: 2, canUpdate: true, canDelete: true },
  { id: 'section-autumn', kind: KnowledgeSectionKind.Collection, title: text('Rudens atstovų mokymai', 'Autumn training'), description: text('Skaidrės naujiems atstovams.'), date: dayAt(-45), tenant_id: null, tenant: null, order: 0, itemsCount: 1, canUpdate: true, canDelete: true },
];

export const learningSectionScopes = (editable = true): LearningSectionScopes => ({
  create: { canTargetEverywhere: editable, tenants: editable ? tenants : [] },
  update: { canTargetEverywhere: editable, tenants: editable ? tenants : [] },
});

export const primaryLearningStep: LearningStepData = {
  id: 'step-regulations',
  key: null,
  isSystem: false,
  kind: LearningStepKind.Action,
  audienceLabel: 'Studentų atstovai SPK',
  audienceNotes: [
    { label: 'VU SA MIF', description: 'MIF SPK posėdžių medžiaga talpinama fakulteto SharePoint aplanke.' },
  ],
  stage: LearningStage.FirstMonths,
  importance: LearningImportance.Essential,
  title: 'Susipažink su institucijos nuostatais ir ankstesniais protokolais',
  description: '<p>Peržiūrėk paskutinių dvejų metų posėdžių protokolus, kad žinotum, kokie klausimai jau buvo svarstyti. Atkreipk dėmesį į <a data-wiki-link="item-kvorumas" href="/mano/knowledge/items/item-kvorumas">kvorumo</a> reikalavimus ir balsavimo tvarką.</p>',
  actionUrl: 'https://www.vusa.lt/lt/dokumentai',
  actionLabel: 'Atidaryti dokumentus',
  state: 'pending',
  autoCompleted: false,
  automaticallyTracked: false,
  completedAt: null,
  skippable: false,
  reviewedAt: dayAt(-15),
};

export const coordinatorLearningStep: LearningStepData = {
  id: 'step-coordinator',
  key: 'meet_coordinator',
  isSystem: true,
  kind: LearningStepKind.Action,
  audienceLabel: 'Visi atstovai',
  audienceNotes: [],
  stage: LearningStage.BeforeStart,
  importance: LearningImportance.Essential,
  title: 'Susipažink su savo koordinatoriumi',
  description: '<p>Koordinatorius padeda pasiruošti posėdžiams, peržiūrėti darbotvarkę ir suformuluoti studentų poziciją.</p>',
  actionUrl: null,
  actionLabel: null,
  state: 'done',
  autoCompleted: false,
  automaticallyTracked: false,
  completedAt: at(-20),
  skippable: false,
  reviewedAt: dayAt(-30),
};

export const learningPathData: LearningPathData = {
  currentStage: LearningStage.FirstMonths,
  termStart: dayAt(-35),
  stages: [
    {
      stage: LearningStage.BeforeStart,
      steps: [coordinatorLearningStep],
    },
    {
      stage: LearningStage.FirstMonths,
      steps: [
        primaryLearningStep,
        {
          id: 'step-record-meeting',
          key: 'record_first_meeting',
          isSystem: true,
          kind: LearningStepKind.Action,
          audienceLabel: 'Studentų atstovai SPK',
          audienceNotes: [],
          stage: LearningStage.FirstMonths,
          importance: LearningImportance.Recommended,
          title: 'Užfiksuok pirmąjį posėdį Mano VU SA',
          description: '<p>Po posėdžio suvesk svarstytus klausimus ir studentų poziciją, kad istorija liktų kitiems atstovams.</p>',
          actionUrl: '/mano/meetings',
          actionLabel: 'Atidaryti posėdžius',
          state: 'pending',
          autoCompleted: false,
          automaticallyTracked: true,
          completedAt: null,
          skippable: true,
          reviewedAt: dayAt(-30),
        },
      ],
    },
    {
      stage: LearningStage.WholeTerm,
      steps: [
        {
          id: 'step-feedback',
          key: null,
          isSystem: false,
          kind: LearningStepKind.Action,
          audienceLabel: 'Studentų atstovai SPK',
          audienceNotes: [],
          stage: LearningStage.WholeTerm,
          importance: LearningImportance.Optional,
          title: 'Pasidalyk semestro įžvalgomis su kursu',
          description: '<p>Trumpai apibendrink svarbiausius priimtus sprendimus savo studijų programos studentams.</p>',
          actionUrl: null,
          actionLabel: null,
          state: 'skipped',
          autoCompleted: false,
          automaticallyTracked: false,
          completedAt: null,
          skippable: true,
          reviewedAt: dayAt(-10),
        },
      ],
    },
  ],
  meetingPrep: [
    {
      audience: { id: 'aud-spk', label: 'Studijų programos komitetas' },
      steps: [
        {
          id: 'prep-1',
          key: null,
          isSystem: false,
          kind: LearningStepKind.MeetingPrep,
          audienceLabel: 'Studijų programos komitetas',
          audienceNotes: [],
          stage: null,
          importance: LearningImportance.Essential,
          title: 'Peržiūrėk darbotvarkę prieš 3 dienas',
          description: '<p>Patikrink, ar visi klausimai turi pridėtus dokumentus, ir pasitark su koordinatoriumi dėl sudėtingesnių punktų.</p>',
          actionUrl: null,
          actionLabel: null,
          state: 'pending',
          autoCompleted: false,
          automaticallyTracked: false,
          completedAt: null,
          skippable: false,
          reviewedAt: dayAt(-20),
        },
        {
          id: 'prep-2',
          key: null,
          isSystem: false,
          kind: LearningStepKind.MeetingPrep,
          audienceLabel: 'Studijų programos komitetas',
          audienceNotes: [],
          stage: null,
          importance: LearningImportance.Recommended,
          title: 'Po posėdžio suvesk sprendimus',
          description: '<p>Įrašyk balsavimo rezultatus ir, jei reikia, pažymėk klausimus, kuriuos reikia perduoti tarybai.</p>',
          actionUrl: null,
          actionLabel: null,
          state: 'pending',
          autoCompleted: false,
          automaticallyTracked: false,
          completedAt: null,
          skippable: false,
          reviewedAt: dayAt(-20),
        },
      ],
    },
  ],
  knowledge: {
    essentialDone: 0,
    essentialTotal: 1,
    done: 1,
    total: 2,
    nextItem: primaryKnowledgeItem,
    priorityProgress: [
      { importance: LearningImportance.Essential, done: 0, total: 1 },
      { importance: LearningImportance.Recommended, done: 1, total: 1 },
      { importance: LearningImportance.Optional, done: 0, total: 0 },
    ],
  },
  totals: {
    essentialDone: 1,
    essentialTotal: 2,
    allDone: 2,
    allTotal: 4,
  },
};

export const emptyLearningPathData: LearningPathData = {
  currentStage: null,
  termStart: null,
  stages: [],
  meetingPrep: [],
  knowledge: {
    essentialDone: 0,
    essentialTotal: 0,
    done: 0,
    total: 0,
    nextItem: null,
    priorityProgress: [],
  },
  totals: {
    essentialDone: 0,
    essentialTotal: 0,
    allDone: 0,
    allTotal: 0,
  },
};
