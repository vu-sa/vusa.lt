import { mount } from '@vue/test-utils';
import { router } from '@inertiajs/vue3';
import { describe, it, expect, vi } from 'vitest';
import { defineComponent, h, nextTick, ref } from 'vue';

import FormPage from '@/Components/Layouts/FormPage.vue';
import { SHELL_FORM_BAR_ID, SHELL_MOBILE_ACTIONS_ID, createShellFocusProvider, type ShellFocusContext } from '@/Composables/useShellFocus';
import { ModelEnum } from '@/Types/enums';

describe('FormPage.vue', () => {
  const stubs = {
    AdminContentPage: { template: '<div><slot /></div>' },
    EntityTypeMark: { template: '<div data-testid="entity-type-mark" />' },
  };

  it('renders rich title and bar slots while keeping the plain browser title', () => {
    const wrapper = mount(FormPage, {
      props: { title: 'Koordinatorius' },
      slots: { 'title': '<span data-testid="rich-title">Koordinatorė</span>', 'bar-title': '<span>Koordinatorė</span>' },
      global: { stubs },
    });

    expect(wrapper.get('h1 [data-testid="rich-title"]').text()).toBe('Koordinatorė');
    expect(wrapper.get('h1').classes()).toContain('u-display');
    expect(wrapper.get('[data-testid="form-page-bar-title"]').text()).toBe('Koordinatorė');
    expect(wrapper.get('title').text()).toContain('Koordinatorius');
    wrapper.unmount();
  });

  it('renders form header with title, lead, and entity type mark', () => {
    const wrapper = mount(FormPage, {
      props: {
        title: 'Pareigybės forma',
        lead: 'Sukurk naują pareigybę',
        entityType: ModelEnum.DUTY,
        backHref: '/mano/duties',
        backLabel: 'Pareigybės',
      },
      slots: {
        default: '<div data-testid="form-content">Fields</div>',
      },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('Pareigybės forma');
    expect(wrapper.text()).toContain('Sukurk naują pareigybę');
    expect(wrapper.find('[data-testid="entity-type-mark"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="form-content"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Pareigybės');
  });

  it('renders standard required note when requiredNote prop is set', () => {
    const wrapper = mount(FormPage, {
      props: {
        title: 'Pareigybės forma',
        requiredNote: true,
      },
      slots: { default: '<div>Fields</div>' },
      global: { stubs },
    });

    const note = wrapper.find('[data-testid="form-page-required-note"]');
    expect(note.exists()).toBe(true);
    expect(note.classes()).toContain('border-l');
    expect(note.text()).toBe('forms.required_note');
  });

  it('omits the required note by default and reacts to the form opting out', async () => {
    const wrapper = mount(FormPage, {
      props: { title: 'Forma' },
      global: { stubs },
    });

    expect(wrapper.find('[data-testid="form-page-required-note"]').exists()).toBe(false);
    await wrapper.setProps({ requiredNote: true });
    expect(wrapper.find('[data-testid="form-page-required-note"]').exists()).toBe(true);
    await wrapper.setProps({ requiredNote: false });
    expect(wrapper.find('[data-testid="form-page-required-note"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('supports custom required guidance and a slot override without duplicate notes', async () => {
    const wrapper = mount(FormPage, {
      props: { title: 'Forma', requiredNote: 'Custom guidance' },
      global: { stubs },
    });
    expect(wrapper.get('[data-testid="form-page-required-note"]').text()).toBe('Custom guidance');
    wrapper.unmount();

    const slotted = mount(FormPage, {
      props: { title: 'Forma', requiredNote: true },
      slots: { 'required-note': '<p>Slot guidance</p>' },
      global: { stubs },
    });
    expect(slotted.text()).toContain('Slot guidance');
    expect(slotted.find('[data-testid="form-page-required-note"]').exists()).toBe(false);
    slotted.unmount();
  });

  it('displays sticky save bar with save button and status indicator', () => {
    const wrapper = mount(FormPage, {
      props: {
        title: 'Test Form',
        dirty: true,
        saveLabel: 'Išsaugoti pakeitimus',
      },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('Neišsaugota');
    expect(wrapper.text()).toContain('Išsaugoti pakeitimus');
  });

  it('renders validation error summary when errors prop is populated', () => {
    const wrapper = mount(FormPage, {
      props: {
        title: 'Test Form',
        errors: {
          name: 'Pavadinimas yra privalomas',
          email: 'Neteisingas el. pašto formatas',
        },
      },
      global: { stubs },
    });

    expect(wrapper.find('[role="alert"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Pavadinimas yra privalomas');
    expect(wrapper.text()).toContain('Neteisingas el. pašto formatas');
  });

  it('emits update:locale on language button click', async () => {
    const wrapper = mount(FormPage, {
      props: {
        title: 'Test Form',
        locale: 'lt',
        availableLocales: ['lt', 'en'],
      },
      global: { stubs },
    });

    const enButton = wrapper.findAll('button').find(b => b.text().includes('EN'));
    await enButton?.trigger('click');

    expect(wrapper.emitted('update:locale')).toEqual([['en']]);
  });

  it('shows no language switch unless the form opts in', () => {
    const wrapper = mount(FormPage, {
      props: { title: 'Test Form' },
      global: { stubs },
    });

    expect(wrapper.find('[role="group"][aria-label="Kalba"]').exists()).toBe(false);
  });

  it('keeps the missing-translation notice in place across languages, so the form never shifts', async () => {
    const wrapper = mount(FormPage, {
      props: { title: 'Išteklius', locale: 'lt', availableLocales: ['lt', 'en'], missingLocaleCounts: { lt: 0, en: 2 } },
      global: { stubs },
    });
    const notice = () => wrapper.get('[data-testid="form-locale-missing"]');

    expect(wrapper.get('[role="group"]').classes()).toContain('h-11');
    expect(notice().classes()).toContain('h-11');
    expect(notice().classes()).toContain('pointer-coarse:h-12');
    expect(notice().classes()).toContain('invisible');
    expect(notice().attributes('aria-hidden')).toBe('true');

    await wrapper.setProps({ locale: 'en' });

    expect(notice().classes()).not.toContain('invisible');
    expect(notice().attributes('aria-hidden')).toBe('false');
  });

  describe('editing state', () => {
    it('says it is editing, and offers a saved state only for an existing record', () => {
      const edit = mount(FormPage, { props: { title: 'Pareigybė' }, global: { stubs } });
      const create = mount(FormPage, { props: { title: 'Nauja pareigybė', mode: 'create' }, global: { stubs } });

      expect(edit.find('[data-testid="form-page-eyebrow"]').text()).toBe('Redaguoji');
      expect(edit.text()).toContain('Visi pakeitimai išsaugoti');

      expect(create.find('[data-testid="form-page-eyebrow"]').text()).toBe('Kuri naują');
      expect(create.text()).not.toContain('Visi pakeitimai išsaugoti');
    });

    it('still shows unsaved changes on a create form', () => {
      const wrapper = mount(FormPage, { props: { title: 'Nauja', mode: 'create', dirty: true }, global: { stubs } });

      expect(wrapper.text()).toContain('Neišsaugota');
    });

    it('renders view mode without save actions', () => {
      const wrapper = mount(FormPage, { props: { title: 'Renginys', mode: 'view' }, global: { stubs } });

      expect(wrapper.find('[data-testid="form-page-eyebrow"]').text()).toBe('Peržiūri');
      expect(wrapper.text()).not.toContain('common.save');
      expect(wrapper.text()).not.toContain('Visi pakeitimai išsaugoti');
    });

    it('ties the save button to the form so it submits without a click handler', () => {
      const wrapper = mount(FormPage, { props: { title: 'Forma' }, global: { stubs } });

      const formId = wrapper.find('form').attributes('id');
      const save = wrapper.findAll('button').find(b => b.text().includes('common.save'));

      expect(formId).toBeTruthy();
      expect(save?.attributes('form')).toBe(formId);
      expect(save?.attributes('type')).toBe('submit');
    });
  });

  describe('keyboard', () => {
    it('submits with Ctrl+Enter and with Cmd+Enter', async () => {
      const wrapper = mount(FormPage, { props: { title: 'Forma' }, global: { stubs }, attachTo: document.body });
      await nextTick(); // the shortcut listener attaches once the form ref is set
      const form = wrapper.find('form');

      await form.trigger('keydown', { key: 'Enter', ctrlKey: true });
      expect(wrapper.emitted('submit')).toHaveLength(1);

      form.element.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', metaKey: true, bubbles: true, cancelable: true }));
      expect(wrapper.emitted('submit')).toHaveLength(2);
      wrapper.unmount();
    });

    it('does not submit by keyboard while saving or disabled', async () => {
      const saving = mount(FormPage, { props: { title: 'Forma', processing: true }, global: { stubs }, attachTo: document.body });
      const disabled = mount(FormPage, { props: { title: 'Forma', disabled: true }, global: { stubs }, attachTo: document.body });
      await nextTick();

      await saving.find('form').trigger('keydown', { key: 'Enter', ctrlKey: true });
      await disabled.find('form').trigger('keydown', { key: 'Enter', ctrlKey: true });

      expect(saving.emitted('submit')).toBeUndefined();
      expect(disabled.emitted('submit')).toBeUndefined();
      saving.unmount();
      disabled.unmount();
    });

    it('does not submit by keyboard in view mode', async () => {
      const wrapper = mount(FormPage, { props: { title: 'Renginys', mode: 'view' }, global: { stubs }, attachTo: document.body });
      await nextTick();

      await wrapper.find('form').trigger('keydown', { key: 'Enter', ctrlKey: true });

      expect(wrapper.emitted('submit')).toBeUndefined();
      wrapper.unmount();
    });

    it('leaves the focused field, not the page, on Escape', async () => {
      const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
      const wrapper = mount(FormPage, {
        props: { title: 'Forma', backHref: '/mano/duties' },
        slots: { default: '<input id="field" />' },
        global: { stubs },
        attachTo: document.body,
      });
      await nextTick(); // the shortcut listener attaches once the form ref is set
      const field = wrapper.find('#field').element as HTMLInputElement;
      field.focus();

      await wrapper.find('#field').trigger('keydown', { key: 'Escape' });

      expect(document.activeElement).not.toBe(field);
      expect(visit).not.toHaveBeenCalled();
      visit.mockRestore();
      wrapper.unmount();
    });

    it('keeps focus in an open combobox so Escape only closes its list', async () => {
      const wrapper = mount(FormPage, {
        props: { title: 'Forma' },
        slots: { default: '<input id="field" role="combobox" aria-expanded="true" />' },
        global: { stubs },
        attachTo: document.body,
      });
      await nextTick();
      const field = wrapper.find('#field').element as HTMLInputElement;
      field.focus();

      await wrapper.find('#field').trigger('keydown', { key: 'Escape' });

      expect(document.activeElement).toBe(field);
      wrapper.unmount();
    });
  });

  describe('error summary', () => {
    it('links each message to its field, using a mapped id when the key differs', async () => {
      const target = document.createElement('input');
      target.id = 'duty-name';
      target.focus = vi.fn();
      target.scrollIntoView = vi.fn();
      document.body.appendChild(target);

      const wrapper = mount(FormPage, {
        props: {
          title: 'Forma',
          errors: { 'name.lt': 'Pavadinimas yra privalomas' },
          fieldIds: { 'name.lt': 'duty-name' },
        },
        global: { stubs },
      });

      await wrapper.find('[data-testid="form-page-errors"] button').trigger('click');

      expect(target.focus).toHaveBeenCalled();
      target.remove();
    });

    it('finds a control without an id through its label, past the buttons around it', async () => {
      const field = document.createElement('div');
      field.dataset.slot = 'form-field';
      field.innerHTML = '<label for="publish_time">Laikas</label><button>Kalendorius</button><input>';
      field.scrollIntoView = vi.fn();
      document.body.appendChild(field);
      const wrapper = mount(FormPage, {
        props: { title: 'Forma', errors: { publish_time: 'Nurodyk paskelbimo laiką.' } },
        global: { stubs },
      });

      await wrapper.find('[data-testid="form-page-errors"] button').trigger('click');

      expect(document.activeElement).toBe(field.querySelector('input'));
      field.remove();
    });

    it('switches to the language of the field a message is about', async () => {
      const wrapper = mount(FormPage, {
        props: { title: 'Forma', locale: 'lt', availableLocales: ['lt', 'en'], errors: { 'title.en': 'Įrašyk pavadinimą anglų kalba' } },
        global: { stubs },
      });

      await wrapper.find('[data-testid="form-page-errors"] button').trigger('click');

      expect(wrapper.emitted('update:locale')).toEqual([['en']]);
    });

    it('brings the summary into view and focuses it when errors first appear', async () => {
      const wrapper = mount(FormPage, { props: { title: 'Forma' }, global: { stubs }, attachTo: document.body });
      await nextTick(); // the shortcut listener attaches once the form ref is set

      await wrapper.setProps({ errors: { email: 'Neteisingas el. paštas' } });
      const summary = wrapper.find('[data-testid="form-page-errors"]').element as HTMLElement;
      summary.scrollIntoView = vi.fn();
      summary.focus = vi.fn();
      await wrapper.setProps({ errors: { email: 'Neteisingas el. paštas', name: 'Privalomas' } });
      await wrapper.vm.$nextTick();

      expect(summary.focus).toHaveBeenCalled();
      wrapper.unmount();
    });
  });

  describe('layout', () => {
    it('puts the aside next to the fields in a two-column form', () => {
      const wrapper = mount(FormPage, {
        props: { title: 'Puslapis' },
        slots: { default: '<div data-testid="main">Laukai</div>', aside: '<div data-testid="side">Paskelbimas</div>' },
        global: { stubs },
      });

      const form = wrapper.find('form');
      expect(form.classes()).toContain('lg:grid-cols-[1.6fr_1fr]');
      expect(form.find('[data-testid="form-page-aside"] [data-testid="side"]').exists()).toBe(true);
      expect(wrapper.attributes('class')).toContain('max-w-6xl');
    });

    it('stays a single column with vertical spacing between sections without an aside', () => {
      const wrapper = mount(FormPage, { props: { title: 'Forma' }, global: { stubs } });

      expect(wrapper.find('[data-testid="form-page-aside"]').exists()).toBe(false);
      expect(wrapper.find('form').classes()).not.toContain('lg:grid-cols-[1.6fr_1fr]');
      const main = wrapper.get('[data-slot="form-page-main"]');
      expect(main.classes()).toContain('flex-col');
      expect(main.classes()).toContain('gap-8');
      expect(main.classes()).not.toContain('contents');
    });

    it('closes a two-column form\'s aside with the record facts and the danger zone', () => {
      const wrapper = mount(FormPage, {
        props: { title: 'Puslapis', createdAt: '2026-01-02T10:00:00Z', updatedAt: '2026-02-03T10:00:00Z' },
        slots: {
          'aside': '<div data-testid="side">Paskelbimas</div>',
          'danger-zone': '<button data-testid="delete">Ištrinti</button>',
        },
        global: { stubs },
      });

      const aside = wrapper.find('[data-testid="form-page-aside"]');
      expect(aside.find('[data-testid="form-page-meta"]').text()).toContain('Sukurta');
      expect(aside.find('[data-testid="form-page-meta"]').text()).toContain('Atnaujinta');
      expect(aside.find('[data-testid="form-page-danger-zone"] [data-testid="delete"]').exists()).toBe(true);
      expect(wrapper.findAll('[data-testid="delete"]')).toHaveLength(1);
    });

    it('keeps the danger zone under the fields in a single-column form', () => {
      const wrapper = mount(FormPage, {
        props: { title: 'Forma' },
        slots: { 'danger-zone': '<button data-testid="delete">Ištrinti</button>' },
        global: { stubs },
      });

      expect(wrapper.find('form [data-testid="delete"]').exists()).toBe(true);
      expect(wrapper.find('[data-testid="form-page-meta"]').exists()).toBe(false);
    });

    it('titles the bar with the saved record and the heading with the edit', () => {
      const wrapper = mount(FormPage, {
        props: { title: 'Naujas pavadinimas', barTitle: 'Išsaugotas pavadinimas' },
        global: { stubs },
      });

      expect(wrapper.find('[data-testid="form-page-bar-title"]').text()).toBe('Išsaugotas pavadinimas');
      expect(wrapper.find('h1').text()).toBe('Naujas pavadinimas');
    });

    it('offers the public view and change history from props', () => {
      const wrapper = mount(FormPage, {
        props: { title: 'Puslapis', publicUrl: 'https://www.vusa.test/lt/puslapis', activitySubject: { type: 'page', id: 7 } },
        global: { stubs: { ...stubs, ActivityLogSheet: { props: ['subjectType', 'subjectId'], template: '<div data-testid="activity" :data-subject="`${subjectType}:${subjectId}`" />' } } },
      });

      const bar = wrapper.find('[data-testid="form-page-bar"]');
      expect(bar.find('a[href="https://www.vusa.test/lt/puslapis"]').text()).toContain('Peržiūrėti viešai');
      expect(bar.find('[data-testid="activity"]').attributes('data-subject')).toBe('page:7');
    });

    it('gives phones their own save bar tied to the form', () => {
      const wrapper = mount(FormPage, { props: { title: 'Forma' }, global: { stubs } });

      const formId = wrapper.find('form').attributes('id');
      const save = wrapper.find('[data-testid="form-page-mobile-save"] button');

      expect(save.attributes('type')).toBe('submit');
      expect(save.attributes('form')).toBe(formId);
    });
  });

  describe('shell focus mode', () => {
    function mountInShell() {
      const showForm = ref(true);
      let focus: ShellFocusContext | undefined;

      const Shell = defineComponent({
        setup() {
          focus = createShellFocusProvider();
          return () => h('div', [
            h('div', { id: SHELL_FORM_BAR_ID }),
            h('div', { id: SHELL_MOBILE_ACTIONS_ID }),
            showForm.value ? h(FormPage, { title: 'Puslapis', backHref: '/mano/pages' }) : null,
          ]);
        },
      });

      const wrapper = mount(Shell, { global: { stubs }, attachTo: document.body });

      return { wrapper, showForm, focus: () => focus! };
    }

    it('takes over the shell bar while open and hands it back on leave', async () => {
      const { wrapper, showForm, focus } = mountInShell();
      await nextTick();

      expect(focus().isFocused.value).toBe(true);
      expect(document.querySelector(`#${SHELL_FORM_BAR_ID} [data-testid="form-page-bar"]`)).not.toBeNull();
      const saveBar = document.querySelector(`#${SHELL_MOBILE_ACTIONS_ID} [data-testid="form-page-mobile-save"]`);
      expect(saveBar).not.toBeNull();
      expect(saveBar?.classList.contains('fixed')).toBe(false);

      showForm.value = false;
      await nextTick();

      expect(focus().isFocused.value).toBe(false);
      wrapper.unmount();
    });
  });
});
