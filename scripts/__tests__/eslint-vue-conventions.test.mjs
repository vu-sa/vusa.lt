// @vitest-environment node

import { Linter } from 'eslint';
import pluginVue from 'eslint-plugin-vue';
import { describe, expect, it } from 'vite-plus/test';
import vueParser from 'vue-eslint-parser';

import config from '../../eslint.config.mjs';
import { adminRedesignPlugin } from '../eslint-admin-styling.mjs';

const checkboxBinding = config.find((block) => block.rules?.['vue/no-restricted-v-bind']).rules[
  'vue/no-restricted-v-bind'
];

function lint(template) {
  return new Linter()
    .verify(
      `<template>\n${template}\n</template>\n`,
      {
        files: ['**/*.vue'],
        languageOptions: { parser: vueParser },
        plugins: { 'admin-redesign': adminRedesignPlugin, vue: pluginVue },
        rules: {
          'admin-redesign/no-tiny-text': 'error',
          'vue/no-restricted-v-bind': checkboxBinding,
        },
      },
      'Example.vue',
    )
    .map((message) => message.messageId ?? message.message);
}

describe('admin-redesign/no-tiny-text', () => {
  it('rejects sizes below 11px in classes and bindings', () => {
    expect(lint('<span class="text-[10px]" />')).toEqual(['found']);
    expect(lint('<span :class="{ \'sm:text-[0.625rem]\': compact }" />')).toEqual(['found']);
  });

  it('accepts sizes at or above 11px and ignores other attributes', () => {
    expect(
      lint('<span class="text-2xs text-[11px] text-[0.6875rem]" title="text-[9px]" />'),
    ).toEqual([]);
  });
});

describe('vue/no-restricted-v-bind', () => {
  it('rejects checked bindings on Checkbox', () => {
    expect(lint('<Checkbox :checked="selected" />')).toEqual(['restrictedVBind']);
    expect(lint('<checkbox v-bind:checked="selected" />')).toEqual(['restrictedVBind']);
  });

  it('accepts Checkbox model bindings and native checked bindings', () => {
    expect(lint('<Checkbox v-model="selected" />')).toEqual([]);
    expect(lint('<input type="checkbox" :checked="selected" />')).toEqual([]);
  });
});

describe('new Date() on form values', () => {
  const syntax = config.find((block) =>
    JSON.stringify(block.rules?.['no-restricted-syntax'] ?? '').includes('form|draft'),
  ).rules['no-restricted-syntax'];
  const errors = (code) =>
    new Linter().verify(code, { rules: { 'no-restricted-syntax': syntax } }).length;

  it('rejects stored times read from a form or draft', () => {
    expect(errors('new Date(form.publish_time)')).toBe(1);
    expect(errors('new Date(context.form.publish_time)')).toBe(1);
    expect(errors('new Date(draft.meeting.start_time)')).toBe(1);
  });

  it('accepts other dates', () => {
    expect(
      errors('new Date(); new Date(value); new Date(Date.now()); new Date(item.updated_at)'),
    ).toBe(0);
  });
});
