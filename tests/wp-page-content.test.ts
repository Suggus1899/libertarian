import assert from 'node:assert/strict';
import test from 'node:test';
import { getWpPageSectionsHtml, selectHighlights } from '../lib/wp-page-content';

test('preserves adjacent Gutenberg content and leaves ordinary Gutenberg pages on the fallback layout', () => {
  const before = '<p class="wp-block-paragraph">Legacy copy</p>';
  const sectionOne = '<section class="wp-block-lf-page-section lf-page-section--dark"><div>Hero</div></section>';
  const sectionTwo = '<section class="wp-block-lf-page-section lf-page-section--soft"><div>Content</div></section>';

  assert.equal(getWpPageSectionsHtml(`${before}${sectionOne}${sectionTwo}`), `${before}${sectionOne}${sectionTwo}`);
  assert.equal(getWpPageSectionsHtml(before), null);
  assert.equal(getWpPageSectionsHtml(null), null);
});

test('does not treat unrelated section classes as LF page layout blocks', () => {
  assert.equal(
    getWpPageSectionsHtml('<section class="wp-block-group">Ordinary group</section>'),
    null,
  );
});

test('highlights only include available IDs, retaining collection order', () => {
  const items = [2, 5, 3];
  assert.deepEqual(selectHighlights(items, [3, 2, 99], Number), [2, 3]);
  assert.deepEqual(selectHighlights(items, [99], Number), []);
  assert.deepEqual(selectHighlights(items, [], Number), items);
});
