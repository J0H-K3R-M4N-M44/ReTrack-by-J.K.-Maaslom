# RepairTrack communications, email and password recovery

## Scope and safety boundaries

This work extends the existing per-device customer conversation model. It does not create a second messaging system, change repair status when a message is sent, or turn customer request approval into an automatic cancellation, bill reversal or refund.

Customer-visible messages and private staff notes are stored in the same conversation history with an explicit `visibility` value (`CUSTOMER` or `INTERNAL`). Customer-facing queries always filter to `CUSTOMER`; authorized staff views can see both. Internal notes never enter customer email notifications. The customer portal continues to authenticate with the private tracking code and PIN.

## Implemented in the current development increment

### Shared customer communication inbox

- Added `admin/customer-inbox.php` and `app/customer/inbox.php`.
- The inbox lists existing per-device conversation and service-request threads, with search by customer, ticket, device, subject or latest message.
- Status filters cover Open, In Review, Approved, Declined, Resolved and Withdrawn.
- The list displays branch, customer, ticket/device, assigned technician, latest message and thread status. Customer-facing sender labels distinguish Technician, Front Desk and Branch Manager without exposing staff email addresses.
- Access uses the existing `consoleScope()` contract. Branch staff are limited to active assigned branches; technicians are additionally limited to devices assigned to them.
- Viewer and read-only roles do not receive conversation inbox access.
- A guided tour entry and workspace navigation item are included.
- Conversation response state is separate from request-decision status: NEW, IN_REVIEW, WAITING_CUSTOMER, WAITING_INTERNAL and RESOLVED. Customer replies reopen the response state; only a Branch Manager can manually reopen a resolved conversation. The staff inbox filters by response state, and customer tracking shows a plain-language state.
- Staff can post either a customer-visible reply or a clearly labelled internal coordination note. Internal notes move the response state to WAITING_INTERNAL, are visible only to authorized staff, and create unread activity for other authorized staff.
- Staff transitions and customer-triggered reopening are recorded in audit events with before/after state values. Additive migrations are `customer_interaction_response_state.sql`, `customer_interaction_waiting_internal_state.sql` and `customer_interaction_message_visibility.sql`.

### Live conversation refresh and inbox prioritization

- Customer tracking, the staff conversation view and the shared branch inbox check their existing authenticated page every 15 seconds while the tab is visible.
- The check compares server-rendered conversation revision hashes using a same-origin, no-store request. When relevant data changes, the current view refreshes automatically; it does not inject fetched HTML or parse untrusted markup.
- Polling pauses while a user is focused in or has edited a form, preserving unsent messages and filter changes. Hidden tabs do not poll; returning to a visible tab triggers a check. Temporary failures use bounded backoff, and the scroll position is restored after an automatic refresh.
- A concise accessible status announcement reports that a conversation changed without reading private message contents aloud.
- The shared inbox sorts conversations awaiting a public staff response first, then unread activity, then most recently updated. It displays `Reply needed` and `Unread activity` independently when both conditions apply, so the priority label does not hide the per-user unread state. An internal note does not count as a customer-facing reply and cannot clear the reply-needed priority. Resolved conversations are excluded from that priority.
- The browser regression posts a customer reply while the staff inbox remains open and waits for it to appear without reloading. It also verifies that a technician reply appears in the customer portal without a manual reload.

### Per-user unread state

- Added `customer_interaction_reads` to the fresh schema and the idempotent `customer_interactions.sql` migration.
- Each staff user has an independent last-read message cursor for each thread.
- A latest customer message is marked unread for a staff member when its message ID is newer than that member's read cursor.
- Opening a conversation from the inbox submits a CSRF-protected POST to mark it read; a GET request does not mutate read state.
- A staff member clearing their unread state does not clear another staff member's indicator.
- The migration runner detects a missing read-state table and reruns the idempotent communication migration.

### Email outbox security

