<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Validation and bounded, account-scoped intake forms. Draft contact details stay
 * in the server session; a successful form token points to its original ticket.
 */
final class IntakeWorkflow
{
    public const FORM_LIFETIME_SECONDS = 7200;
    public const MAX_FORMS = 20;
    public const MAX_ISSUES = 30;
    private const SESSION_KEY = 'intake_forms_v1';

    public const FIELD_LIMITS = [
        'customer_name' => 120,
        'contact_number' => 30,
        'email' => 150,
        'device_type' => 60,
        'device_type_other' => 60,
        'brand' => 80,
        'brand_other' => 80,
        'model' => 100,
        'model_other' => 100,
        'serial_imei' => 100,
        'accessories' => 255,
        'reported_issue' => 4000,
        'reported_issue_other' => 4000,
        'courier_name' => 100,
        'courier_tracking_no' => 100,
        'arrival_condition_notes' => 4000,
    ];

    private const LABELS = [
        'customer_name' => 'Customer name', 'contact_number' => 'Contact number',
        'email' => 'Email address', 'device_type' => 'Device type',
        'device_type_other' => 'Custom device type', 'brand' => 'Brand',
        'brand_other' => 'Custom brand', 'model' => 'Model', 'model_other' => 'Custom model',
        'serial_imei' => 'Serial or IMEI', 'accessories' => 'Included accessories',
        'reported_issue' => 'Reported issue', 'reported_issue_other' => 'Additional issue details',
        'courier_name' => 'Courier name', 'courier_tracking_no' => 'Courier tracking number',
        'arrival_condition_notes' => 'Arrival condition notes',
    ];

    public static function defaults(): array
    {
        return array_fill_keys(array_keys(self::FIELD_LIMITS), '') + [
            'existing_customer_id' => '', 'technician_id' => '', 'selected_issues' => [],
            'intake_type' => 'Walk-in', 'customer_acknowledged' => '', 'save_to_catalog' => '1',
        ];
    }

    /** @return array{draft: array, values: array, errors: array<string, string>} */
    public static function validate(array $input): array
    {
        $draft = self::defaults();
        $errors = [];
        foreach (self::FIELD_LIMITS as $field => $limit) {
            $draft[$field] = self::textValue($input[$field] ?? '', $field, $limit, $errors);
        }
        foreach (['existing_customer_id', 'technician_id'] as $field) {
            $raw = $input[$field] ?? '';
            $raw = is_int($raw) ? (string) $raw : $raw;
            if (!is_string($raw)) {
                $draft[$field] = '';
                $errors[$field] = 'Choose a valid ' . ($field === 'technician_id' ? 'technician.' : 'returning customer.');
                continue;
            }
            $raw = trim($raw);
            $draft[$field] = substr($raw, 0, 11);
            if ($raw !== '' && (strlen($raw) > 10 || !ctype_digit($raw)
                || (int) $raw < 1 || (int) $raw > 4294967295)) {
                $errors[$field] = 'Choose a valid ' . ($field === 'technician_id' ? 'technician.' : 'returning customer.');
            }
        }

        $kind = $input['intake_type'] ?? 'Walk-in';
        if (!is_string($kind) || !in_array($kind, ['Walk-in', 'Mail-in'], true)) {
            $errors['intake_type'] = 'Choose Walk-in or Mail-in.';
            $kind = 'Walk-in';
        }
        $draft['intake_type'] = $kind;
        foreach (['customer_acknowledged', 'save_to_catalog'] as $field) {
            $value = $input[$field] ?? '';
            $draft[$field] = in_array($value, ['1', 1], true) ? '1' : '';
            if (!in_array($value, ['', '0', '1', 0, 1], true)) {
                $errors[$field] = $field === 'customer_acknowledged'
                    ? 'Confirm the customer acknowledgment.' : 'Choose whether to save custom catalog values.';
            }
        }
        if ($draft['customer_acknowledged'] !== '1') {
            $errors['customer_acknowledged'] = 'Confirm that the device condition, accessories, and storage policy were reviewed with the customer.';
        }

        $issues = $input['selected_issues'] ?? [];
        if (!is_array($issues) || !array_is_list($issues)) {
            $errors['selected_issues'] = 'Choose reported issues from the list or enter the issue details.';
            $issues = [];
        }
        if (count($issues) > self::MAX_ISSUES) {
            $errors['selected_issues'] = 'Choose no more than ' . self::MAX_ISSUES . ' reported issues.';
        }
        $otherIssueSelected = false;
        foreach (array_slice($issues, 0, self::MAX_ISSUES) as $issue) {
            if (!is_string($issue) || !mb_check_encoding($issue, 'UTF-8')
                || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $issue)) {
                $errors['selected_issues'] = 'Choose valid reported issues or enter the issue details.';
                continue;
            }
            $issue = trim($issue);
            if ($issue === '__other__') {
                $otherIssueSelected = true;
                continue;
            }
            if ($issue === '') {
                continue;
            }
            if (mb_strlen($issue, 'UTF-8') > 160) {
                $errors['selected_issues'] = 'Each selected catalog issue must be no longer than 160 characters.';
                $issue = mb_substr($issue, 0, 161, 'UTF-8');
            }
            if (!in_array($issue, $draft['selected_issues'], true)) {
                $draft['selected_issues'][] = $issue;
            }
        }
        if ($otherIssueSelected && $draft['reported_issue_other'] === '') {
            $errors['reported_issue_other'] = 'Describe the other reported issue.';
        }

