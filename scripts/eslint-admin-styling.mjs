// Class rules better-tailwindcss cannot express: they read every string in a script, or depend on the element.

const rawHuePattern =
  /^(?:bg|text|border|ring|fill|stroke|from|via|to|divide|outline|decoration|caret|accent)-(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|white|black)(?:-[\w.]+)?(?:\/[\d.]+)?$/;

// Scale radii resolve through --radius-* (square on public, small in admin); literals bypass it.
const radiusScalePattern =
  /^rounded(?:-(?:[trbl]|[se]|[tb][lr]|[se][se]))?-(?:none|xs|sm|md|lg|xl|2xl)$/;

function legacyUtility(value) {
  return value
    .split(/\s+/)
    .map((token) => token.replace(/^!/, '').split(':').at(-1))
    .find(
      (token) =>
        rawHuePattern.test(token) ||
        (/^rounded(?:-|$)/.test(token) && !radiusScalePattern.test(token)) ||
        /^(?:shadow|drop-shadow)(?:-(?!none$)[\w-]+)?$/.test(token),
    );
}

/** A see-through fill picked by hand. From 80% up it is a veil over a photo or a sticky bar. */
const oneOffFillPattern = /^bg-(?:card|background|secondary|muted)\/[1-7]\d$/;

function oneOffFill(value) {
  return value.split(/\s+/).find((token) => oneOffFillPattern.test(token));
}

/** White and black stay allowed: over a photo they are the photo's contrast, not the theme's. */
function rawHue(value) {
  return value
    .split(/\s+/)
    .map((token) => token.replace(/^!/, '').split(':').at(-1))
    .find((token) => rawHuePattern.test(token) && !/-(?:white|black)(?:\/|$)/.test(token));
}

function tinyText(value) {
  return value.split(/\s+/).find((token) => {
    const size = token.match(/(?:^|:)!?text-\[(?:length:)?(\d*\.?\d+)(px|rem)\](?:\/[^!]+)?!?$/);
    return size && Number(size[1]) * (size[2] === 'rem' ? 16 : 1) < 11;
  });
}

function classRule(message, find, { bindings = false } = {}) {
  return {
    meta: {
      type: 'problem',
      schema: [],
      messages: { found: message },
    },
    create(context) {
      function inspect(value, node) {
        const utility = find(value);
        if (utility) {
          context.report({ node, messageId: 'found', data: { utility } });
        }
      }

      const scriptVisitor = {
        Literal(node) {
          if (typeof node.value === 'string') {
            inspect(node.value, node);
          }
        },
        TemplateLiteral(node) {
          if (node.expressions.length === 0) {
            inspect(node.quasis[0]?.value.cooked ?? '', node);
          }
        },
      };

      const templateVisitor = {
        VAttribute(node) {
          if (
            node.key &&
            (node.key.name === 'class' || node.key.rawName === 'class') &&
            node.value
          ) {
            inspect(node.value.value ?? '', node);
          }
        },
        ...(bindings && {
          'VAttribute[directive=true][key.argument.name="class"] Literal': scriptVisitor.Literal,
        }),
      };

      return context.sourceCode?.parserServices?.defineTemplateBodyVisitor
        ? context.sourceCode.parserServices.defineTemplateBodyVisitor(
            templateVisitor,
            scriptVisitor,
          )
        : scriptVisitor;
    },
  };
}

const menuPart =
  /^(?:DropdownMenu|Select)(?:Item|CheckboxItem|RadioItem|SubTrigger|Label|Content|SubContent)$/;
const overlayPart = /^(?:Popover|HoverCard)Content$/;
const menuLook =
  /^(?:p|px|py|pr|pt|pb|min-h|font|rounded|shadow|text-(?:2xs|xs|sm|base|lg))(?:-|$)/;
const panelLook = /^(?:rounded|shadow)(?:-|$)/;

/** Rows and panels take their look from `ui/menu`; a caller sets width, height and indent (`pl-*`). */
const menuLookRule = {
  meta: {
    type: 'problem',
    schema: [],
    messages: {
      found:
        '"{{utility}}" restyles one menu. Rows and panels share their look in Components/ui/menu (see .ai/rules/css.md).',
    },
  },
  create(context) {
    function inspect(node, value) {
      let { parent } = node;
      while (parent && parent.type !== 'VElement') {
        parent = parent.parent;
      }
      const name = parent?.rawName ?? '';
      const look = menuPart.test(name) ? menuLook : overlayPart.test(name) ? panelLook : null;
      const utility =
        look && value.split(/\s+/).find((token) => look.test(token.split(':').at(-1)));
      if (utility) {
        context.report({ node, messageId: 'found', data: { utility } });
      }
    }

    return (
      context.sourceCode?.parserServices?.defineTemplateBodyVisitor?.({
        'VAttribute[directive=false][key.name="class"]': (node) =>
          inspect(node, node.value?.value ?? ''),
        'VAttribute[directive=true][key.argument.name="class"] Literal': (node) =>
          typeof node.value === 'string' && inspect(node, node.value),
      }) ?? {}
    );
  },
};

export const adminRedesignPlugin = {
  rules: {
    'no-menu-restyle': menuLookRule,
    'no-legacy-utility': classRule(
      '"{{utility}}" is legacy admin styling. Use semantic tokens, hairline surfaces and the radius scale instead.',
      legacyUtility,
    ),
    'no-raw-hue': classRule(
      '"{{utility}}" is a raw palette colour. Use a semantic token: foreground, border, status-*, plot-* or cat-* (see .ai/rules/css.md).',
      rawHue,
      { bindings: true },
    ),
    'no-one-off-fill': classRule(
      '"{{utility}}" is a one-off fill. Use a named surface: bg-field, u-control, u-panel or u-inset (see .ai/rules/css.md).',
      oneOffFill,
      { bindings: true },
    ),
    'no-tiny-text': classRule(
      '"{{utility}}" is smaller than 11px. Use text-2xs or larger (see .ai/rules/css.md).',
      tinyText,
      { bindings: true },
    ),
  },
};
