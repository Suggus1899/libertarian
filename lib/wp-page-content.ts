// WordPress sanitizes the entire document. Keep adjacent blocks and nested groups intact.
export function getWpPageSectionsHtml(markup: string | null | undefined): string | null {
  if (!markup) return null;
  const sections = markup.matchAll(/<section\b[^>]*?\sclass=["']([^"']*)["']/gi);
  for (const [, classes] of sections) {
    if (classes.split(/\s+/).includes('wp-block-lf-page-section')) return markup;
  }
  return null;
}

export function selectHighlights<T>(items: T[], ids: number[] | undefined, id: (item: T) => number | undefined) {
  if (!Array.isArray(ids) || !ids.length) return items;
  const selected = new Set(ids);
  return items.filter((item) => selected.has(id(item) ?? -1));
}
