import type { FilterOption } from '@/Components/Public/Base/PublicFilterPopover.vue';
import type { RegistrationDefinition } from '@/Components/Public/Registrations/types';
import type {
  EventListResolved,
  InstitutionListItem,
  InstitutionListResolved,
  LinkListResolved,
  NewsItem,
} from '@/Types/contentParts';
import { GoalStatus, TenantType } from '@/Types/enums';
import type { ImageData } from '@/Types/media';

import { useForm } from './inertia.storybook';

const DAY_MS = 24 * 60 * 60 * 1000;

/** An ISO timestamp `offsetDays` from now so upcoming/past fixtures stay valid whenever opened. */
export function at(offsetDays: number, hour = 10): string {
  const date = new Date(Date.now() + offsetDays * DAY_MS);
  date.setUTCHours(hour, 0, 0, 0);
  return date.toISOString();
}

export const dayAt = (offsetDays: number): string => at(offsetDays).slice(0, 10);

const calendarUrl = (date: string, permalink: string): string =>
  `/lt/kalendorius/${date.slice(0, 4)}/${permalink}`;

function mediaImage(
  id: number,
  url: string,
  alt: string,
  focalPoint: string | null = '50% 40%',
): ImageData {
  return {
    id,
    url,
    thumb: url,
    srcset: `${url} 1200w`,
    width: 1200,
    height: 800,
    focal_point: focalPoint,
    alt,
    author: null,
  };
}

function googleCalendarLink(title: string, startIso: string, endIso: string | null): string {
  const formatStamp = (iso: string) => iso.replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
  const end = endIso ?? new Date(Date.parse(startIso) + 60 * 60 * 1000).toISOString();
  const params = new URLSearchParams({
    action: 'TEMPLATE',
    text: title,
    dates: `${formatStamp(startIso)}/${formatStamp(end)}`,
  });

  return `https://calendar.google.com/calendar/render?${params.toString()}`;
}

export const PLACEHOLDER_IMAGES = [
  '/images/placeholders/foto1.jpg',
  '/images/placeholders/foto2.jpg',
  '/images/placeholders/foto3.jpg',
  '/images/placeholders/foto4.jpg',
  '/images/placeholders/foto5.jpg',
] as const;

interface TiptapNode {
  type: string;
  attrs?: Record<string, unknown>;
  content?: Array<{ type: string; text?: string; marks?: Array<{ type: string }> } | TiptapNode>;
}

export function tiptapDoc(paragraphs: string[]): { type: 'doc'; content: TiptapNode[] } {
  return {
    type: 'doc',
    content: paragraphs.map((text) => ({
      type: 'paragraph',
      content: [{ type: 'text', text }],
    })),
  };
}

const defaultUseForm = useForm.getMockImplementation();

/** Pre-populates Inertia `useForm` errors for a story; restores only if still the active stub. */
export function stubFormErrors(errors: Record<string, string>): () => void {
  const impl = (
    keyOrData?: string | Record<string, unknown>,
    rememberedData?: Record<string, unknown>,
  ) => {
    const form = defaultUseForm!(keyOrData, rememberedData);
    form.setError(errors);
    return form;
  };
  useForm.mockImplementation(impl as never);

  return () => {
    if (useForm.getMockImplementation() === impl && defaultUseForm) {
      useForm.mockImplementation(defaultUseForm);
    }
  };
}

export const partnerBanners = [
  {
    id: 1,
    title: 'Vilniaus universitetas',
    link_url: 'https://example.com/universitetas',
    image_url: PLACEHOLDER_IMAGES[0],
    image_media: null,
    lang: 'lt',
    order: 1,
    is_active: 1,
    tenant_id: 1,
  },
  {
    id: 2,
    title: 'Lietuvos studentų fondas',
    link_url: 'https://example.com/fondas',
    image_url: PLACEHOLDER_IMAGES[1],
    image_media: null,
    lang: 'lt',
    order: 2,
    is_active: 1,
    tenant_id: 1,
  },
  {
    id: 3,
    title: 'Akademinė biblioteka',
    link_url: 'https://example.com/biblioteka',
    image_url: PLACEHOLDER_IMAGES[2],
    image_media: null,
    lang: 'lt',
    order: 3,
    is_active: 1,
    tenant_id: 1,
  },
  {
    id: 4,
    title: 'Studentų inovacijų centras',
    link_url: 'https://example.com/inovacijos',
    image_url: '',
    image_media: null,
    lang: 'lt',
    order: 4,
    is_active: 1,
    tenant_id: 1,
  },
  {
    id: 5,
    title: 'Jaunųjų mokslininkų draugija',
    link_url: '',
    image_url: '',
    image_media: null,
    lang: 'lt',
    order: 5,
    is_active: 1,
    tenant_id: 1,
  },
];

export const publicNewsItems: NewsItem[] = [
  {
    id: 101,
    title: 'Prasideda socialinių stipendijų prašymų teikimas',
    lang: 'lt',
    short:
      '<p>Paraiškas gali pateikti iki rugsėjo pabaigos universiteto informacinėje sistemoje.</p>',
    publish_time: '2026-09-14T09:00:00Z',
    permalink: 'socialines-stipendijos',
    image: PLACEHOLDER_IMAGES[0],
    image_media: mediaImage(501, PLACEHOLDER_IMAGES[0], 'Socialinės stipendijos'),
    public_url: '/lt/naujiena/socialines-stipendijos',
  },
  {
    id: 102,
    title: 'Pirmakursių stovyklos: pirmoji pažintis su bendruomene',
    lang: 'lt',
    short:
      '<p>Trys dienos gamtoje, naujos pažintys ir atsakymai į visus studijų pradžios klausimus.</p>',
    publish_time: '2026-08-22T11:30:00Z',
    permalink: 'pirmakursiu-stovyklos',
    image: PLACEHOLDER_IMAGES[1],
    image_media: mediaImage(502, PLACEHOLDER_IMAGES[1], 'Pirmakursių stovyklos', '50% 35%'),
    public_url: '/lt/naujiena/pirmakursiu-stovyklos',
  },
  {
    id: 103,
    title: 'Renkami studentų atstovai fakultetų tarybose',
    lang: 'lt',
    short: '<p>Kandidatuok ir atstovauk savo kurso bei fakulteto studentų interesams.</p>',
    publish_time: '2026-05-11T08:15:00Z',
    permalink: 'studentu-atstovu-rinkimai',
    image: null,
    image_media: null,
    public_url: '/lt/naujiena/studentu-atstovu-rinkimai',
  },
  {
    id: 104,
    title: 'Atnaujinta studijų rezultatų apeliavimo tvarka',
    lang: 'lt',
    short:
      '<p>Trumpa atmintinė, kaip ir per kiek laiko gali pateikti prašymą dėl įvertinimo peržiūros.</p>',
    publish_time: '2026-04-03T13:00:00Z',
    permalink: 'apeliavimo-tvarka',
    image: PLACEHOLDER_IMAGES[3],
    image_media: mediaImage(504, PLACEHOLDER_IMAGES[3], 'Studijų rezultatų apeliavimo tvarka'),
    public_url: '/lt/naujiena/apeliavimo-tvarka',
  },
];

