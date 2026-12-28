const FORM_ELEMENTS = new Set(['form', 'sheetform', 'sheet-form', 'formpage', 'form-page']);

export const formButtonPlugin = {
  rules: {
    'require-type': {
      meta: {
        type: 'problem',
        schema: [],
        messages: {
          missing: 'Set an explicit type on a Button with a click handler inside a form.',
        },
      },
      create(context) {
        return (
          context.sourceCode.parserServices?.defineTemplateBodyVisitor({
            VElement(element) {
              if (element.rawName !== 'Button') return;
              const attrs = element.startTag.attributes;
              const handlesClick = attrs.some(
                (attr) =>
                  attr.directive &&
                  attr.key.name.name === 'on' &&
                  attr.key.argument?.name === 'click',
              );
              const hasType = attrs.some((attr) =>
                attr.directive
                  ? attr.key.name.name === 'bind' && attr.key.argument?.name === 'type'
                  : attr.key.name === 'type',
              );
              if (!handlesClick || hasType) return;

              for (let { parent } = element; parent?.type === 'VElement'; parent = parent.parent) {
                if (FORM_ELEMENTS.has(parent.name.toLowerCase())) {
                  context.report({ node: element.startTag, messageId: 'missing' });
                  return;
                }
              }
            },
          }) ?? {}
        );
      },
    },
  },
};
