import { computed, defineComponent, h, onBeforeUnmount, type Component } from 'vue';

import { CALENDAR_COLLECTION } from '@/Search/public/calendar';
import { DOCUMENT_COLLECTION } from '@/Search/public/documents';
import { INSTITUTION_COLLECTION } from '@/Search/public/institutions';
import { MEETING_COLLECTION } from '@/Search/public/meetings';
import { NEWS_COLLECTION } from '@/Search/public/news';
import { PAGE_COLLECTION } from '@/Search/public/pages';
import type { CuratorSection } from '@/Types/contacts';
import type { ImageData } from '@/Types/media';
import { todayIso } from '@/Utils/dateTime';

import type { ApiRoutes } from './emptyApi';
import { usePage } from './inertia.storybook';
import { publicSearchRoutes, type PublicCollection } from './publicSearch';
import { answerSearch, type SearchDocument, type SearchParams } from './searchAnswer';

const image = (number: 1 | 2 | 3 | 4 | 5): ImageData => {
  const url = `/images/placeholders/foto${number}.jpg`;
  return {
    id: null,
    url,
    thumb: url,
    srcset: null,
    width: null,
    height: null,
    focal_point: null,
    alt: null,
    author: null,
  };
};

const at = (hours: number): Date => new Date(Date.now() + hours * 3_600_000);
const seconds = (date: Date): number => Math.floor(date.getTime() / 1000);
const vilniusClock = new Intl.DateTimeFormat('sv-SE', {
  timeZone: 'Europe/Vilnius',
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  hour: '2-digit',
  minute: '2-digit',
  hourCycle: 'h23',
});
const plain = (html: string): string => html.replace(/<[^>]*>/g, ' ').trim();

const central = {
  id: 1,
  alias: 'vusa',
  shortname: 'VU SA',
  fullname: 'VU Studentų atstovybė',
  type: 'pagrindinis',
};
const unit = {
  id: 3,
  alias: 'mif',
  shortname: 'VU SA MIF',
  fullname: 'VU SA Matematikos ir informatikos fakultete',
  type: 'padalinys',
};

const publishedAt = '2025-02-11T09:00:00Z';
const newsPhoto = image(1);
export const articleTranslationUrl = '/en/news/open-study-workshops';
const articleUrl = '/lt/naujiena/atviros-studiju-dirbtuves';

export const article = {
  id: 21,
  title: 'Studijų dirbtuvėse studentai pasiūlė tris pokyčius',
  short:
    'Dirbtuvėse studentai pasiūlė anksčiau skelbti atsiskaitymų datas ir aiškiau aprašyti vertinimą.',
  lang: 'lt',
  other_lang_id: 22,
  permalink: 'atviros-studiju-dirbtuves',
  publish_time: publishedAt,
  content: {
    id: 21,
    parts: [
      {
        id: 211,
        type: 'tiptap',
        order: 0,
        options: null,
        json_content: {
          type: 'doc',
          content: [
            {
              type: 'paragraph',
              content: [
                {
                  type: 'text',
                  text: 'Per atviras dirbtuves studentai aptarė, kaip lengviau planuoti semestrą. Dalyviai pasiūlė vienoje vietoje skelbti atsiskaitymų datas, prie užduočių pridėti vertinimo pavyzdžių ir skirti savaitę grįžtamajam ryšiui.',
                },
              ],
            },
            {
              type: 'heading',
              attrs: { level: 2 },
              content: [{ type: 'text', text: 'Kaip gali prisidėti' }],
            },
            {
              type: 'paragraph',
              content: [
                {
                  type: 'text',
                  text: 'Jei tavo kurse keli atsiskaitymai suplanuoti tą pačią savaitę, parašyk studentų atstovams. Įvardyk dalykus ir datas, kad atstovai galėtų pasiūlyti konkretų tvarkaraščio pakeitimą.',
                },
              ],
            },
          ],
        },
      },
    ],
  },
  important: 0,
  main_points: null,
  read_more: null,
  show_breadcrumbs: true,
  highlights: ['Atsiskaitymų datos būtų skelbiamos vienoje vietoje.'],
  image_author: null,
  tags: [{ id: 4, name: 'Studijos', alias: 'studijos' }],
  reading_time: 2,
  image: newsPhoto.url,
  image_media: newsPhoto,
  tenant: central.shortname,
};

export const sparseArticle = {
  ...article,
  id: 23,
  title: 'Keičiasi konsultacijų laikas',
  short: 'Ketvirtadienį užsuk į konsultaciją nuo 15 valandos.',
  permalink: 'keiciasi-konsultaciju-laikas',
  other_lang_id: null,
  content: {
    id: 23,
    parts: [
      {
        id: 231,
        type: 'tiptap',
        order: 0,
        options: null,
        json_content: {
          type: 'doc',
          content: [
            {
              type: 'paragraph',
              content: [
                {
                  type: 'text',
                  text: 'Šią savaitę dėl studijų klausimų gali užsukti į biurą ketvirtadienį nuo 15 iki 17 valandos.',
                },
              ],
            },
          ],
        },
      },
    ],
  },
  highlights: [],
  tags: [],
  reading_time: 1,
  image: null,
  image_media: null,
};

export const relatedArticles = [
  {
    id: 24,
    title: 'Kaip pasiruošti pokalbiui su studentų atstovu',
    short: 'Prieš pokalbį užsirašyk, ką norėtum pakeisti savo studijų programoje.',
    lang: 'lt',
    image: image(2).url,
    image_media: image(2),
    permalink: 'pokalbis-su-atstovu',
    publish_time: '2025-02-04T09:00:00Z',
    url: '/lt/naujiena/pokalbis-su-atstovu',
  },
];

