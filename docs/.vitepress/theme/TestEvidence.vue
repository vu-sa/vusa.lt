<template>
  <details v-if="count > 0" class="test-evidence">
    <summary>Kūrėjams ({{ count }})</summary>
    <p>Šie failai tikrina ar parodo atskiras elgsenos dalis. Jie nepakeičia turinio peržiūros.</p>
    <template v-for="group in groups" :key="group.label">
      <p class="test-evidence__group">{{ group.label }}</p>
      <ul>
        <li v-for="file in group.files" :key="file">
          <a :href="`${repository}/blob/main/${file}`" target="_blank" rel="noopener">{{ file }}</a>
        </li>
      </ul>
    </template>
  </details>
</template>

<script setup lang="ts">
import { useData } from 'vitepress';
import { computed } from 'vue';

const repository = 'https://github.com/vu-sa/vusa.lt';

const { frontmatter } = useData();

const paths = (field: string): string[] =>
  [frontmatter.value[field] ?? []]
    .flat()
    .filter((item): item is string => typeof item === 'string');
const isBrowserTest = (test: string) => test.startsWith('tests/Browser/');

const groups = computed(() => {
  const tests = paths('tests');

  return [
    {
      label: 'Eiga tikruose ekranuose – daro šio puslapio nuotraukas',
      files: paths('walkthrough'),
    },
    { label: 'Eiga „Storybook“ – išgalvoti duomenys', files: paths('story') },
    {
      label: 'Serveris – taisyklės ir teisės',
      files: tests.filter((test) => test.startsWith('tests/') && !isBrowserTest(test)),
    },
    {
      label: 'Sąsaja – ką rodo ir leidžia ekranas',
      files: tests.filter((test) => test.startsWith('resources/js/')),
    },
    { label: 'Naršyklė – kaip veikia tikrame ekrane', files: tests.filter(isBrowserTest) },
  ].filter((group) => group.files.length > 0);
});

const count = computed(() => groups.value.reduce((total, group) => total + group.files.length, 0));
</script>

<style scoped>
.test-evidence {
  margin-top: 48px;
  padding: 12px 16px;
  border-left: 3px solid var(--vusa-yellow);
  background: var(--vusa-callout-bg);
  font-size: 13px;
  line-height: 1.6;
}

.test-evidence summary {
  margin: 0 0 4px;
  font-weight: 600;
  cursor: pointer;
  min-height: 44px;
  align-content: center;
}

.test-evidence__group {
  margin: 8px 0 2px;
  color: var(--vp-c-text-2);
}

.test-evidence ul {
  margin: 0;
  padding-left: 16px;
}

.test-evidence a {
  overflow-wrap: anywhere;
  color: var(--vusa-brand);
  font-family: var(--vp-font-family-mono);
  font-size: 12px;
}
</style>