export interface PublicCalendarFixtureEvent {
  id: number;
  title: string;
  permalink: string;
  description: string | null;
  date: string;
  end_date: string | null;
  location: string | null;
  is_remote: boolean;
  organizer: string | null;
  cto_url: string | null;
  facebook_url: string | null;
  main_image_focal_point: string | null;
  is_draft: boolean;
  is_all_day: boolean;
  is_international: boolean;
  hero_style: 'card' | 'split' | 'minimal';
  event_type_id: number | null;
  tenant_id: number;
  meeting_id: string | null;
  event_type: { id: number; name: string } | null;
  main_image_url: string | null;
  main_image_media: ImageData | null;
  images: ImageData[];
  googleLink: string;
  public_url: string;
}

const event201Date = at(2, 15);
const event201EndDate = at(2, 17);
const event202Date = at(6, 9);
const event202EndDate = at(8, 16);
const event203Date = at(12, 16);

export const upcomingCalendarEvents: PublicCalendarFixtureEvent[] = [
  {
    id: 201,
    title: 'Atvira diskusija apie studijų kokybę ir grįžtamąjį ryšį',
    permalink: 'atvira-diskusija',
    description:
      '<p>Atvira diskusija apie studijų dalykų vertinimą ir studentų grįžtamojo ryšio taikymą.</p>',
    date: event201Date,
    end_date: event201EndDate,
    location: 'VU Centriniai rūmai, Teatro salė, Universiteto g. 3, Vilnius',
    is_remote: false,
    organizer: 'VU SA',
    cto_url: null,
    facebook_url: null,
    main_image_focal_point: '50% 40%',
    is_draft: false,
    is_all_day: false,
    is_international: false,
    hero_style: 'card',
    event_type_id: 2,
    tenant_id: 1,
    meeting_id: null,
    event_type: { id: 2, name: 'Konferencija' },
    main_image_url: PLACEHOLDER_IMAGES[0],
    main_image_media: mediaImage(
      601,
      PLACEHOLDER_IMAGES[0],
      'Atvira diskusija apie studijų kokybę ir grįžtamąjį ryšį',
    ),
    images: [mediaImage(601, PLACEHOLDER_IMAGES[0], '')],
    googleLink: googleCalendarLink(
      'Atvira diskusija apie studijų kokybę ir grįžtamąjį ryšį',
      event201Date,
      event201EndDate,
    ),
    public_url: calendarUrl(event201Date, 'atvira-diskusija'),
  },
  {
    id: 202,
    title: 'Studentų atstovų rudens mokymai',
    permalink: 'atstovu-mokymai',
    description:
      '<p>Praktiniai mokymai fakultetų studentų atstovams apie atstovavimą ir komandinį darbą.</p>',
    date: event202Date,
    end_date: event202EndDate,
    location: 'Molėtų rajono stovyklavietė, Ežero g. 14',
    is_remote: false,
    organizer: 'VU SA',
    cto_url: null,
    facebook_url: null,
    main_image_focal_point: '50% 40%',
    is_draft: false,
    is_all_day: true,
    is_international: false,
    hero_style: 'card',
    event_type_id: 1,
    tenant_id: 1,
    meeting_id: null,
    event_type: { id: 1, name: 'Stovykla' },
    main_image_url: PLACEHOLDER_IMAGES[1],
    main_image_media: mediaImage(602, PLACEHOLDER_IMAGES[1], 'Studentų atstovų rudens mokymai'),
    images: [mediaImage(602, PLACEHOLDER_IMAGES[1], '')],
    googleLink: googleCalendarLink(
      'Studentų atstovų rudens mokymai',
      event202Date,
      event202EndDate,
    ),
    public_url: calendarUrl(event202Date, 'atstovu-mokymai'),
  },
  {
    id: 203,
    title: 'Kandidatų į fakultetų tarybas susitikimas',
    permalink: 'kandidatu-susitikimas',
    description:
      '<p>Susitikimas su kandidatais į fakultetų tarybas ir rinkimų eigos pristatymas.</p>',
    date: event203Date,
    end_date: null,
    location: 'Saulėtekio al. 9, I rūmai, 210 auditorija (Didžioji posėdžių salė)',
    is_remote: false,
    organizer: 'VU SA',
    cto_url: null,
    facebook_url: null,
    main_image_focal_point: null,
    is_draft: false,
    is_all_day: false,
    is_international: false,
    hero_style: 'card',
    event_type_id: null,
    tenant_id: 1,
    meeting_id: null,
    event_type: null,
    main_image_url: null,
    main_image_media: null,
    images: [],
    googleLink: googleCalendarLink('Kandidatų į fakultetų tarybas susitikimas', event203Date, null),
    public_url: calendarUrl(event203Date, 'kandidatu-susitikimas'),
  },
];

export const homeContent = {
  id: 1,
  parts: [
    {
      id: 1,
      type: 'hero-carousel',
      json_content: [
        {
          eyebrow: 'VU SA kviečia',
          title: 'Prisijunk prie bendruomenės, kuri keičia universitetą',
          subtitle: 'Atstovaujame studentams ir kuriame atvirą akademinę erdvę.',
          description: tiptapDoc([
            'Susipažink su iniciatyvomis, rask bendraminčių ir prisidėk prie sprendimų savo fakultete.',
          ]),
          imageSrc: PLACEHOLDER_IMAGES[0],
          imageAlt: 'Studentų bendruomenės renginys',
          align: 'start',
          buttons: [
            { text: 'Tapk nariu', link: '/lt/registracija/nariu-registracija', variant: 'default' },
          ],
        },
        {
          eyebrow: 'Studijos',
          title: 'Reikia pagalbos dėl studijų klausimų?',
          subtitle: 'Kiekviename fakultete veikia studentų atstovų komanda.',
          description: tiptapDoc([]),
          imageSrc: PLACEHOLDER_IMAGES[2],
          imageAlt: 'Universiteto kiemas',
          align: 'center',
          buttons: [{ text: 'Susisiek su mumis', link: '/lt/kontaktai', variant: 'outline' }],
        },
      ],
      options: {
        autoplay: false,
        autoplayDelay: 8000,
        showArrows: true,
        showIndicators: true,
        scrim: 'medium',
        height: 'md',
      },
    },
    {
      id: 2,
      type: 'news',
      json_content: { title: 'Kas naujo bendruomenėje', eyebrow: 'Naujienos' },
      options: { limit: 4, tenantScope: 'current' },
    },
    {
      id: 3,
      type: 'calendar',
      json_content: { title: 'Artimiausi renginiai', eyebrow: 'Renginių kalendorius' },
      options: { limit: 3, tenantScope: 'all' },
    },
    {
      id: 4,
      type: 'number-stat-section',
      json_content: [
        { endNumber: 35, label: 'metų veiklos', showPlus: true },
        { endNumber: 1500, label: 'savanorių ir narių', showPlus: true },
        { endNumber: 16, label: 'padalinių fakultetuose' },
      ],
      options: { title: 'VU SA skaičiais', eyebrow: 'Bendruomenė' },
    },
    {
      id: 5,
      type: 'hero',
      json_content: {
        eyebrow: 'Narystė',
        title: 'Nori prisidėti prie VU SA veiklos?',
        description: '',
        imageSrc: '',
        imageAlt: '',
        buttons: [
          { text: 'Registruotis', link: '/lt/registracija/nariu-registracija', variant: 'default' },
        ],
      },
      options: { variant: 'banner' },
    },
  ],
};

