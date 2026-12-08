# Owner decisions and GUI overhaul record — 7 December 2026

**Repository:** `J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom`  
**Branch:** `integrity-review-2026-12-04`  
**PR:** [#66 — draft, open and unmerged](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/pull/66)

## Owner decisions

1. **Chrome is the preferred automated browser.** Browser workflows must set `CHROME_PATH` to the installed Google Chrome executable and fail clearly if it is unavailable. The relevant CI workflows already resolve `google-chrome` into `CHROME_PATH`. This repository change cannot alter the default browser setting on the owner's personal computer.
2. **Human UAT and human accessibility sessions are waived as immediate project gates.** Use automated Playwright simulations for route navigation, role fixtures, keyboard traversal, focus containment/restoration, accessible-name checks, reduced-motion preferences, responsive overflow, screenshots, loading/empty/stale/error/offline states and mutation replay protection where supported.
3. **No human accessibility conformance claim is permitted.** Automated simulations are regression evidence only. They do not replace screen-reader evaluation, real keyboard usability, cognitive usability or formal WCAG conformance assessment. Record human review as owner-waived/deferred, not passed.
4. **Online deployment is postponed indefinitely.** No hosted deployment, production configuration, online demo claim, production migration, merge or release is authorized. Localhost remains the only intended demonstration target until the owner changes this decision.
5. **GUI implementation is authorized within WP-01 through WP-05** already approved in issue #76. WP-06/WP-07 remain deferred. Preserve PHP server-rendered architecture, route entry points, business logic, permissions, CSRF, branch/resource scope, financial/inventory semantics, repair lifecycle and audit behavior.
6. **Tracking credentials remain unchanged:** five-character hexadecimal portal code and four-digit phone-suffix PIN. Document as low-assurance convenience verification; do not redesign the credential flow.

## Automated browser acceptance standard

- Prefer the installed Google Chrome binary via `CHROME_PATH`; do not silently treat an unrelated browser as equivalent.
- Use synthetic data and local-only browser routing for test environments.
- Exercise representative routes at 320, 360, 390, 768 and 1440 CSS px where applicable.
- Check document overflow, clipped controls, fixed-dock obstruction, readable table labels, visible focus, keyboard-operable disclosures, dialog/drawer focus containment and restoration, and reduced-motion behavior.
- Simulate HTTP 401/403/404/409/429/500, malformed responses, offline/aborted requests, timeout, stale forms, empty data and failed secondary refreshes.
- Assert failed operations are not presented as success and that a failed secondary refresh does not replay a successful mutation.
- Preserve screenshots and structured test summaries as CI artifacts with short retention; screenshots alone are not functional proof.
- Run relevant PHP, JavaScript and CSS checks plus the existing service/database regression suites after each package.

## Owner retention decisions required

No retention duration is approved by this document. The owner must decide and record the duration, event/clock trigger, archive method, disposal method, legal-hold exception, backup expiry and accountable role for each class below. Confirm applicable institutional, contractual and legal requirements before approving a schedule.

| Data class | Owner must decide | Current position |
|---|---|---|
| Append-only audit events | Active retention duration; archive format/location; eventual disposal authority; legal hold; treatment of privileged DB backups | Retained indefinitely in active database; no approved schedule or automated purge |
| Authentication/security logs and throttle records | Online retention; incident preservation period; rotation; access and deletion authority | Throttle counters expire opportunistically; broader security-log schedule not approved |
| Financial records (bills, payments, refunds, corrections, remittances) | Required accounting retention; correction/void evidence; legal hold; backup retention | Operational records remain in database; no owner-approved schedule recorded here |
| Inventory movements, stocktakes, supplier-cost evidence and transfer records | Operational/accounting retention; evidence attachment retention; disposal after catalog/branch closure | Retained as operational history; no owner-approved schedule recorded here |
| Customer repair tickets, device/customer contact details and tracking records | Retention after repair closure; warranty/dispute hold; anonymization/deletion; tracking credential expiry/revocation | Tracking credentials are revoked/revalidated by existing workflow conditions; general customer-data schedule not approved |
| Uploaded intake, warranty and inventory evidence | Retention after ticket closure; quarantine retention; deletion of rejected/duplicate files; legal hold; private-storage backup expiry | Private evidence storage; no approved evidence-retention schedule |
| Notification outbox and delivery diagnostics | Retention of message metadata versus message body; failed-delivery history; privacy/redaction; disposal | Existing outbox/retry-required records; no approved schedule |
| Application, PHP, web-server and database logs | Operational troubleshooting period; security incident hold; sensitive-field redaction; rotation | Host-specific logging/rotation not verified; no owner-approved schedule |
| Database and private-evidence backups | Number of copies; daily/weekly/monthly rotation; offsite period; encryption-key retirement; restore-test retention | Synthetic CI restore only; production backup schedule is not applicable while online deployment is postponed |
| Test fixtures, screenshots and CI artifacts | Artifact expiry; synthetic-data-only requirement; deletion of accidental sensitive evidence | CI artifact retention is workflow-specific; review before changing expiry |

### Required owner approval fields

For each class, the owner should record:
- approved duration and applicable event/clock start;
- primary system of record and archive location;
- disposal or anonymization method and responsible role;
- legal, academic or dispute hold exception and release authority;
- backup copy expiry and restore implications;
- whether the record contains personal, financial or confidential evidence.

Until approved, do not invent a duration or implement destructive purge logic. Keep append-only audit protections intact.

## GUI implementation log

### First approved package started

- WP-03: strengthen part-request/staff table header contrast using theme-aware accent/background tokens.
- WP-04: add narrow-screen containment for stocktaking and supplier acquisition-cost cards, headings, forms and actions; constrain inputs and allow long operational identifiers to wrap.
- Shared WP-05 foundation: consistent card spacing, details/summary affordances, touch target sizing and responsive page-heading behavior within the existing workspace design stylesheet.
- Existing WP-01 drawer focus handling and WP-02 HTTP/map-cache failure handling were inspected. Current drawer code already focuses the close control, contains Tab/Shift+Tab, supports Escape and restores focus; it rejects non-2xx drawer responses from being injected as normal content. The map cache client already rejects non-2xx and malformed success payloads. Preserve these behaviors and expand tests rather than rewriting working paths.

**Implementation commit:** `5c1ffde780051a5d0633296fb4f99af37f8dfd17`  
**File changed:** `css/workspace-design.css`

This is an implementation checkpoint, not a completed GUI overhaul. Re-run the relevant browser and responsive suites on the exact resulting branch head before closing any package. No merge or deployment.


## Verification update — 7 December 2026

Exact code checkpoint: `2f76f8d6b06319c2680e43d6490975f23a226cb6`.

[MVP dashboard usability regression run 47853134228](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47853134228) completed with all six jobs successful, including the Chrome public/quote browser suite. The corrected Phase 3 screen audit passed its new assertions:
- part-request table header contrast at least 4.5:1;
- no document overflow at 320px or 360px for the stocktaking and acquisition-cost routes;
- existing drawer focus containment/restoration and network-error/no-replay checks;
- map-cache non-2xx, malformed, offline and timeout failures are not reported as success.

The earlier run 47852572890 failed only because the newly added test's RGB parser used an incorrectly escaped digit expression and returned a null ratio. The test parser was corrected in `2f76f8d`; the product's part-request header already had a dark-on-light rule in `css/staff.css`. The corrected exact-code browser run passed. This is automated browser evidence, not human accessibility conformance.

### WP-05 legacy staff consistency follow-up — 8 December 2026

- Added a high-contrast link treatment to legacy staff pages that do not mount the themed workspace shell. Ordinary text links retain a visible underline; button-style links keep their button presentation.
- Unified legacy staff form controls around the existing warm dashboard palette: readable light control surfaces, dark text, consistent 44px minimum control heights, 10px control radii and visible keyboard focus.
- Standardized success and validation feedback so status/error text remains legible on its actual background.
- Extended the screen audit to measure link contrast against the real rendered page surfaces. The part-request page is a legacy dashboard-body screen, not an rt-layout screen; the previous audit incorrectly assumed workspace theme tokens existed there.
- No PHP form actions, routes, authorization, CSRF, branch scoping, inventory or financial behavior changed.

Implementation checkpoint: 38d4f8526035834eb9addd0a8a623d33289d5da5 (with preceding commits 126ae79dc3969d38ff5556fabd8d15e346ee93da and 27050f4bb42d88684031842caeea9165f75a6f18).

Verification: Chrome MVP dashboard run 47978625825, required integrity run 47978625957, PHP shop workflow run 47978625943, and staff activity run 47978626005 were triggered for this checkpoint. Results are pending; this entry is not a pass claim.

WP-06/WP-07 remain deferred under the owner's scope decision. Storage-location mobile-label redesign, report/ticket print refinements and additional data-heavy screen restructuring are not being silently folded into WP-05.

### WP-01–WP-05 verification closeout — 8 December 2026

Code checkpoint: 38d4f8526035834eb9addd0a8a623d33289d5da5.

- Chrome MVP dashboard usability regression [run 47978625825]: all 6 jobs passed, including public tracking/expanded screen audit, quote browser, ticket journey, branch management, dashboard and role-policy contract.
- Required integrity gate [run 47978625957]: all 5 jobs passed after the cancelled migration/idempotency/recovery job was rerun.
- Staff activity isolation [run 47978626005]: all 4 jobs passed.
- PHP shop workflow [run 47978625943]: payment/pickup database and Chrome walkthrough passed; bill void/replacement, COD delivery, staff workspace and inventory/stock screenshots were saved.

WP-01 and WP-02 were retained and regression-tested rather than rewritten because the current drawer focus/error/fallback and map-cache failure behavior passed the automated interaction matrix. WP-03/WP-04 contrast and responsive checks passed. WP-05 legacy staff link/control/feedback consistency changes passed the exact code-checkpoint Chrome suite.

**Approved implementation scope WP-01 through WP-05: implementation and automated regression closeout complete.** Human UAT/accessibility review remains owner-waived/deferred, not passed; automated evidence does not establish WCAG conformance. WP-06/WP-07 remain deferred. Online deployment remains postponed indefinitely. PR #66 remains draft/unmerged; no release or deployment was performed.


## Owner approval and WP-06/WP-07 implementation update — 8 December 2026

The owner approved both previously deferred GUI packages in the project conversation on 8 December 2026. The approval was recorded on PR #66 (comment 7504800439). This expands implementation authorization only; PR #66 remains draft/unmerged and no release or deployment is authorized.

### WP-06 — Storage-location mobile field labels

- Added explicit `data-label` values for Branch, Code, Location, Type and State to each storage-location data cell in `views/staff/locations.php`.
- Added mobile-only visible label styling in `css/staff.css`; desktop table layout and semantic table headers are retained.
- Extended the Phase 3 Chrome screen audit to assert all five labels at narrow viewport widths.
- No storage-location form fields, POST handling, authorization, branch scoping, CSRF, database writes or audit behavior changed.

### WP-07 — Report, ticket and receipt print refinements

- Added an A4 print stylesheet to `css/reports.css`: hides workspace navigation, report filters and pagination; preserves report identity, metrics and daily rows; repeats daily table headers; uses print-safe colors and page margins.
- Refined `css/issuance.css` for A4 ticket/receipt output: print-safe surfaces, clearer hierarchy, two-column device details where practical, controlled section fragmentation, retained QR code and removal of screen-only controls.
- Extended `tests/reports-browser.mjs` to assert print-only controls are hidden and the daily table header is a repeated print header.
- Extended `tests/tracking-qr-browser.mjs` to generate and validate a non-empty A4 ticket receipt PDF while preserving the private tracking QR/PIN separation checks.
- No report queries, ticket data, customer credentials, payment logic, route behavior or permissions changed.

### Verification status

Implementation edits are committed to `integrity-review-2026-12-04`. Automated CI and artifact inspection are still required before either package can be closed. PDF byte-size checks establish that a PDF was generated, not that every page break is visually optimal. Human print preview/UAT and accessibility review remain waived/deferred, not passed. Do not claim WCAG conformance. Online deployment remains postponed indefinitely.


## WP-06/WP-07 automated verification closeout — 8 December 2026

Latest implementation checkpoint: `3cbda8711c9130d800307247048eb444c5060439`.

- [Required Integrity CI run 47981688017](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47981688017): all five jobs passed on the WP-06/WP-07 implementation checkpoint.
- [Staff activity isolation run 47981688021](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47981688021): all four jobs passed on the exact latest SHA above. This includes the receipt-print browser test after correcting its assertion to cover every screen-only evidence link.
- Report browser acceptance run [47979910863](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47979910863) passed after the report test syntax correction.
- The staff-activity run published six non-expired screenshot/evidence artifacts, including intake, cross-role, staff-governance and password-reset browser evidence. Artifacts are temporary and expire 15 December 2026.

**WP-06 and WP-07 implementation and automated verification are closed.** PDF generation assertions establish that a non-empty PDF was produced; they do not establish that every page break or print layout is visually optimal. Human print preview, human UAT and manual accessibility review remain owner-waived/deferred, not passed. No WCAG conformance claim is made.

PR #66 remains draft, open and unmerged. Localhost remains the only intended demo target. No release, merge or deployment was performed or authorized.
