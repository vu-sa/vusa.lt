import { readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';

import { describe, expect, it } from 'vite-plus/test';

import { taxonomy } from '../../../../.storybook/taxonomy';

/** The rules in `.storybook/CLAUDE.md` that a script can check. */
const ROOT = path.resolve(__dirname, '../..');
const MAX_ENTRIES = 12;
const MAX_VISIBLE_STORIES = 12;

/** Token sheets, Blade markup and grouped sheets have no single component. */
const WITHOUT_COMPONENT = [
  'Components/Brand/TurtleLoader.stories.ts',
  'Components/DutyUserWizard/DutyUserWizard.stories.ts',
  'Components/Patterns/Surfaces.stories.ts',
  'Pages/Admin/Representation/AgendaItemHandoff.stories.ts',
  'Pages/Admin/Reservations/BorrowItem.stories.ts',
];

/** Each story there is a different component. */
const LONG_FILES = ['Components/Public/Base/Primitives.stories.ts'];

/** Shared parts seen only inside other stories, if at all. Only ever shorten this list. */
const WITHOUT_STORY = [
  'Components/Patterns/ChangeMark.vue',
  'Components/Patterns/ContextFact.vue',
  'Components/Patterns/ContextFacts.vue',
  'Components/Patterns/DateBadge.vue',
  'Components/Patterns/EntityLinkCard.vue',
  'Components/Patterns/FieldHistoryDisclosure.vue',
  'Components/Patterns/FillActionButton.vue',
  'Components/Patterns/FormCallout.vue',
  'Components/Patterns/FormDangerZone.vue',
  'Components/Patterns/FormFillActions.vue',
  'Components/Patterns/FormRequiredNote.vue',
  'Components/Patterns/FormSection.vue',
  'Components/Patterns/FormSegmentedControl.vue',
  'Components/Patterns/InfoHint.vue',
  'Components/Patterns/ModelTimestamps.vue',
  'Components/Patterns/OverviewStatusList.vue',
  'Components/Patterns/SectionCard.vue',
  'Components/Patterns/SectionHeaderAction.vue',
  'Components/Shared/CopyToClipboardButton.vue',
  'Components/Shared/FadeTransition.vue',
  'Components/Shared/FilterToggle.vue',
  'Components/Shared/StagingWatermark.vue',
  'Components/Brand/EyebrowLabel.vue',
  'Components/Brand/TagChip.vue',
];

/** `ui/` folders shown in another component's story file, which must exist. */
const UI_COVERED_BY: Record<string, string> = {
  'alert-dialog': 'Components/ui/dialog/Dialog.stories.ts',
  badge: 'Components/ui/button/ButtonsAndBadges.stories.ts',
  calendar: 'Components/AdminForms/DatePickers.stories.ts',
  collapsible: 'Components/ui/accordion/Expandable.stories.ts',
  combobox: 'Components/ui/single-select/Selects.stories.ts',
  command: 'Components/CommandPalette/AdminCommandPalette.stories.ts',
  'date-picker': 'Components/AdminForms/DatePickers.stories.ts',
  'field-resize': 'Components/ui/input/TextInputs.stories.ts',
  'hover-card': 'Components/ui/dropdown-menu/MenusAndPopovers.stories.ts',
  label: 'Components/ui/checkbox/Choices.stories.ts',
  menu: 'Components/ui/dropdown-menu/Menus.stories.ts',
  'multi-select': 'Components/ui/single-select/Selects.stories.ts',
  'native-select': 'Components/ui/checkbox/Choices.stories.ts',
  'navigation-menu': 'Components/Public/Layouts/Chrome.stories.ts',
  'picker-field': 'Components/AdminForms/DatePickers.stories.ts',
  popover: 'Components/ui/dropdown-menu/MenusAndPopovers.stories.ts',
  'radio-group': 'Components/ui/checkbox/Choices.stories.ts',
  'range-calendar': 'Components/AdminForms/DatePickers.stories.ts',
  select: 'Components/ui/checkbox/Choices.stories.ts',
  skeleton: 'Components/Patterns/Skeletons.stories.ts',
  switch: 'Components/ui/checkbox/Choices.stories.ts',
  table: 'Components/ui/data-table/TableCells.stories.ts',
  tabs: 'Components/ui/card/CardsAndTabs.stories.ts',
  textarea: 'Components/ui/input/TextInputs.stories.ts',
  'time-picker': 'Components/AdminForms/DatePickers.stories.ts',
  tooltip: 'Components/ui/dropdown-menu/MenusAndPopovers.stories.ts',
};

/** `ui/` folders with one or two users, or nothing to show on their own. Only ever shorten this list. */
const UI_WITHOUT_STORY = [
  'button-group',
  'pagination',
  'scroll-area',
  'separator',
  'stepper',
  'toggle',
  'toggle-group',
];

const filesUnder = (directory: string, suffix: string) =>
  readdirSync(path.join(ROOT, directory), { recursive: true, encoding: 'utf8' })
    .filter((file) => file.endsWith(suffix))
    .map((file) => path.posix.join(directory, file))
    .sort();

const files = filesUnder('.', '.stories.ts').map((file) => {
  const source = readFileSync(path.join(ROOT, file), 'utf8');
  const meta = source.slice(
    source.search(/^const meta = /m),
    source.search(/^export default meta/m),
  );
  const stories = source
    .split(/^(?=export const )/m)
    .slice(1)
    .map((block) => ({
      name: block.match(/^export const (\w+)/)![1]!,
      hidden: /tags: \[[^\]]*'(variant|dark-check)'/.test(block),
      darkCheck: /tags: \[[^\]]*'dark-check'/.test(block),
    }));

  return { file, source, meta, stories, title: meta.match(/^ {2}title: '([^']+)'/m)?.[1] };
});

const failing = (check: (story: (typeof files)[number]) => boolean) =>
  files.filter(check).map(({ file }) => file);

const entries = Object.entries(taxonomy).flatMap(([root, groups]) =>
  Object.entries(groups).flatMap(([group, { entries }]) =>
    entries.map((entry) => `${root}/${group}/${entry}`),
  ),
);

describe('story conventions', () => {
  it('files every story under an entry of .storybook/taxonomy.ts, one file each', () => {
    expect(files.map(({ title, file }) => title ?? `no literal title: ${file}`).sort()).toEqual(
      [...entries].sort(),
    );
  });

  it('keeps groups short enough to scan', () => {
    const long = Object.values(taxonomy)
      .flatMap((groups) => Object.entries(groups))
      .filter(([, { entries }]) => entries.length > MAX_ENTRIES);

    expect(long.map(([group]) => group)).toEqual([]);
  });

  it('writes entries in sentence case, not as component names', () => {
    expect(entries.filter((entry) => /\/[A-Z][a-z]+[A-Z][a-z]+[^/]*$/.test(entry))).toEqual([]);
  });

  it('shows at most twelve stories per file; the rest are tagged `variant`', () => {
    expect(
      failing(
        ({ file, stories }) =>
          !LONG_FILES.includes(file) &&
          stories.filter(({ hidden }) => !hidden).length > MAX_VISIBLE_STORIES,
      ),
    ).toEqual([]);
  });

  it('keeps record Docs to six representative stories', () => {
    const records = files.filter(({ meta }) => meta.includes(`tags: ['record-page']`));
    expect(records.length).toBeGreaterThan(0);
    expect(
      records.filter(({ stories }) => stories.filter(({ hidden }) => !hidden).length > 6),
    ).toEqual([]);
  });

  it('describes every component above its meta', () => {
    expect(failing(({ source }) => !/\*\/\nconst meta = /.test(source))).toEqual([]);
  });

  it('names the component the docs are generated from', () => {
    expect(failing(({ meta }) => !/^ {2}(component\b|\.\.\.recordPageMeta\()/m.test(meta))).toEqual(
      [...WITHOUT_COMPONENT].sort(),
    );
  });

  it('names dark checks `DarkCheck` or `<State>DarkCheck`', () => {
    const misnamed = files.flatMap(({ file, stories }) =>
      stories
        .filter(({ name, darkCheck }) => darkCheck !== name.endsWith('DarkCheck'))
        .map(({ name }) => `${file}: ${name}`),
    );

    expect(misnamed).toEqual([]);
  });

  it('has a story for every shared part', () => {
    const imported = files.map(({ source }) => source).join('\n');
    const missing = [
      'Components/Patterns',
      'Components/Shared',
      'Components/Brand',
      'Components/Public/Base',
    ]
      .flatMap((directory) => filesUnder(directory, '.vue'))
      .filter((file) => !new RegExp(`/${path.basename(file, '.vue')}\\.vue'`).test(imported));

    expect(missing.sort()).toEqual([...WITHOUT_STORY].sort());
  });

  it('has a story for every `ui/` component, its own or one that shows it', () => {
    const withoutOwn = readdirSync(path.join(ROOT, 'Components/ui'), { withFileTypes: true })
      .filter((entry) => entry.isDirectory())
      .map(({ name }) => name)
      .filter((name) => !files.some(({ file }) => file.startsWith(`Components/ui/${name}/`)));

    expect(withoutOwn.sort()).toEqual([...Object.keys(UI_COVERED_BY), ...UI_WITHOUT_STORY].sort());
    expect(
      Object.values(UI_COVERED_BY).filter((story) => !files.some(({ file }) => file === story)),
    ).toEqual([]);
  });
});