export const homeResolvedParts: Record<number, unknown> = {
  2: { type: 'news', items: publicNewsItems, meta: { total: publicNewsItems.length } },
  3: {
    type: 'calendar',
    items: upcomingCalendarEvents,
    meta: { total: upcomingCalendarEvents.length },
  },
};

export const unitHomeContent = {
  id: 2,
  parts: [
    {
      id: 11,
      type: 'hero',
      json_content: {
        eyebrow: 'VU SA MIF',
        title: 'Matematikos ir informatikos fakulteto studentų balsas',
        description:
          'Padedame išspręsti akademinius klausimus, buriame kuratorius ir organizuojame fakulteto bendruomenės renginius.',
        imageSrc: PLACEHOLDER_IMAGES[3],
        imageAlt: 'MIF studentų renginys',
        objectPosition: '50% 50%',
        overlayContent: { title: '80+', subtitle: 'aktyvių narių fakultete' },
        buttons: [
          { text: 'Parašyk mums', link: '/lt/kontaktai', variant: 'default' },
          {
            text: 'Individualių studijų komplektai',
            link: '/lt/ind-komplektai',
            variant: 'outline',
          },
        ],
      },
      options: { variant: 'split', textLeft: true, imageDecorations: [] },
    },
    {
      id: 12,
      type: 'news',
      json_content: { title: 'Fakulteto naujienos', eyebrow: 'VU SA MIF' },
      options: { limit: 4, tenantScope: 'current' },
    },
    {
      id: 13,
      type: 'calendar',
      json_content: { title: 'Artimiausi MIF renginiai', eyebrow: 'Kalendorius' },
      options: { limit: 3, tenantScope: 'current' },
    },
  ],
};

export const unitHomeResolvedParts: Record<number, unknown> = {
  12: { type: 'news', items: publicNewsItems.slice(0, 3), meta: { total: 3 } },
  13: { type: 'calendar', items: upcomingCalendarEvents.slice(0, 2), meta: { total: 2 } },
};

export const contentPageResolvedParts: Record<number, unknown> = {
  304: {
    type: 'link-list',
    items: [
      {
        id: 1,
        title: 'Socialinės stipendijos ir jų skyrimo tvarka',
        href: '/lt/socialines-stipendijos',
        public_url: '/lt/socialines-stipendijos',
        imageUrl: null,
        publishedAt: null,
      },
      {
        id: 2,
        title: 'Skatinamosios stipendijos už akademinius pasiekimus',
        href: '/lt/skatinamosios-stipendijos',
        public_url: '/lt/skatinamosios-stipendijos',
        imageUrl: null,
        publishedAt: null,
      },
      {
        id: 3,
        title: 'Vienkartinė tikslinė parama sudėtingoje situacijoje',
        href: '/lt/tiksline-parama',
        public_url: '/lt/tiksline-parama',
        imageUrl: null,
        publishedAt: null,
      },
    ],
    meta: { total: 3, truncated: false, droppedForLocale: 0 },
  } satisfies LinkListResolved,
};

const contentPageTenant = {
  id: 1,
  alias: 'vusa',
  shortname: 'VU SA',
  fullname: 'Vilniaus universiteto Studentų atstovybė',
  type: TenantType.Pagrindinis,
};

const guideTiptapPart = {
  id: 301,
  type: 'tiptap',
  json_content: {
    type: 'doc',
    content: [
      {
        type: 'heading',
        attrs: { level: 2, id: 'kas-gali-kreiptis' },
        content: [{ type: 'text', text: 'Kas gali kreiptis dėl paramos' }],
      },
      {
        type: 'paragraph',
        content: [
          {
            type: 'text',
            text: 'Finansinė parama skiriama bakalauro, magistrantūros ir vientisųjų studijų studentams, atitinkantiems nustatytus socialinius ar akademinius kriterijus.',
          },
        ],
      },
      {
        type: 'heading',
        attrs: { level: 3, id: 'reikalingi-dokumentai' },
        content: [{ type: 'text', text: 'Reikalingi dokumentai' }],
      },
      {
        type: 'paragraph',
        content: [
          {
            type: 'text',
            text: 'Prieš pildydamas prašymą pasiruošk reikalingas pažymas ir patikrink, ar tavo duomenys universiteto sistemoje yra aktualūs.',
          },
        ],
      },
      {
        type: 'heading',
        attrs: { level: 2, id: 'terminai-ir-eiga' },
        content: [{ type: 'text', text: 'Terminai ir vertinimo eiga' }],
      },
      {
        type: 'paragraph',
        content: [
          {
            type: 'text',
            text: 'Prašymai priimami kiekvieno semestro pradžioje, o sprendimai skelbiami per dešimt darbo dienų nuo paraiškų teikimo pabaigos.',
          },
        ],
      },
    ],
  },
  html: '<h2 id="kas-gali-kreiptis">Kas gali kreiptis dėl paramos</h2><p>Finansinė parama skiriama bakalauro, magistrantūros ir vientisųjų studijų studentams, atitinkantiems nustatytus socialinius ar akademinius kriterijus.</p><h3 id="reikalingi-dokumentai">Reikalingi dokumentai</h3><p>Prieš pildydamas prašymą pasiruošk reikalingas pažymas ir patikrink, ar tavo duomenys universiteto sistemoje yra aktualūs.</p><h2 id="terminai-ir-eiga">Terminai ir vertinimo eiga</h2><p>Prašymai priimami kiekvieno semestro pradžioje, o sprendimai skelbiami per dešimt darbo dienų nuo paraiškų teikimo pabaigos.</p>',
  options: null,
};

