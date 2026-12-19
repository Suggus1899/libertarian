import assert from 'node:assert/strict';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import test from 'node:test';
import { DonationMethodCard } from '../components/DonationMethodCard';

test('donation method becomes an accessible external link when WordPress provides a URL', () => {
  const html = renderToStaticMarkup(createElement(DonationMethodCard, {
    method: {
      name: 'Online support',
      description: 'Contribute securely',
      url: 'https://donate.example.org/',
    },
  }));

  assert.match(html, /<a href="https:\/\/donate\.example\.org\/"/);
  assert.match(html, /target="_blank" rel="noopener noreferrer"/);
  assert.match(html, /aria-label="Online support: Contribute securely"/);
});

test('donation method remains a non-link card when it has no destination', () => {
  const html = renderToStaticMarkup(createElement(DonationMethodCard, {
    method: { name: 'Bank transfer', description: 'Contact us for details' },
  }));

  assert.doesNotMatch(html, /<a\b/);
  assert.match(html, /<h3[^>]*>Bank transfer<\/h3>/);
});

test('donation method refuses an unsafe destination even if WordPress returns one', () => {
  const html = renderToStaticMarkup(createElement(DonationMethodCard, {
    method: { name: 'Unsafe', description: 'Do not follow this link', url: 'javascript:alert(1)' },
  }));

  assert.doesNotMatch(html, /<a\b/);
});