- `sendRepairTrackMail()` accepts an explicit sensitive-content flag.
- Password-reset and queued customer-conversation email content are never written to the local outbox. The archive retains delivery metadata and a redaction marker only.
- The outbox's `ok` value now means provider acceptance, not merely that a local archive file was written.
- The result distinguishes provider acceptance, local archive persistence and whether manual retry is required.
- A shared branded transactional-email shell is now used for queued customer/technician notifications and password recovery; headline/footer text is escaped and content bodies remain authored HTML.
- Customer-visible staff replies are queued for a verified customer email. The worker prefers contacts marked `preferred_for_notifications`, then primary verified email, then another verified email. If no verified email exists, the job becomes a non-retryable missing-verified-recipient failure. It never sends to an unverified address. Emails include the current conversation response state. New customer messages are queued for the currently assigned active technician and the branch's active Front Desk and Branch Manager accounts. Notifications are enqueued after the message transaction commits.
- The durable `mail_delivery_queue` stores only event keys, template names and foreign-key identifiers; it does not duplicate email addresses, message bodies or recovery tokens.
- The Super Admin outbox shows metadata-only queue status and offers a CSRF-protected, audited requeue action for individual FAILED jobs. Requeueing does not send immediately; the CLI worker processes it. The requeue POST is included in the route mutation inventory.
- `tools/process_mail_queue.php` is a CLI-only worker with a single-worker database lock, stale-worker recovery, event deduplication, six bounded attempts and retry delays of 1m, 5m, 15m, 1h and 4h. It supports `--dry-run` and `--retry-failed`.
- Mail transport diagnostics are available in the Super Admin outbox. SMTP requires `mail_host`, `mail_port`, a valid `mail_from`, a supported `mail_encryption` (`tls`, `ssl` or `none`) and Composer-installed PHPMailer. Credentials must be set only in the private local configuration.
- PHP `mail()` fallback is disabled by default. It can be enabled explicitly with `mail_allow_php_mail => true` only when no SMTP configuration is supplied. A configured but failing SMTP transport never falls back to PHP mail, avoiding accidental duplicate sends.
- With neither transport configured, RepairTrack operates in outbox-only mode. Password recovery reports a generic response and revokes an unaccepted token; queued notifications remain retryable.
- SMTP acceptance marks a queue job as sent; it does not claim inbox delivery. Failed sends remain queued for retry, and terminal failures can be manually requeued. Delivery is at-least-once, not exactly-once: a crash after provider acceptance but before the status update can cause a duplicate on recovery. The unique event key prevents duplicate job creation, not provider-side duplicates.
- Automated browser/PHP fixtures explicitly suppress external notification dispatch.
- SMTP exceptions are logged by exception class, not raw message text.
- Outbox directory/file permissions are tightened on Unix-like filesystems; the root Apache rules deny direct HTTP access to `storage/`.
- The administrator outbox suppresses password-reset and conversation-notification bodies from new and legacy records. Its queue panel shows only template/status/attempt metadata, never recipients or message content.
- Added `tools/redact_mail_outbox.php`: dry-run by default; `--apply` replaces legacy password-reset and conversation-notification bodies while preserving metadata and files.

### Password recovery

- Recovery emails are sent with the sensitive-content flag.
- If SMTP/PHP mail does not accept the recovery email, the newly issued token is revoked. A local outbox archive is not treated as a usable delivery channel.
- New recovery URLs carry the token in a URL fragment, which browsers do not send in HTTP requests or access-log query strings. The reset page extracts it into the POST form and removes it from browser history; legacy query-string links are cleaned after load. The page sends `Referrer-Policy: no-referrer` and `Cache-Control: no-store`.
- Existing hashed-token storage, 30-minute expiry, single-use locking, active-account check, CSRF protection and password policy are retained.
- Password changes continue to invalidate old sessions through the existing credential-version check; the user must sign in again.

## Local operator actions

Inspect the queue without sending or changing state:

