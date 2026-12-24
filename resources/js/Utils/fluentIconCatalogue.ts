export type IconStyle = 'regular' | 'filled';

export interface IconEntry {
  /** The name without size and style: `people-team`. */
  base: string;
  label: string;
  /** Lithuanian words that find it. */
  keywords?: string;
  /** Full names by style, at the size closest to the one shown in menus. */
  names: Partial<Record<IconStyle, string>>;
}

const NAME = /^(.+)-(\d+)-(regular|filled)$/;
const PREFERRED_SIZE = 20;

export function parseIconName(name: string): { base: string; size: number; style: IconStyle } | null {
  const match = NAME.exec(name);

  return match ? { base: match[1]!, size: Number(match[2]), style: match[3] as IconStyle } : null;
}

export function iconLabel(name: string): string {
  const words = (parseIconName(name)?.base ?? name).replaceAll('-', ' ');

  return words.charAt(0).toUpperCase() + words.slice(1);
}

/** Lithuanian search words for the icons a menu usually needs; these also come first before any search. */
const COMMON_ICONS: Record<string, string> = {
  'home': 'pradžia namai',
  'info': 'informacija apie',
  'question-circle': 'klausimas duk pagalba',
  'calendar': 'kalendorius renginiai data',
  'news': 'naujienos leidinys laikraštis',
  'document': 'dokumentas failas',
  'folder': 'aplankas dokumentai',
  'people': 'žmonės nariai',
  'people-team': 'komanda žmonės',
  'people-community': 'bendruomenė žmonės',
  'person': 'žmogus asmuo',
  'contact-card': 'kontaktai vizitinė',
  'hat-graduation': 'studijos mokslas absolventai',
  'book': 'knyga studijos',
  'library': 'biblioteka knygos',
  'building': 'pastatas padalinys',
  'building-bank': 'universitetas fakultetas bankas',
  'globe': 'pasaulis tarptautiškumas užsienis',
  'map': 'žemėlapis',
  'location': 'vieta adresas',
  'chat': 'pokalbis žinutė',
  'mail': 'paštas laiškas',
  'call': 'telefonas skambutis',
  'heart': 'širdis savijauta',
  'star': 'žvaigždė svarbu',
  'handshake': 'partneriai susitarimas',
  'money': 'pinigai stipendijos finansai',
  'gift': 'dovana parama',
  'megaphone': 'skelbimas pranešimas',
  'lightbulb': 'idėja iniciatyva',
  'trophy': 'apdovanojimas konkursas',
  'vote': 'balsavimas rinkimai',
  'shield': 'apsauga saugumas',
  'scales': 'teisės etika',
  'briefcase': 'darbas karjera praktika',
  'vehicle-car': 'automobilis parkavimas stovėjimas',
  'food': 'maistas valgykla',
  'tent': 'stovykla palapinė',
  'backpack': 'pirmakursiai kuprinė',
  'bed': 'bendrabutis lova',
  'link': 'nuoroda',
  'form': 'forma anketa registracija',
};

/** Folds ~20 000 names (every size and style) into one entry per icon. */
export function groupIcons(names: string[]): IconEntry[] {
  const entries = new Map<string, IconEntry & { sizes: Partial<Record<IconStyle, number>> }>();

  for (const name of names) {
    const icon = parseIconName(name);
    if (!icon) {
      continue;
    }

    const entry = entries.get(icon.base)
      ?? { base: icon.base, label: iconLabel(name), keywords: COMMON_ICONS[icon.base], names: {}, sizes: {} };
    const current = entry.sizes[icon.style];

    if (current === undefined || Math.abs(icon.size - PREFERRED_SIZE) < Math.abs(current - PREFERRED_SIZE)) {
      entry.names[icon.style] = name;
      entry.sizes[icon.style] = icon.size;
    }
    entries.set(icon.base, entry);
  }

  return [...entries.values()].map(({ sizes: _, ...entry }) => entry);
}

const fold = (text: string) => text.toLocaleLowerCase('lt').normalize('NFD').replaceAll(/\p{M}/gu, '');

/** Common icons for a blank search; otherwise matches, with a word that starts the same first. */
export function searchIcons(entries: IconEntry[], query: string): IconEntry[] {
  const term = fold(query.trim()).replaceAll('-', ' ');

  if (!term) {
    const byBase = new Map(entries.map(entry => [entry.base, entry]));

    const common = Object.keys(COMMON_ICONS).flatMap(base => byBase.get(base) ?? []);

    return [...common, ...entries.filter(entry => !(entry.base in COMMON_ICONS))];
  }

  const rank = (entry: IconEntry) => {
    const text = fold(`${entry.label} ${entry.keywords ?? ''}`);
    if (!text.includes(term)) {
      return -1;
    }
    if (fold(entry.label) === term) {
      return 0;
    }
    return ` ${text}`.includes(` ${term}`) ? (entry.keywords ? 1 : 2) : 3;
  };

  return entries
    .map(entry => ({ entry, order: rank(entry) }))
    .filter(({ order }) => order >= 0)
    .sort((a, b) => a.order - b.order || a.entry.label.length - b.entry.label.length)
    .map(({ entry }) => entry);
}

let catalogue: Promise<IconEntry[]> | null = null;

/** One request per page load; a failed one is forgotten, so opening the picker again retries. */
export function loadIcons(): Promise<IconEntry[]> {
  catalogue ??= fetch('https://api.iconify.design/collection?prefix=fluent')
    .then(response => response.json() as Promise<{ uncategorized?: string[] }>)
    .then(data => groupIcons(data.uncategorized ?? []))
    .catch(() => [])
    .then((icons) => {
      if (icons.length === 0) {
        catalogue = null;
      }
      return icons;
    });

  return catalogue;
}
