import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const adminRoutes = [
  'acquisition_costs.php','activate.php','activity.php','audit-history.php','branches.php',
  'cash-exceptions.php','cash.php','customer-inbox.php','customer-interactions.php','dashboard.php','deliveries.php',
  'device.php','forgot_password.php','intake_create.php','intake_evidence.php','intake_issue.php','intake_suggestions.php',
  'inventory.php','learning.php','locations.php','login.php','logout.php','mail_outbox.php',
  'part_requests.php','parts_transfers.php','quote.php','reports.php','reset_password.php',
  'settings.php','staff.php','staff_home.php','stock_evidence.php','stocktaking.php','ticket.php','transfers.php',
];
const apiRoutes = [
  'all_courier_locations.php','cache_viewport_tiles.php','courier_location.php','get_location.php','tiles.php',
];
const rootRoutes = ['index.php','learn.php','track.php'];
const mutationRoutes = [
  'acquisition_costs.php','activate.php','activity.php','branches.php','cash-exceptions.php','cash.php',
  'customer-interactions.php','deliveries.php','device.php','forgot_password.php','intake_create.php',
  'intake_issue.php','inventory.php','locations.php','login.php','logout.php','mail_outbox.php','part_requests.php',
  'parts_transfers.php','quote.php','reset_password.php','settings.php','staff.php','stocktaking.php','ticket.php','transfers.php',
];
const publicAdminRoutes = new Set([
  'activate.php','forgot_password.php','login.php','reset_password.php',
]);
const sessionBoundAdminRoutes = new Set(['logout.php']);
const declaredMutations = new Set([
  ...mutationRoutes.map((file) => 'admin/' + file),
  'api/cache_viewport_tiles.php',
  'api/courier_location.php',
  'track.php',
]);
const root = process.cwd();

function phpFiles(directory) {
  return fs.readdirSync(path.join(root, directory), { withFileTypes: true })
    .filter((entry) => entry.isFile() && entry.name.endsWith('.php'))
    .map((entry) => entry.name)
    .sort();
}
function source(file) {
  return fs.readFileSync(path.join(root, file), 'utf8');
}

assert.deepEqual(phpFiles('admin'), [...adminRoutes].sort(),
  'Admin route inventory changed. Review and explicitly update docs/security-route-inventory.md and this test.');
assert.deepEqual(phpFiles('api'), [...apiRoutes].sort(),
  'API route inventory changed. Review and explicitly update docs/security-route-inventory.md and this test.');
assert.deepEqual(phpFiles('.'), [...rootRoutes].sort(),
  'Root PHP route inventory changed. Review and explicitly update docs/security-route-inventory.md and this test.');
for (const file of rootRoutes) assert(fs.existsSync(path.join(root, file)), 'Missing public entry point: ' + file);

for (const file of adminRoutes) {
  const code = source('admin/' + file);
  if (file === 'intake_suggestions.php') {
    assert(code.includes('currentAccount()') && code.includes("'Authentication required.'"),
      'JSON autocomplete route must return an explicit unauthenticated API response.');
    assert(code.includes("'Content-Type: application/json; charset=utf-8'"),
      'JSON autocomplete route must declare its response content type.');
    assert(!code.includes('requireAccount()'),
      'JSON autocomplete route must not redirect unauthenticated requests to an HTML login page.');
    continue;
  }
  if (publicAdminRoutes.has(file)) {
    assert(code.includes('csrfIsValid') || file === 'activate.php',
      'Public account lifecycle route must validate CSRF for state changes: ' + file);
    continue;
  }
  assert(
    /requireAccount\s*\(|requireAdmin\s*\(|requireRoles\s*\(/.test(code) ||
      (sessionBoundAdminRoutes.has(file) && code.includes('csrfIsValid')),
    'Protected admin route is missing an explicit server-side account/session gate: ' + file,
  );
}
for (const file of mutationRoutes) {
  const code = source('admin/' + file);
  assert(code.includes('csrfIsValid'), 'State-changing admin route is missing CSRF validation: ' + file);
}
for (const file of ['courier_location.php','cache_viewport_tiles.php']) {
  const code = source('api/' + file);
  assert(code.includes('currentAccount()'), 'Mutating API route is missing fresh server-side account validation: ' + file);
  assert(code.includes('csrfIsValid'), 'Mutating API route is missing CSRF validation: ' + file);
}
for (const file of ['all_courier_locations.php','get_location.php']) {
  const code = source('api/' + file);
  assert(code.includes('currentAccount()'), 'Staff API path must reload active account state: ' + file);
}

// Discover POST/upload handlers from the actual entry-point sources and require
// every one to be represented in the explicit mutation inventory.
const allEntryPoints = [
  ...adminRoutes.map((file) => 'admin/' + file),
  ...apiRoutes.map((file) => 'api/' + file),
  ...rootRoutes,
];
const detectedMutations = allEntryPoints.filter((file) =>
  /\$_POST\b|\$_FILES\b|move_uploaded_file\s*\(|REQUEST_METHOD[\s\S]{0,80}POST/.test(source(file))
);
assert.deepEqual([...detectedMutations].sort(), [...declaredMutations].sort(),
  'State-changing PHP entry points changed. Review the mutation inventory and direct-request tests.');

assert(source('track.php').includes('csrfIsValid'),
  'Public tracking POST actions must validate CSRF.');
const publicTrackingService = source('app/public/tracking.php');
assert(publicTrackingService.includes('JOIN branches b ON b.branch_id = t.accountable_branch_id AND b.is_active = 1'),
  'Public tracking reads and quote decisions must reject tickets assigned to inactive branches.');
assert(source('api/tiles.php').includes("$_SERVER['REQUEST_METHOD']") &&
  source('api/tiles.php').includes("'GET'"),
  'Public map tile endpoint must remain read-only.');
assert(source('admin/intake_evidence.php').includes('user_branch_assignments') &&
  source('admin/intake_evidence.php').includes('b.is_active = 1'),
  'Issued intake evidence must be scoped to an assigned active branch.');
assert(source('admin/stock_evidence.php').includes('stockEvidenceRead'),
  'Stock evidence must be loaded through its scoped evidence service.');

console.log('PASS: route inventory matches ' + adminRoutes.length + ' admin, ' + apiRoutes.length + ' API and ' + rootRoutes.length + ' public PHP entry points; '+
  mutationRoutes.length + ' state-changing admin routes, both mutating APIs and the public tracking POST route are inventoried.');
