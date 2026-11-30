import assert from 'node:assert/strict';
import fs from 'node:fs';

const css = fs.readFileSync(new URL('../css/workspace-design.css', import.meta.url), 'utf8');
const motionBlock = css.slice(css.indexOf('/* Motion P1:'), css.indexOf('/* Scoped typography'));

assert.match(css, /--rt-motion-press:\s*90ms/);
assert.match(css, /--rt-motion-fast:\s*120ms/);
assert.match(css, /--rt-motion-standard:\s*160ms/);
assert.match(css, /--rt-motion-panel:\s*220ms/);
assert.match(css, /--rt-ease-enter:\s*cubic-bezier\(0, 0, 0\.2, 1\)/);
assert.match(css, /--rt-ease-exit:\s*cubic-bezier\(0\.4, 0, 1, 1\)/);
assert.match(css, /--rt-ease-standard:\s*cubic-bezier\(0\.2, 0, 0, 1\)/);
assert.match(motionBlock, /\.rt-layout \.rt-side\s*\{\s*transition:\s*none;/);
assert.doesNotMatch(motionBlock, /transition\s*:\s*all\b/i);
assert.match(motionBlock, /@media\s*\(hover:\s*hover\)\s*and\s*\(pointer:\s*fine\)/);
assert.match(motionBlock, /@media\s*\(prefers-reduced-motion:\s*reduce\)/);
assert.match(motionBlock, /transform:\s*none\s*!important/);
assert.match(motionBlock, /transition:\s*none\s*!important/);

console.log('PASS: P1 motion tokens, explicit transitions, snapped rail geometry, pointer-only transforms, and reduced-motion fallback.');

const p2Block = css.slice(css.indexOf('/* Motion P2:'), css.indexOf('/* Scoped typography'));
assert.match(p2Block, /\.rt-layout \.dashboard-card\s*\{[^}]*border-color var\(--rt-motion-standard\)[^}]*background-color var\(--rt-motion-standard\)[^}]*box-shadow var\(--rt-motion-standard\)/s);
assert.match(p2Block, /\.rt-layout :is\(\.secondary-btn, \.logout-btn\)\s*\{[^}]*color var\(--rt-motion-standard\)[^}]*filter var\(--rt-motion-fast\)/s);
assert.match(p2Block, /@media \(hover:\s*hover\) and \(pointer:\s*fine\)[\s\S]*?transform:\s*none/);
assert.match(p2Block, /@media \(prefers-reduced-motion:\s*reduce\)[\s\S]*?transition:\s*none !important/);