export const defaultContentPage = {
  id: 40,
  title: 'Finansinė parama ir stipendijos',
  lang: 'lt',
  tenant: contentPageTenant,
  permalink: 'finansine-parama',
  other_lang_id: 140,
  show_table_of_contents: true,
  show_title: true,
  show_breadcrumbs: true,
  highlights: null,
  meta_description:
    'Trumpas gidas apie socialines, skatinamąsias ir vienkartines stipendijas Vilniaus universiteto studentams.',
  featured_image: PLACEHOLDER_IMAGES[1],
  featured_image_media: null,
  last_edited_at: '2026-09-10T10:00:00Z',
  updated_at: '2026-09-10T10:00:00Z',
  ancestors: [{ id: 10, title: 'Studijos ir mokslas', permalink: 'studijos', url: '/lt/studijos' }],
  children: [
    {
      title: 'Socialinė stipendija',
      url: '/lt/socialine-stipendija',
      meta_description: 'Kada ir kaip teikti paraišką Valstybinio studijų fondo sistemoje.',
    },
    {
      title: 'Skatinamoji stipendija',
      url: '/lt/skatinamoji-stipendija',
      meta_description: 'Geriausiai besimokančių studentų eilių sudarymo principai.',
    },
    {
      title: 'Vienkartinė tikslinė stipendija',
      url: '/lt/tiksline-stipendija',
      meta_description: 'Pagalba netikėtų išlaidų ar sudėtingos situacijos atveju.',
    },
  ],
  content: {
    parts: [
      guideTiptapPart,
      {
        id: 302,
        type: 'shadcn-card',
        json_content: tiptapDoc([
          'Jei abejoji, kuri paramos rūšis tau tinka, parašyk savo fakulteto VU SA socialinių reikalų koordinatoriui.',
        ]),
        html: '<p>Jei abejoji, kuri paramos rūšis tau tinka, parašyk savo fakulteto VU SA socialinių reikalų koordinatoriui.</p>',
        options: { title: 'Svarbu žinoti', width: 'prose' },
      },
      {
        id: 303,
        type: 'shadcn-accordion',
        json_content: [
          {
            label: 'Ar galiu gauti kelias stipendijas vienu metu?',
            content: tiptapDoc([
              'Taip, socialinė ir skatinamoji stipendijos viena kitos nepaneigia.',
            ]),
          },
          {
            label: 'Kur kreiptis kilus klausimų dėl pažymų?',
            content: tiptapDoc([
              'Kreipkis į savo fakulteto studijų skyrių arba VU SA padalinio socialinių reikalų koordinatorių.',
            ]),
          },
        ],
        options: { title: 'Dažniausi klausimai', eyebrow: 'DUK' },
      },
      {
        id: 304,
        type: 'link-list',
        json_content: { links: [] },
        options: {
          title: 'Susiję puslapiai',
          source: 'pages',
          mode: 'specific',
          pageIds: [1, 2, 3],
          limit: 3,
          style: 'compact',
        },
      },
    ],
  },
};

export const wideContentPage = {
  ...defaultContentPage,
  id: 41,
  title: 'Pirmakursių integracijos programa',
  permalink: 'pirmakursiu-integracija',
  other_lang_id: null,
  show_table_of_contents: false,
  featured_image: null,
  meta_description:
    'Visi renginiai, stovyklos ir mentorystės programos, padedančios sklandžiai pradėti studijas universitete.',
  highlights: [
    'Registracija į stovyklas atidaroma rugpjūčio pradžioje.',
    'Kiekviena pirmakursių grupė turi savo kuratorius fakultete.',
  ],
  children: [],
  content: {
    parts: [
      {
        id: 311,
        type: 'tiptap',
        json_content: tiptapDoc([
          'Integracijos programa sukurta tam, kad nuo pirmos savaitės žinotum, kur kreiptis ir kaip veikia tavo fakultetas.',
        ]),
        html: '<p>Integracijos programa sukurta tam, kad nuo pirmos savaitės žinotum, kur kreiptis ir kaip veikia tavo fakultetas.</p>',
        options: { width: 'content' },
      },
      {
        id: 312,
        type: 'process-steps',
        json_content: [
          {
            title: 'Susipažink su kuratoriais',
            text: 'Pirmąją savaitę tavo grupę pasitiks vyresniųjų kursų studentai.',
          },
          {
            title: 'Sudalyvauk stovykloje',
            text: 'Tris dienas skirk naujoms pažintims ir klausimams apie studijas.',
          },
          {
            title: 'Atrask veiklas',
            text: 'Apsilankyk integracijos festivalyje ir išsirink klubą ar projektą.',
          },
        ],
        options: {
          title: 'Trys pirmieji žingsniai',
          eyebrow: 'Integracija',
          columns: 3,
          align: 'start',
        },
      },
      {
        id: 313,
        type: 'image-grid',
        json_content: [
          { colspan: 'col-span-3', image: PLACEHOLDER_IMAGES[0], alt: 'Stovyklos užsiėmimai' },
          { colspan: 'col-span-3', image: PLACEHOLDER_IMAGES[4], alt: 'Studentų festivalis' },
        ],
        options: { width: 'wide' },
      },
    ],
  },
};

const stepsPart = (id: number, width: string) => ({
  id,
  type: 'process-steps',
  json_content: [
    { title: 'Pasirink', text: 'Peržvelk galimybes ir terminus.' },
    { title: 'Pateik', text: 'Užpildyk prašymą sistemoje.' },
    { title: 'Sulauk atsakymo', text: 'Sprendimas ateina el. paštu.' },
  ],
  options: { title: `Žingsniai (${width})`, columns: 3, width },
});

const questionsPart = (id: number, width?: string) => ({
  id,
  type: 'shadcn-accordion',
  json_content: [
    { label: 'Kada priimami prašymai?', content: tiptapDoc(['Kiekvieno semestro pradžioje.']) },
  ],
  options: {
    title: `Klausimai (${width ?? 'numatytasis'})`,
    align: 'start',
    ...(width && { width }),
  },
});

/** Text, then a section at every width. */
export const sectionWidthsContentPage = {
  ...defaultContentPage,
  id: 43,
  title: 'Skyriai visais pločiais',
  featured_image: null,
  children: [],
  content: {
    parts: [
      guideTiptapPart,
      questionsPart(401),
      stepsPart(402, 'content'),
      stepsPart(403, 'wide'),
      stepsPart(404, 'full'),
      questionsPart(405, 'content'),
      { ...guideTiptapPart, id: 406 },
    ],
  },
};

export const longTitleContentPage = {
  ...defaultContentPage,
  id: 42,
  title:
    'Vilniaus universiteto studentų akademinių teisių, apeliacijų ir studijų programų vertinimo atmintinė',
  permalink: 'akademiniu-teisiu-atmintine',
  other_lang_id: 142,
  meta_description:
    'Išsami instrukcija, ką daryti susidūrus su vertinimo nesklandumais ar studijų kokybės problemomis.',
  featured_image: null,
};

export const topicItem = {
  id: 1,
  name: 'Akademinė informacija',
  alias: 'akademine-informacija',
  description:
    '<p>Svarbiausia informacija apie studijų procesą, akademines teises, stipendijas ir pagalbą studentams.</p>',
};

export const topicPages = [
  {
    id: 11,
    title: 'Studijų rezultatų vertinimo ir apeliavimo tvarka',
    tenant_name: 'VU SA',
    public_url: '/lt/apeliavimo-tvarka',
  },
  {
    id: 12,
    title: 'Individualių studijų pasirinkimo gidas',
    tenant_name: 'VU SA MIF',
    public_url: '/lt/individualios-studijos',
  },
  {
    id: 13,
    title: 'Akademinių atostogų suteikimo sąlygos',
    tenant_name: 'VU SA',
    public_url: '/lt/akademines-atostogos',
  },
];

