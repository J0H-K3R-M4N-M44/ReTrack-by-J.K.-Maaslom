# PHP output-context audit — working review

**Branch:** `integrity-review-2026-12-04`  
**Source baseline:** `f06dc64e4da531bf80eb616c55b85fac55560c55`  
**Audit checkpoint:** route-matrix documentation commit `3f4470e74ee609309d871ca7890157081b05759c`  
**Status:** PARTIAL SOURCE REVIEW — not a complete XSS certification.

## Scope reviewed

Reviewed the existing sink-contract test and representative production sources:

- `tests/security-output-sinks.mjs`
- `tests/route-security-inventory.mjs`
- `app/web.php` (HTML escaping helper and generic unavailable page)
- `app/auth.php` (role-derived workspace URL helper)
- `views/public/tracking.php`
- `views/console/device.php`
- `views/staff/branches.php`
- `views/staff/locations.php`
- `views/payments/desk.php`
- `views/payments/exceptions.php`
- `views/quotes/editor.php`
- `views/intake/create.php`
- `views/intake/issue.php`
- `admin/ticket.php`
- `track.php`

The existing automated sink test walks first-party JavaScript roots, rejects selected HTML-parsing/dynamic-code markers, checks inline PHP scripts for non-JSON interpolation, and asserts selected template escaping/URL contracts. It does **not** comprehensively parse every PHP output expression or prove safety for every HTML, attribute, URL, CSS, SVG, JSON, PDF, email, or generated-document context.

## Context rules

1. Ordinary text and quoted HTML attribute values must use `h()` (which calls `htmlspecialchars` with `ENT_QUOTES | ENT_SUBSTITUTE` and UTF-8).
2. URL components must be encoded for their component (`rawurlencode` for path/query components); a completed URL placed in an HTML attribute must additionally be HTML-attribute escaped. Validate schemes and destinations for dynamic full URLs.
3. JavaScript data must be serialized with `json_encode` and `JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT` (or equivalent safe JSON response), not interpolated as HTML-escaped text.
4. Numeric IDs, counts, indexes and bounded numeric values should be explicitly cast before output.
5. Enumerated labels and boolean-derived attributes should come from fixed allowlists/constants, not arbitrary request or database strings.
6. File downloads must use safe server-generated filenames and attachment disposition; uploaded original filenames are display-only data and must be escaped.

## Findings

### Positive evidence

- `app/web.php::h()` uses quote-aware UTF-8 HTML escaping.
- The public tracking template predominantly escapes customer, ticket, device, message, status, and location strings with `h()`.
- Public map directions use a URL-component variable; the existing sink test asserts `rawurlencode` for the coordinates source.
- Branch map data is emitted as an `application/json` script using all four `JSON_HEX_*` flags with `JSON_THROW_ON_ERROR`.
- Representative intake, payment, quote, customer-interaction and repair templates escape most database-backed text and form values.
- Device assignment-review technician names, tracking URLs, map direction links and uploaded transfer filenames have explicit regression contracts.
- `admin/stock_evidence.php` is contract-checked for attachment-only PDF delivery.

### Review notes / follow-up

- `views/staff/locations.php` emits `accountHome()` directly into an `href` without `h()`. Source inspection of `app/auth.php::accountHome()` shows it returns only the fixed literals `dashboard.php` or `staff_home.php` based on a canonical role, so no user-controlled URL injection was identified in this instance. Still normalize the template to `h(accountHome())` as defense-in-depth and to keep the output rule consistent.
- Some templates emit numeric pagination/index values and boolean/enum-derived text without `h()`; the reviewed examples are derived from integers, booleans, or fixed local branches rather than raw user text. Retain explicit integer casts and ensure no untrusted string reaches these expressions during future edits.
- The existing test's filename suggests a broad sink audit, but its actual coverage is primarily JavaScript sink scanning plus a small set of PHP template assertions. It should not be cited as proof that every PHP echo is safe.
- The complete production template inventory still needs an automated contextual scan and manual review of dynamic `href`, `src`, `action`, `style`, `srcdoc`, SVG attributes, inline event attributes, JSON script blocks, HTTP headers, and generated email/PDF/document output.
- Review of the selected templates did not establish a confirmed exploitable XSS vulnerability. The remaining issue is coverage and consistency, not a claim of a discovered exploit.

## Required completion work

- [ ] Apply the low-risk `h(accountHome())` consistency correction.
- [ ] Add a PHP-template inventory test that enumerates every production `.php`/`.phtml` template and reports unescaped dynamic output candidates by context.
- [ ] Add focused tests for dynamic URL schemes/hosts and URL-component encoding.
- [ ] Review all inline JSON script blocks and any server-generated JavaScript.
- [ ] Review download headers, filenames, redirects, email HTML/text, PDF metadata/content and error templates.
- [ ] Manually disposition every candidate; do not treat regex findings as confirmed vulnerabilities or regex-clean output as proof of safety.
- [ ] Run the expanded sink tests and full required CI on one exact updated SHA.

## Gate status

The representative source review is recorded. The complete template/output-context audit remains **OPEN** until all production output contexts have been inventoried, candidates manually resolved, and expanded tests pass.
