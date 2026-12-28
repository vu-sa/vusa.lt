/**
 * Deep merge two objects
 */
export function mergeObjects(
  target: Record<string, unknown>,
  source: Record<string, unknown>,
): Record<string, unknown> {
  const merged = { ...target };

  for (const key in source) {
    if (isObject(source[key]) && isObject(target[key])) {
      merged[key] = mergeObjects(target[key], source[key]);
    } else {
      merged[key] = source[key];
    }
  }

  return merged;
}

function isObject(item: unknown): item is Record<string, unknown> {
  return !!item && typeof item === 'object' && !Array.isArray(item);
}
