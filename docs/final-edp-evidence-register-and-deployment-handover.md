# Final EDP evidence register and deployment handover

**Prepared:** 7 December 2026  
**Repository:** `J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom`  
**Working branch:** `integrity-review-2026-12-04`  
**Candidate source head at preparation:** `1b9e580bdcbeb6b4925cf247069d286268cfdb7b`  
**Pull request:** [#66 — draft, targeting main](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/pull/66)

## Release decision

**Not approved for production deployment or final operational sign-off.** The repository has meaningful automated security, migration, database, restore, workflow and browser regression coverage. The outstanding items below require either additional source-level test coverage, a real deployment operator, or human QA evidence. A green CI run is not a substitute for those checks.

No merge, production migration, deployment, production-data access or host configuration change was performed in this review.

## Exact-SHA automated evidence

### Latest completed exact-head integrity run before this document update

Source SHA: `68ca26717b4933507a6b2243c89e4b4ca78ac1c2`

[Required CI run 47848922048](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848922048) — all five jobs completed successfully:
- Static, security and workflow contracts (PHP/JS/shell syntax, selected output-sink scan, route inventory, CSRF form contract, workflow contract and role-policy contracts).
- Fresh schema, constraints, rollback and audit triggers.
- Disposable authentication, session and throttle security tests.
- Disposable migration, idempotency and recovery regression.
- Synthetic full-database and private-evidence restore rehearsal.

The restore job built a synthetic ticket lifecycle and restored into a separate disposable database/private evidence directory. This is CI recovery evidence, not a production backup/restore rehearsal.

### Focused browser and service evidence on source SHA

Source SHA: `c7a1bf6f5a4795e634357451fa1aaea9ff927ed8`

- [Required integrity CI run 47848344000](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848344000) — success.
- [Staff activity isolation run 47848344062](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848344062) — success; included staff governance, audit history and customer tracking regression.
- [MVP dashboard usability run 47848344067](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47848344067) — success; included Phase 3 interaction, screen, resource-screen and keyboard browser checks. The interaction suite includes the drawer background-refresh HTTP 500 warning/no-replay regression.

### Tracking-specific new regression

The inactive-accountable-branch regression in `tests/public-tracking.php` verifies that an inactive branch denies public tracking reads and quote decisions, leaves the quote awaiting a decision, and does not add decision or quote-audit rows. It passed in Staff activity isolation run 47848344062 on `c7a1bf6f5a4795e634357451fa1aaea9ff927ed8`.

### Current candidate run after final documentation reconciliation

Source SHA: `1b9e580bdcbeb6b4925cf247069d286268cfdb7b`

[Required CI run 47849844578](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/47849844578) was queued when this handover was prepared. Do not treat it as passed until all five jobs finish successfully. The prior exact-head run above is the latest completed evidence at preparation time.

## Requirements and acceptance status

| Workstream | Status | Evidence / remaining acceptance |
|---|---|---|
| Canonical role/capability policy | Automated baseline passed | Policy and compatibility contracts pass; exhaustive endpoint × role × resource direct-POST denial matrix remains incomplete |
| CSRF | Static contract passed | Rendered form inventory is checked; every handler's invalid-token and valid-CSRF unauthorized no-side-effect behavior is not fully proven |
| Direct POST authorization | Partial | Existing payment, staff, intake and workflow tests include selected negative POST cases; remaining mutation routes need route-specific valid-CSRF denial assertions and DB/audit delta checks |
| Tracking credentials | Approved format retained | 5-character hex code + 4-digit phone-suffix PIN remain a low-assurance convenience mechanism; no bearer-link redesign |
| Tracking privacy/quote expiry | Focused regression passed | Inactive-branch denial and quote/audit no-side-effect assertion passed; actual-host topology and all inactive/stale/revoked edge cases need final target-host check |
| PHP output contexts | Partial | JS sink scan and selected PHP/template assertions pass; exhaustive contextual audit of all PHP, URL, CSS/SVG, PDF/print and generated-document sinks remains open |
| Audit history | Focused regression passed | Curated category and branch-visibility checks pass; complete mutation-to-audit event catalog and owner-approved retention/disposal schedule remain open |
| Drawer refresh failure | Targeted case closed | HTTP 500 secondary refresh failure warns without navigation/replaying the primary mutation; all other routes/states remain outside that single case |
| GUI route acceptance | Partial | Selected browser routes, viewports and role flows covered; no evidence of a complete 35-route × role populated/error-state walkthrough |
| Accessibility | Partial | Automated keyboard/focus checks exist; named human tester and assistive-technology evaluation not completed; do not claim WCAG conformance |
| Async/API/concurrency | Focused coverage exists | Payment locking/idempotency, stock reservation, transfer and other concurrency suites exist; full API/timeout/offline and multi-node behavior not established |
| Audit retention | Open policy decision | Active DB retains audit events; no approved retention schedule or automated disposal |
| Notification delivery | Limited | Outbox/provider acceptance semantics and failure logging; actual email/SMS delivery and automated retry worker not verified/implemented |
| Malware scanning | Wrapper regression only | CI scanner tests use stubs; actual ClamAV install, signature updates and production scanner health unverified; PDF sanitization/CDR not implemented |
| Backup/restore | Synthetic CI pass | Production backup encryption, offsite copy, retention, restore drill and evidence ACLs unverified |
| Deployment | Not verified | No verified deployed revision, HTTPS/proxy/cookie configuration, webroot rules, private storage ACLs, least-privilege DB grants or live monitoring |
| Human UAT | Deferred | Automated CI does not replace a named human acceptance tester |
| EDP scope limitations | Documented | Partial repair-part returns, split-custody transfer, signed daily cash close, full purchasing/GL/tax, complete inventory valuation and other out-of-scope items must be disclosed |

## Operational deployment checklist

A responsible operator must attach redacted evidence for each item before any online demonstration is called deployment-ready.

### Host and transport
- [ ] Record the exact deployed commit SHA and prove it matches the approved candidate.
- [ ] Enforce HTTPS and HTTP-to-HTTPS redirect; configure HSTS only after HTTPS is confirmed end-to-end.
- [ ] Verify TLS termination and trusted reverse-proxy behavior; do not trust client-supplied forwarded headers.
- [ ] Verify session cookies are Secure, HttpOnly and SameSite as intended under the real proxy topology.
- [ ] Verify production document root exposes only intended public entry points; deny direct access to private/config/backup/test files.
- [ ] Verify PHP production error display is disabled and logs are private with secrets/credentials redacted.

### Database and storage
- [ ] Use a dedicated least-privilege application DB account; verify audit trigger definers and grants against the actual DB server.
- [ ] Keep private intake and inventory evidence outside the web root with restrictive OS ACLs.
- [ ] Verify uploads, generated PDFs and evidence downloads cannot be fetched by guessing direct URLs.
- [ ] Configure backup encryption, access restriction, rotation, offsite copy and an approved restore procedure.
- [ ] Perform a real target-host backup/restore rehearsal with synthetic data and verify private evidence hashes.
- [ ] Verify migration status before applying forward-only migrations; take a restorable backup first.

### External providers and monitoring
- [ ] Install and verify real ClamAV scanner and current signatures; test infected, clean, unavailable and timeout behavior. Do not describe this as PDF sanitization.
- [ ] Configure mail provider, SPF/DKIM/DMARC and delivery monitoring; test actual recipient delivery and retry/recovery.
- [ ] If SMS is enabled, verify provider credentials, recipient delivery status, retries and opt-in/consent handling.
- [ ] Confirm application logs, PHP/web-server logs, DB logs and backup logs are retained and monitored without exposing customer secrets.
- [ ] Verify file-backed throttling is deployed on one host only. Multi-node deployment requires a shared atomic limiter.

### Live demonstration acceptance
- [ ] Seed synthetic accounts and records only; never import real customer data into a demo environment.
- [ ] Verify each role's login, assigned branch, denied route and denied direct POST.
- [ ] Complete a repair ticket from intake through quote, work, QA, bill, payment and pickup.
- [ ] Verify customer tracking code replacement, wrong PIN throttling, inactive ticket/branch denial and quote expiry.
- [ ] Verify private evidence access denial from a public session and from another branch.
- [ ] Verify error recovery for offline, timeout, 403, 404, 409 and 500 responses.
- [ ] Verify mobile layouts at 320, 360, 390, 768 and 1440 CSS px on populated data, plus print output.
- [ ] Verify the database and private evidence persist after service restart and can be restored from backup.

## Explicit EDP limitations to state during presentation

1. Customer tracking code/PIN is a convenience verification flow, not strong identity proof.
2. The current rate limiter is file-backed and single-host.
3. Customer SMS/email delivery is not proven end-to-end; provider acceptance is not recipient delivery.
4. No automated notification retry worker or comprehensive monitoring console is claimed.
5. PDF malware scanning is not PDF sanitization/CDR.
6. Audit history is curated and scoped; no external immutable audit sink/hash chain or approved retention schedule is claimed.
7. No signed daily cash drawer close/count/sign-off workflow is implemented.
8. Repair-part returns reverse the supported original installation quantity; arbitrary partial returns are not supported.
9. Device transfers operate on whole-ticket custody; split-device custody is not supported.
10. Full purchasing/procurement, lot-level provenance, complete GL/tax accounting, consolidated inventory movement and total on-hand asset valuation are not claimed.
11. Human UAT and production host verification remain separate from automated CI.

## Closing conditions

The source-level review may be closed as **reviewed with documented limitations** only after:
1. Current candidate run 47849844578 completes successfully.
2. Remaining direct-POST mutation denials are either covered by tests or explicitly accepted as residual risk in the final EDP report.
3. The project owner accepts the audit retention decision and the low-assurance tracking mechanism.
4. GUI route coverage and accessibility limitations are clearly disclosed.
5. Deployment operator evidence is attached for any online demo claimed as deployed/verified.

Do not merge PR #66, change branch protection, apply production migrations or deploy without separate explicit approval. Keep the PR draft until the owner makes that decision.


## Owner decision addendum — 7 December 2026

The owner has since changed the project acceptance and release direction. See [owner decisions and GUI overhaul record](owner-decisions-and-gui-overhaul-2026-12-07.md).

- Human UAT and human accessibility sessions are waived as immediate project gates. Automated Chrome/Playwright simulations are the substitute regression evidence; they do **not** establish WCAG conformance or human usability. Do not describe the human review as passed.
- Online deployment is postponed indefinitely. Localhost is the only intended demo target. No online release, production migration, merge or deployment is authorized.
- Google Chrome is the preferred browser for automated tests via `CHROME_PATH`. This does not change the default browser on the owner's personal device.
- GUI implementation is authorized for previously approved WP-01 through WP-05 only; WP-06/WP-07 remain deferred.
- The owner retention decision register is listed in the linked addendum. No retention duration is approved and no destructive audit/evidence purge should be implemented until the owner approves a schedule.

The old closing conditions referring to human UAT or online host verification are superseded by this addendum for the current EDP scope. Their underlying limitations remain disclosed; the deployment decision is indefinite postponement, not a successful deployment verification.
