/**
 * Normalize inbound editor content for `@tiptap/core`'s `content` option.
 *
 * A fresh rich-content text/card block stores its `json_content` as `{}` (see
 * `contentTypeRegistry.defaultContent`). Tiptap treats any non-nullish object as a
 * JSON doc and reads `{}.type` as `undefined`, which warns
 * "Unknown node type: undefined" on every newly-created block. Nullish values and
 * the empty string are already safe. A `doc` with no nodes, which a new accordion item
 * starts as, fails the editors' content check and would lock the field.
 *
 * Mirrors the emptiness check in `RichContentTiptapHTML.vue`.
 */
export function normalizeContent(
  value: string | Record<string, unknown> | null,
): string | Record<string, unknown> {
  if (
    !value ||
    (typeof value === 'object' && (Object.keys(value).length === 0 || isEmptyDoc(value)))
  ) {
    return '';
  }

  return value;
}

function isEmptyDoc({ type, content }: Record<string, unknown>): boolean {
  return type === 'doc' && (!Array.isArray(content) || content.length === 0);
}
