/**
 * The guide's single ordered outline: the VitePress sidebar and the PDF build
 * (`docs/pdf/build.ts`) both walk it, so the site and the PDF never disagree on order.
 * Workspace chapters mirror `AdminNavigationCatalog` and `lang/admin/lt/shell.php`.
 */

export interface GuidePage {
  text: string;
  /** Site path without the `/docs` base; a trailing `/` means `index.md`. */
  link: string;
}

export interface GuideChapter {
  text: string;
  description?: string;
  /** The chapter's own `index.md`, shown before its pages. */
  index?: string;
  pages: GuidePage[];
  /** Chapters without a divider page in the PDF (the intro). */
  noPartPage?: boolean;
}

export const guide: GuideChapter[] = [
  {
    text: 'Pradžia',
    noPartPage: true,
    pages: [
      { text: 'Įvadas', link: '/ivadas' },
      { text: 'Sąvokos', link: '/savokos' },
    ],
  },
  {
    text: 'Darbų eigos',
    description: 'Dažniausi darbai žingsnis po žingsnio',
    index: '/darbai',
    pages: [
      { text: 'Pirma administratoriaus diena', link: '/darbu-eigos/pirma-administratoriaus-diena' },
      { text: 'Pareigų perdavimas', link: '/darbu-eigos/pareigu-perdavimas' },
      { text: 'Nario pridėjimas', link: '/darbu-eigos/nario-pridejimas' },
      { text: 'Posėdžio fiksavimas', link: '/darbu-eigos/posedzio-fiksavimas' },
      { text: 'Perduotas klausimas', link: '/darbu-eigos/perduotas-klausimas' },
      { text: 'Daikto skolinimas', link: '/darbu-eigos/daikto-skolinimas' },
      { text: 'Naujienos skelbimas', link: '/darbu-eigos/naujienos-skelbimas' },
    ],
  },
  {
    text: 'Pagrindai',
    description: 'Kaip sudaryta platforma, kas yra padaliniai, pareigybės ir teisės',
    pages: [
      { text: 'Platforma', link: '/pagrindai/platforma' },
      { text: 'Padaliniai ir pareigybės', link: '/pagrindai/padaliniai-ir-pareigybes' },
      { text: 'Teisės', link: '/pagrindai/teises' },
      { text: 'Kaip suteikiamos atsakomybės', link: '/pagrindai/atsakomybes' },
      { text: 'Pranešimai', link: '/pagrindai/pranesimai' },
    ],
  },
  {
    text: 'Mano',
    description: 'Tavo darbai, užduotys ir pranešimai',
    index: '/mano/',
    pages: [
      { text: 'Užduotys', link: '/mano/uzduotys' },
      { text: 'Pranešimai', link: '/mano/pranesimai' },
      { text: 'Paskyra ir prieiga', link: '/mano/paskyra-ir-prieiga' },
    ],
  },
  {
    text: 'ViSAK',
    description: 'Posėdžiai, institucijos, darbotvarkės',
    index: '/visak/',
    pages: [
      { text: 'Apžvalga', link: '/visak/apzvalga' },
      { text: 'Padalinių apžvalga', link: '/visak/padaliniai' },
      { text: 'Atstovo puslapis', link: '/visak/atstovai' },
      { text: 'Padalinių užduotys', link: '/visak/uzduociu-suvestine' },
      { text: 'Posėdžiai', link: '/visak/posedziai' },
      { text: 'Darbotvarkės klausimai', link: '/visak/darbotvarkes-klausimai' },
      { text: 'Institucijos', link: '/visak/institucijos' },
      { text: 'Veiklos užklausos', link: '/visak/veiklos-uzklausos' },
      { text: 'Problemos', link: '/visak/problemos' },
      { text: 'Dokumentai', link: '/visak/dokumentai' },
      { text: 'Įrašų failai', link: '/visak/failai' },
      { text: 'Institucijų grafas', link: '/visak/instituciju-grafas' },
      { text: 'Komentarai', link: '/visak/komentarai' },
    ],
  },
  {
    text: 'Rezervacijos',
    description: 'Įrangos ir daiktų skolinimas',
    index: '/rezervacijos/',
    pages: [
      { text: 'Rezervacijos', link: '/rezervacijos/rezervacijos' },
      { text: 'Ištekliai', link: '/rezervacijos/istekliai' },
      { text: 'Kategorijos', link: '/rezervacijos/kategorijos' },
    ],
  },
  {
    text: 'Svetainė',
    description: 'Puslapiai, naujienos, renginiai',
    index: '/svetaine/',
    pages: [
      { text: 'Puslapiai', link: '/svetaine/puslapiai' },
      { text: 'Naujienos', link: '/svetaine/naujienos' },
      { text: 'Kalendorius', link: '/svetaine/kalendorius' },
      { text: 'Baneriai', link: '/svetaine/baneriai' },
      { text: 'Navigacija', link: '/svetaine/navigacija' },
      { text: 'Greitosios nuorodos', link: '/svetaine/greitosios-nuorodos' },
      { text: 'Renginių tipai', link: '/svetaine/renginiu-tipai' },
      { text: 'Žymos', link: '/svetaine/zymos' },
      { text: 'Failai', link: '/svetaine/failai' },
      { text: 'Studijų rinkiniai', link: '/svetaine/studiju-rinkiniai' },
    ],
  },
  {
    text: 'Organizacija',
    description: 'Nariai, pareigybės, padaliniai',
    index: '/organizacija/',
    pages: [
      { text: 'Nariai', link: '/organizacija/nariai' },
      { text: 'Pareigybės', link: '/organizacija/pareigybes' },
      { text: 'Pareigybių istorija', link: '/organizacija/pareigybiu-istorija' },
      { text: 'Pareigybių atnaujinimas', link: '/organizacija/pareigybiu-atnaujinimas' },
      { text: 'Laikotarpių tvarkyklė', link: '/visak/pareigybiu-laikotarpiai' },
      { text: 'Padaliniai', link: '/organizacija/padaliniai' },
      { text: 'Studijų programos', link: '/organizacija/studiju-programos' },
      { text: 'Konferencijos', link: '/organizacija/konferencijos' },
      { text: 'Formos ir registracijos', link: '/organizacija/formos-ir-registracijos' },
      { text: 'Apklausos', link: '/organizacija/apklausos' },
    ],
  },
  {
    text: 'Sistema',
    description: 'Tik pagrindiniams administratoriams: atsakomybės, leidimai, nustatymai',
    index: '/sistema/',
    pages: [
      { text: 'Atsakomybių tvarkymas', link: '/sistema/roles-ir-leidimai' },
      { text: 'Tipai ir kategorijos', link: '/sistema/tipai' },
      { text: 'Ryšiai', link: '/sistema/rysiai' },
      { text: 'Nustatymai', link: '/sistema/nustatymai' },
      { text: 'Serverio darbai', link: '/sistema/serverio-darbai' },
      { text: 'Sistemos būsena', link: '/sistema/sistemos-busena' },
      { text: 'Laiškų eilė', link: '/sistema/laisku-eile' },
      { text: 'Pagalbos užklausos', link: '/sistema/pagalbos-uzklausos' },
      { text: 'SharePoint integracija', link: '/sistema/sharepoint' },
    ],
  },
  {
    text: 'Bandomosios funkcijos',
    description: 'Šiuo metu testuojamos funkcijos: Wiki ir tikslai',
    pages: [
      { text: 'Wiki', link: '/wiki/' },
      { text: 'Wiki įrašai', link: '/wiki/straipsniai' },
      { text: 'Mokymosi kelias', link: '/wiki/kelias' },
      { text: 'Mokymai', link: '/wiki/mokymai' },
      { text: 'Tikslai (bandomoji)', link: '/visak/tikslai' },
    ],
  },
];

/** Developer onboarding: in the web sidebar only, kept out of `guide` so the user-guide PDF skips it. */
export const developerGuide: GuideChapter = {
  text: 'Kūrėjams',
  description: 'Kaip užklausa keliauja per Laravel ir Vue',
  index: '/kurejams/',
  pages: [
    { text: 'Užklausos kelias', link: '/kurejams/uzklausos-kelias' },
    { text: 'Pavyzdys: renginys', link: '/kurejams/pavyzdys-renginys' },
    { text: 'Pirmas pakeitimas', link: '/kurejams/pirmas-pakeitimas' },
    { text: 'Apklausų sistema', link: '/kurejams/apklausu-sistema' },
  ],
};

export const pdfFileName = 'vusa-lt-gidas.pdf';

/** `/rezervacijos/` → `rezervacijos/index.md`, `/ivadas` → `ivadas.md`. */
export function sourceFile(link: string): string {
  const path = link.replace(/^\//, '');

  return path === '' || path.endsWith('/') ? `${path}index.md` : `${path}.md`;
}