const workshop = { id: 1, name: 'Dirbtuvės' };
const discussion = { id: 2, name: 'Diskusija' };
const sitting = { id: 3, name: 'Posėdis' };

function event(
  id: number,
  title: string,
  start: number,
  end: number,
  options: {
    description: string;
    type: typeof workshop;
    photo?: ImageData;
    gallery?: ImageData[];
    heroStyle?: 'card' | 'split' | 'minimal';
    facebookUrl?: string;
    remote?: boolean;
    allDay?: boolean;
    callToAction?: string;
    meetingId?: string;
  },
) {
  const startsAt = at(start);
  const endsAt = at(end);
  const tenant = options.type === discussion ? unit : central;
  const permalink = `renginys-${id}`;
  const ctoUrl = options.callToAction ?? null;
  const location = options.remote ? null : 'Studentų erdvė, 204 auditorija';
  const picture = options.photo ?? null;
  const gallery = options.gallery ?? [];
  const publicUrl = `/lt/kalendorius/${todayIso(startsAt).slice(0, 4)}/${permalink}`;
  const record = {
    id,
    title,
    permalink,
    description: options.description,
    date: vilniusClock.format(startsAt),
    end_date: vilniusClock.format(endsAt),
    tenant_id: tenant.id,
    tenant,
    event_type_id: options.type.id,
    event_type: options.type,
    is_draft: false,
    is_international: false,
    is_all_day: options.allDay ?? false,
    is_remote: options.remote ?? false,
    location,
    organizer: null,
    cto_url: ctoUrl,
    facebook_url: options.facebookUrl ?? null,
    hero_style: options.heroStyle ?? 'card',
    meeting_id: options.meetingId ?? null,
    main_image_url: picture?.url ?? null,
    main_image_media: picture,
    main_image_focal_point: picture?.focal_point ?? null,
    images: gallery,
  };

  return {
    record,
    row: { ...record, googleLink: '/lt/kalendorius', public_url: publicUrl },
    search: {
      id: String(id),
      title,
      title_lt: title,
      title_en: null,
      description: plain(options.description),
      date: seconds(startsAt),
      end_date: seconds(endsAt),
      ends_at: seconds(endsAt),
      year: Number(todayIso(startsAt).slice(0, 4)),
      lang: 'lt',
      tenant_id: tenant.id,
      tenant_ids: [tenant.id],
      tenant_name: tenant.fullname,
      tenant_shortname: tenant.shortname,
      event_type_id: options.type.id,
      event_type_name: options.type.name,
      tag_names: [],
      location,
      is_all_day: record.is_all_day,
      is_remote: record.is_remote,
      is_international: false,
      main_image_url: record.main_image_url,
      main_image_display_url: record.main_image_url,
      facebook_url: record.facebook_url,
      cto_url: ctoUrl,
      public_url: publicUrl,
      created_at: seconds(new Date(publishedAt)),
    },
  };
}

export const calendarEvents = {
  upcoming: event(41, 'Studijų planavimo dirbtuvės', 48, 50, {
    type: workshop,
    photo: image(2),
    callToAction: '/lt/registracija/studiju-dirbtuves',
    description:
      '<p>Atsinešk savo semestro tvarkaraštį. Kartu susidėliosi atsiskaitymus ir rasi laiko pasiruošti.</p>',
  }),
  live: event(42, 'Atvira diskusija apie studijų krūvį', -1, 2, {
    type: discussion,
    photo: image(3),
    remote: true,
    callToAction: '/lt/renginiai/diskusija/prisijungti',
    description:
      '<p>Prisijunk ir papasakok, kuriomis semestro savaitėmis tavo kursui susikaupia daugiausia darbų.</p>',
  }),
  past: event(43, 'Studijų erdvių aptarimas', -168, -166, {
    type: discussion,
    photo: image(4),
    description: '<p>Aptarėme, kur fakultete galėtų atsirasti daugiau vietų grupiniam darbui.</p>',
  }),
  multiDay: event(44, 'Studijų pradžios savaitgalis', 120, 168, {
    type: workshop,
    photo: image(5),
    gallery: [image(1), image(2)],
    heroStyle: 'split',
    facebookUrl: 'https://www.facebook.com/events/440044',
    allDay: true,
    description:
      '<p>Per tris dienas susipažinsi su studijų draugais ir išbandysi darbą komandose.</p>',
  }),
  allDayToday: event(47, 'Studentų savanorystės diena', -3, -2, {
    type: workshop,
    photo: image(1),
    allDay: true,
    callToAction: '/lt/registracija/savanorystes-diena',
    description:
      '<p>Prisijunk bet kuriuo dienos metu ir išbandyk skirtingas savanorystės veiklas.</p>',
  }),
  noImage: event(45, 'Konsultacija dėl pasirenkamųjų dalykų', 96, 97, {
    type: discussion,
    heroStyle: 'minimal',
    description:
      '<p>Ateik su savo klausimais apie pasirenkamuosius dalykus ir individualų studijų planą.</p>',
  }),
  meetingLinked: event(46, 'Studijų kokybės tarybos posėdis', -72, -70, {
    type: sitting,
    meetingId: 'studiju-tarybos-posedis',
    description: '<p>Taryba svarstė, kaip paskirstyti atsiskaitymus ir kada skelbti jų datas.</p>',
  }),
};