        $values = $draft;
        foreach (['customer_name', 'contact_number', 'email', 'serial_imei'] as $field) {
            if ($draft[$field] === '') {
                $errors[$field] ??= self::LABELS[$field] . ' is required.';
            }
        }
        foreach (['device_type', 'brand', 'model'] as $field) {
            $resolvedField = $draft[$field] === '__other__' ? $field . '_other' : $field;
            $values[$field] = $draft[$resolvedField];
            if ($values[$field] === '') {
                $errors[$resolvedField] ??= self::LABELS[$resolvedField] . ' is required.';
            }
        }

        if (!isset($errors['email'])) {
            $email = ContactValidator::validateEmail($draft['email']);
            if (!$email['valid']) {
                $errors['email'] = $email['error'] ?? 'Enter a valid email address.';
            } else {
                $values['email'] = $email['normalized'];
            }
        }
        if (!isset($errors['contact_number'])) {
            $phone = ContactValidator::validatePhone($draft['contact_number']);
            if (!$phone['valid']) {
                $errors['contact_number'] = $phone['error'] ?? 'Enter a valid contact number.';
            } else {
                $values['contact_number'] = $phone['normalized'];
            }
        }

        $reported = $draft['selected_issues'];
        if ($draft['reported_issue_other'] !== '') {
            $reported[] = $draft['reported_issue_other'];
        }
        $values['reported_issue'] = $reported ? implode('; ', $reported) : $draft['reported_issue'];
        if ($values['reported_issue'] === '') {
            $errors['reported_issue'] = 'Choose at least one reported issue or enter the issue details.';
        }
        if ($kind === 'Mail-in') {
            foreach (['courier_name', 'courier_tracking_no'] as $field) {
                if ($draft[$field] === '') {
                    $errors[$field] ??= self::LABELS[$field] . ' is required for a mail-in device.';
                }
            }
        } else {
            // Preserve hidden delivery values in the draft, but never store them
            // on a walk-in ticket if the staff member changed the intake type.
            foreach (['courier_name', 'courier_tracking_no', 'arrival_condition_notes'] as $field) {
                $values[$field] = null;
                unset($errors[$field]);
            }
        }
        foreach (['existing_customer_id', 'technician_id'] as $field) {
            $values[$field] = $draft[$field] !== '' && !isset($errors[$field]) ? (int) $draft[$field] : null;
        }
        $values['save_to_catalog'] = $draft['save_to_catalog'] === '1';
        $values['customer_acknowledged'] = $draft['customer_acknowledged'] === '1';

