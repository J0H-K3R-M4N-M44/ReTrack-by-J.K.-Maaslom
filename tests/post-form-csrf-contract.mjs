import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const roots = ['admin', 'views'];
const publicEntryPoints = ['index.php', 'learn.php', 'track.php'];
const csrfHelperContracts = {
  quoteFormFields: {
    file: 'views/quotes/editor.php',
    definition: /function\s+quoteFormFields\s*\([\s\S]*?\n\}/,
  },
};

function phpFiles(directory) {
  const found = [];
  for (const entry of fs.readdirSync(directory, { withFileTypes: true })) {
    const fullPath = path.join(directory, entry.name);
    if (entry.isDirectory()) found.push(...phpFiles(fullPath));
    else if (entry.isFile() && /\.(php|phtml)$/.test(entry.name)) found.push(fullPath);
  }
  return found;
}

const files = [
  ...roots.flatMap((root) => phpFiles(path.resolve(root))),
  ...publicEntryPoints.map((file) => path.resolve(file)),
];
const helperSources = new Map();
for (const [name, contract] of Object.entries(csrfHelperContracts)) {
  const source = fs.readFileSync(path.resolve(contract.file), 'utf8');
  const definition = source.match(contract.definition)?.[0] ?? '';
  assert(definition.includes('csrf_token') && definition.includes('csrfToken()'),
    'CSRF form helper must emit a csrf_token using csrfToken(): ' + name);
  helperSources.set(name, contract.file);
}

const findings = [];
let postFormCount = 0;
for (const file of files) {
  const source = fs.readFileSync(file, 'utf8');
  const forms = source.matchAll(/<form\b[\s\S]*?<\/form\s*>/gi);
  for (const match of forms) {
    const form = match[0];
    const openingTag = form.slice(0, form.indexOf('>') + 1);
    if (!/\bmethod\s*=\s*(?:"post"|'post'|post)(?=\s|>)/i.test(openingTag)) continue;
    postFormCount++;

    const hasExplicitTokenField = /name\s*=\s*["']csrf_token["']/i.test(form);
    const helperName = Object.keys(csrfHelperContracts).find((name) =>
      new RegExp('\\b' + name + '\\s*\\(').test(form),
    );
    const hasVerifiedHelper = helperName && helperSources.has(helperName);
    if (!hasExplicitTokenField && !hasVerifiedHelper) {
      findings.push(path.relative(process.cwd(), file) + ': POST form #' + postFormCount +
        ' has no csrf_token field or verified CSRF helper.');
    }
  }
}

assert.deepEqual(findings, [],
  'Every statically rendered POST form must carry a CSRF token directly or through a verified helper.');
assert(postFormCount > 0, 'The form CSRF inventory unexpectedly found no POST forms.');

console.log('PASS: inspected ' + postFormCount + ' explicit POST forms across ' + files.length +
  ' PHP entry points/templates; every form includes a csrf_token field or verified CSRF helper.');