export const calendarTypes = [workshop, discussion, sitting].map((type) => ({
  ...type,
  value: type.name,
}));
export const directoryTenants = [central, unit].map(({ id, shortname }) => ({ id, shortname }));

export const pkpType = {
  id: 6,
  slug: 'pkp',
  title: 'Programos, klubai, projektai',
  description: null,
};
export const unitType = {
  id: 1,
  slug: 'padaliniai',
  title: 'Padaliniai',
  description: '<p>Rask savo fakulteto atstovybę ir sužinok, kam parašyti dėl studijų.</p>',
};
export const repRoot = {
  id: 2,
  slug: 'studentu-atstovas',
  title: 'Studentų atstovai',
  description: null,
};
const committeeType = {
  id: 3,
  slug: 'studiju-programu-komitetai',
  title: 'Studijų programų komitetai',
  description: null,
};
const councilType = { id: 4, slug: 'tarybos', title: 'Tarybos', description: null };

export const institutionTypeTree = [
  {
    slug: unitType.slug,
    title: unitType.title,
    parent_slug: null,
    governance_scope: 'vusa' as const,
  },
  { slug: repRoot.slug, title: repRoot.title, parent_slug: null, governance_scope: 'vu' as const },
  {
    slug: committeeType.slug,
    title: committeeType.title,
    parent_slug: repRoot.slug,
    governance_scope: 'vu' as const,
  },
  {
    slug: councilType.slug,
    title: councilType.title,
    parent_slug: repRoot.slug,
    governance_scope: 'vu' as const,
  },
];

const officePhoto = image(3);
export const directoryTabs = [
  { key: 'all', label: 'Visi kontaktai', href: '/lt/kontaktai' },
  { key: unitType.slug, label: unitType.title, href: '/lt/kontaktai/kategorija/padaliniai' },
  { key: 'student-representatives', label: repRoot.title, href: '/lt/kontaktai/studentu-atstovai' },
  { key: 'pkp', label: 'Programos, klubai, projektai', href: '/lt/kontaktai/kategorija/pkp' },
  {
    key: 'vu-sa-dariniai',
    label: 'VU SA dariniai',
    href: '/lt/kontaktai/kategorija/vu-sa-dariniai',
  },
];

export const unitOffice = {
  id: 'mif-biuras',
  alias: 'mif',
  name: 'VU SA Matematikos ir informatikos fakultete',
  description:
    '<p>Į biurą gali kreiptis dėl studijų tvarkos, stipendijų ir studentų atstovavimo.</p>',
  tenant_id: unit.id,
  tenant: unit,
  types: [unitType],
  is_active: 1,
  image_url: officePhoto.url,
  image_media: officePhoto,
  logo_url: null,
  email: 'mif.biuras@example.test',
  phone: null,
  address: 'Studentų erdvė, 204 kabinetas',
  working_hours: 'Pirmadieniais ir ketvirtadieniais 14–17 val.',
  website: null,
  facebook_url: null,
  instagram_url: null,
};

const secondUnit = {
  id: 4,
  alias: 'chgf',
  shortname: 'VU SA CHGF',
  fullname: 'VU SA Chemijos ir geomokslų fakultete',
  type: 'padalinys',
};
export const categoryInstitutions = [
  { ...unitOffice, description: '' },
  {
    ...unitOffice,
    id: 'chgf-biuras',
    alias: secondUnit.alias,
    name: secondUnit.fullname,
    description: '',
    tenant_id: secondUnit.id,
    tenant: secondUnit,
    image_url: null,
    image_media: null,
    email: 'chgf.biuras@example.test',
    address: null,
    working_hours: null,
  },
];

/** Programmes, clubs and projects: a photo, a logo or neither, with and without a description. */
const pkpInstitution = (id: string, name: string, extra: Record<string, unknown> = {}) => ({
  ...unitOffice,
  id,
  alias: id,
  name,
  description: null as string | null,
  tenant: { id: 40, alias: id, shortname: name, type: 'pkp' },
  image_url: null as string | null,
  image_media: null as typeof unitOffice.image_media | null,
  logo_url: null as string | null,
  email: `${id}@example.test`,
  ...extra,
});
export const pkpInstitutions = [
  pkpInstitution('energetikos-klubas', 'Energetikos klubas', {
    image_url: unitOffice.image_url,
    image_media: unitOffice.image_media,
    description:
      '<p>Klubas vienija studentus, kuriems rūpi atsinaujinanti energetika: rengia diskusijas, išvykas ir kūrybines dirbtuves.</p>',
  }),
  pkpInstitution('debatu-klubas', 'Debatų klubas', {
    logo_url: '/images/placeholders/foto2.jpg',
    description: '<p>Mokomės argumentuoti ir išklausyti.</p>',
  }),
  pkpInstitution('mentorystes-programa', 'Mentorystės programa pirmakursiams ir mainų studentams'),
];

const portrait = image(4);
const programme = { id: 'duomenu-analitika', name: 'Duomenų analitika', degree: 'BA' };
const duty = {
  id: 'studiju-kuratore',
  name: 'Studijų kuratorė',
  description: null,
  email: 'kuravimas@example.test',
  languages: ['lt', 'en'],
  contact_tenant: null,
  pivot: {
    use_original_duty_name: true,
    additional_email: null,
    additional_photo: null,
    photo_media: null,
    additional_photo_focal_point: null,
    description: null,
    study_programs: [programme],
    study_degrees: [],
    study_program_note: null,
  },
};