        return ['draft' => $draft, 'values' => $values, 'errors' => $errors];
    }

    private static function textValue(mixed $value, string $field, int $limit, array &$errors): string
    {
        $label = self::LABELS[$field];
        if (!is_string($value)) {
            $errors[$field] = 'Enter a single value for ' . strtolower($label) . '.';
            return '';
        }
        if (!mb_check_encoding($value, 'UTF-8')) {
            $errors[$field] = $label . ' contains invalid text. Please enter it again.';
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value)) {
            $errors[$field] = $label . ' contains unsupported control characters.';
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        }
        $value = trim($value);
        if (mb_strlen($value, 'UTF-8') > $limit) {
            $errors[$field] = $label . ' must be no longer than ' . $limit . ' characters.';
            // A bounded extra character leaves the error visible in the restored
            // field without retaining an arbitrarily large malicious submission.
            $value = mb_substr($value, 0, $limit + 1, 'UTF-8');
        }
        return $value;
    }

    /** The selected customer is reused, not edited through an intake form. */
    public static function customerMatches(array $stored, array $submitted): bool
    {
        $storedPhone = ContactValidator::validatePhone((string) ($stored['contact_number'] ?? ''));
        return $storedPhone['valid']
            && trim((string) ($stored['full_name'] ?? '')) === ($submitted['full_name'] ?? null)
            && $storedPhone['normalized'] === ($submitted['contact_number'] ?? null)
            && strtolower(trim((string) ($stored['email'] ?? ''))) === ($submitted['email'] ?? null);
    }

    /** @return array{token: string, staff_id: int, branch_id: int, expires_at: int, ticket_id: ?int, draft: array, errors: array, photo_notice: string} */
    public static function open(array $staff, mixed $requestedToken = null, ?int $now = null): array
    {
        $now ??= time();
        $existing = self::get($staff, $requestedToken, $now);
        if ($existing !== null) {
            return $existing;
        }
        $forms = &$_SESSION[self::SESSION_KEY];
        while (count($forms) >= self::MAX_FORMS) {
            $oldest = array_key_first($forms);
            foreach ($forms as $candidate => $entry) {
                if ($entry['ticket_id'] !== null) {
                    $oldest = $candidate;
                    break;
                }
            }
            unset($forms[$oldest]);
        }
        $token = bin2hex(random_bytes(32));
        $forms[$token] = [
            'token' => $token, 'staff_id' => (int) $staff['id'], 'branch_id' => (int) $staff['branch_id'],
            'expires_at' => $now + self::FORM_LIFETIME_SECONDS, 'ticket_id' => null,
            'draft' => self::defaults(), 'errors' => [], 'photo_notice' => '',
        ];
        if ($requestedToken !== null && $requestedToken !== '') {
            $forms[$token]['errors']['_form'] = 'That intake form expired or is no longer available. Review a new form before submitting.';
        }
        return $forms[$token];
    }

    public static function get(array $staff, mixed $token, ?int $now = null): ?array
    {
        self::prune($now ?? time());
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $entry = $_SESSION[self::SESSION_KEY][$token] ?? null;
        return self::belongsTo($entry, $staff) ? $entry : null;
    }

    public static function preserve(array $staff, string $token, array $draft, array $errors, string $photoNotice = '', ?int $now = null): void
    {
        $entry = $_SESSION[self::SESSION_KEY][$token] ?? null;
        if (!self::belongsTo($entry, $staff) || $entry['ticket_id'] !== null) {
            throw new \LogicException('Cannot update a completed or unrelated intake form.');
        }
        // The controller supplies the validator's bounded, known-key draft.
        $entry['draft'] = array_intersect_key($draft, self::defaults()) + self::defaults();
        $entry['errors'] = $errors;
        $entry['photo_notice'] = $photoNotice;
        $entry['expires_at'] = ($now ?? time()) + self::FORM_LIFETIME_SECONDS;
        $_SESSION[self::SESSION_KEY][$token] = $entry;
    }

    public static function complete(array $staff, string $token, int $ticketId, ?int $now = null): void
    {
        $entry = $_SESSION[self::SESSION_KEY][$token] ?? null;
        // Do not expire a form between its validated POST and successful commit.
        if (!self::belongsTo($entry, $staff) || $ticketId < 1
            || ($entry['ticket_id'] !== null && $entry['ticket_id'] !== $ticketId)) {
            throw new \LogicException('Cannot complete an unrelated intake form.');
        }
        $entry['ticket_id'] = $ticketId;
        $entry['draft'] = self::defaults();
        $entry['errors'] = [];
        $entry['photo_notice'] = '';
        $entry['expires_at'] = ($now ?? time()) + self::FORM_LIFETIME_SECONDS;
        $_SESSION[self::SESSION_KEY][$token] = $entry;
    }

    private static function belongsTo(mixed $entry, array $staff): bool
    {
        return is_array($entry)
            && ($entry['staff_id'] ?? null) === (int) ($staff['id'] ?? 0)
            && ($entry['branch_id'] ?? null) === (int) ($staff['branch_id'] ?? 0);
    }

    private static function prune(int $now): void
    {
        $forms = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($forms)) {
            $forms = [];
        }
        foreach ($forms as $token => $entry) {
            if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)
                || !is_array($entry) || !is_int($entry['expires_at'] ?? null) || $entry['expires_at'] <= $now
                || !is_int($entry['staff_id'] ?? null) || !is_int($entry['branch_id'] ?? null)
                || !array_key_exists('ticket_id', $entry)
                || ($entry['ticket_id'] !== null && (!is_int($entry['ticket_id']) || $entry['ticket_id'] < 1))
                || !is_array($entry['draft'] ?? null) || !is_array($entry['errors'] ?? null)
                || !is_string($entry['photo_notice'] ?? null)) {
                unset($forms[$token]);
            }
        }
        $_SESSION[self::SESSION_KEY] = $forms;
    }
}