export const topicNews = publicNewsItems.slice(0, 3);

const topicEvent1Date = at(4, 15);
const topicEvent2Date = at(9, 13);

export const topicEvents = [
  {
    id: 201,
    title: 'Atvira diskusija apie studijų kokybę',
    date: topicEvent1Date,
    end_date: null,
    is_all_day: false,
    location: 'VU Centriniai rūmai',
    tenant_name: 'VU SA',
    public_url: calendarUrl(topicEvent1Date, 'atvira-diskusija'),
  },
  {
    id: 202,
    title: 'Individualių studijų mugė fakultete',
    date: topicEvent2Date,
    end_date: null,
    is_all_day: true,
    location: null,
    tenant_name: 'VU SA MIF',
    public_url: calendarUrl(topicEvent2Date, 'studiju-muge'),
  },
];

const filfStudySetTenant = { id: 4, shortname: 'VU SA FilF', alias: 'filf', shortname_vu: 'FilF' };
const ifStudySetTenant = { id: 2, shortname: 'VU SA IF', alias: 'if', shortname_vu: 'IF' };
const mifStudySetTenant = { id: 3, shortname: 'VU SA MIF', alias: 'mif', shortname_vu: 'MIF' };

export const studySetTenants = [filfStudySetTenant, ifStudySetTenant, mifStudySetTenant];

export const studySetsByTenant = {
  3: [
    {
      id: 'set-mif-1',
      name: 'Duomenų analizės pagrindai',
      description:
        'Komplektas norintiems derinti statistiką, programavimą ir praktinį duomenų vizualizavimą.',
      order: 1,
      is_visible: true,
      tenant_id: 3,
      tenant: mifStudySetTenant,
      total_credits: 15,
      updated_at: '2026-08-25',
      courses: [
        {
          id: 'course-1',
          study_set_id: 'set-mif-1',
          name: 'Taikomoji statistika su R',
          order: 1,
          semester: 'autumn',
          credits: 5,
          is_visible: true,
          reviews: [
            {
              id: 'rev-1',
              study_set_course_id: 'course-1',
              lecturer: 'doc. dr. R. Kalinauskas',
              comment:
                'Aiškios praktinės užduotys ir reguliarus grįžtamasis ryšys po laboratorinių darbų.',
              is_visible: true,
            },
            {
              id: 'rev-2',
              study_set_course_id: 'course-1',
              lecturer: 'lekt. A. Šimkutė',
              comment: 'Pratybose daug dėmesio skiriama realių duomenų rinkinių analizei.',
              is_visible: true,
            },
          ],
        },
        {
          id: 'course-2',
          study_set_id: 'set-mif-1',
          name: 'Duomenų vizualizavimo metodai',
          order: 2,
          semester: 'spring',
          credits: 5,
          is_visible: true,
          reviews: [
            {
              id: 'rev-3',
              study_set_course_id: 'course-2',
              lecturer: 'prof. dr. L. Vaitkutė',
              comment: 'Įdomus baigiamasis projektas, kurį galima atlikti komandoje.',
              is_visible: true,
            },
          ],
        },
        {
          id: 'course-3',
          study_set_id: 'set-mif-1',
          name: 'Įvadas į mašininį mokymąsi',
          order: 3,
          semester: 'spring',
          credits: 5,
          is_visible: true,
          reviews: [],
        },
      ],
    },
    {
      id: 'set-mif-2',
      name: 'Programų kokybė ir testavimas',
      description:
        'Praktiniai dalykai apie automatizuotą testavimą, architektūrą ir komandinį kūrimą.',
      order: 2,
      is_visible: true,
      tenant_id: 3,
      tenant: mifStudySetTenant,
      total_credits: 10,
      updated_at: '2026-08-19',
      courses: [
        {
          id: 'course-4',
          study_set_id: 'set-mif-2',
          name: 'Programų sistemų testavimas',
          order: 1,
          semester: 'autumn',
          credits: 5,
          is_visible: true,
          reviews: [
            {
              id: 'rev-4',
              study_set_course_id: 'course-4',
              lecturer: 'lekt. M. Žilinskas',
              comment:
                'Dalykas orientuotas į praktiką, atsiskaitymai paskirstyti per visą semestrą.',
              is_visible: true,
            },
          ],
        },
        {
          id: 'course-5',
          study_set_id: 'set-mif-2',
          name: 'Laisvoji programinė įranga ir bendruomenės',
          order: 2,
          semester: 'spring',
          credits: 5,
          is_visible: true,
          reviews: [],
        },
      ],
    },
  ],
  4: [
    {
      id: 'set-filf-1',
      name: 'Skaitmeninė humanitarika ir tekstynai',
      description: 'Kalbinių duomenų analizės įrankiai ir šiuolaikinė tekstų leidyba.',
      order: 1,
      is_visible: true,
      tenant_id: 4,
      tenant: filfStudySetTenant,
      total_credits: 10,
      updated_at: '2026-08-21',
      courses: [
        {
          id: 'course-6',
          study_set_id: 'set-filf-1',
          name: 'Tekstynų lingvistikos įvadas',
          order: 1,
          semester: 'autumn',
          credits: 5,
          is_visible: true,
          reviews: [
            {
              id: 'rev-5',
              study_set_course_id: 'course-6',
              lecturer: 'doc. dr. G. Petrauskienė',
              comment: 'Draugiška atmosfera ir aiškūs vertinimo kriterijai nuo pirmos paskaitos.',
              is_visible: true,
            },
          ],
        },
        {
          id: 'course-7',
          study_set_id: 'set-filf-1',
          name: 'Skaitmeniniai archyvai ir redagavimas',
          order: 2,
          semester: 'spring',
          credits: 5,
          is_visible: true,
          reviews: [],
        },
      ],
    },
  ],
};

export const publicGoalsList = [
  {
    id: 'goal-1',
    title: 'Sutrumpinti egzaminų vertinimo skelbimo terminus visuose fakulteto dalykuose',
    expected_result: 'Ne mažiau kaip 90 % galutinių įvertinimų paskelbiami per 5 darbo dienas.',
    status: GoalStatus.InProgress,
    status_label: 'Vykdomas',
    cadence: '2026–2027',
    url: '/lt/tikslai/goal-1',
    steps_count: 3,
  },
  {
    id: 'goal-2',
    title: 'Įrengti papildomas tylaus darbo vietas skaitykloje prieš sesiją',
    expected_result: 'Pailgintas darbo laikas ir 24 papildomos darbo vietos.',
    status: GoalStatus.Planned,
    status_label: 'Planuojamas',
    cadence: '2026–2027',
    url: '/lt/tikslai/goal-2',
    steps_count: 0,
  },
  {
    id: 'goal-3',
    title: 'Atnaujinti pirmakursių kuratorių mokymų programą',
    expected_result: 'Visi padalinio kuratoriai išklauso atnaujintą psichologinio saugumo modulį.',
    status: GoalStatus.Achieved,
    status_label: 'Pasiektas',
    cadence: '2025–2026',
    url: '/lt/tikslai/goal-3',
    steps_count: 2,
  },
  {
    id: 'goal-4',
    title: 'Sukurti bendrą praktikos vietų žemėlapį visiems kursams',
    expected_result: 'Centralizuotas įmonių ir laboratorijų sąrašas fakulteto svetainėje.',
    status: GoalStatus.NotAchieved,
    status_label: 'Nepasiektas',
    cadence: '2025–2026',
    url: '/lt/tikslai/goal-4',
    steps_count: 1,
  },
];

