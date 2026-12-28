import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import type { Component } from 'vue';

import { createMockForm } from '@/tests/helpers/createMockForm';

import CreateDuty from '../CreateDuty.vue';
import CreateInstitution from '../CreateInstitution.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => vi.clearAllMocks());

describe('standalone record creation', () => {
  const cases: [
    string,
    Component,
    string,
    'duties.store' | 'institutions.store',
    Record<string, unknown>,
  ][] = [
    [
      'duty',
      CreateDuty,
      'DutyForm',
      'duties.store',
      {
        dutyTypes: [],
        assignableInstitutions: [],
        roles: [],
        assignableTenants: [],
        assignableDuties: [],
      },
    ],
    [
      'institution',
      CreateInstitution,
      'InstitutionForm',
      'institutions.store',
      {
        assignableTenants: [],
        institutionTypes: [],
      },
    ],
  ];

  it.each(cases)(
    'lets the server choose the destination for a new %s',
    async (_label, component, formName, storeRoute, props) => {
      const form = createMockForm();
      const wrapper = mount(component, {
        props,
        global: {
          stubs: {
            [formName]: {
              emits: ['submit:form'],
              setup: () => ({ form }),
              template: '<button @click="$emit(\'submit:form\', form)">Save</button>',
            },
          },
        },
      });

      await wrapper.get('button').trigger('click');

      expect(form.post).toHaveBeenCalledExactlyOnceWith(route(storeRoute));
      expect(router.visit).not.toHaveBeenCalled();
      wrapper.unmount();
    },
  );
});
