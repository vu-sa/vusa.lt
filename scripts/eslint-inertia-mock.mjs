export const inertiaMockPlugin = {
  rules: {
    'require-shared-factory': {
      meta: {
        type: 'problem',
        schema: [],
        messages: {
          sharedFactory:
            "Use vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock')) and set per-test state with vi.mocked() (see .ai/rules/js.md).",
        },
      },
      create(context) {
        return {
          'CallExpression[callee.type="MemberExpression"][callee.object.name="vi"]'(node) {
            const { computed, property } = node.callee;
            const method = computed ? property.value : property.name;
            const [module, factory] = node.arguments;
            const moduleName =
              module?.type === 'ImportExpression' ? module.source.value : module?.value;

            if (method !== 'mock' || moduleName !== '@inertiajs/vue3' || !factory) {
              return;
            }

            if (
              factory.type === 'ArrowFunctionExpression' &&
              !factory.async &&
              factory.params.length === 0 &&
              factory.body.type === 'ImportExpression' &&
              factory.body.source.value === '@/mocks/inertia.mock' &&
              !factory.body.options
            ) {
              return;
            }

            context.report({ node: factory, messageId: 'sharedFactory' });
          },
        };
      },
    },
  },
};