export const goalWithSteps = {
  goal: {
    id: 'goal-1',
    title: 'Sutrumpinti egzaminų vertinimo skelbimo terminus visuose fakulteto dalykuose',
    expected_result: 'Ne mažiau kaip 90 % galutinių įvertinimų paskelbiami per 5 darbo dienas.',
    description:
      '<p>Studentų apklausos parodė, kad vėluojantys egzaminų rezultatai apsunkina pasiruošimą perlaikymams ir stipendijų planavimą.</p><p>Tikslas apima aiškių terminų įtvirtinimą fakulteto studijų tvarkoje ir reguliarų jų stebėjimą po kiekvienos sesijos.</p>',
    evaluation: null,
    status: GoalStatus.InProgress,
    status_label: 'Vykdomas',
    cadence: '2026–2027',
    responsible_duty: 'Akademinio proceso reikalų koordinatorius',
    url: '/lt/tikslai/goal-1',
  },
  steps: [
    {
      id: 'step-3',
      title: 'Suplanuota tarpinė peržiūra po rudens semestro kolokviumų',
      description: null,
      happened_on: '2026-11-12',
      url: null,
      meeting_url: '/lt/posedziai/meeting-114',
      document: null,
    },
    {
      id: 'step-2',
      title: 'Parengtas studijų tvarkos pakeitimų projektas',
      description:
        'Suderinta formuluotė su studijų prodekanu ir studijų programų komitetų pirmininkais.',
      happened_on: '2026-09-09',
      url: 'https://example.com/studijos',
      meeting_url: null,
      document: null,
    },
    {
      id: 'step-1',
      title: 'Pristatyta pavasario sesijos apklausos analizė fakulteto taryboje',
      description:
        'Aptarti pagrindiniai vėlavimo atvejai ir sutarta parengti rekomendacijas katedroms.',
      happened_on: '2026-06-18',
      url: null,
      meeting_url: '/lt/posedziai/meeting-101',
      document: { title: 'Sesijos apklausos suvestinė (PDF)', url: '/d/abc123' },
    },
  ],
};

export const goalNoSteps = {
  goal: {
    id: 'goal-2',
    title: 'Įrengti papildomas tylaus darbo vietas skaitykloje prieš sesiją',
    expected_result: 'Pailgintas darbo laikas ir 24 papildomos darbo vietos.',
    description:
      '<p>Prieš žiemos ir pavasario sesijas studentams trūksta tylių erdvių individualiam darbui.</p>',
    evaluation: null,
    status: GoalStatus.Planned,
    status_label: 'Planuojamas',
    cadence: '2026–2027',
    responsible_duty: 'Socialinių reikalų koordinatorius',
    url: '/lt/tikslai/goal-2',
  },
  steps: [],
};

export const goalEvaluated = {
  goal: {
    id: 'goal-3',
    title: 'Atnaujinti pirmakursių kuratorių mokymų programą',
    expected_result: 'Visi padalinio kuratoriai išklauso atnaujintą psichologinio saugumo modulį.',
    description:
      '<p>Kuratorių programa papildyta praktinėmis simuliacijomis ir pagalbos kontaktų gidu.</p>',
    evaluation:
      '<p><strong>Tikslas pasiektas.</strong> Mokymuose dalyvavo 42 kuratoriai (100 % komandos), o pirmakursių grįžtamajame ryšyje kuratorių pagalba įvertinta 4,8 iš 5 balų.</p>',
    status: GoalStatus.Achieved,
    status_label: 'Pasiektas',
    cadence: '2025–2026',
    responsible_duty: 'Kuratorių koordinatorius',
    url: '/lt/tikslai/goal-3',
  },
  steps: [
    {
      id: 'step-32',
      title: 'Įvyko rudens mokymų savaitgalis',
      description: 'Dalyvavo visi nauji ir tęsiantys veiklą fakulteto kuratoriai.',
      happened_on: '2025-08-23',
      url: null,
      meeting_url: null,
      document: null,
    },
    {
      id: 'step-31',
      title: 'Patvirtinta atnaujinta mokymų programa',
      description: 'Įtraukti emocinės paramos ir akademinio sąžiningumo blokai.',
      happened_on: '2025-07-14',
      url: null,
      meeting_url: null,
      document: { title: 'Kuratorių mokymų programa', url: '/d/kuratoriai2025' },
    },
  ],
};

export const REGISTRATION_PREFILLED_INSTITUTION_ID = '01J8B000000000000000000001';

export const registrationForm: RegistrationDefinition = {
  id: '01J8A000000000000000000001',
  name: 'Kandidatų į studentų atstovus registracija',
  description:
    '<p>Užpildyk anketą ir prisijunk prie studentų atstovavimo savo fakultete. Po registracijos su tavimi susisieks padalinio koordinatorius.</p>',
  form_fields: [
    {
      id: 101,
      type: 'enum',
      option_source: 'institution',
      label: 'Organas, į kurį kandidatuoji',
      description: null,
      placeholder: null,
      is_required: true,
      options: [
        { value: REGISTRATION_PREFILLED_INSTITUTION_ID, label: 'MIF taryba' },
        {
          value: '01J8B000000000000000000002',
          label: 'Programų sistemų studijų programos komitetas',
        },
        { value: '01J8B000000000000000000003', label: 'Ginčų nagrinėjimo komisija' },
      ],
    },
    {
      id: 102,
      type: 'string',
      option_source: null,
      label: 'Vardas ir pavardė',
      description: null,
      placeholder: 'Vardenė Pavardenė',
      is_required: true,
      options: null,
    },
    {
      id: 103,
      type: 'string',
      subtype: 'email',
      option_source: null,
      label: 'El. paštas',
      description: '<p>Į šį adresą atsiųsime informaciją apie tolesnius atrankos žingsnius.</p>',
      placeholder: 'vardas.pavarde@example.test',
      is_required: true,
      options: null,
    },
    {
      id: 104,
      type: 'enum',
      option_source: null,
      label: 'Studijų pakopa',
      description: null,
      placeholder: null,
      is_required: false,
      options: [
        { value: 'ba', label: { lt: 'Bakalauras', en: 'Bachelor' } },
        { value: 'ma', label: { lt: 'Magistrantūra', en: 'Master' } },
      ],
    },
    {
      id: 105,
      type: 'string',
      subtype: 'textarea',
      option_source: null,
      label: 'Kodėl nori atstovauti studentams?',
      description: null,
      placeholder: 'Trumpai aprašyk savo patirtį ir idėjas...',
      is_required: true,
      options: null,
    },
    {
      id: 106,
      type: 'boolean',
      option_source: null,
      label:
        'Susipažinau su privatumo politika ir sutinku, kad mano duomenys būtų naudojami atrankai',
      description: null,
      placeholder: null,
      is_required: true,
      options: null,
    },
  ],
};

