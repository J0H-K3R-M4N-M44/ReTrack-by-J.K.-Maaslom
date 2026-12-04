import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const roots = ['js', 'assets/js'];
const ignoredDirectories = new Set(['vendor']);
const ignoredFiles = new Set(['leaflet.js']);
const unsafeSink = /\\b(?:innerHTML|outerHTML|insertAdjacentHTML|document\\.write)\\b|\\beval\\s*\\(|\\bnew\\s+Function\\b/;

function walk(directory) {
  const found = [];
  for (const entry of fs.readdirSync(directory, { withFileTypes: true })) {
    const fullPath = path.join(directory, entry.name);
    if (entry.isDirectory()) {
      if (!ignoredDirectories.has(entry.name)) found.push(...walk(fullPath));
    } else if (
      entry.isFile() &&
      entry.name.endsWith('.js') &&
      !entry.name.endsWith('.min.js') &&
      !ignoredFiles.has(entry.name)
    ) {
      found.push(fullPath);
    }
  }
  return found;
}

const productionFiles = roots.flatMap((root) => walk(path.resolve(root)));
const findings = [];
for (const file of productionFiles) {
  const source = fs.readFileSync(file, 'utf8');
  if (unsafeSink.test(source)) {
    findings.push(path.relative(process.cwd(), file));
  }
}
assert.deepEqual(
  findings,
  [],
  'Production JavaScript must not introduce HTML parsing or dynamic-code execution sinks.',
);

const drawer = fs.readFileSync(path.resolve('js/workspace-drawer.js'), 'utf8');
assert.match(drawer, /url\\.origin !== window\\.location\\.origin/);
assert.match(drawer, /DRAWER_ROUTE_SUFFIXES/);
assert.match(drawer, /bodyEl\\.appendChild\\(node\\)/);

const trackingQr = fs.readFileSync(path.resolve('js/tracking-qr.js'), 'utf8');
assert.match(trackingQr, /createDataURL/);
assert.doesNotMatch(trackingQr, /innerHTML|createImgTag/);

console.log(`PASS: scanned ${productionFiles.length} production JavaScript files; no HTML parsing or dynamic-code sinks found.`);
