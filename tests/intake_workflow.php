<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\IntakeWorkflow;

$checks = 0;
function checkIntake(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    $checks++;
    echo 'PASS: ' . $label . "\n";
}

$valid = [
    'customer_name' => '  Juan Dela Cruz  ', 'contact_number' => '+63 917 123 4567',
    'email' => 'JUAN@example.com', 'device_type' => 'Phone', 'brand' => 'Apple',
    'model' => 'iPhone 13', 'serial_imei' => 'SERIAL-001', 'accessories' => 'Case',
    'selected_issues' => ['Battery drain', 'Battery drain', ' Screen damage '],
    'reported_issue_other' => 'Intermittent charging', 'intake_type' => 'Walk-in',
    'customer_acknowledged' => '1', 'save_to_catalog' => '1',
    'courier_name' => 'Old courier', 'courier_tracking_no' => 'OLD-TRACK',
    'arrival_condition_notes' => 'Old delivery notes',
];
$result = IntakeWorkflow::validate($valid);
checkIntake($result['errors'] === []
    && $result['values']['customer_name'] === 'Juan Dela Cruz'
    && $result['values']['email'] === 'juan@example.com'
    && $result['values']['contact_number'] === '09171234567'
    && $result['values']['reported_issue'] === 'Battery drain; Screen damage; Intermittent charging',
    'A valid intake normalizes contacts and combines selected and written issues without duplicates');
checkIntake($result['draft']['email'] === 'JUAN@example.com'
    && $result['draft']['courier_tracking_no'] === 'OLD-TRACK'
    && $result['values']['courier_name'] === null
    && $result['values']['courier_tracking_no'] === null
    && $result['values']['arrival_condition_notes'] === null,
    'Draft values survive navigation while walk-in ticket values exclude hidden mail-in data');

$custom = $valid;
$custom['device_type'] = $custom['brand'] = $custom['model'] = '__other__';
$custom['device_type_other'] = 'Game console';
$custom['brand_other'] = 'Custom brand';
$custom['model_other'] = 'Custom model';
$customResult = IntakeWorkflow::validate($custom);
checkIntake($customResult['errors'] === [] && $customResult['values']['device_type'] === 'Game console'
    && $customResult['values']['brand'] === 'Custom brand' && $customResult['values']['model'] === 'Custom model'
    && $customResult['draft']['device_type'] === '__other__',
    'Custom catalog fields resolve without losing the selected Other values in the draft');
unset($custom['brand_other']);
checkIntake(isset(IntakeWorkflow::validate($custom)['errors']['brand_other']),
    'A selected Other option requires its matching custom field');

$mail = $valid;
$mail['intake_type'] = 'Mail-in';
$mail['courier_name'] = $mail['courier_tracking_no'] = '';
$mailResult = IntakeWorkflow::validate($mail);
checkIntake(isset($mailResult['errors']['courier_name'], $mailResult['errors']['courier_tracking_no'])
    && !isset($mailResult['errors']['arrival_condition_notes']),
    'Mail-in requires courier and tracking details while condition notes remain optional');

$required = $valid;
$required['serial_imei'] = '';
unset($required['customer_acknowledged']);
$required['selected_issues'] = [];
$required['reported_issue_other'] = '';
$requiredResult = IntakeWorkflow::validate($required);
checkIntake(isset($requiredResult['errors']['serial_imei'], $requiredResult['errors']['customer_acknowledged'], $requiredResult['errors']['reported_issue']),
    'The server enforces serial, acknowledgment, and a reported issue');

$bad = $valid;
$bad['customer_name'] = ['unexpected'];
$bad['contact_number'] = 'call me';
$bad['email'] = 'not an email';
$bad['selected_issues'] = [['nested'], 'Battery drain'];
$bad['technician_id'] = '1 OR 1=1';
$bad['existing_customer_id'] = ['9'];
$bad['customer_acknowledged'] = ['1'];
$badResult = IntakeWorkflow::validate($bad);
checkIntake(isset($badResult['errors']['customer_name'], $badResult['errors']['contact_number'], $badResult['errors']['email'],
    $badResult['errors']['selected_issues'], $badResult['errors']['technician_id'], $badResult['errors']['existing_customer_id'],
    $badResult['errors']['customer_acknowledged']) && $badResult['draft']['customer_name'] === '',
    'Malformed arrays, invalid contacts, and hostile identifiers produce field errors instead of coercions');

