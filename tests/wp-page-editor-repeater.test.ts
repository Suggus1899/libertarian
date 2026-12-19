import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

type AttributeNode = {
  attributes: Record<string, string>;
  id?: string;
  disabled?: boolean;
  textContent?: string;
  getAttribute(name: string): string | null;
  setAttribute(name: string, value: string): void;
  hasAttribute(name: string): boolean;
};

function createAttributeNode(attributes: Record<string, string>): AttributeNode {
  return {
    attributes: { ...attributes },
    get id() {
      return this.attributes.id;
    },
    set id(value: string | undefined) {
      if (value === undefined) delete this.attributes.id;
      else this.attributes.id = value;
    },
    getAttribute(name) {
      return this.attributes[name] ?? null;
    },
    setAttribute(name, value) {
      this.attributes[name] = value;
    },
    hasAttribute(name) {
      return Object.hasOwn(this.attributes, name);
    },
  };
}

function createRow(prefix: string, index: number) {
	const name = `${prefix}[${index}][name]`;
  const field = createAttributeNode({ name, id: `field-${index}` });
  const label = createAttributeNode({ for: `field-${index}` });
  const up = createAttributeNode({ 'data-lf-repeater-up': '' });
  const down = createAttributeNode({ 'data-lf-repeater-down': '' });
  const nestedRepeater = createAttributeNode({
		'data-lf-repeater-name': `${prefix}[${index}][links]`,
  });
  const attributes: Record<string, string> = { 'data-lf-repeater-index': String(index) };

  return {
    attributes,
    field,
    label,
    up,
    down,
    nestedRepeater,
    getAttribute(name: string) {
      return attributes[name] ?? null;
    },
    setAttribute(name: string, value: string) {
      attributes[name] = value;
    },
    querySelector(selector: string) {
      return selector === '[data-lf-repeater-label]' ? label : null;
    },
    querySelectorAll(selector: string) {
      if (selector === '[name]') return [field];
      if (selector === '[data-lf-repeater-name]') return [nestedRepeater];
      if (selector === 'label[for]') return [label];
      if (selector === '[data-lf-repeater-up],[data-lf-repeater-down]') return [up, down];
      return [];
    },
  };
}

function getReindex() {
  const script = readFileSync('wordpress/lf-headless/assets/page-editor.js', 'utf8');
  const window = {
    LF_PAGE_EDITOR: { itemLabel: 'Method' },
    __LF_PAGE_EDITOR_TEST__: true as unknown,
  };
  vm.runInNewContext(script, { window, document: {} });
  return (window.__LF_PAGE_EDITOR_TEST__ as { reindex: (repeater: unknown) => void }).reindex;
}

function createRepeater(rows: ReturnType<typeof createRow>[], prefix = 'lf_page_fields[donatePage][methods]') {
  const rowContainer = { children: rows };
  return {
    rowContainer,
    getAttribute(name: string) {
		return name === 'data-lf-repeater-name' ? prefix : null;
    },
    querySelector(selector: string) {
      return selector === '[data-lf-repeater-rows]' ? rowContainer : null;
    },
  };
}

test('reindexing repeatable page fields updates names when rows move or duplicate', () => {
  const reindex = getReindex();
	const first = createRow('lf_page_fields[donatePage][methods]', 0);
	const second = createRow('lf_page_fields[donatePage][methods]', 1);
  const moved = createRepeater([second, first]);

  reindex(moved);

  assert.equal(second.field.getAttribute('name'), 'lf_page_fields[donatePage][methods][0][name]');
  assert.equal(first.field.getAttribute('name'), 'lf_page_fields[donatePage][methods][1][name]');
  assert.equal(second.nestedRepeater.getAttribute('data-lf-repeater-name'), 'lf_page_fields[donatePage][methods][0][links]');
  assert.equal(first.nestedRepeater.getAttribute('data-lf-repeater-name'), 'lf_page_fields[donatePage][methods][1][links]');
  assert.equal(second.label.getAttribute('for'), 'lf-field-lf_page_fields-donatePage--methods--0--name-');
  assert.equal(second.getAttribute('data-lf-repeater-index'), '0');

	const original = createRow('lf_page_fields[donatePage][methods]', 0);
	const duplicate = createRow('lf_page_fields[donatePage][methods]', 0);
  const duplicated = createRepeater([original, duplicate]);
  reindex(duplicated);

  assert.equal(original.field.getAttribute('name'), 'lf_page_fields[donatePage][methods][0][name]');
  assert.equal(duplicate.field.getAttribute('name'), 'lf_page_fields[donatePage][methods][1][name]');
});

test('moving the Values repeater preserves its page-field prefix', () => {
	const reindex = getReindex();
	const prefix = 'lf_page_fields[nosotros][values]';
	const first = createRow(prefix, 0);
	const second = createRow(prefix, 1);

	reindex(createRepeater([second, first], prefix));

	assert.equal(second.field.getAttribute('name'), 'lf_page_fields[nosotros][values][0][name]');
	assert.equal(first.field.getAttribute('name'), 'lf_page_fields[nosotros][values][1][name]');
});