export const contact = {
  id: 'nora-melyne',
  name: 'Nora Mėlynė',
  email: 'nora.melyne@example.test',
  phone: null,
  facebook_url: null,
  profile_photo_path: portrait.url,
  profile_photo_media: portrait,
  profile_photo_focal_point: null,
  pronouns: 'ji',
  duty_pronouns: { lt: 'ji', en: 'she' },
  show_pronouns: true,
  duties: [
    duty,
    {
      ...duty,
      id: 'pirmakursiu-kuratore',
      name: 'Pirmakursių kuratorė',
      email: 'pirmakursiai@example.test',
      languages: ['lt'],
      pivot: { ...duty.pivot, study_programs: [] },
    },
  ],
};

const secondContact = {
  ...contact,
  id: 'matas-silinis',
  name: 'Matas Šilinis',
  email: 'matas.silinis@example.test',
  profile_photo_path: null,
  profile_photo_media: null,
  pronouns: 'jis',
  duty_pronouns: { lt: 'jis', en: 'he' },
  show_pronouns: false,
  duties: [{ ...duty, name: 'Studijų kuratorius', email: null, languages: ['lt'] }],
};

const thirdContact = {
  ...secondContact,
  id: 'ula-zaliene',
  name: 'Ula Žalienė',
  email: 'ula.zaliene@example.test',
  pronouns: 'ji',
  duty_pronouns: { lt: 'ji', en: 'she' },
  duties: [
    { ...duty, name: 'VU SR MIF Mentor', name_locale: 'en', email: null, languages: ['en'] },
  ],
};

export const curatorContacts = [contact, secondContact, thirdContact];
export const curatorLeads = [
  {
    ...contact,
    id: 'jore-gintare',
    name: 'Jorė Gintarė',
    email: 'jore.gintare@example.test',
    duties: [
      {
        ...duty,
        id: 'integracijos-koordinatore',
        name: 'Integracijos proceso koordinatorė',
        email: 'integracija@example.test',
        languages: null,
        pivot: { ...duty.pivot, study_programs: [] },
      },
    ],
  },
];
export const curatorSections: CuratorSection[] = [
  {
    key: `program:${programme.id}`,
    kind: 'program',
    name: programme.name,
    degree: programme.degree,
    people: [
      { contact_id: contact.id, languages: ['lt', 'en'] },
      { contact_id: secondContact.id, languages: ['lt'] },
      { contact_id: thirdContact.id, languages: ['en'] },
    ],
  },
];

export const dutyTypeTabs = [
  { label: 'Visi', slug: 'all', href: '/lt/kontaktai/mif' },
  { label: 'Kuratoriai', slug: 'kuratoriai', href: '/lt/kontaktai/kuratoriai' },
  { label: 'Valdyba', slug: 'valdyba', href: '/lt/kontaktai/valdyba' },
];

const representatives = [
  {
    id: contact.id,
    name: contact.name,
    email: contact.email,
    photo: portrait.url,
    focal_point: null,
  },
  {
    id: secondContact.id,
    name: secondContact.name,
    email: secondContact.email,
    photo: null,
    focal_point: null,
  },
  {
    id: 'ieva-rasote',
    name: 'Ieva Rasotė',
    email: 'ieva.rasote@example.test',
    photo: null,
    focal_point: null,
  },
  {
    id: 'tadas-samanis',
    name: 'Tadas Samanis',
    email: 'tadas.samanis@example.test',
    photo: null,
    focal_point: null,
  },
];

export const repInstitution = {
  id: 'duomenu-analitikos-komitetas',
  alias: 'duomenu-analitikos-komitetas',
  name: 'Duomenų analitikos ir skaitmeninių metodų studijų programų komitetas',
  description:
    '<p>Komitetui gali pasiūlyti pakeitimų dėl studijų dalykų turinio, tvarkaraščio ir atsiskaitymų.</p>',
  governance_scope: 'vu' as const,
  tenant_id: unit.id,
  tenant: { id: unit.id, alias: unit.alias, shortname: unit.shortname, type: unit.type },
  is_active: 1,
  image_url: null,
  image_media: null,
  logo_url: null,
  email: null,
  phone: null,
  website: null,
  facebook_url: null,
  instagram_url: null,
  address: null,
  representatives,
};

const council = {
  ...repInstitution,
  id: 'studiju-kokybes-taryba',
  alias: 'studiju-kokybes-taryba',
  name: 'Studijų kokybės taryba',
  tenant: {
    id: central.id,
    alias: central.alias,
    shortname: central.shortname,
    type: central.type,
  },
  tenant_id: central.id,
  representatives: representatives.slice(1, 3),
};

const unitRepresentativeTypes = [
  {
    ...committeeType,
    institutions: [
      repInstitution,
      {
        ...repInstitution,
        id: 'taikomosios-matematikos-komitetas',
        alias: 'taikomosios-matematikos-komitetas',
        name: 'Taikomosios matematikos studijų programos komitetas',
        representatives: [],
      },
    ],
  },
  {
    ...councilType,
    institutions: [
      {
        ...council,
        id: 'mif-studiju-taryba',
        alias: 'mif-studiju-taryba',
        name: 'Fakulteto studijų taryba',
        tenant: repInstitution.tenant,
        tenant_id: unit.id,
        representatives: representatives.slice(2),
      },
    ],
  },
];

export const representativeTypes = unitRepresentativeTypes;