```bash
php tools/process_mail_queue.php --dry-run
```

Process due notification jobs after SMTP is configured:

```bash
php tools/process_mail_queue.php --limit=25
```

Requeue terminal failures for another bounded attempt cycle:

```bash
php tools/process_mail_queue.php --retry-failed --limit=25
```

The worker is not scheduled automatically; run it manually or configure a local scheduler. Password-reset emails bypass this queue because their one-time tokens must never be persisted in queue metadata or message bodies.

Inspect legacy outbox records without changing files:

```bash
php tools/redact_mail_outbox.php
```

After reviewing the count, redact the identified legacy recovery records:

```bash
php tools/redact_mail_outbox.php --apply
```

This operation preserves the JSON records and their delivery metadata but replaces the message bodies. It should be run from the project root with the application mail sender paused.

## Verification added

- `tests/customer-interactions.php` now covers branch/assignment-scoped inbox results, viewer denial, independent per-user read cursors, mark-read authorization, response-state transitions, manager-only reopening, audit records and internal-note privacy.
- `tests/customer-interactions-browser.mjs` now exercises the shared inbox, response-state filtering, customer-visible state, internal-note isolation, unread customer-reply badge after internal notes, CSRF-protected mark-read POST, badge clearing and inbox overflow at 1440/768/390/320px.
- `tests/migrations.php` simulates missing read-state, response-state, internal-coordination enum and message-visibility schema elements and verifies additive migrations restore them.
- `tests/mail-security-contract.php` writes a synthetic sensitive email to the outbox without attempting external transport, verifies that its token and bodies are absent, checks provider-acceptance semantics, shared-template escaping and the legacy-redaction contract.
- `tests/mail-smtp-integration.php` exercises the real PHPMailer SMTP client against `tests/fixtures/smtp-stub-server.php` on loopback only. It covers provider acceptance, an SMTP 550 recipient rejection and a delayed greeting that exceeds the six-second client timeout. The CI job installs a current PHPMailer release in a temporary dependency directory, uses only `.test` recipients, and verifies that acceptance is not reported as inbox delivery while rejection/timeout remain retryable. This does not contact an external mail provider or prove production-provider deliverability.
- `tests/staff-browser.mjs` verifies the Super Admin queue overview is metadata-only and password-reset outbox bodies remain redacted.
- `tests/customer-interactions.php` checks notification event deduplication and the retry backoff schedule; the MVP workflow runs the worker in read-only dry-run mode.
- `tests/migrations.php` verifies that the additive migration restores both conversation read state and the durable mail queue.
- `tests/route-security-inventory.mjs` includes the read-only inbox route and the CSRF-protected mail-outbox requeue mutation.
- `tests/learning-center-contract.php` checks tour coverage for the new route.
- The MVP stabilization workflow lints and runs the mail security contract and includes the inbox/migration files in its trigger filters.

## Remaining verification and operational work

The main communication, internal-note privacy, staff notification routing, email transport diagnostics and password-reset flows are implemented. The worker now falls back across verified customer email contacts when no preferred address is configured, and permanent recipient/assignment failures are classified as terminal rather than pointlessly retried. Remaining work is verification rather than a new parallel messaging design:

1. Add a real local SMTP-stub integration test for PHPMailer timeout and rejection behavior. Current worker regression simulates timeout/rejection outcomes at the queue boundary, verifies bounded retry state transitions and stale-worker recovery; it does not claim a live SMTP handshake.
2. Extend password-recovery regression to cover provider delivery failure and browser-level recovery after SMTP acceptance. The PHP regression now races two independent processes against one token and confirms credential-version session invalidation. The credential-version check already enforces session invalidation at the authentication boundary.
3. Complete integrated regression and final evidence/handover. Actual SMTP delivery still requires a configured test provider.

SMTP acceptance is not proof of inbox delivery. No real SMTP delivery or local XAMPP browser test is claimed by this documentation.
