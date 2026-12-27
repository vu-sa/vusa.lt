import { expect, within } from 'storybook/test';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { formImage, institutionTypes, scopedInstitutionTypes, studyPrograms, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import InstitutionForm from './InstitutionForm.vue';

const people = ['Ieva Petrauskaitė', 'Jonas Kazlauskas', 'Gabija Stankutė', 'Lukas Žukauskas', 'Emilija Balčiūnaitė', 'Matas Urbonas']
  .map((name, index) => ({ id: `user-${index}`, name, pivot: { id: `term-${index}`, start_date: '2026-09-01' } })) as never[];

const duties = ['Pirmininkas', 'Pirmininko pavaduotojas', 'Sekretorius', 'Narys', 'Stebėtojas', 'Studentų atstovas', 'Koordinatorius']
  .map((name, index) => ({ id: `duty-${index}`, name, can_view: true, current_users: people.slice(0, [1, 2, 1, 6, 0, 3, 1][index]) }));

/** Edits an institution's own attributes. Duties are listed here and reordered on the record. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Institutions/Institution form',
  component: InstitutionForm,
  globals: { surface: 'admin' },
  args: {
    institution: { id: 'inst-1', name: { lt: 'VU Senatas', en: 'VU Senate' }, is_active: true, tenant_id: 1, types: [] } as never,
    institutionTypes: institutionTypes as never,
    assignableTenants: tenants as never,
    duties,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    institution: { name: { lt: '', en: '' }, is_active: true, tenant_id: null, types: [] } as never,
    aliasBaseUrls: Object.fromEntries(tenants.map(tenant => [
      tenant.id,
      `https://${tenant.type === 'pagrindinis' || tenant.type === 'pkp' ? 'www' : tenant.alias}.vusa.lt/lt/kontaktai`,
    ])),
    duties: [],
    rememberKey: 'CreateInstitution',
  },
});

export const WithDuties = meta.story();

/** A body VU SA runs itself also has contacts and images, all shown on vusa.lt. */
export const WithContacts = meta.story({
  args: {
    institution: {
      id: 'inst-8',
      name: text('VU SA MIF', 'VU SR MIF'),
      short_name: text('MIF', 'MIF'),
      description: text('<p>Atstovauja Matematikos ir informatikos fakulteto studentams.</p>'),
      address: text('Naugarduko g. 24, Vilnius', 'Naugarduko St. 24, Vilnius'),
      working_hours: text('I–IV 10.00–16.00\nV 10.00–14.00', 'Mon–Thu 10:00–16:00\nFri 10:00–14:00'),
      email: 'mif@vusa.lt',
      phone: '+370 600 00000',
      website: 'https://mif.vusa.lt',
      facebook_url: 'https://www.facebook.com/vusamif',
      instagram_url: 'https://www.instagram.com/vusamif',
      image_media: formImage,
      logo_media: formImage,
      is_active: true,
      tenant_id: 3,
      types: [5],
      ...timestamps,
    } as never,
    institutionTypes: scopedInstitutionTypes as never,
  },
  play: async ({ canvas }) => {
    const logo = canvas.getByTestId('institution-logo-upload');
    const actions = logo.querySelector<HTMLElement>('[data-slot="image-upload-actions"]')!;
    const preview = within(logo).getByRole('img');
    await expect(getComputedStyle(actions).opacity).toBe('1');
    await expect(actions.getBoundingClientRect().top).toBeGreaterThanOrEqual(preview.getBoundingClientRect().bottom);
    await expect(within(actions).getByRole('button', { name: 'Pakeisti' })).toBeVisible();
  },
});

/** A committee looks after study programmes, picked beside its type. */
export const Committee = meta.story({
  args: {
    institution: { id: 'inst-3', name: text('Informatikos SPK', 'Informatics SPC'), is_active: true, tenant_id: 3, types: [3], study_programs: [{ id: 'program-1' }], ...timestamps } as never,
    institutionTypes: scopedInstitutionTypes as never,
    committeeTypeIds: [3],
    studyPrograms: studyPrograms.map(program => ({ ...program, tenant: 'VU SA MIF' })),
    duties: duties.slice(0, 3),
  },
});

/** Choosing "Nebeveikianti" says what ends with it before anything is saved. */
export const Deactivation = meta.story({
  args: {
    deactivation: { endingCount: 4, blockers: [{ duty: 'Sekretorius', startDate: '2027-02-01' }], effectiveEndDate: '2026-12-24' },
  },
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Nebeveikianti' }));
    await expect(await canvas.findByTestId('institution-deactivation-warning')).toBeVisible();
  },
});

export const Phone = WithDuties.extend({ ...phoneStory });
