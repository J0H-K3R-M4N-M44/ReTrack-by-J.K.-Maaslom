import assert from 'node:assert/strict';
import fs from 'node:fs';

const design = fs.readFileSync(new URL('../css/workspace-design.css', import.meta.url), 'utf8');
const workspace = fs.readFileSync(new URL('../css/workspace.css', import.meta.url), 'utf8');

const themes = {
  root: {
    selector: ':root {',
    tokens: {
      bg: '#fffbeb',
      panel: '#fef3c7',
      text: '#1c0d02',
      muted: '#5b3215',
      accent: '#a16207',
      line: '#b7791f',
      soft: '#fde68a',
      foreground: '#ffffff',
    },
  },
  ember: {
    selector: ':root[data-theme="ember"]',
    tokens: {
      bg: '#14100d',
      panel: '#1f1914',
      text: '#fef3c7',
      muted: '#d6b77a',
      accent: '#f59e0b',
      line: '#78350f',
      soft: '#2c221a',
      foreground: '#1c0d02',
    },
  },
  tide: {
    selector: ':root[data-theme="tide"]',
    tokens: {
      bg: '#0b0f1a',
      panel: '#121828',
      text: '#eaf0ff',
      muted: '#b9c5dd',
      accent: '#60a5fa',
      line: '#334155',
      soft: '#1e293b',
      foreground: '#0b0f1a',
    },
  },
  linen: {
    selector: ':root[data-theme="linen"]',
    tokens: {
      bg: '#fffbeb',
      panel: '#fef3c7',
      text: '#1c0d02',
      muted: '#5b3215',
      accent: '#a16207',
      line: '#b7791f',
      soft: '#fde68a',
      foreground: '#ffffff',
    },
  },
  slate: {
    selector: ':root[data-theme="slate"]',
    tokens: {
      bg: '#f8fafc',
      panel: '#ffffff',
      text: '#0f172a',
      muted: '#475569',
      accent: '#2563eb',
      line: '#cbd5e1',
      soft: '#e2e8f0',
      foreground: '#ffffff',
    },
  },
  forest: {
    selector: ':root[data-theme="forest"]',
    tokens: {
      bg: '#0c1713',
      panel: '#13241d',
      text: '#ecfdf5',
      muted: '#a7f3d0',
      accent: '#10b981',
      line: '#285e49',
      soft: '#1b352b',
      foreground: '#06281e',
    },
  },
};

for (const [name, { selector, tokens }] of Object.entries(themes)) {
  const start = design.indexOf(selector);
  assert.notEqual(start, -1, 'Missing ' + name + ' theme declaration');
  const open = design.indexOf('{', start);
  const close = design.indexOf('}', open);
  const declaration = design.slice(open + 1, close);

  for (const [token, value] of Object.entries(tokens)) {
    const property = token === 'foreground' ? '--rt-on-accent' : '--rt-' + token;
    assert(
      new RegExp(property.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*:\\s*' + value, 'i').test(declaration),
      name + ' is missing expected ' + property + ' token'
    );
  }
}

assert.match(design, /\.rt-layout \.board-lane[^\{]*\{[^}]*var\(--rt-(?:panel|soft)\)/s);
assert.match(design, /\.rt-layout \.board-card[^\{]*\{[^}]*var\(--rt-(?:panel|soft)\)/s);
assert.match(design, /\.rt-layout :is\(input, select, textarea\)[^\{]*\{[^}]*var\(--rt-(?:panel|bg)\)/s);
assert.match(workspace, /\.status-received/);
assert.match(workspace, /\.status-diagnosing/);
assert.match(workspace, /\.status-awaiting_parts/);
assert.match(workspace, /\.status-in_progress/);
assert.match(workspace, /\.status-ready_for_pickup/);
assert.match(workspace, /\.status-completed/);
assert.match(workspace, /\.status-out_for_delivery/);
assert.match(workspace, /\.status-in_transit/);

console.log('PASS: Root, Ember, Tide, Linen, Slate and Forest token declarations; shared form/board token usage; semantic status selectors.');