$oversized = $valid;
$oversized['customer_name'] = str_repeat('界', 121);
$oversized['serial_imei'] = str_repeat('X', 101);
$oversized['reported_issue_other'] = str_repeat('X', 8000);
$oversized['selected_issues'] = array_fill(0, 31, 'Battery drain');
$oversized['accessories'] = "Cable\0hidden";
$oversizedResult = IntakeWorkflow::validate($oversized);
checkIntake(isset($oversizedResult['errors']['customer_name'], $oversizedResult['errors']['serial_imei'],
    $oversizedResult['errors']['reported_issue_other'], $oversizedResult['errors']['selected_issues'], $oversizedResult['errors']['accessories'])
    && mb_strlen($oversizedResult['draft']['reported_issue_other'], 'UTF-8') === 4001
    && !str_contains($oversizedResult['draft']['accessories'], "\0"),
    'Schema lengths, issue count, control characters, and retained draft size are bounded');

$customer = ['full_name' => 'Juan Dela Cruz', 'contact_number' => '+639171234567', 'email' => 'JUAN@example.com'];
$identity = ['full_name' => 'Juan Dela Cruz', 'contact_number' => '09171234567', 'email' => 'juan@example.com'];
checkIntake(IntakeWorkflow::customerMatches($customer, $identity)
    && !IntakeWorkflow::customerMatches($customer, array_replace($identity, ['full_name' => 'Another customer']))
    && !IntakeWorkflow::customerMatches($customer, array_replace($identity, ['email' => 'different@example.com']))
    && !IntakeWorkflow::customerMatches($customer, array_replace($identity, ['contact_number' => '09179999999'])),
    'Returning-customer reuse requires matching identity with equivalent normalized contact formatting');

$_SESSION = [];
$staff = ['id' => 4, 'branch_id' => 2];
$first = IntakeWorkflow::open($staff, null, 1000);
$second = IntakeWorkflow::open($staff, null, 1000);
IntakeWorkflow::preserve($staff, $first['token'], $result['draft'], ['serial_imei' => 'Check this serial.'], 'Select the photo again.', 1001);
$secondDraft = array_replace($result['draft'], ['customer_name' => 'Maria Santos']);
IntakeWorkflow::preserve($staff, $second['token'], $secondDraft, ['email' => 'Check this email.'], '', 1002);
$restored = IntakeWorkflow::open($staff, $first['token'], 1003);
checkIntake($first['token'] !== $second['token'] && strlen($first['token']) === 64
    && $restored['draft']['customer_name'] === 'Juan Dela Cruz'
    && $restored['errors'] === ['serial_imei' => 'Check this serial.']
    && $restored['photo_notice'] === 'Select the photo again.'
    && IntakeWorkflow::get($staff, $second['token'], 1003)['draft']['customer_name'] === 'Maria Santos',
    'Separate form tokens preserve independent tab drafts, field errors, and photo notices');
checkIntake(IntakeWorkflow::get(['id' => 5, 'branch_id' => 2], $first['token'], 1003) === null
    && IntakeWorkflow::get(['id' => 4, 'branch_id' => 3], $first['token'], 1003) === null
    && IntakeWorkflow::get($staff, ['bad'], 1003) === null
    && IntakeWorkflow::get($staff, 'bad-token', 1003) === null,
    'Draft tokens cannot cross staff accounts or branches and malformed tokens are rejected');

IntakeWorkflow::complete($staff, $first['token'], 4242, 1004);
$completed = IntakeWorkflow::get($staff, $first['token'], 1005);
$overwriteRejected = false;
try {
    IntakeWorkflow::preserve($staff, $first['token'], $secondDraft, [], '', 1005);
} catch (LogicException $error) {
    $overwriteRejected = true;
}
checkIntake($completed['ticket_id'] === 4242 && $completed['draft']['customer_name'] === ''
    && $completed['errors'] === [] && $overwriteRejected
    && IntakeWorkflow::open($staff, $first['token'], 1006)['ticket_id'] === 4242,
    'A completed token keeps the original ticket, clears contact drafts, and cannot be rewritten');
checkIntake(IntakeWorkflow::get($staff, $first['token'], 1004 + IntakeWorkflow::FORM_LIFETIME_SECONDS) === null,
    'Expired forms and completed-token mappings stop being accepted');

$_SESSION = [];
$oldest = IntakeWorkflow::open($staff, null, 2000);
for ($i = 1; $i <= IntakeWorkflow::MAX_FORMS; $i++) {
    IntakeWorkflow::open($staff, null, 2000 + $i);
}
checkIntake(count($_SESSION['intake_forms_v1']) === IntakeWorkflow::MAX_FORMS
    && IntakeWorkflow::get($staff, $oldest['token'], 2030) === null,
    'The session retains only a bounded number of intake forms');

echo "Intake workflow: {$checks}/{$checks} checks passed.\n";