const manyPeople = [
  ...representatives,
  ...['Austėja Žvirblienė-Paulauskaitė', 'Jokūbas Rudys', 'Miglė Vasarė', 'Dominykas Ąžuolas'].map(
    (name, index) => ({
      id: `atstovas-${index}`,
      name,
      email: `atstovas.${index}@example.test`,
      photo: index === 1 ? image(5).url : null,
      focal_point: null,
    }),
  ),
];

const body = (
  id: string,
  name: string,
  people: typeof representatives,
  tenant = repInstitution.tenant,
) => ({
  ...repInstitution,
  id,
  alias: id,
  name,
  tenant,
  representatives: people,
});
const otherTenant = {
  id: secondUnit.id,
  alias: secondUnit.alias,
  shortname: secondUnit.shortname,
  type: secondUnit.type,
};

/** The shapes real bodies come in: nobody, one, three or eight people, with and without photos, short and long names. */
export const repInstitutionVariants = [
  body('senatas', 'Senatas', manyPeople, council.tenant),
  body('matematika', 'Matematikos studijų programos komitetas', representatives.slice(1, 2)),
  body(
    'geologija',
    'Geologijos ir hidrogeologijos ir inžinerinės geologijos bakalauro ir magistrantūros studijų programų komitetas',
    representatives.slice(0, 1),
    otherTenant,
  ),
  body('stipendijos', 'Stipendijų skyrimo komisija', [], otherTenant),
  body('taryba', 'Fakulteto taryba', representatives.slice(0, 3)),
  body('dekanatas', 'Dekanatas', representatives.slice(2, 3)),
];

/** Every unit at once: one type with far more bodies than fit, a small one, and a few single bodies. */
export const allRepresentativeTypes = [
  {
    ...committeeType,
    institutions: Array.from({ length: 187 }, (_, index) => {
      const variant = repInstitutionVariants[1 + (index % 5)]!;
      return {
        ...variant,
        id: `${variant.id}-${index}`,
        name: index < 5 ? variant.name : `${variant.name} (${index + 1})`,
      };
    }),
  },
  { ...councilType, institutions: [council, ...unitRepresentativeTypes[1]!.institutions] },
  {
    id: 5,
    slug: 'dekanatai',
    title: 'Dekanatai',
    description: null,
    institutions: [repInstitutionVariants[5]!],
  },
];

export const longInstitutionDescription = [
  'Atstovybėje gali pasitarti dėl studijų tvarkos, stipendijų ir individualaus studijų plano. Jei nežinai, nuo ko pradėti, trumpai papasakok, kas nutiko, ir nurodyk savo studijų programą.',
  'Jei tavo grupei kyla bendra problema, pavyzdžiui, keli atsiskaitymai sutampa, surink grupės pastabas. Atstovai padės išskirti, ką galima pakeisti iš karto ir ką reikės aptarti su studijų programos komitetu.',
  'Pirmą semestrą į biurą gali užsukti ir dėl kasdienių klausimų. Kuratoriai padės rasti studijų informaciją, pasiruošti pokalbiui su dėstytoju arba susisiekti su tavo programos atstovu.',
  'Jei negali ateiti darbo valandomis, parašyk el. paštu ir pasiūlyk kelis tau tinkamus laikus. Susitarsime dėl trumpo pokalbio nuotoliu arba fakultete.',
]
  .map((paragraph) => `<p>${paragraph}</p>`)
  .join('');

const mainVote = {
  id: 'datos-balsavimas',
  title: null,
  is_main: true,
  is_consensus: false,
  student_vote: 'positive',
  decision: 'positive',
  student_benefit: 'positive',
  order: 0,
};
const secondVote = {
  ...mainVote,
  id: 'termino-balsavimas',
  student_vote: 'positive',
  decision: 'negative',
  student_benefit: 'negative',
};

const pastEvent = calendarEvents.meetingLinked.record;
const meetingId = 'studiju-tarybos-posedis';
export const meeting = {
  id: meetingId,
  title: 'Studijų kokybės tarybos posėdis',
  description: 'Taryba aptarė atsiskaitymų datas ir grįžtamąjį ryšį apie studijų dalykus.',
  type: 'in-person',
  start_time: at(-72).toISOString(),
  end_time: at(-70).toISOString(),
  requires_student_perspective: true,
  agenda_items: [
    {
      id: 'datos',
      meeting_id: meetingId,
      order: 1,
      title: 'Atsiskaitymų datų skelbimas',
      type: 'voting',
      description: 'Siūloma datas skelbti pirmąją semestro savaitę.',
      student_position: 'Studentų atstovai pasiūlymui pritarė.',
      brought_by_students: true,
      start_time: null,
      end_time: null,
      main_vote: mainVote,
      votes: [mainVote],
      is_private: false,
    },
    {
      id: 'terminas',
      meeting_id: meetingId,
      order: 2,
      title: 'Terminas pastaboms apie dalykus',
      type: 'voting',
      description: 'Siūlyta skirti papildomą savaitę pastaboms pateikti.',
      student_position: 'Studentų atstovai prašė ilgesnio termino.',
      brought_by_students: true,
      start_time: null,
      end_time: null,
      main_vote: secondVote,
      votes: [secondVote],
      is_private: false,
    },
    {
      id: 'erdves',
      meeting_id: meetingId,
      order: 3,
      title: 'Grupinio darbo erdvių apžvalga',
      type: 'informational',
      description: 'Pristatytos trys grupėms pritaikytos auditorijos.',
      student_position: null,
      brought_by_students: false,
      start_time: null,
      end_time: null,
      main_vote: null,
      votes: [],
      is_private: false,
    },
    {
      id: 'uzdaras-klausimas',
      order: 4,
      title: 'Neviešas klausimas',
      is_private: true,
      is_redacted: true,
    },
  ],
};