export const registrationFieldErrors: Record<string, string> = {
  'data.102.value': 'Vardas ir pavardė yra privalomas (-a).',
  'data.103.value': 'El. paštas pateiktas neteisingu formatu.',
  'data.105.value': 'Kodėl nori atstovauti studentams? yra privalomas (-a).',
  'data.106.value':
    'Susipažinau su privatumo politika ir sutinku, kad mano duomenys būtų naudojami atrankai turi būti patvirtintas (-a).',
  data: 'data turi būti masyvas.',
};

export const unitSelectorTenants = [
  {
    id: 1,
    alias: 'vusa',
    shortname: 'VU SA',
    fullname: 'Vilniaus universiteto Studentų atstovybė',
    type: TenantType.Pagrindinis,
    primary_institution_id: 'inst-vusa',
    primary_institution: {
      id: 'inst-vusa',
      short_name: 'VU SA',
      image_url: PLACEHOLDER_IMAGES[0],
      image_focal_point: '50% 35%',
    },
  },
  {
    id: 3,
    alias: 'mif',
    shortname: 'VU SA MIF',
    fullname: 'Vilniaus universiteto Studentų atstovybė Matematikos ir informatikos fakultete',
    type: TenantType.Padalinys,
    primary_institution_id: 'inst-mif',
    primary_institution: {
      id: 'inst-mif',
      short_name: 'VU SA MIF',
      image_url: PLACEHOLDER_IMAGES[1],
      image_focal_point: '50% 40%',
    },
  },
  {
    id: 4,
    alias: 'fsf',
    shortname: 'VU SA FsF',
    fullname: 'Vilniaus universiteto Studentų atstovybė Filosofijos fakultete',
    type: TenantType.Padalinys,
    primary_institution_id: 'inst-fsf',
    primary_institution: {
      id: 'inst-fsf',
      short_name: 'VU SA FsF',
      image_url: null,
      image_focal_point: null,
    },
  },
  {
    id: 2,
    alias: 'if',
    shortname: 'VU SA IF',
    fullname: 'Vilniaus universiteto Studentų atstovybė Istorijos fakultete',
    type: TenantType.Padalinys,
    primary_institution_id: null,
    primary_institution: null,
  },
  {
    id: 5,
    alias: 'tf',
    shortname: 'VU SA TF',
    fullname: 'Vilniaus universiteto Studentų atstovybė Teisės fakultete',
    type: TenantType.Padalinys,
    primary_institution_id: 'inst-tf',
    primary_institution: {
      id: 'inst-tf',
      short_name: 'VU SA TF',
      image_url: PLACEHOLDER_IMAGES[2],
      image_focal_point: '50% 30%',
    },
  },
];

type ResolvedInstitutionFixture = InstitutionListItem & {
  image_media: ImageData | null;
  logo_media: ImageData | null;
};

const publishedInstitutionItems: ResolvedInstitutionFixture[] = [
  {
    id: 'pkp-1',
    name: 'VU Debatų klubas',
    short_name: 'Debatų klubas',
    alias: 'debatu-klubas',
    description: 'Atvira viešojo kalbėjimo ir argumentavimo erdvė visiems studentams.',
    email: 'debatai@example.test',
    phone: '+370 600 00001',
    website: 'https://example.com/debatai',
    image_url: PLACEHOLDER_IMAGES[0],
    logo_url: null,
    image_media: mediaImage(701, PLACEHOLDER_IMAGES[0], 'VU Debatų klubas'),
    logo_media: null,
    facebook_url: 'https://example.com/facebook/debatu-klubas',
    instagram_url: 'https://example.com/instagram/debatu-klubas',
    tenant: { id: 1, shortname: 'VU SA', alias: 'vusa', type: 'pagrindinis' },
    types: [{ id: 1, slug: 'pkp', title: 'Programos, klubai, projektai' }],
  },
  {
    id: 'pkp-2',
    name: 'Studentų fotografijos dirbtuvės',
    short_name: 'Fotografijos dirbtuvės',
    alias: 'fotografijos-dirbtuves',
    description: 'Kūrybiniai susitikimai, parodos ir praktinės sesijos universiteto erdvėse.',
    email: null,
    phone: null,
    website: 'https://example.com/fotografija',
    image_url: PLACEHOLDER_IMAGES[1],
    logo_url: null,
    image_media: mediaImage(702, PLACEHOLDER_IMAGES[1], 'Studentų fotografijos dirbtuvės'),
    logo_media: null,
    facebook_url: null,
    instagram_url: null,
    tenant: { id: 1, shortname: 'VU SA', alias: 'vusa', type: 'pagrindinis' },
    types: [{ id: 1, slug: 'pkp', title: 'Programos, klubai, projektai' }],
  },
];

const compositionEvent1Date = at(3, 17);
const compositionEvent2Date = at(10, 10);

export const publishedCompositionResolved: Record<number, unknown> = {
  506: {
    type: 'link-list',
    items: [
      {
        id: 101,
        title: 'Kaip veikia studentų atstovavimas fakultete',
        href: '/lt/naujiena/atstovavimas-fakultete',
        public_url: '/lt/naujiena/atstovavimas-fakultete',
        imageUrl: PLACEHOLDER_IMAGES[0],
        image_media: mediaImage(
          511,
          PLACEHOLDER_IMAGES[0],
          'Kaip veikia studentų atstovavimas fakultete',
        ),
        publishedAt: '2026-09-02T09:00:00Z',
      },
      {
        id: 102,
        title: 'Kuratorių programa pirmakursiams',
        href: '/lt/naujiena/kuratoriu-programa',
        public_url: '/lt/naujiena/kuratoriu-programa',
        imageUrl: PLACEHOLDER_IMAGES[1],
        image_media: mediaImage(512, PLACEHOLDER_IMAGES[1], 'Kuratorių programa pirmakursiams'),
        publishedAt: '2026-08-25T09:00:00Z',
      },
      {
        id: 103,
        title: 'Studentų klubų ir projektų mugė',
        href: '/lt/naujiena/klubu-ir-projektu-muge',
        public_url: '/lt/naujiena/klubu-ir-projektu-muge',
        imageUrl: PLACEHOLDER_IMAGES[2],
        image_media: mediaImage(513, PLACEHOLDER_IMAGES[2], 'Studentų klubų ir projektų mugė'),
        publishedAt: '2026-08-12T09:00:00Z',
      },
    ],
    meta: { total: 3, truncated: false, droppedForLocale: 0 },
  } satisfies LinkListResolved,
  509: {
    type: 'event-list',
    groups: [],
    items: [
      {
        id: 1,
        title: 'Rudens narių susirinkimas',
        date: compositionEvent1Date,
        endDate: at(3, 19),
        location: 'VU Centriniai rūmai',
        isAllDay: false,
        ctoUrl: null,
        imageUrl: PLACEHOLDER_IMAGES[3],
        href: calendarUrl(compositionEvent1Date, 'susirinkimas'),
      },
      {
        id: 2,
        title: 'Atstovų mokymai',
        date: compositionEvent2Date,
        endDate: at(11, 17),
        location: 'Trakai',
        isAllDay: true,
        ctoUrl: null,
        imageUrl: PLACEHOLDER_IMAGES[4],
        href: calendarUrl(compositionEvent2Date, 'mokymai'),
      },
    ],
    meta: { total: 2, truncated: false, style: 'list' },
  } satisfies EventListResolved,
  511: {
    type: 'institution-list',
    items: publishedInstitutionItems,
    meta: { total: publishedInstitutionItems.length },
  } satisfies InstitutionListResolved,
};

