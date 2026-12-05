# GUI Audit Phase 5 — Findings Consolidation and Scoring

**Branch:** `integrity-review-2026-12-04`  
**Assessment date:** 2026-12-05  
**Evidence baseline:** Phase 3 browser checkpoint `2e9bff5b5e1050e3dda04eb12d71ecbe6a3fed10`; Phase 4 assessment documented in the current branch.  
**Status:** Provisional evidence-backed scoring complete for confirmed findings; Phase 5 exit gate remains OPEN because Phase 4 manual assessment and several Phase 3 checks remain incomplete.  
**Authorization boundary:** Documentation/planning only. No application interface or business behavior changes.

## 1. Scoring model

Each finding is scored from 1–5 on:

- **Impact (I):** 1 cosmetic; 5 blocks or materially misleads a core workflow.
- **Frequency (F):** 1 rare/limited state; 5 common across daily work. Where telemetry is unavailable, frequency is a reasoned estimate and explicitly marked provisional.
- **Risk (R):** 1 negligible; 5 accessibility, privacy, security or financial-integrity blocker.
- **Effort (E):** 1 small/local; 5 substantial/shared refactor.
- **Regression risk (G):** 1 isolated; 5 touches shared or sensitive interaction paths.

Priority score (0–100) is calculated as:

`(I×25 + F×15 + R×30 + (6−E)×15 + (6−G)×15) ÷ 5`

Risk receives the greatest weight. Lower effort and lower regression risk increase the score. This is a planning aid, not an objective measure of user harm. The score does not override P1/P2 classification where accessibility, security, or financial correctness is involved.

## 2. Deduplicated confirmed findings

| ID | Finding / scope | Class | I | F* | R | E | G | Score | Priority |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|
| A11Y-01 | Workspace drawer has no initial focus and allows Tab/Shift+Tab to escape its modal boundary | Confirmed defect | 4 | 3 | 5 | 2 | 3 | 80 | P1 |
| UX-ERR-01 | Workspace drawer treats HTTP 401/403/404/429/500 responses as ordinary content | Confirmed defect | 4 | 3 | 4 | 2 | 3 | 74 | P1 |
| UX-ERR-02 | Delivery map-cache action can show success for HTTP error JSON | Confirmed defect | 4 | 2 | 5 | 2 | 3 | 77 | P1 |
| A11Y-02 | Part-request table headings have very poor contrast (about 1.12:1 screenshot screening estimate) | Confirmed defect | 4 | 3 | 4 | 1 | 2 | 80 | P1 |
| RWD-01 | Stocktaking page overflows by 18px at 320px viewport | Confirmed defect | 2 | 2 | 2 | 1 | 2 | 55 | P2 |
| RWD-02 | Acquisition-cost page overflows by 11px at 320px viewport | Confirmed defect | 2 | 2 | 2 | 1 | 2 | 55 | P2 |
| VIS-01 | Inconsistent visual language across legacy, workspace and reporting screen families | Improvement opportunity | 2 | 4 | 2 | 4 | 3 | 49 | P2 |

*Frequency estimates are provisional because production analytics/telemetry were not used. Scores are reproducible from the displayed dimensions and formula, subject to those estimates.

### Score interpretation and priority rationale

- **A11Y-02 ranks highest numerically** because the contrast defect is visually obvious, local in scope and comparatively low effort. Its screenshot ratio is only an estimate; formal measurement is still required before acceptance criteria are finalized.
- **A11Y-01 remains P1** despite a slightly lower score because modal semantics without focus containment create a direct keyboard accessibility failure in a shared component.
- **UX-ERR-02 remains P1** because false success in a cache operation misleads staff about an operational action; verify the actual user-facing wording and response contract before implementation.
- **UX-ERR-01 remains P1** because auth, permission, missing-resource, rate-limit and server failures must not be presented as successful drawer content.
- **RWD-01/RWD-02 are P2** because overflow is narrow-width specific and small, with no evidence yet that core actions are inaccessible at larger widths.
- **VIS-01 is P2 improvement work**, not a mandate to make public, print, operational and reporting screens visually identical.

## 3. Unconfirmed observations and evidence gaps — not scored as defects