export const meetingInstitution = { id: council.id, name: council.name };
export const previousMeeting = {
  id: 'ankstesnis-posedis',
  start_time: at(-24 * 42).toISOString(),
  type: 'remote',
};
export const nextMeeting = {
  id: 'kitas-posedis',
  start_time: at(24 * 28).toISOString(),
  type: 'in-person',
};
export const meetingRepresentatives = representatives
  .slice(0, 2)
  .map((person) => ({ id: person.id, name: person.name, profile_photo_path: person.photo }));

const meetingDay = todayIso(new Date(meeting.start_time));
const documentId = 61;
export const meetingDocuments = [
  {
    id: documentId,
    title: 'Nutarimas dėl atsiskaitymų datų',
    content_type: 'Nutarimas',
    document_date: meetingDay,
    anonymous_url: '/lt/dokumentai/nutarimas-del-datu',
    language: 'Lietuvių',
    language_code: 'lt',
  },
  {
    id: 62,
    title: 'Studijų kokybės tarybos posėdžio protokolas',
    content_type: 'Protokolas',
    document_date: meetingDay,
    anonymous_url: '/lt/dokumentai/tarybos-protokolas',
    language: 'Lietuvių',
    language_code: 'lt',
  },
];

export const calendarMeeting = {
  id: meeting.id,
  start_time: meeting.start_time,
  agenda_items: meeting.agenda_items,
  requires_student_perspective: true,
  documents: meetingDocuments,
  institution: { ...meetingInstitution, alias: council.alias },
  is_publicly_visible: true,
};

const calendarYear = todayIso().split('-').map(Number);
const academicStart = calendarYear[0]! - (calendarYear[1]! < 9 ? 1 : 0);
const academicYear = (year: number) => `${year}-${year + 1}`;
const meetingRow = (
  id: string,
  startTime: string,
  row: Partial<{
    type: 'in-person' | 'remote' | 'email';
    questions: number;
    agreed: number;
    decided: number;
  }> = {},
) => ({
  id,
  start_time: startTime,
  type: 'in-person' as const,
  questions: 4,
  agreed: 0,
  decided: 0,
  ...row,
});

const currentRow = meetingRow(
  meetingId,
  meetingDay >= `${academicStart}-09-01`
    ? meeting.start_time
    : `${academicStart}-09-01T00:00:00+03:00`,
  { agreed: 1, decided: 2 },
);

/** Every wording a meeting row can have. */
export const meetingYears = [
  { year: academicYear(academicStart), meetings: [currentRow] },
  {
    year: academicYear(academicStart - 1),
    meetings: [
      meetingRow('visi-pritarta', `${academicStart}-05-20T14:00:00+03:00`, {
        questions: 6,
        agreed: 3,
        decided: 3,
      }),
      meetingRow('el-pastu', `${academicStart}-03-03T00:00:00+02:00`, {
        type: 'email',
        questions: 1,
        agreed: 0,
        decided: 1,
      }),
      meetingRow('be-sprendimu', `${academicStart - 1}-12-09T10:00:00+02:00`, { questions: 2 }),
      meetingRow('be-darbotvarkes', `${academicStart - 1}-11-12T14:00:00+02:00`, { questions: 0 }),
    ],
  },
];

/** As long as the longest list on the site: 51 meetings over five years. */
export const manyMeetingYears = Array.from({ length: 5 }, (_, year) => {
  const start = academicStart - year - 1;

  return {
    year: academicYear(start),
    meetings: Array.from({ length: year === 0 ? 11 : 10 }, (_, index) => {
      const month = 8 - index;

      return meetingRow(
        `posedis-${start}-${index}`,
        `${month > 0 ? start + 1 : start}-${String(month > 0 ? month : month + 12).padStart(2, '0')}-14T14:00:00+02:00`,
        { questions: 2 + (index % 5), agreed: index % 3, decided: index % 4 === 0 ? 0 : 2 },
      );
    }),
  };
});

const calendarSearch = Object.values(calendarEvents).map(({ search }) => search);

const institutionSearch = [
  unitOffice,
  { ...repInstitution, types: [committeeType] },
  { ...council, types: [councilType] },
  categoryInstitutions[1]!,
].map((institution) => {
  const people = 'representatives' in institution ? (institution.representatives ?? []) : [];
  const contacts = people.map((person) => ({
    id: person.id,
    name: person.name,
    duty_id: 'studentu-atstovas',
    duty_name: 'Studentų atstovas',
    email: person.email,
    profile_photo_path: person.photo,
    profile_photo_focal_point: person.focal_point,
    additional_photo: null,
    additional_photo_focal_point: null,
  }));
  const activeDutyCount = new Set(contacts.map((contact) => contact.duty_id)).size;
  return {
    id: institution.id,
    title: institution.name,
    name_lt: institution.name,
    name_en: null,
    alias: institution.alias,
    short_name_lt: null,
    short_name_en: null,
    email: institution.email,
    phone: institution.phone,
    website: institution.website,
    address_lt: institution.address,
    address_en: null,
    description_lt: plain(institution.description) || null,
    description_en: null,
    image_url: institution.image_url,
    image_display_url: institution.image_media?.url ?? null,
    image_srcset: institution.image_media?.srcset ?? null,
    image_width: institution.image_media?.width ?? null,
    image_height: institution.image_media?.height ?? null,
    image_focal_point: institution.image_media?.focal_point ?? null,
    logo_url: institution.logo_url,
    has_logo: Boolean(institution.logo_url),
    facebook_url: institution.facebook_url,
    instagram_url: institution.instagram_url,
    tenant_id: institution.tenant.id,
    tenant_shortname: institution.tenant.shortname,
    tenant_alias: institution.tenant.alias,
    tenant_type: institution.tenant.type,
    type_ids: institution.types.map((type) => type.id),
    type_slugs: institution.types.map((type) => type.slug),
    type_titles_lt: institution.types.map((type) => type.title),
    type_titles_en: [],
    is_student_representation: 'representatives' in institution,
    current_user_names: people.map((person) => person.name),
    contacts,
    has_contacts: activeDutyCount > 0,
    duties_count: activeDutyCount,
    display_priority: 0,
    created_at: seconds(new Date(publishedAt)),
    updated_at: seconds(new Date(publishedAt)),
  };
});

