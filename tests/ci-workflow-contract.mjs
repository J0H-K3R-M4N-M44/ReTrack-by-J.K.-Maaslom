import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const workflowDir = path.resolve('.github/workflows');
const workflowFiles = fs.readdirSync(workflowDir).filter((name) => name.endsWith('.yml') || name.endsWith('.yaml'));
assert(workflowFiles.includes('integrity-ci.yml'), 'The always-on integrity gate must exist.');

for (const name of workflowFiles) {
  const source = fs.readFileSync(path.join(workflowDir, name), 'utf8');
  assert.doesNotMatch(source, /^\s*continue-on-error:\s*true\s*$/m,
    name + ' must not mark a test step as non-blocking.');
  const lines = source.split(/\r?\n/);
  for (let index = 0; index < lines.length; index++) {
    if (/^\s*if:\s*always\(\)\s*$/.test(lines[index])) {
      const following = lines.slice(index + 1, index + 4).join('\n');
      assert.match(following, /uses:\s*actions\/upload-artifact@/,
        name + ' may use always() only to preserve diagnostic artifacts, not to mask test execution.');
    }
    if (lines[index].includes('|| true')) {
      assert.match(lines[index], /trap\s/,
        name + ' may ignore failure only for best-effort process cleanup in a trap.');
    }
  }
}

const fixture = fs.readFileSync(path.resolve('tests/fixtures/demo/seed_demo.sql'), 'utf8');
assert.match(fixture, /DATABASE\(\)\s*<>\s*'repairtrack_demo'/,
  'Demo seed must refuse any database other than its named synthetic fixture.');
assert.match(fixture, /example\.test/i,
  'Demo fixture contact addresses must use the reserved example.test domain.');
assert.match(fixture, /Seed refused: .*not empty/i,
  'Demo seed must refuse to overwrite a non-empty fixture database.');

const migrationTest = fs.readFileSync(path.resolve('tests/migrations.php'), 'utf8');
assert.match(migrationTest, /REPAIRTRACK_MIGRATION_TEST_DATABASE/);
assert.match(migrationTest, /hash_equals\(\$approvedDatabase,\s*\$database\)/,
  'Migration regression must require an exact explicit disposable-database opt-in.');

const restoreTest = fs.readFileSync(path.resolve('tests/mvp-backup-restore.sh'), 'utf8');
assert.match(restoreTest, /I_CONFIRM_DISPOSABLE_CI/);
assert.match(restoreTest, /GITHUB_ACTIONS/);
assert.match(restoreTest, /repairtrack_test_restore/);

console.log('PASS: CI failure propagation, diagnostic-only always() steps, synthetic fixture guards and disposable migration/restore boundaries.');