| ID | Area | Current classification | Evidence needed |
|---|---|---|---|
| RWD-03 | Storage-location table geometry exceeds narrow viewport in a measured state | In review; stacked cards may be the visible presentation | Populate realistic records; verify every field and action at 320/360/390px |
| RWD-04 | Part-request table geometry extends beyond narrow viewport | In review; screenshot fixture was empty | Populate requests and verify rightmost data/action visibility and keyboard access |
| UX-READ-01 | Long public tracking/estimate, audit-history, reports and activity pages | Improvement opportunity | Task-based mobile scroll review with fixed dock and real content density |
| A11Y-03 | Other dialogs/review panels may have focus-order or restoration gaps | Not assessed comprehensively | Keyboard-only walkthrough of quote, bill correction, branch/staff, intake and delivery confirmation |
| A11Y-04 | Site-wide contrast, focus indicators, status colors and screen-reader announcement order | Blocked on human review | Formal contrast tool plus screen-reader review and recorded assistive technology/browser |
| PRINT-01 | Ticket/receipt and report print hierarchy | Not assessed | Browser print preview/PDF inspection; ensure private tokens and sensitive data remain appropriately protected |
| STATE-01 | Activation, password recovery, mail outbox and private evidence error/empty states | Partial/not assessed | Walkthrough invalid/expired/unavailable, unauthorized and server-error states |
| API-STATE-01 | All five API consumers' user-visible failure states | Partial | Complete offline, timeout, malformed, 401/403/404/429/500 matrix and recovery assertion |

No speculative defect has been promoted into the confirmed backlog. In particular, storage and part-request clipping remain unconfirmed until populated data is exercised.

## 4. Shared root causes and proposed work packages

| Work package | Findings | Root cause / change boundary | Candidate affected areas |
|---|---|---|---|
| WP-01 Accessible modal interaction contract | A11Y-01 | Shared drawer lifecycle lacks initial focus and focus containment. Keep dialog semantics; implement and test a complete keyboard focus lifecycle only after approval. | Workspace drawer markup and its owning JavaScript; drawer browser test |
| WP-02 HTTP response contract and failure feedback | UX-ERR-01, UX-ERR-02 | Fetch consumers do not consistently reject non-success HTTP responses before interpreting response bodies. Preserve full-page fallback, authorization behavior and offline map state. | Workspace drawer fetch script; delivery map/cache consumer; interaction tests |
| WP-03 Contrast and table header tokens | A11Y-02 | Legacy part-request table heading foreground/background pairing is insufficiently contrasted. Measure exact rendered colors before selecting tokens. | Part-request page/table styles and any genuinely shared table token |
| WP-04 Narrow viewport shell sizing | RWD-01, RWD-02 | Shared or page-specific navigation/content sizing causes small horizontal overflow at 320px. Determine common selector/root cause before choosing a shared fix. | Stocktaking and acquisition-cost page styles; shared shell only if source confirms |
| WP-05 Visual system foundation | VIS-01 | Multiple visual families lack a documented shared hierarchy/token contract. Establish semantics and permitted context variants; avoid indiscriminate restyling. | Shared shell, tokens, forms, buttons, tables, alerts, badges; public/print/report contexts retain justified variants |

## 5. Security, financial and EDP scope guardrails

Any future approved work must preserve:
- Server-side authentication, role/capability, branch and resource authorization; hiding a UI control is never a security boundary.
- CSRF validation, method checks, server-side validation, stale-record/version checks and transactional audit behavior.
- Payment idempotency, bill correction/void controls, maker-checker independence and ledger semantics.
- Inventory movement, transfer, stocktake, custody and repair lifecycle invariants.
- Private evidence access and customer privacy boundaries.
- Existing ordinary PHP GET/POST fallback wherever practical; no JS-only critical path.
- No new cash drawer close, partial repair-part returns, CRM, notifications, offline transaction capability, new report family or other scope expansion without separate approval.
- No framework migration or Bootstrap/HTMX/Alpine dependency adoption without a documented need and compatibility review.

## 6. Phase 5 exit decision

**Phase 5 remains OPEN.** The seven confirmed findings are deduplicated and provisionally scored. The following prerequisites remain:
1. Phase 4 human screen-reader and formal contrast checks must either be completed or explicitly accepted as outstanding by the owner.
2. Populate storage-location and part-request fixtures to resolve RWD-03/RWD-04.
3. Confirm the exact map-cache HTTP error message and request/response contract from current source before acceptance criteria are frozen.
4. Complete keyboard review of remaining consequential dialogs and print/private-evidence state review.
5. Re-score if new evidence changes frequency, impact, effort or regression risk.

The present ranking is a defensible working backlog, not final implementation authorization. Phase 6 may prepare a traceable redesign matrix using these provisional findings, but must preserve uncertainty labels and carry all unresolved evidence gaps forward. Phase 7 owner approval remains mandatory. No GUI implementation has begun.