const meetingSearch = [
  {
    id: meeting.id,
    title: meeting.title,
    description: meeting.description,
    start_time: seconds(new Date(meeting.start_time)),
    start_time_formatted: vilniusClock.format(new Date(meeting.start_time)),
    year: Number(meetingDay.slice(0, 4)),
    month: Number(meetingDay.slice(5, 7)),
    institution_id: council.id,
    institution_name_lt: council.name,
    institution_name_en: null,
    tenant_shortname: central.shortname,
    institution_type_id: councilType.id,
    institution_type_title: councilType.title,
    agenda_items_count: meeting.agenda_items.length,
    votes_count: 2,
    vote_alignment_status: 'mixed',
    vote_matches: 1,
    vote_mismatches: 1,
    incomplete_vote_data: 0,
    outcome_mixed: 0,
    outcome_neutral: 0,
    is_recent: true,
    created_at: seconds(new Date(meeting.start_time)),
  },
];

export const documentTypes = ['Nutarimas', 'Protokolas', 'Aprašas'];
const documentRows = [
  ...meetingDocuments,
  {
    id: 63,
    title: 'Individualaus studijų plano aprašas',
    content_type: 'Aprašas',
    document_date: '2025-01-15',
    anonymous_url: '/lt/dokumentai/individualaus-studiju-plano-aprasas',
    language: 'Lietuvių',
    language_code: 'lt',
  },
  {
    id: 64,
    title: 'Ankstesnis konsultacijų tvarkos aprašas',
    content_type: 'Aprašas',
    document_date: '2024-01-15',
    anonymous_url: '/lt/dokumentai/ankstesnis-konsultaciju-tvarkos-aprasas',
    language: 'Lietuvių',
    language_code: 'lt',
  },
  ...[
    [
      'VU SA Parlamento 2025 m. lapkričio 12 d. posėdžio protokolas Nr. 7',
      'Protokolas',
      '2025-11-12',
    ],
    [
      'Dėl Vilniaus universiteto Studentų atstovybės padalinių finansavimo tvarkos aprašo patvirtinimo ir ankstesnių sprendimų pripažinimo netekusiais galios',
      'Nutarimas',
      '2025-10-08',
    ],
    ['Studentų socialinių reikalų tvarkos aprašas', 'Aprašas', '2025-09-30'],
    ['Bibliotekos tarybos posėdžio protokolas', 'Protokolas', '2025-09-17'],
    ['Dėl rinkimų komisijos sudėties', 'Nutarimas', '2025-06-04'],
    ['Report on student representation 2024–2025', 'Aprašas', '2025-05-28', 'Anglų'],
    ['Kuratorių programos aprašas', 'Aprašas', '2025-05-14'],
    ['Dėl atstovų delegavimo į studijų programų komitetus', 'Nutarimas', '2025-04-23'],
    [
      'VU SA Parlamento 2025 m. balandžio 2 d. posėdžio protokolas Nr. 3',
      'Protokolas',
      '2025-04-02',
    ],
    ['Renginių organizavimo tvarkos aprašas', 'Aprašas', '2025-03-19'],
    ['Dėl metinio biudžeto', 'Nutarimas', '2025-02-26'],
  ].map(([title, type, date, language = 'Lietuvių'], index) => ({
    id: 70 + index,
    title: title!,
    content_type: type!,
    document_date: date!,
    anonymous_url: `/lt/dokumentai/${70 + index}`,
    language,
    language_code: language === 'Anglų' ? 'en' : 'lt',
  })),
];

const documentSearch = documentRows.map((document, index) => ({
  ...document,
  id: String(document.id),
  name: `${document.title}${document.id === 64 ? '.url' : '.pdf'}`,
  // Hardly any published document has a summary.
  summary: null as string | null,
  document_date: seconds(new Date(document.document_date)),
  document_date_formatted: document.document_date,
  document_year: document.document_date.slice(0, 4),
  institution_id: council.id,
  institution_name_lt: council.name,
  institution_name_en: null,
  tenant_shortname: central.shortname,
  is_active: true,
  is_in_effect: index < 2 || index > 3 ? null : index === 2,
  share_url: document.anonymous_url,
  link_url: null,
  created_at: seconds(new Date(document.document_date)),
  calendar_event_id: index < 2 ? pastEvent.id : null,
  calendar_event_public_url: index < 2 ? calendarEvents.meetingLinked.row.public_url : null,
}));

const documentSummaries = [
  'Nustatyta, kada studentai turi gauti atsiskaitymų tvarkaraštį.',
  'Tarybos svarstymai dėl studijų krūvio ir atsiskaitymų.',
  'Sužinok, kada gali kreiptis dėl individualaus studijų plano.',
  'Ankstesnė fakulteto konsultacijų tvarka.',
];

