import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const roots = ['js', 'assets/js'];
const ignoredDirectories = new Set(['vendor']);
const ignoredFiles = new Set(['leaflet.js']);
const unsafeMarkers = ['innerHTML', 'outerHTML', 'insertAdjacentHTML', 'document.write', 'eval(', 'new Function'];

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
  if (unsafeMarkers.some((marker) => source.includes(marker))) {
    findings.push(path.relative(process.cwd(), file));
  }
}
assert.deepEqual(
  findings,
  [],
  'Production JavaScript must not introduce HTML parsing or dynamic-code execution sinks.',
);

const drawer = fs.readFileSync(path.resolve('js/workspace-drawer.js'), 'utf8');
assert(drawer.includes('url.origin !== window.location.origin'));
assert(drawer.includes('DRAWER_ROUTE_SUFFIXES'));
assert(drawer.includes("allowInlineScripts = targetUrl.pathname.toLowerCase().endsWith('/admin/deliveries.php')"));
assert(drawer.includes('bodyEl.appendChild(node)'));

const trackingQr = fs.readFileSync(path.resolve('js/tracking-qr.js'), 'utf8');
assert(trackingQr.includes('createDataURL'));
assert.doesNotMatch(trackingQr, /innerHTML|createImgTag/);


const templateRoots = ['admin', 'views'];
function walkTemplates(directory) {
  const found = [];
  for (const entry of fs.readdirSync(directory, { withFileTypes: true })) {
    const fullPath = path.join(directory, entry.name);
    if (entry.isDirectory()) {
      if (!ignoredDirectories.has(entry.name)) found.push(...walkTemplates(fullPath));
    } else if (entry.isFile() && /\.(php|phtml)$/.test(entry.name)) {
      found.push(fullPath);
    }
  }
  return found;
}

const templateFiles = templateRoots.flatMap((root) => walkTemplates(path.resolve(root)));
let inlineScriptCount = 0;
const inlineScriptFindings = [];
for (const file of templateFiles) {
  const source = fs.readFileSync(file, 'utf8');
  const scripts = [...source.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)];
  for (const match of scripts) {
    inlineScriptCount++;
    const script = match[1];
    for (const marker of unsafeMarkers) {
      if (script.includes(marker)) {
        inlineScriptFindings.push(path.relative(process.cwd(), file) + ': inline script contains ' + marker);
      }
    }
    // PHP values must not be interpolated into executable JavaScript as HTML-escaped text.
    // If a future inline script needs server data, serialize it with json_encode and JSON_HEX_* flags.
    for (const echo of script.matchAll(/<\?=\s*([\s\S]*?)\?>/g)) {
      if (!/^\s*json_encode\s*\(/.test(echo[1])) {
        inlineScriptFindings.push(path.relative(process.cwd(), file) + ': inline script has a non-JSON PHP echo');
      }
    }
  }
}
assert.deepEqual(
  inlineScriptFindings,
  [],
  'PHP templates must not add HTML-parsing/dynamic-code sinks or unsafe PHP interpolation into inline JavaScript.',
);

console.log('PASS: scanned ' + productionFiles.length + ' production JavaScript files and ' + templateFiles.length +
  ' PHP templates (' + inlineScriptCount + ' inline script blocks); no HTML parsing or dynamic-code sinks found.');
