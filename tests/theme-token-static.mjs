import assert from 'node:assert/strict';
import fs from 'node:fs';

const design = fs.readFileSync(new URL('../css/workspace-design.css', import.meta.url), 'utf8');
const workspace = fs.readFileSync(new URL('../css/workspace.css', import.meta.url), 'utf8');

const themes = {
  ember: {
    bg: '#fffbeb',
    panel: '#fef3c7',
    text: '#1c0d02',
    muted: '#5b3215',
    accent: '#a16207',
    line: '#b7791f',
    soft: '#fde68a',
    foreground: '#ffffff',
  },
  tide: {
    bg: '#0b0f1a',
    panel: '#121828',
    text: '#eaf0ff',
    muted: '#b9c5dd',
    accent: '#7fa6ff',
    line: '#52627c',
    soft: '#202c41',
    foreground: '#101827',
  },
  linen: {
    bg: '#f4f2ed',
    panel: '#fffefa',
    text: '#242b33',
    muted: '#59636e',
    accent: '#49677f',
    line: '#c8cdd1',
    soft: '#e9edf0',
    foreground: '#ffffff',
  },
};

for (const [name, tokens] of Object.entries(themes)) {
  const selector = name === 'ember' ? ':root {' : ':root[data-theme="' + name + '"]';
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

assert.match(design, /\.rt-layout \.board-lane[^\{]*\{[^}]*var\(--rt-panel\)/s);
assert.match(design, /\.rt-layout \.board-card[^\{]*\{[^}]*var\(--rt-soft\)/s);
assert.match(design, /\.rt-layout :is\(input, select, textarea\)[^\{]*\{[^}]*var\(--rt-panel\)/s);
assert.match(workspace, /\.status-received/);
assert.match(workspace, /\.status-diagnosing/);
assert.match(workspace, /\.status-awaiting_parts/);
assert.match(workspace, /\.status-in_progress/);
assert.match(workspace, /\.status-ready_for_pickup/);
assert.match(workspace, /\.status-completed/);
assert.match(workspace, /\.status-out_for_delivery/);
assert.match(workspace, /\.status-in_transit/);

console.log('PASS: Ember, Tide and Linen token declarations; shared form/board token usage; semantic status selectors.');