const collections = {
  [CALENDAR_COLLECTION]: calendarSearch,
  [INSTITUTION_COLLECTION]: institutionSearch,
  [MEETING_COLLECTION]: meetingSearch,
  [DOCUMENT_COLLECTION]: documentSearch,
  [NEWS_COLLECTION]: [
    {
      id: String(article.id),
      title: article.title,
      short: article.short,
      permalink: article.permalink,
      lang: article.lang,
      get image() {
        return new URL(newsPhoto.url, window.location.origin).href;
      },
      image_display_url: newsPhoto.url,
      public_url: articleUrl,
      publish_time: seconds(new Date(publishedAt)),
      year: 2025,
      tenant_id: central.id,
      tenant_ids: [central.id],
      tenant_name: central.fullname,
      tenant_shortname: central.shortname,
      tag_names: ['Studijos'],
      important: false,
    },
  ],
  [PAGE_COLLECTION]: [
    {
      id: 'studiju-klausimai',
      title: 'Studijų klausimai ir konsultacijos',
      meta_description: 'Rask, kur kreiptis dėl studijų tvarkos ir atsiskaitymų.',
      permalink: 'studiju-klausimai',
      public_url: '/lt/studiju-klausimai',
      lang: 'lt',
      tenant_id: central.id,
      tenant_ids: [central.id],
      tenant_name: central.fullname,
      tag_names: ['Studijos'],
      created_at: seconds(new Date(publishedAt)),
    },
  ],
} satisfies Record<PublicCollection, SearchDocument[]>;

interface DirectorySearchParams extends SearchParams {
  sort_by?: string;
}

const collator = new Intl.Collator('lt', { numeric: true });

function sortDocuments(documents: SearchDocument[], sortBy = '') {
  const fields = sortBy.split(',').map((sort) => sort.split(':'));
  return [...documents].sort((left, right) => {
    for (const [field, direction] of fields) {
      if (!field || field.startsWith('_')) continue;
      const first = left[field];
      const second = right[field];
      const order =
        typeof first === 'number' && typeof second === 'number'
          ? first - second
          : collator.compare(String(first ?? ''), String(second ?? ''));
      if (order) return direction === 'desc' ? -order : order;
    }
    return 0;
  });
}

export function directorySearchRoutes(
  collection: PublicCollection | 'all',
  loading = false,
  { summaries = false } = {},
): ApiRoutes {
  if (loading) return publicSearchRoutes('pending');

  const documents: Partial<Record<PublicCollection, SearchDocument[]>> =
    collection === 'all' ? collections : { [collection]: collections[collection] };
  if (summaries) {
    documents[DOCUMENT_COLLECTION] = documentSearch.map((document, index) => ({
      ...document,
      summary: documentSummaries[index % documentSummaries.length],
    }));
  }
  const answer = (params: DirectorySearchParams) =>
    answerSearch(
      sortDocuments(documents[params.collection as PublicCollection] ?? [], params.sort_by),
      { ...params, filter_by: params.filter_by?.replace(/"([^"]+)"/g, '`$1`') },
    );
  return {
    '/documents/search': (_request, url) =>
      answer({
        ...Object.fromEntries(url.searchParams),
        collection: /\/collections\/([^/]+)\//.exec(url.pathname)?.[1],
      }),
    multi_search: ({ searches = [] }: { searches?: DirectorySearchParams[] }) => ({
      results: searches.map(answer),
    }),
    '/mock/api.v1.documents.recommendations': (_request, url) => ({
      data: {
        ids:
          url.searchParams.get('q') === 'tvarkos'
            ? ['72', '79', '71']
            : ['', '*', 'atsiskaitymų datos'].includes(url.searchParams.get('q') ?? '')
              ? [String(documentId)]
              : [],
      },
    }),
  };
}

interface DirectorySettings {
  query?: Record<string, string>;
  pageProps?: Record<string, unknown>;
  storage?: Record<string, unknown>;
}

export function withDirectorySettings<Args extends object>(
  render: (args: Args) => Component,
  settings: (args: Args) => DirectorySettings,
) {
  return (args: Args) => ({
    setup() {
      const key = computed(() => JSON.stringify(args));
      const Stage = defineComponent({
        setup() {
          const { query = {}, pageProps = {}, storage = {} } = settings(args);
          const { props } = usePage();
          const previousProps = Object.fromEntries(
            Object.keys(pageProps).map((name) => [name, props[name]]),
          );
          Object.assign(props, pageProps);
          const address = window.location.href;
          const url = new URL(address);
          for (const [name, value] of Object.entries(query)) {
            if (value) url.searchParams.set(name, value);
            else url.searchParams.delete(name);
          }
          window.history.replaceState(window.history.state, '', url);
          const saved = Object.keys(storage).map(
            (name) => [name, localStorage.getItem(name)] as const,
          );
          for (const [name, value] of Object.entries(storage)) {
            if (value === null) localStorage.removeItem(name);
            else localStorage.setItem(name, JSON.stringify(value));
          }
          onBeforeUnmount(() => {
            Object.assign(props, previousProps);
            window.history.replaceState(window.history.state, '', address);
            for (const [name, value] of saved) {
              if (value === null) localStorage.removeItem(name);
              else localStorage.setItem(name, value);
            }
          });
          const Page = render(args);
          return () => h(Page);
        },
      });
      return () => h(Stage, { key: key.value });
    },
  });
}
