<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/database/normalize_demo_credentials.php';

use App\Services\CodeGenerator;
use App\Services\QrService;

$count = 0;
function checkCredential(bool $condition, string $message): void {
    global $count;
    if (!$condition) { throw new RuntimeException($message); }
    ++$count;
    echo "PASS: {$message}\n";
}
$rows = [
    ['id'=>1, 'ticket_code'=>'A3F9C', 'portal_pin'=>'4501', 'contact_number'=>'09171234501'],
    ['id'=>2, 'ticket_code'=>'RT0000002', 'portal_pin'=>'759217', 'contact_number'=>'+63 917 123 0007'],
    ['id'=>3, 'ticket_code'=>'RT0000003', 'portal_pin'=>'751352', 'contact_number'=>'09171230042'],
];
$candidates = ['A3F9C', 'FFFFF', '0000A', '0000A', 'B0000'];
$plan = planDemoCredentialChanges($rows, ['fffff'], static function () use (&$candidates): string { return array_shift($candidates); });
checkCredential(count($plan) === 2, 'Only RT-prefixed demo records change');
checkCredential(array_column($plan, 'id') === [2,3], 'Original ticket IDs retained');
checkCredential(array_column($plan, 'new_code') === ['0000A','B0000'], 'Existing codes, login attempt codes and batch collisions are skipped');
checkCredential(array_column($plan, 'new_pin') === ['0007','0042'], 'PINs use last four phone digits including leading zeroes');
checkCredential(planDemoCredentialChanges([$rows[0]], []) === [], 'Valid existing credentials remain untouched');
$bad = $rows[1]; $bad['contact_number'] = '12';
$rejected = false;
try { planDemoCredentialChanges([$bad], []); } catch (RuntimeException) { $rejected = true; }
checkCredential($rejected, 'Invalid phone prevents a conversion plan');
$bad = $rows[1]; $bad['ticket_code'] = 'WRONGCODE';
$rejected = false;
try { planDemoCredentialChanges([$bad], []); } catch (RuntimeException) { $rejected = true; }
checkCredential($rejected, 'Unexpected non-demo credential format is rejected');
checkCredential(CodeGenerator::extractPortalPin('09171230007') === '0007', 'Intake PIN generator preserves leading zeroes');
checkCredential(QrService::parsePayload('a3f9c') === ['kind'=>'code','value'=>'A3F9C'], 'QR parser accepts a five-character hex code');
checkCredential(QrService::parsePayload('http://localhost/RepairTrack/public/track?code=0000A') === ['kind'=>'code','value'=>'0000A'], 'Legacy five-character QR URL resolves');
checkCredential(QrService::parsePayload('RT0000033')['kind'] === 'invalid', 'Old RT code is no longer accepted by QR parser');
checkCredential(QrService::parsePayload('https://localhost/q/abcdefghijklmnopqrstuv')['kind'] === 'token', 'Opaque QR token remains supported');
$batch = [];
for ($i=1; $i<=120; ++$i) { $batch[] = ['id'=>$i,'ticket_code'=>sprintf('RT%07d',$i),'portal_pin'=>'123456','contact_number'=>'09171230007']; }
$batchPlan = planDemoCredentialChanges($batch, []);
checkCredential(count($batchPlan) === 120 && count(array_unique(array_column($batchPlan,'new_code'))) === 120, '120-ticket batch gets unique codes');
checkCredential(count(array_filter($batchPlan, static fn($r) => preg_match('/^[0-9A-F]{5}$/D',$r['new_code']) && $r['new_pin']==='0007')) === 120, 'All generated credentials satisfy the required format');
echo "Credential checks: {$count} passed. Database writes not exercised.\n";