export const publishedCompositionParts = [
  {
    id: 501,
    type: 'hero',
    json_content: {
      eyebrow: 'Publikuotas puslapis',
      title: 'Kaip dėliojasi turinio blokai',
      description:
        'Skyriai apgaubia po jais esančius blokus, juostos automatiškai kaitalioja foną, o serveris perduoda išsaugotą HTML ir paruoštus duomenis.',
      imageSrc: PLACEHOLDER_IMAGES[0],
      imageAlt: 'Studentų susitikimas',
      objectPosition: '50% 50%',
      buttons: [{ text: 'Skaityti toliau', link: '#rc-502', variant: 'default' }],
    },
    options: { variant: 'split', textLeft: true },
  },
  {
    id: 502,
    type: 'section',
    json_content: {},
    options: {
      eyebrow: 'Skyrius su vaikais',
      title: 'Svarbiausi faktai vienoje vietoje',
      subtitle:
        'Visi žemiau esantys blokai patenka į šio skyriaus vidinį tinklelį ir išlaiko savo plotį.',
      wraps: 'following',
      align: 'start',
    },
  },
  {
    id: 503,
    type: 'tiptap',
    json_content: tiptapDoc(['Fallback tekstas, kurio nerodo, kai yra serverio HTML.']),
    html: '<p>Šis tekstas atvaizduojamas iš <strong>serverio sugeneruoto HTML</strong>, todėl laikosi standartinio teksto stulpelio (<code>prose</code>) pločio.</p><ul><li>Aiškus skaitomas plotis;</li><li>Suderinti tarpai tarp pastraipų.</li></ul>',
    options: { width: 'prose' },
  },
  {
    id: 504,
    type: 'shadcn-card',
    json_content: tiptapDoc(['Fallback kortelės tekstas.']),
    html: '<p>Kortelė su išsaugotu HTML išplėsta iki <strong>content</strong> pločio ir išsiskiria šalia įprasto teksto.</p>',
    options: { title: 'Atmintinė skaitytojui', width: 'content' },
  },
  {
    id: 505,
    type: 'image-grid',
    json_content: [
      { colspan: 'col-span-3', image: PLACEHOLDER_IMAGES[1], alt: 'Renginys auditorijoje' },
      { colspan: 'col-span-3', image: PLACEHOLDER_IMAGES[2], alt: 'Komandinės dirbtuvės' },
    ],
    options: { width: 'wide' },
  },
  {
    id: 506,
    type: 'link-list',
    json_content: { links: [] },
    options: {
      title: 'Naujausios naujienos iš serverio',
      eyebrow: 'Dinaminis blokas',
      source: 'news',
      mode: 'latest',
      limit: 3,
      style: 'photo',
    },
  },
  {
    id: 507,
    type: 'tiptap',
    json_content: tiptapDoc([]),
    html: '<p>Paprastas teksto blokas tarp juostų nenaudoja atskiro fono ir nekeičia gretimų juostų kaitaliojimosi tvarkos.</p>',
    options: { width: 'prose' },
  },
  {
    id: 508,
    type: 'number-stat-section',
    json_content: [
      { endNumber: 16, label: 'padalinių' },
      { endNumber: 42, label: 'iniciatyvų', showPlus: true },
      { endNumber: 320, label: 'studentų atstovų' },
    ],
    options: { title: 'Skaičiai be fono juostos', presentation: 'plain', plainPadding: 'compact' },
  },
  {
    id: 509,
    type: 'event-list',
    json_content: {},
    options: {
      title: 'Artimiausi renginiai',
      eyebrow: 'Iš serverio',
      style: 'list',
      groupBy: 'none',
    },
  },
  {
    id: 510,
    type: 'section',
    json_content: {},
    options: {
      eyebrow: 'Tik antraštė',
      title: 'Iniciatyvos fakultetuose',
      subtitle: 'Šis skyrius turi wraps: none, todėl neapgaubia tolesnio bloko.',
      wraps: 'none',
      align: 'center',
    },
  },
  {
    id: 511,
    type: 'institution-list',
    json_content: { title: 'Studentų klubai ir projektai', eyebrow: 'PKP' },
    options: { typeSlug: 'pkp', tenantScope: 'all' },
  },
];

export const sectionWidthParts = publishedCompositionParts.slice(1, 5);

export const alternatingBandParts = [
  publishedCompositionParts[0]!,
  {
    id: 602,
    type: 'process-steps',
    json_content: [
      { title: 'Pasirink sritį', text: 'Akademiniai, socialiniai arba bendruomenės projektai.' },
      { title: 'Susisiek su padaliniu', text: 'Parašyk savo fakulteto komandai.' },
      { title: 'Įsitrauk į darbus', text: 'Pirmą mėnesį padeda patyręs mentorius.' },
    ],
    options: { title: 'Antroji juosta (tonuota)', eyebrow: 'Juosta 2', columns: 3, align: 'start' },
  },
  publishedCompositionParts[7]!,
  {
    id: 604,
    type: 'hero',
    json_content: {
      eyebrow: 'Trečioji juosta (grįžta į pagrindinį foną)',
      title: 'Plain blokas tarp juostų kaitaliojimosi nesugadina',
      description:
        'Skaičių juosta aukščiau pažymėta presentation: plain, todėl šis blokas lieka trečiasis eilėje.',
      imageSrc: '',
      imageAlt: '',
      buttons: [{ text: 'Sužinoti daugiau', link: '#', variant: 'outline' }],
    },
    options: { variant: 'centered' },
  },
];

export const filterPopoverOptions: FilterOption[] = [
  { value: 'vusa', label: 'VU SA', count: 14 },
  { value: 'mif', label: 'VU SA MIF', count: 9 },
  { value: 'fsf', label: 'VU SA FsF', count: 6 },
  { value: 'filf', label: 'VU SA FilF', count: 5 },
  { value: 'if', label: 'VU SA IF', count: 4 },
  { value: 'tf', label: 'VU SA TF', count: 3 },
  { value: 'mf', label: 'VU SA MF', count: 2 },
];
