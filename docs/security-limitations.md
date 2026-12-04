# RepairTrack security controls and known limitations

**As of:** 4 December 2026  
**Scope:** source branch integrity-review-2026-12-04 and disposable automated tests. This is not a penetration-test report, security certification or proof of the hosted pilot's configuration.

## Implemented source-level controls

- Staff sessions use strict/HTTP-only cookies, SameSite=Lax, session ID renewal, idle expiry and credential/branch-scope fingerprint revalidation. Secure-cookie behavior depends on HTTPS detection or the explicit trusted deployment override.
- CSRF tokens protect reviewed state-changing forms and APIs; authorization is checked on direct requests and repeated in sensitive domain services.
- Canonical role capabilities are separate from explicit active branch and resource assignment checks. Inactive accounts and deactivated branch scope invalidate sessions.
- Database queries use PDO prepared statements in reviewed application paths; money, stock, quote and lifecycle changes use transactions/row locks and version/replay checks where applicable.
- Public tracking uses private credentials, attempt limiting, session expiry, no-store/no-referrer/noindex controls and a restricted customer-safe data view.
- Evidence files are stored outside the project/document root when configured, validated, hashed and access-controlled by branch; download access is audited.
- Password-reset tokens are hashed, expiring and single-use; responses avoid revealing whether an account exists.
- Audit events are append-only for ordinary application runtime operations through database triggers; runtime privilege baseline excludes UPDATE/DELETE.
- PDF uploads require successful malware scan before persistence; scanner absence/error fails closed.
- Root Apache rules have a synthetic Apache 2.4 regression. Equivalent rules and routing must be configured for other web servers.
- The file-backed rate limiter uses locking, bounded storage and opportunistic expired-counter cleanup.

## Known limitations and residual risk

1. **Hosted revision unknown.** The deployed pilot may not match this branch. No live inspection or negative testing was performed.
2. **Host configuration unverified.** HTTPS/TLS, reverse-proxy trust, Secure cookie behavior, Apache/Nginx routing, document root, AllowOverride, private storage ACLs and secret management need operator evidence.
3. **Endpoint inventory incomplete.** A top-level route inventory and selected direct-access POST tests exist, but exhaustive route × role × HTTP method coverage, inactive-account and deactivated-branch negatives remain open.
4. **Output context audit incomplete.** Automated scans catch selected dangerous JS/inline-script sinks; they do not prove every HTML attribute, URL scheme/redirect, CSS, PDF/document renderer or other output context is safe.
5. **PDF sanitization absent.** Malware scanning is not PDF sanitization/CDR. No claim is made that uploaded PDFs are rewritten to remove active content.
6. **Scanner environment unknown.** CI stubs verify fail-closed application behavior, not that ClamAV or another scanner is installed, current, correctly configured or monitored on a host.
7. **Rate limiter is single-host.** Local file locks do not coordinate multiple application nodes or shared deployments. It is not a distributed limiter.
8. **Tracking PIN is weak by design.** A phone-number suffix is predictable and is not proof of customer identity. Tracking codes do not have automatic long-term expiry; staff replacement revokes access. Keep exposed portal information minimal.
9. **Audit is not tamper-proof against DB owner.** A privileged database operator can alter/drop triggers or rewrite the database. There is no cryptographic hash chain or external immutable audit sink.
10. **Retention policy not approved.** Audit history is retained indefinitely by current behavior. No automatic purge is implemented. Indefinite retention is not a legal retention determination.
11. **Mail delivery not verified.** Password-reset and other mail behavior depends on external PHP mail/relay configuration. CI/local mail sinks do not prove delivery, SPF/DKIM/DMARC, bounce handling or retry.
12. **Backups not operationally verified.** CI restores synthetic SQL and private evidence into disposable targets. It does not prove production backup encryption, offsite copies, rotation, restore permissions, RPO/RTO or recovery ownership.
13. **Branch protection not enforced.** CI runs on pushes/PRs, but required status checks/branch protection have not been enabled in repository settings.
14. **Manual UAT not performed.** Browser automation covers selected workflows and viewports; it does not replace human operational validation or accessibility evaluation.

## Required environment evidence before any deployment

- Exact deployed commit and release artifact identity.
- TLS certificate, HTTPS redirect, trusted proxy configuration and Secure cookie verification.
- Web-server document root, rewrite/deny rules and static-file exposure checks using synthetic markers.
- Private evidence directory location, OS ACLs, backup inclusion and restore access.
- Actual runtime/migration/setup/backup DB accounts, table-level grants and trigger DEFINER identities.
- Malware scanner version/signature freshness, fail-closed integration and operational monitoring.
- Mail relay/provider delivery evidence and alert handling.
- Encrypted backup schedule, access controls, retention approval, restore drill, RPO/RTO and incident owner.
- Owner-approved privacy/retention schedule and incident response procedure.
- Repository branch protection/required checks if merges are planned.

Do not close an item because a source test passes. Record owner, date and redacted evidence reference for each environment-specific check. Do not put credentials, customer data, reset links or private evidence into issues or reports.
