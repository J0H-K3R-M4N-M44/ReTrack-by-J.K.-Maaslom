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

// Contextual HTML/URL/document sink contracts for previously reviewed templates.
const deviceTemplate = fs.readFileSync(path.resolve('views/console/device.php'), 'utf8');
assert(deviceTemplate.includes('echo h($name);'),
  'Technician names in assignment review must be HTML-escaped.');

const publicTrackingTemplate = fs.readFileSync(path.resolve('views/public/tracking.php'), 'utf8');
assert(publicTrackingTemplate.includes("rawurlencode($device['location_latitude'] . ',' . $device['location_longitude'])"));
assert(publicTrackingTemplate.includes('target="_blank" rel="noopener noreferrer"'),
  'External map directions must encode coordinates and isolate the opener.');

const locationTemplate = fs.readFileSync(path.resolve('views/staff/locations.php'), 'utf8');
assert(locationTemplate.includes('href="<?= h(accountHome()) ?>"'),
  'Role-derived workspace navigation URLs must be HTML-attribute escaped.');

const branchTemplate = fs.readFileSync(path.resolve('views/staff/branches.php'), 'utf8');
assert(branchTemplate.includes("rawurlencode($row['latitude'] . ',' . $row['longitude'])"));
assert(branchTemplate.includes('target="_blank" rel="noopener noreferrer"'));

const mailOutboxTemplate = fs.readFileSync(path.resolve('admin/mail_outbox.php'), 'utf8');
assert(mailOutboxTemplate.includes("h((string) ($msg['text_body'] ?? ''))"),
  'Archived email content must be escaped before HTML display.');

const transferTemplate = fs.readFileSync(path.resolve('admin/parts_transfers.php'), 'utf8');
assert.equal((transferTemplate.match(/h\(\$file\['original_filename'\]\)/g) || []).length, 2,
  'Uploaded original filenames must be escaped in both evidence lists.');

const ticketTemplate = fs.readFileSync(path.resolve('admin/ticket.php'), 'utf8');
assert(ticketTemplate.includes('h($trackingUrl)'),
  'Configured customer tracking URLs must be HTML-attribute escaped.');

const stockEvidenceRoute = fs.readFileSync(path.resolve('admin/stock_evidence.php'), 'utf8');
assert(stockEvidenceRoute.includes('Content-Disposition: attachment; filename=') &&
  stockEvidenceRoute.includes('repairtrack-evidence-'),
  'Potentially active PDF evidence must remain attachment-only, not inline-rendered.');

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

const publicRootTemplates = ['index.php', 'learn.php', 'track.php'].map((file) => path.resolve(file));
const templateFiles = [...templateRoots.flatMap((root) => walkTemplates(path.resolve(root))), ...publicRootTemplates];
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
  ' PHP templates/public entry points (' + inlineScriptCount + ' inline script blocks); no HTML parsing or dynamic-code sinks found.');