## 7. Evidence-baseline reconciliation — 2026-12-05

The original scoring table used an earlier Phase 3 checkpoint and must not be treated as the current active defect list. Phase 3/4 addenda and the 35-route matrix provide newer evidence. The following supersedes the earlier active status:

### 7.1 Earlier findings removed from active confirmed backlog

| Earlier ID | Earlier finding | Current checkpoint evidence | Updated disposition |
|---|---|---|---|
| A11Y-01 | Drawer initial focus/focus trap failure | Current test confirms initial focus inside, Tab/Shift+Tab contained, Escape/close restore focus. | Not reproduced; keep as regression test only. |
| UX-ERR-01 | Drawer non-2xx responses shown as ordinary content | Offline, timeout, malformed and HTTP 401/403/404/429/500 all fall back to full page. | Not reproduced; keep as regression test only. |
| UX-ERR-02 | Map cache HTTP error could show false success | Eight network/error scenarios show expected failure and `falseSuccess=false`. | Not reproduced; keep as regression test only. |
| A11Y-02 | Part-request table heading contrast around 1.12:1 | Current explicit header pairing is approximately 17.02:1. | Superseded; no longer active. |
| RWD-01 | Stocktaking page overflow at 320px | Current six-width sweep reports no document overflow. | Not reproduced at current checkpoint. |
| RWD-02 | Acquisition-cost page overflow at 320px | Current six-width sweep reports no document overflow. | Not reproduced at current checkpoint. |

No implementation fix is claimed for these six items by this Phase 3/4 audit work. The current source and browser tests simply no longer reproduce the old observations.

### 7.2 Updated active findings and provisional scores

The same scoring formula in section 1 is retained. Frequency and effort remain provisional estimates pending production telemetry and approved implementation discovery.

| ID | Finding / scope | Class | I | F* | R | E | G | Score | Priority |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|
| A11Y-05 | Staff-page links use `#fde68a` on `#fffbeb` (about 1.20:1) | Confirmed contrast defect | 4 | 4 | 4 | 2 | 2 | 80 | P1 |
| A11Y-06 | Part-request success notice inherits `#1c0d02` on `#25493e` (about 1.90:1) | Confirmed contrast defect | 3 | 3 | 4 | 1 | 2 | 75 | P1 |
| F3-RWD-001 | Storage-location mobile cards have no visible replacement field labels | Confirmed usability/accessibility defect | 3 | 3 | 3 | 2 | 2 | 66 | P2 |
| PRINT-01 | Staff report print output retains navigation and splits report/table content across three pages | Confirmed print defect | 3 | 3 | 3 | 2 | 3 | 63 | P2 |
| F3-RWD-002 | Part-request list needs horizontal scroll at 320/390px; focused action is reachable after auto-scroll | Improvement opportunity | 2 | 3 | 2 | 2 | 2 | 55 | P2 |
| PRINT-02 | Ticket receipt puts accessories/signed terms alone on a mostly blank second page | Improvement opportunity | 2 | 2 | 2 | 2 | 2 | 52 | P2 |
| VIS-01 | Multiple visual languages across legacy, workspace and reporting screen families | Improvement opportunity | 2 | 4 | 2 | 4 | 3 | 49 | P2 |

*Frequency estimates are provisional. Contrast calculations use current CSS token values and WCAG relative luminance; a formal whole-site contrast audit is still required. The two print findings are based on actual generated PDFs manually rendered and inspected.

### 7.3 Remaining unscored evidence gaps

The following remain open and must not be promoted to confirmed defects without evidence:
- Human-operated keyboard-only and screen-reader review (NVDA/Firefox or Chrome; VoiceOver/Safari).
- Formal contrast measurement across all screen families, themes, focus indicators and status colors.
- Full valid-resource browser journeys for acquisition-cost decisions, inventory actions, stocktaking decisions, parts-transfer dispatch/receipt/loss, Super Admin mail outbox, stock-evidence download and reset-password valid/expired tokens.
- Additional offline/timeout/malformed/API-error handling for tracking, intake and report consumers beyond the tested drawer and map consumers.
- Empty/populated/error/stale screenshots for the remaining route families identified in the Phase 3 matrix.

### 7.4 Updated Phase 5 decision

**Phase 5 remains OPEN.** The earlier seven-row scoring table is superseded by the active list above. Phase 4 human assistive-technology and formal contrast checks, plus the remaining Phase 3 role/state walkthroughs, must be completed or explicitly accepted as outstanding by the owner before this backlog is frozen. No GUI implementation is authorized; Phase 7 approval remains mandatory.
