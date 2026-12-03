# Main snapshot — exhaustive path and blob inventory

**Status:** Path inventory and full Git-blob identity comparison completed; semantic review recorded for all differing shared files. This is a review artifact only; no application feature files were imported.

## Fixed comparison inputs

- Source snapshot `main`: `685c55885f9271cf5f19312f5b43561405b953dc`
- Visual baseline: `86013596ce5dbe33e8909221e06734ee6ea250de`
- Working branch: `integrate-main-features`

## Results

- Source snapshot: **295 files**.
- Visual baseline: **285 files**.
- Shared paths: **275**.
- Identical shared Git blobs: **221**.
- Different shared Git blobs: **54**.
- Source-only paths: **20**.

A Git blob SHA is a content identity check that is safe for text and binary files. Identical SHA means byte-identical content; different SHA means the file must be reviewed, not overwritten. The source snapshot and Visual baseline have unrelated Git history, so a merge-base diff is not available.

## Full source path register

| # | Source path | Comparison | Source blob | Visual blob | Disposition / review note |
|---:|---|---|---|---|---|
| 1 | `.editorconfig` | IDENTICAL | `42322b1e03b6` | `42322b1e03b6` | Already exists byte-identically; do not copy. |
| 2 | `.github/workflows/demand-analytics-browser.yml` | IDENTICAL | `6fab4d781199` | `6fab4d781199` | Already exists byte-identically; do not copy. |
| 3 | `.github/workflows/mvp-stabilization.yml` | DIFFERENT | `e21e61a464a1` | `f070904a9a36` | DIFF — preserve Visual workflow; it includes expanded visual/theme/motion and current regression coverage. |
| 4 | `.github/workflows/payment-pickup.yml` | DIFFERENT | `d16bcc93ddeb` | `7f48f9380593` | DIFF — preserve Visual workflow; merge any needed path filters deliberately. |
| 5 | `.github/workflows/staff-activity.yml` | IDENTICAL | `5fef548111fa` | `5fef548111fa` | Already exists byte-identically; do not copy. |
| 6 | `.github/workflows/webroot-guardrail.yml` | IDENTICAL | `78aad394131e` | `78aad394131e` | Already exists byte-identically; do not copy. |
| 7 | `.gitignore` | IDENTICAL | `47c0997259ef` | `47c0997259ef` | Already exists byte-identically; do not copy. |
| 8 | `.htaccess` | IDENTICAL | `8012dd2c2f2c` | `8012dd2c2f2c` | Already exists byte-identically; do not copy. |
| 9 | `.prettierignore` | IDENTICAL | `df59b8504648` | `df59b8504648` | Already exists byte-identically; do not copy. |
| 10 | `.prettierrc.json` | IDENTICAL | `2daebb895ffb` | `2daebb895ffb` | Already exists byte-identically; do not copy. |
| 11 | `admin/acquisition_costs.php` | IDENTICAL | `a1979b170947` | `a1979b170947` | Already exists byte-identically; do not copy. |
| 12 | `admin/activate.php` | IDENTICAL | `080301c18cb5` | `080301c18cb5` | Already exists byte-identically; do not copy. |
| 13 | `admin/activity.php` | IDENTICAL | `a9a5c588084e` | `a9a5c588084e` | Already exists byte-identically; do not copy. |
| 14 | `admin/audit-history.php` | IDENTICAL | `66b366f723ae` | `66b366f723ae` | Already exists byte-identically; do not copy. |
| 15 | `admin/branches.php` | IDENTICAL | `6dc484a52d5b` | `6dc484a52d5b` | Already exists byte-identically; do not copy. |
| 16 | `admin/cash.php` | DIFFERENT | `111365326cc9` | `9c936bff5ca6` | DIFF — role allowlist differs; hold pending Front Desk policy decision. |
| 17 | `admin/customer-interactions.php` | IDENTICAL | `d07c81096a91` | `d07c81096a91` | Already exists byte-identically; do not copy. |
| 18 | `admin/dashboard.php` | DIFFERENT | `1e305473b6cd` | `911056cb1418` | DIFF — layout/command bar differs; preserve Visual shell and its current UI baseline. |
| 19 | `admin/deliveries.php` | DIFFERENT | `f4d1e609d762` | `23cd82aac65c` | DIFF — source adds live courier GPS/offline map UI; blocked by location privacy and endpoint controls. |
| 20 | `admin/device.php` | DIFFERENT | `3a99bfb47d35` | `9ebe5f58bf2f` | DIFF — source adds CASHIER authorization; hold pending Front Desk policy decision. |
| 21 | `admin/forgot_password.php` | IDENTICAL | `74d9161ae130` | `74d9161ae130` | Already exists byte-identically; do not copy. |
| 22 | `admin/intake_create.php` | DIFFERENT | `0dc23bd10ec8` | `56a5ef86b61d` | DIFF — source adds CASHIER authorization; hold pending Front Desk policy decision. |
| 23 | `admin/intake_evidence.php` | DIFFERENT | `1f74707d8571` | `a0a5203f7d5e` | DIFF — source adds CASHIER authorization; hold pending Front Desk policy decision. |
| 24 | `admin/intake_issue.php` | DIFFERENT | `7ba176582bfb` | `d8f6c4f907c3` | DIFF — source adds CASHIER authorization; hold pending Front Desk policy decision. |
| 25 | `admin/inventory.php` | IDENTICAL | `74d3323e6cd5` | `74d3323e6cd5` | Already exists byte-identically; do not copy. |
| 26 | `admin/learning.php` | IDENTICAL | `b654d4d7d00a` | `b654d4d7d00a` | Already exists byte-identically; do not copy. |
| 27 | `admin/locations.php` | IDENTICAL | `91c72fa7a03f` | `91c72fa7a03f` | Already exists byte-identically; do not copy. |
| 28 | `admin/login.php` | IDENTICAL | `651bf5ed1725` | `651bf5ed1725` | Already exists byte-identically; do not copy. |
| 29 | `admin/logout.php` | IDENTICAL | `e9d6e6f587dc` | `e9d6e6f587dc` | Already exists byte-identically; do not copy. |
| 30 | `admin/mail_outbox.php` | SOURCE-ONLY | `00354c1594af` | — | New candidate only; not approved for import. |
| 31 | `admin/part_requests.php` | IDENTICAL | `c324fbcb3eaf` | `c324fbcb3eaf` | Already exists byte-identically; do not copy. |
| 32 | `admin/parts_transfers.php` | IDENTICAL | `593f21265838` | `593f21265838` | Already exists byte-identically; do not copy. |
| 33 | `admin/quote.php` | DIFFERENT | `454b408ccd7d` | `40979382a909` | DIFF — source adds CASHIER authorization; hold pending Front Desk policy decision. |
| 34 | `admin/reports.php` | IDENTICAL | `2214b35218a0` | `2214b35218a0` | Already exists byte-identically; do not copy. |
| 35 | `admin/reset_password.php` | IDENTICAL | `fe616d1c86c6` | `fe616d1c86c6` | Already exists byte-identically; do not copy. |
| 36 | `admin/staff_home.php` | DIFFERENT | `a936c53d2acf` | `2fe7c0f039d3` | DIFF — combines intake and cashier overview/actions; hold pending role decision; preserve Visual role-specific split for now. |
| 37 | `admin/staff.php` | IDENTICAL | `ba862e588f43` | `ba862e588f43` | Already exists byte-identically; do not copy. |
| 38 | `admin/stock_evidence.php` | IDENTICAL | `b25bb8f22252` | `b25bb8f22252` | Already exists byte-identically; do not copy. |
| 39 | `admin/stocktaking.php` | IDENTICAL | `d926e3e98473` | `d926e3e98473` | Already exists byte-identically; do not copy. |
| 40 | `admin/ticket.php` | DIFFERENT | `25a58fbe399d` | `453a79ae508d` | DIFF — source adds CASHIER authorization; hold pending Front Desk policy decision. |
| 41 | `admin/transfers.php` | IDENTICAL | `66288f913b48` | `66288f913b48` | Already exists byte-identically; do not copy. |
| 42 | `api/all_courier_locations.php` | SOURCE-ONLY | `960573598353` | — | New candidate only; not approved for import. |
| 43 | `api/cache_viewport_tiles.php` | SOURCE-ONLY | `00cc45bd2c4a` | — | New candidate only; not approved for import. |
| 44 | `api/courier_location.php` | SOURCE-ONLY | `e847d1fe8185` | — | New candidate only; not approved for import. |
| 45 | `api/get_location.php` | SOURCE-ONLY | `a89e0395170b` | — | New candidate only; not approved for import. |
| 46 | `api/tiles.php` | SOURCE-ONLY | `c9ca98c0f953` | — | New candidate only; not approved for import. |
| 47 | `app/auth.php` | IDENTICAL | `2a8779af7b12` | `2a8779af7b12` | Already exists byte-identically; do not copy. |
| 48 | `app/console/activity.php` | DIFFERENT | `58346a1dbd77` | `dd667ff643cc` | DIFF — source combines Intake Agent and Cashier activity scopes; policy-dependent. |
| 49 | `app/console/audit_history.php` | IDENTICAL | `c75546f4e3bf` | `c75546f4e3bf` | Already exists byte-identically; do not copy. |
| 50 | `app/console/reports.php` | IDENTICAL | `ebb3b56cf76f` | `ebb3b56cf76f` | Already exists byte-identically; do not copy. |
| 51 | `app/console/repository.php` | DIFFERENT | `328a3d24b0be` | `917ee002a1bc` | DIFF — source broadens CASHIER access and adds customer notifications; hold for role decision and mailer security remediation. |
| 52 | `app/console/transfers.php` | IDENTICAL | `52b6b3720f16` | `52b6b3720f16` | Already exists byte-identically; do not copy. |
| 53 | `app/console/workspace.php` | DIFFERENT | `a66c96fc19a2` | `c08cdf3ae06b` | DIFF — source changes role scopes and includes Intake Agent/Cashier combined functions; policy-dependent. |
| 54 | `app/customer/interactions.php` | IDENTICAL | `882264a39f3f` | `882264a39f3f` | Already exists byte-identically; do not copy. |
| 55 | `app/dashboard_data.php` | IDENTICAL | `a36dcaa7f318` | `a36dcaa7f318` | Already exists byte-identically; do not copy. |
| 56 | `app/db.php` | IDENTICAL | `a63ddf90f635` | `a63ddf90f635` | Already exists byte-identically; do not copy. |
| 57 | `app/delivery/repository.php` | IDENTICAL | `d5a265a78faf` | `d5a265a78faf` | Already exists byte-identically; do not copy. |
| 58 | `app/intake/drafts.php` | IDENTICAL | `a262c106dee4` | `a262c106dee4` | Already exists byte-identically; do not copy. |
| 59 | `app/intake/evidence.php` | IDENTICAL | `c270cfd35511` | `c270cfd35511` | Already exists byte-identically; do not copy. |
| 60 | `app/intake/issuance.php` | DIFFERENT | `77653a0cb790` | `744d4546cc21` | DIFF — source allows CASHIER and sends customer notifications; hold for role decision and notification security remediation. |
| 61 | `app/intake/repository.php` | DIFFERENT | `9bb97a91891c` | `f3e3cc452a58` | DIFF — source gives ADMIN all active branches and adds CASHIER to write role; global staff/branch policy and role decision required. |
| 62 | `app/intake/rules.php` | IDENTICAL | `248eb5e167e6` | `248eb5e167e6` | Already exists byte-identically; do not copy. |
| 63 | `app/inventory/acquisition_costs.php` | IDENTICAL | `9a9e0839ba42` | `9a9e0839ba42` | Already exists byte-identically; do not copy. |
| 64 | `app/inventory/evidence.php` | IDENTICAL | `b580812afb61` | `b580812afb61` | Already exists byte-identically; do not copy. |
| 65 | `app/inventory/losses.php` | IDENTICAL | `26a4e84dc3a0` | `26a4e84dc3a0` | Already exists byte-identically; do not copy. |
| 66 | `app/inventory/recoveries.php` | IDENTICAL | `23872f671110` | `23872f671110` | Already exists byte-identically; do not copy. |
| 67 | `app/inventory/reservations.php` | IDENTICAL | `81457d9fd131` | `81457d9fd131` | Already exists byte-identically; do not copy. |
| 68 | `app/inventory/stock_ops.php` | IDENTICAL | `1d5b3ba1d8b7` | `1d5b3ba1d8b7` | Already exists byte-identically; do not copy. |
| 69 | `app/inventory/stocktaking.php` | IDENTICAL | `e23ba46351fd` | `e23ba46351fd` | Already exists byte-identically; do not copy. |
| 70 | `app/inventory/transfers.php` | IDENTICAL | `da939820a57d` | `da939820a57d` | Already exists byte-identically; do not copy. |
| 71 | `app/inventory/valuation.php` | IDENTICAL | `bb6a8eda589e` | `bb6a8eda589e` | Already exists byte-identically; do not copy. |
| 72 | `app/learning/guides.php` | IDENTICAL | `38ad191f6641` | `38ad191f6641` | Already exists byte-identically; do not copy. |
| 73 | `app/learning/simulations.php` | IDENTICAL | `2eadbef2a8a3` | `2eadbef2a8a3` | Already exists byte-identically; do not copy. |
| 74 | `app/login_throttle.php` | IDENTICAL | `2749bb12c033` | `2749bb12c033` | Already exists byte-identically; do not copy. |
| 75 | `app/mailer.php` | SOURCE-ONLY | `80a2a53b8324` | — | New candidate only; not approved for import. |
| 76 | `app/notify.php` | SOURCE-ONLY | `e6653c5d20bb` | — | New candidate only; not approved for import. |
| 77 | `app/parts/requests.php` | IDENTICAL | `e2b5d42ca5c3` | `e2b5d42ca5c3` | Already exists byte-identically; do not copy. |
| 78 | `app/password_reset.php` | DIFFERENT | `1469a437f177` | `3bbe341137da` | DIFF — source uses mailer stack that archives reset-link bodies; P0 blocker. Preserve Visual direct-send behavior until safe mailer design and tests exist. |
| 79 | `app/payments/repository.php` | DIFFERENT | `4b72b023e801` | `66d02d59c004` | DIFF — source adds INTAKE_AGENT to payment scope; policy-dependent. Preserve Visual role scope pending decision. |
| 80 | `app/public/tracking.php` | DIFFERENT | `6115db9aa4c0` | `15e671ad9c6e` | DIFF — source adds CASHIER authorization; hold pending Front Desk policy decision. |
| 81 | `app/quotes/repository.php` | DIFFERENT | `4085aaf15675` | `00f5bad099f1` | DIFF — source adds CASHIER and customer notifications; role decision and mailer remediation required. |
| 82 | `app/sms.php` | SOURCE-ONLY | `d7109fa306be` | — | New candidate only; not approved for import. |
| 83 | `app/staff/branches.php` | DIFFERENT | `ce66309c41a2` | `b3b8d05814fc` | DIFF — source auto-assigns active Admin accounts to new branches; linked to global Admin scope decision; preserve Visual branch ownership until approval. |
| 84 | `app/staff/locations.php` | IDENTICAL | `7d63c1a5c9dc` | `7d63c1a5c9dc` | Already exists byte-identically; do not copy. |
| 85 | `app/staff/repository.php` | DIFFERENT | `eb4f127d6230` | `eb20b7743c74` | DIFF — source consolidates Intake Agent/Cashier and grants global Admin non-admin staff scope; group decisions required; preserve Visual behavior. |
| 86 | `app/web.php` | IDENTICAL | `9836de612f33` | `9836de612f33` | Already exists byte-identically; do not copy. |
| 87 | `assets/admin-repair-illustration.jpg` | IDENTICAL | `2c7c89b848db` | `2c7c89b848db` | Already exists byte-identically; do not copy. |
| 88 | `assets/css/leaflet.css` | SOURCE-ONLY | `ea8c2f7d6dea` | — | New candidate only; not approved for import. |
| 89 | `assets/demo/acknowledgment.svg` | IDENTICAL | `9cf4ba38a9f2` | `9cf4ba38a9f2` | Already exists byte-identically; do not copy. |
| 90 | `assets/demo/device-evidence.svg` | IDENTICAL | `c69669309d00` | `c69669309d00` | Already exists byte-identically; do not copy. |
| 91 | `assets/hero-workshop.jpg` | SOURCE-ONLY | `d614f2c599b3` | — | New candidate only; not approved for import. |
| 92 | `assets/js/jsqr.min.js` | SOURCE-ONLY | `3736c0a8b007` | — | New candidate only; not approved for import. |
| 93 | `assets/js/leaflet.js` | SOURCE-ONLY | `a3bf693d0fca` | — | New candidate only; not approved for import. |
| 94 | `assets/login-bg.mp4` | IDENTICAL | `9f3fb90d0e6c` | `9f3fb90d0e6c` | Already exists byte-identically; do not copy. |
| 95 | `assets/services-repair.jpg` | SOURCE-ONLY | `af4033e8f91a` | — | New candidate only; not approved for import. |
| 96 | `config/config.example.php` | IDENTICAL | `35225a9fa946` | `35225a9fa946` | Already exists byte-identically; do not copy. |
| 97 | `css/alerts.css` | IDENTICAL | `a8c036e25014` | `a8c036e25014` | Already exists byte-identically; do not copy. |
| 98 | `css/base.css` | IDENTICAL | `dde000a21466` | `dde000a21466` | Already exists byte-identically; do not copy. |
| 99 | `css/console.css` | IDENTICAL | `9f5d3b223984` | `9f5d3b223984` | Already exists byte-identically; do not copy. |
| 100 | `css/dashboard.css` | IDENTICAL | `3cb7eaa3539b` | `3cb7eaa3539b` | Already exists byte-identically; do not copy. |
| 101 | `css/intake-wizard.css` | IDENTICAL | `f390439b1d68` | `f390439b1d68` | Already exists byte-identically; do not copy. |
| 102 | `css/issuance.css` | IDENTICAL | `139afdc4f142` | `139afdc4f142` | Already exists byte-identically; do not copy. |
| 103 | `css/landing.css` | DIFFERENT | `1af087de3bc3` | `c1617b146b96` | DIFF — source has extra contrast/card-surface rules; compare against Visual's newer visual system before any selective port. |
| 104 | `css/learning.css` | IDENTICAL | `f889323bd5d2` | `f889323bd5d2` | Already exists byte-identically; do not copy. |
| 105 | `css/login.css` | IDENTICAL | `841c670f7946` | `841c670f7946` | Already exists byte-identically; do not copy. |
| 106 | `css/payments.css` | IDENTICAL | `6e3b7343beae` | `6e3b7343beae` | Already exists byte-identically; do not copy. |
| 107 | `css/public.css` | DIFFERENT | `499870dfb3b6` | `17baf7886c4a` | DIFF — source adds live map styling; Visual includes scoped customer-button motion/reduced-motion treatment. Preserve Visual and reject GPS UI. |
| 108 | `css/reports.css` | IDENTICAL | `12d718c5a6de` | `12d718c5a6de` | Already exists byte-identically; do not copy. |
| 109 | `css/staff.css` | DIFFERENT | `f6bba4acb65d` | `0f822e3f1fd3` | DIFF — responsive staff table changes; preserve Visual version unless a reproduced defect justifies adaptation. |
| 110 | `css/workspace-design.css` | DIFFERENT | `f1a14e766ce5` | `8ef9ad158ded` | DIFF — Visual has later theme/motion tokens and expanded design system; preserve Visual. |
| 111 | `css/workspace.css` | DIFFERENT | `80bc47fbc4c3` | `24edf43a9caf` | DIFF — Visual has theme-token-driven surfaces; preserve Visual. |
| 112 | `database/migrations/bill_corrections.sql` | IDENTICAL | `f718c5f1c7ce` | `f718c5f1c7ce` | Already exists byte-identically; do not copy. |
| 113 | `database/migrations/branch_coordinates.sql` | IDENTICAL | `80bd7bc01a06` | `80bd7bc01a06` | Already exists byte-identically; do not copy. |
| 114 | `database/migrations/cod_delivery.sql` | IDENTICAL | `5994201e9b5b` | `5994201e9b5b` | Already exists byte-identically; do not copy. |
| 115 | `database/migrations/cod_remittance_resolution.sql` | IDENTICAL | `46773fc565bb` | `46773fc565bb` | Already exists byte-identically; do not copy. |
| 116 | `database/migrations/courier_locations.sql` | SOURCE-ONLY | `826d0570772e` | — | New candidate only; not approved for import. |
| 117 | `database/migrations/customer_interactions.sql` | IDENTICAL | `fd7fa7220775` | `fd7fa7220775` | Already exists byte-identically; do not copy. |
| 118 | `database/migrations/customer_request_categories.sql` | IDENTICAL | `1ac38db13c3f` | `1ac38db13c3f` | Already exists byte-identically; do not copy. |
| 119 | `database/migrations/inventory_stocktaking.sql` | IDENTICAL | `2b7850116432` | `2b7850116432` | Already exists byte-identically; do not copy. |
| 120 | `database/migrations/part_acquisition_cost_records.sql` | IDENTICAL | `aeaad92b2949` | `aeaad92b2949` | Already exists byte-identically; do not copy. |
| 121 | `database/migrations/password_reset.sql` | IDENTICAL | `1668c337b9ea` | `1668c337b9ea` | Already exists byte-identically; do not copy. |
| 122 | `database/migrations/payment_handover.sql` | IDENTICAL | `68ec15e6bc94` | `68ec15e6bc94` | Already exists byte-identically; do not copy. |
| 123 | `database/migrations/repair_part_requests.sql` | IDENTICAL | `1774dc1e10c1` | `1774dc1e10c1` | Already exists byte-identically; do not copy. |
| 124 | `database/migrations/repair_qa.sql` | IDENTICAL | `346bf1c31c25` | `346bf1c31c25` | Already exists byte-identically; do not copy. |
| 125 | `database/migrations/staff_activity.sql` | IDENTICAL | `2ec5d2a6fbca` | `2ec5d2a6fbca` | Already exists byte-identically; do not copy. |
| 126 | `database/migrations/staff_workspace.sql` | IDENTICAL | `b0d0baf15a38` | `b0d0baf15a38` | Already exists byte-identically; do not copy. |
| 127 | `database/migrations/stock_approvals.sql` | IDENTICAL | `75e576845194` | `75e576845194` | Already exists byte-identically; do not copy. |
| 128 | `database/migrations/stock_quarantine.sql` | IDENTICAL | `8d0d5754e7cd` | `8d0d5754e7cd` | Already exists byte-identically; do not copy. |
| 129 | `database/migrations/stock_reservations.sql` | IDENTICAL | `ca73aae7a63a` | `ca73aae7a63a` | Already exists byte-identically; do not copy. |
| 130 | `database/migrations/stock_transfer_evidence.sql` | IDENTICAL | `f55dec11fa54` | `f55dec11fa54` | Already exists byte-identically; do not copy. |
| 131 | `database/migrations/stock_transfer_loss_valuations.sql` | IDENTICAL | `a5ccc2ba11cc` | `a5ccc2ba11cc` | Already exists byte-identically; do not copy. |
| 132 | `database/migrations/stock_transfer_losses.sql` | IDENTICAL | `1541ab60daca` | `1541ab60daca` | Already exists byte-identically; do not copy. |
| 133 | `database/migrations/stock_transfer_recoveries.sql` | IDENTICAL | `db71a57f6375` | `db71a57f6375` | Already exists byte-identically; do not copy. |
| 134 | `database/README.md` | IDENTICAL | `e9b8e466f33a` | `e9b8e466f33a` | Already exists byte-identically; do not copy. |
| 135 | `database/schema.sql` | DIFFERENT | `fda24f44e784` | `3e1217c4b3aa` | DIFF — source adds courier_locations table only; reject/hold GPS schema with live-location feature; role enum itself is unchanged. |
| 136 | `Deep Research Findings for RepairTrack UI_UX.docx` | SOURCE-ONLY | `959bfa69ab39` | — | New candidate only; not approved for import. |
| 137 | `docs/admin-milestone.md` | IDENTICAL | `dfca592e5e19` | `dfca592e5e19` | Already exists byte-identically; do not copy. |
| 138 | `docs/branch-cleanup.md` | IDENTICAL | `562adba22f8f` | `562adba22f8f` | Already exists byte-identically; do not copy. |
| 139 | `docs/branch-management.md` | IDENTICAL | `1258947c1c73` | `1258947c1c73` | Already exists byte-identically; do not copy. |
| 140 | `docs/branch-map.md` | DIFFERENT | `4948ad967a12` | `c31cd58ab491` | DIFF — Visual marks historical branch notes and points to current UAT/audit; preserve Visual. |
| 141 | `docs/cod-delivery-design.md` | IDENTICAL | `b5a3a7b7b85e` | `b5a3a7b7b85e` | Already exists byte-identically; do not copy. |
| 142 | `docs/code-style.md` | IDENTICAL | `433cbf550c96` | `433cbf550c96` | Already exists byte-identically; do not copy. |
| 143 | `docs/consolidation-checks.md` | IDENTICAL | `eb0ebe8537ed` | `eb0ebe8537ed` | Already exists byte-identically; do not copy. |
| 144 | `docs/current-vs-simplified.md` | IDENTICAL | `5e2e3d11de63` | `5e2e3d11de63` | Already exists byte-identically; do not copy. |
| 145 | `docs/customer-tracking.md` | IDENTICAL | `f4c87cc3dbe2` | `f4c87cc3dbe2` | Already exists byte-identically; do not copy. |
| 146 | `docs/database-demo.md` | IDENTICAL | `04e943056906` | `04e943056906` | Already exists byte-identically; do not copy. |
| 147 | `docs/design-system.md` | DIFFERENT | `8babc1b21dfc` | `7f2192089f93` | DIFF — Visual documents current baseline and separates proposed design spec; preserve Visual. |
| 148 | `docs/home-content.md` | IDENTICAL | `0804a13b4d7a` | `0804a13b4d7a` | Already exists byte-identically; do not copy. |
| 149 | `docs/hosted-pilot-verification-2026-11-22.md` | IDENTICAL | `05028b35ef55` | `05028b35ef55` | Already exists byte-identically; do not copy. |
| 150 | `docs/intake-maintenance.md` | IDENTICAL | `234eb49c7547` | `234eb49c7547` | Already exists byte-identically; do not copy. |
| 151 | `docs/interface-wireframe.md` | IDENTICAL | `0c65f2ee8f1d` | `0c65f2ee8f1d` | Already exists byte-identically; do not copy. |
| 152 | `docs/main-release.md` | IDENTICAL | `e8366b340f2d` | `e8366b340f2d` | Already exists byte-identically; do not copy. |
| 153 | `docs/migration-runner.md` | IDENTICAL | `601f84005d17` | `601f84005d17` | Already exists byte-identically; do not copy. |
| 154 | `docs/mvp-accessibility-review.md` | IDENTICAL | `9bb0d567f1db` | `9bb0d567f1db` | Already exists byte-identically; do not copy. |
| 155 | `docs/mvp-deployment-security-register.md` | IDENTICAL | `5e0e926045f6` | `5e0e926045f6` | Already exists byte-identically; do not copy. |
| 156 | `docs/mvp-recovery-rehearsal.md` | DIFFERENT | `4461c253febd` | `08c6f4614074` | DIFF — Visual has newer CI run evidence; preserve Visual. |
| 157 | `docs/mvp-stabilization.md` | IDENTICAL | `b907e49510af` | `b907e49510af` | Already exists byte-identically; do not copy. |
| 158 | `docs/mvp-test-report.md` | DIFFERENT | `ba0d7e99e4ac` | `cfd424f3eac0` | DIFF — Visual has newer CI evidence and technician assignment race regression; preserve Visual. |
| 159 | `docs/mvp-uat-checklist.md` | DIFFERENT | `a4bda97d1921` | `e6681a9b6f9d` | DIFF — Visual has newer regression checkpoint evidence; preserve Visual. |
| 160 | `docs/mvp-windows-acceptance-handoff.md` | DIFFERENT | `47cab3327591` | `6ec42c2c3e1d` | DIFF — Visual has newer workflow checkpoint; preserve Visual. |
| 161 | `docs/payment-and-handover.md` | IDENTICAL | `2a8d98a01637` | `2a8d98a01637` | Already exists byte-identically; do not copy. |
| 162 | `docs/quote-and-approval.md` | IDENTICAL | `c122678c8488` | `c122678c8488` | Already exists byte-identically; do not copy. |
| 163 | `docs/README.md` | DIFFERENT | `c3d16d728b4d` | `16cbddcd8daf` | DIFF — Visual adds visual-design docs; preserve Visual index. |
| 164 | `docs/release-webroot-guardrail.md` | IDENTICAL | `cd459151ed9a` | `cd459151ed9a` | Already exists byte-identically; do not copy. |
| 165 | `docs/repair-parts-request-workflow.md` | IDENTICAL | `5ff3b1d57487` | `5ff3b1d57487` | Already exists byte-identically; do not copy. |
| 166 | `docs/requirements-traceability-current.md` | IDENTICAL | `65aaa743c672` | `65aaa743c672` | Already exists byte-identically; do not copy. |
| 167 | `docs/requirements-traceability.md` | DIFFERENT | `27b371b446cd` | `69a7b5362327` | DIFF — Visual adds technician assignment race coverage and current CI evidence; preserve Visual and append accepted feature traceability only. |
| 168 | `docs/role-overviews-and-tooltip-interactions.md` | IDENTICAL | `0165912f87e9` | `0165912f87e9` | Already exists byte-identically; do not copy. |
| 169 | `docs/seed-counts.json` | IDENTICAL | `ec388924b3df` | `ec388924b3df` | Already exists byte-identically; do not copy. |
| 170 | `docs/staff-consoles.md` | IDENTICAL | `02dffad879fa` | `02dffad879fa` | Already exists byte-identically; do not copy. |
| 171 | `docs/staff-management.md` | IDENTICAL | `2512970af4e9` | `2512970af4e9` | Already exists byte-identically; do not copy. |
| 172 | `docs/staff-storage-locations.md` | IDENTICAL | `d10b09ed8eb4` | `d10b09ed8eb4` | Already exists byte-identically; do not copy. |
| 173 | `docs/staff-workspace.md` | IDENTICAL | `aa80de121ea1` | `aa80de121ea1` | Already exists byte-identically; do not copy. |
| 174 | `docs/system-gaps.md` | IDENTICAL | `24a6705fb4f0` | `24a6705fb4f0` | Already exists byte-identically; do not copy. |
| 175 | `docs/ticket-issuance.md` | IDENTICAL | `28a9f740d8bf` | `28a9f740d8bf` | Already exists byte-identically; do not copy. |
| 176 | `docs/ui-ux-consistency-refinement.md` | IDENTICAL | `9d1edfe60549` | `9d1edfe60549` | Already exists byte-identically; do not copy. |
| 177 | `docs/wireframes/index.html` | IDENTICAL | `0b67e88f145c` | `0b67e88f145c` | Already exists byte-identically; do not copy. |
| 178 | `docs/wireframes/wireframe.css` | IDENTICAL | `1259cdf50d25` | `1259cdf50d25` | Already exists byte-identically; do not copy. |
| 179 | `docs/wireframes/wireframe.js` | IDENTICAL | `40f143e152f3` | `40f143e152f3` | Already exists byte-identically; do not copy. |
| 180 | `docs/workflow-blueprint.md` | IDENTICAL | `ac9a14c7b6b2` | `ac9a14c7b6b2` | Already exists byte-identically; do not copy. |
| 181 | `index.php` | DIFFERENT | `be382651bca8` | `c310a4c656e6` | DIFF — source uses static hero images; Visual uses poster + lazy-loaded video with reduced-motion/data-saver handling; preserve Visual. |
| 182 | `js/intake-wizard.js` | IDENTICAL | `6547e1a20ff2` | `6547e1a20ff2` | Already exists byte-identically; do not copy. |
| 183 | `js/landing.js` | DIFFERENT | `56369af930d4` | `680740c3eb81` | DIFF — Visual adds reduced-motion/data-saver-aware lazy video loading; preserve Visual. |
| 184 | `js/leaflet-offline-map.js` | SOURCE-ONLY | `5096ad97b327` | — | New candidate only; not approved for import. |
| 185 | `js/learning.js` | IDENTICAL | `1569e1a1e828` | `1569e1a1e828` | Already exists byte-identically; do not copy. |
| 186 | `js/login.js` | IDENTICAL | `c4f28a142931` | `c4f28a142931` | Already exists byte-identically; do not copy. |
| 187 | `js/public-location-map.js` | DIFFERENT | `4cbbe3ef763d` | `ebd8c2cba92f` | DIFF — source switches to local tile map/live courier behavior; Visual retains recorded branch map flow. GPS path blocked; public tile design requires separate review. |
| 188 | `js/public-tracking.js` | IDENTICAL | `25fe63a948ac` | `25fe63a948ac` | Already exists byte-identically; do not copy. |
| 189 | `js/qr-scanner.js` | SOURCE-ONLY | `ac068b20fc61` | — | New candidate only; not approved for import. |
| 190 | `js/staff.js` | IDENTICAL | `a0b1a0422b06` | `a0b1a0422b06` | Already exists byte-identically; do not copy. |
| 191 | `js/tracking-qr.js` | IDENTICAL | `5c644968243a` | `5c644968243a` | Already exists byte-identically; do not copy. |
| 192 | `js/trans.js` | IDENTICAL | `c51390b84db7` | `c51390b84db7` | Already exists byte-identically; do not copy. |
| 193 | `js/vendor/qrcode.js` | IDENTICAL | `5df2215602b7` | `5df2215602b7` | Already exists byte-identically; do not copy. |
| 194 | `js/workspace-design.js` | DIFFERENT | `a00058daafb0` | `9687ee057b01` | DIFF — source adds per-user settings storage; Visual has a more complete theme interaction implementation. Preserve Visual pending focused review. |
| 195 | `js/workspace-drawer.js` | SOURCE-ONLY | `cea4b8e4b46c` | — | New candidate only; not approved for import. |
| 196 | `js/workspace.js` | IDENTICAL | `6c01beefed52` | `6c01beefed52` | Already exists byte-identically; do not copy. |
| 197 | `learn.php` | IDENTICAL | `cd2a20c9d177` | `cd2a20c9d177` | Already exists byte-identically; do not copy. |
| 198 | `README.md` | IDENTICAL | `f9ea3f244b0c` | `f9ea3f244b0c` | Already exists byte-identically; do not copy. |
| 199 | `tests/activity-browser.mjs` | IDENTICAL | `a953f4323be9` | `a953f4323be9` | Already exists byte-identically; do not copy. |
| 200 | `tests/admin-audit-history-browser.mjs` | IDENTICAL | `77021eeeb837` | `77021eeeb837` | Already exists byte-identically; do not copy. |
| 201 | `tests/admin-audit-history.php` | IDENTICAL | `0ef593441cd2` | `0ef593441cd2` | Already exists byte-identically; do not copy. |
| 202 | `tests/admin-browser.mjs` | IDENTICAL | `a120dea364a9` | `a120dea364a9` | Already exists byte-identically; do not copy. |
| 203 | `tests/admin-intake.php` | IDENTICAL | `ec75ec7df5cc` | `ec75ec7df5cc` | Already exists byte-identically; do not copy. |
| 204 | `tests/branch-management-browser.mjs` | DIFFERENT | `ab43fab031f3` | `b3df44f3b84a` | DIFF — Visual adds detailed 320px overflow diagnostics/screenshots; preserve Visual. |
| 205 | `tests/branch-management.php` | IDENTICAL | `04004086da65` | `04004086da65` | Already exists byte-identically; do not copy. |
| 206 | `tests/checkout-concurrency.php` | DIFFERENT | `96fff6f36d7c` | `0a4a9d87ed0e` | DIFF — Visual adds technician-capacity concurrent assignment race test; preserve Visual. |
| 207 | `tests/cod-delivery-browser.mjs` | IDENTICAL | `3b6dd8ab3bc1` | `3b6dd8ab3bc1` | Already exists byte-identically; do not copy. |
| 208 | `tests/cod-delivery.php` | IDENTICAL | `9bae9eef0bb8` | `9bae9eef0bb8` | Already exists byte-identically; do not copy. |
| 209 | `tests/consoles-browser.mjs` | IDENTICAL | `c4a60c833265` | `c4a60c833265` | Already exists byte-identically; do not copy. |
| 210 | `tests/customer-interactions-browser.mjs` | IDENTICAL | `e7d2ad3966a7` | `e7d2ad3966a7` | Already exists byte-identically; do not copy. |
| 211 | `tests/customer-interactions.php` | IDENTICAL | `28265120bd14` | `28265120bd14` | Already exists byte-identically; do not copy. |
| 212 | `tests/demand-report-browser.mjs` | IDENTICAL | `3819c6d2628c` | `3819c6d2628c` | Already exists byte-identically; do not copy. |
| 213 | `tests/demo-regression.mjs` | IDENTICAL | `aed98498bb8e` | `aed98498bb8e` | Already exists byte-identically; do not copy. |
| 214 | `tests/device-handovers-browser.mjs` | IDENTICAL | `491e4d9bfffb` | `491e4d9bfffb` | Already exists byte-identically; do not copy. |
| 215 | `tests/device-handovers.php` | IDENTICAL | `23f8c42354a9` | `23f8c42354a9` | Already exists byte-identically; do not copy. |
| 216 | `tests/fixtures/demo/check_demo_integrity.sql` | IDENTICAL | `09155a3e775f` | `09155a3e775f` | Already exists byte-identically; do not copy. |
| 217 | `tests/fixtures/demo/create_demo_database.sql` | IDENTICAL | `8c97f1336e86` | `8c97f1336e86` | Already exists byte-identically; do not copy. |
| 218 | `tests/fixtures/demo/seed_demo.sql` | IDENTICAL | `b2f50d6f7d24` | `b2f50d6f7d24` | Already exists byte-identically; do not copy. |
| 219 | `tests/fixtures/demo/test_demo_constraints.sql` | IDENTICAL | `ebacbca4f0d4` | `ebacbca4f0d4` | Already exists byte-identically; do not copy. |
| 220 | `tests/home-browser.mjs` | IDENTICAL | `63c1b197df22` | `63c1b197df22` | Already exists byte-identically; do not copy. |
| 221 | `tests/intake-cross-role-browser.mjs` | IDENTICAL | `207715d03fe4` | `207715d03fe4` | Already exists byte-identically; do not copy. |
| 222 | `tests/intake-cross-role-fixture.php` | IDENTICAL | `1be543ca3790` | `1be543ca3790` | Already exists byte-identically; do not copy. |
| 223 | `tests/intake-issued-public-browser.mjs` | IDENTICAL | `f559beac30a2` | `f559beac30a2` | Already exists byte-identically; do not copy. |
| 224 | `tests/intake-receipt-browser.mjs` | IDENTICAL | `5fc9d2736470` | `5fc9d2736470` | Already exists byte-identically; do not copy. |
| 225 | `tests/intake-search-browser.mjs` | IDENTICAL | `5ff9c6fda5b8` | `5ff9c6fda5b8` | Already exists byte-identically; do not copy. |
| 226 | `tests/login-regression.cjs` | IDENTICAL | `743356ce939d` | `743356ce939d` | Already exists byte-identically; do not copy. |
| 227 | `tests/migrations.php` | IDENTICAL | `58dff799c094` | `58dff799c094` | Already exists byte-identically; do not copy. |
| 228 | `tests/mvp-accessibility-browser.mjs` | DIFFERENT | `ee7fcf4f9169` | `3931d847defa` | DIFF — Visual tests 1024px viewport as well; preserve Visual. |
| 229 | `tests/mvp-backup-restore.sh` | IDENTICAL | `5ee062cd433a` | `5ee062cd433a` | Already exists byte-identically; do not copy. |
| 230 | `tests/mvp-overview-browser.mjs` | IDENTICAL | `b2ec12da440e` | `b2ec12da440e` | Already exists byte-identically; do not copy. |
| 231 | `tests/mvp-single-ticket-journey.php` | IDENTICAL | `6329a2365ed2` | `6329a2365ed2` | Already exists byte-identically; do not copy. |
| 232 | `tests/mvp-staff-accessibility.mjs` | IDENTICAL | `f21567023206` | `f21567023206` | Already exists byte-identically; do not copy. |
| 233 | `tests/part-acquisition-costs.php` | IDENTICAL | `eda4290342e9` | `eda4290342e9` | Already exists byte-identically; do not copy. |
| 234 | `tests/parts-loss.php` | IDENTICAL | `b1138b73fb33` | `b1138b73fb33` | Already exists byte-identically; do not copy. |
| 235 | `tests/parts-recovery.php` | IDENTICAL | `b2ee00867303` | `b2ee00867303` | Already exists byte-identically; do not copy. |
| 236 | `tests/parts-transfer.php` | IDENTICAL | `476a67ebf6fe` | `476a67ebf6fe` | Already exists byte-identically; do not copy. |
| 237 | `tests/payment-browser.mjs` | DIFFERENT | `0e9d0e819d94` | `5798bf9df1b7` | DIFF — Visual adds QA progress and invalid/over-balance payment regression coverage; preserve Visual. |
| 238 | `tests/payment-pickup.php` | IDENTICAL | `98744eb12e61` | `98744eb12e61` | Already exists byte-identically; do not copy. |
| 239 | `tests/public-browser.mjs` | DIFFERENT | `a50ed785dc79` | `c3a16b2e7e8a` | DIFF — Visual adds scoped motion/reduced-motion assertions; preserve Visual. |
| 240 | `tests/public-tracking.php` | IDENTICAL | `280a1abef887` | `280a1abef887` | Already exists byte-identically; do not copy. |
| 241 | `tests/quotes-browser.mjs` | IDENTICAL | `962b13abf223` | `962b13abf223` | Already exists byte-identically; do not copy. |
| 242 | `tests/quotes.php` | IDENTICAL | `c1edab0de7ff` | `c1edab0de7ff` | Already exists byte-identically; do not copy. |
| 243 | `tests/repair-part-requests-browser.mjs` | IDENTICAL | `27b7d6e47222` | `27b7d6e47222` | Already exists byte-identically; do not copy. |
| 244 | `tests/repair-part-requests.php` | IDENTICAL | `13314b3791e1` | `13314b3791e1` | Already exists byte-identically; do not copy. |
| 245 | `tests/reports-browser.mjs` | IDENTICAL | `93a52a7bb672` | `93a52a7bb672` | Already exists byte-identically; do not copy. |
| 246 | `tests/seeded-workflow.php` | IDENTICAL | `407c0a1f7f34` | `407c0a1f7f34` | Already exists byte-identically; do not copy. |
| 247 | `tests/staff-activity.php` | IDENTICAL | `ec9cb22b23a7` | `ec9cb22b23a7` | Already exists byte-identically; do not copy. |
| 248 | `tests/staff-browser.mjs` | IDENTICAL | `520be91fbc12` | `520be91fbc12` | Already exists byte-identically; do not copy. |
| 249 | `tests/staff-consoles.php` | IDENTICAL | `f7516cba1c80` | `f7516cba1c80` | Already exists byte-identically; do not copy. |
| 250 | `tests/staff-management.php` | IDENTICAL | `d41fa39fed51` | `d41fa39fed51` | Already exists byte-identically; do not copy. |
| 251 | `tests/staff-reports.php` | IDENTICAL | `388866f02526` | `388866f02526` | Already exists byte-identically; do not copy. |
| 252 | `tests/staff-workspace.php` | IDENTICAL | `3478658c2ea2` | `3478658c2ea2` | Already exists byte-identically; do not copy. |
| 253 | `tests/stock-evidence.php` | IDENTICAL | `579c917c5e6b` | `579c917c5e6b` | Already exists byte-identically; do not copy. |
| 254 | `tests/stock-pilot.php` | IDENTICAL | `e4b5c88563e8` | `e4b5c88563e8` | Already exists byte-identically; do not copy. |
| 255 | `tests/stock-quarantine.php` | IDENTICAL | `32a5b4536076` | `32a5b4536076` | Already exists byte-identically; do not copy. |
| 256 | `tests/stock-valuation.php` | IDENTICAL | `361a5205a511` | `361a5205a511` | Already exists byte-identically; do not copy. |
| 257 | `tests/stocktaking.php` | IDENTICAL | `901eaaef49df` | `901eaaef49df` | Already exists byte-identically; do not copy. |
| 258 | `tests/storage-locations-browser.mjs` | IDENTICAL | `4b3cb6a81bb6` | `4b3cb6a81bb6` | Already exists byte-identically; do not copy. |
| 259 | `tests/storage-locations.php` | IDENTICAL | `f8b8e090d235` | `f8b8e090d235` | Already exists byte-identically; do not copy. |
| 260 | `tests/ticket-issuance-browser.mjs` | IDENTICAL | `583b74fcdc8e` | `583b74fcdc8e` | Already exists byte-identically; do not copy. |
| 261 | `tests/ticket-issuance.php` | IDENTICAL | `f3c8a112a16b` | `f3c8a112a16b` | Already exists byte-identically; do not copy. |
| 262 | `tests/tracking-qr-browser.mjs` | IDENTICAL | `609a89d8cc9b` | `609a89d8cc9b` | Already exists byte-identically; do not copy. |
| 263 | `tests/webroot-guardrail.sh` | IDENTICAL | `896a79e10954` | `896a79e10954` | Already exists byte-identically; do not copy. |
| 264 | `tests/workspace-browser.mjs` | DIFFERENT | `87ecca80d12b` | `e342dbcefd00` | DIFF — Visual adds detailed narrow-screen overflow diagnostics; preserve Visual. |
| 265 | `tools/cache_offline_tiles.php` | SOURCE-ONLY | `59e73e3670ed` | — | New candidate only; not approved for import. |
| 266 | `tools/cleanup_intake_uploads.php` | IDENTICAL | `68cf52079fbf` | `68cf52079fbf` | Already exists byte-identically; do not copy. |
| 267 | `tools/cleanup_stock_evidence.php` | IDENTICAL | `f311d9a44671` | `f311d9a44671` | Already exists byte-identically; do not copy. |
| 268 | `tools/create_admin.php` | IDENTICAL | `f1fb44c75768` | `f1fb44c75768` | Already exists byte-identically; do not copy. |
| 269 | `tools/migrate.php` | IDENTICAL | `6efa30f00378` | `6efa30f00378` | Already exists byte-identically; do not copy. |
| 270 | `tools/migration_support.php` | DIFFERENT | `8d4d8a613f71` | `7cf067f21852` | DIFF — source adds courier_locations migration dependency; do not add until GPS feature accepted and privacy/security controls approved. |
| 271 | `tools/reset_sim_password.php` | IDENTICAL | `3cfe6531a74d` | `3cfe6531a74d` | Already exists byte-identically; do not copy. |
| 272 | `tools/seed.php` | IDENTICAL | `b4996e3a0835` | `b4996e3a0835` | Already exists byte-identically; do not copy. |
| 273 | `tools/setup_db.php` | IDENTICAL | `5ec6afda07e1` | `5ec6afda07e1` | Already exists byte-identically; do not copy. |
| 274 | `tools/setup-db.sh` | IDENTICAL | `ac638a16fbaf` | `ac638a16fbaf` | Already exists byte-identically; do not copy. |
| 275 | `tools/simulation_data.php` | IDENTICAL | `39641663c60e` | `39641663c60e` | Already exists byte-identically; do not copy. |
| 276 | `track.php` | IDENTICAL | `88e73621affe` | `88e73621affe` | Already exists byte-identically; do not copy. |
| 277 | `views/console/activity.php` | IDENTICAL | `fc2facdfb82f` | `fc2facdfb82f` | Already exists byte-identically; do not copy. |
| 278 | `views/console/audit-history.php` | IDENTICAL | `f216a09afdec` | `f216a09afdec` | Already exists byte-identically; do not copy. |
| 279 | `views/console/customer-interactions.php` | IDENTICAL | `6b9d6dad56d0` | `6b9d6dad56d0` | Already exists byte-identically; do not copy. |
| 280 | `views/console/device.php` | IDENTICAL | `c287245274bf` | `c287245274bf` | Already exists byte-identically; do not copy. |
| 281 | `views/console/home.php` | DIFFERENT | `c05487f59a3d` | `1aa0e2855c51` | DIFF — source adds QR scanner and drag/drop board interactions; candidate after camera consent, permission, accessibility and workflow tests. |
| 282 | `views/console/overview.php` | DIFFERENT | `18659e1d418f` | `d89c7270a0f6` | DIFF — source has broader command actions; Visual retains clearer role-specific metrics and cash semantics; preserve Visual. |
| 283 | `views/console/reports.php` | IDENTICAL | `1facb2f97617` | `1facb2f97617` | Already exists byte-identically; do not copy. |
| 284 | `views/intake/create.php` | IDENTICAL | `48aef2c5c412` | `48aef2c5c412` | Already exists byte-identically; do not copy. |
| 285 | `views/intake/device-fields.php` | IDENTICAL | `d8197dba95b4` | `d8197dba95b4` | Already exists byte-identically; do not copy. |
| 286 | `views/intake/issue.php` | IDENTICAL | `f015d1b2ca56` | `f015d1b2ca56` | Already exists byte-identically; do not copy. |
| 287 | `views/learning/center.php` | IDENTICAL | `1ac64b6b67d3` | `1ac64b6b67d3` | Already exists byte-identically; do not copy. |
| 288 | `views/parts/requests.php` | IDENTICAL | `a1a451222f13` | `a1a451222f13` | Already exists byte-identically; do not copy. |
| 289 | `views/payments/desk.php` | IDENTICAL | `0a6e21f762c8` | `0a6e21f762c8` | Already exists byte-identically; do not copy. |
| 290 | `views/public/tracking.php` | DIFFERENT | `5794a4fb0462` | `f46a85d48f19` | DIFF — source adds QR scan and customer live courier GPS; GPS rejected by default; QR candidate after explicit camera consent and tests. |
| 291 | `views/quotes/editor.php` | IDENTICAL | `f788f422d486` | `f788f422d486` | Already exists byte-identically; do not copy. |
| 292 | `views/staff/branches.php` | DIFFERENT | `5af9eeb69fc7` | `f4d55690b93e` | DIFF — source uses self-hosted tile map; Visual uses Google map with fallback. Tile endpoint has no auth/rate limit; hold pending safe public/staff split. |
| 293 | `views/staff/locations.php` | IDENTICAL | `0d50171a16e0` | `0d50171a16e0` | Already exists byte-identically; do not copy. |
| 294 | `views/staff/manage.php` | DIFFERENT | `30a600dea052` | `4deeeddd6732` | DIFF — source adds branch/home-branch client sync; coupled to changed role and global Admin behavior; hold until policy/authorization review. |
| 295 | `views/workspace/navigation.php` | DIFFERENT | `57bc903c7935` | `e7198fa20ff6` | DIFF — source adds mail outbox navigation and changes role links; mail outbox leaks reset links; preserve Visual navigation pending remediation. |

## Source-only path details

- `admin/mail_outbox.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `api/all_courier_locations.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `api/cache_viewport_tiles.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `api/courier_location.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `api/get_location.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `api/tiles.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `app/mailer.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `app/notify.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `app/sms.php` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `assets/css/leaflet.css` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `assets/hero-workshop.jpg` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `assets/js/jsqr.min.js` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `assets/js/leaflet.js` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `assets/services-repair.jpg` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `database/migrations/courier_locations.sql` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `Deep Research Findings for RepairTrack UI_UX.docx` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `js/leaflet-offline-map.js` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `js/qr-scanner.js` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `js/workspace-drawer.js` — source-only candidate; not imported. See security/privacy gates below where applicable.
- `tools/cache_offline_tiles.php` — source-only candidate; not imported. See security/privacy gates below where applicable.

## Cross-cutting findings and integration dispositions

1. **Role consolidation is incomplete.** The source snapshot labels CASHIER as combined Front Desk but retains INTAKE_AGENT checks in several routes and fixtures. The database role enum is unchanged and still includes both roles. Do not migrate or remove legacy checks before group approval and a compatibility plan.
2. **Global Admin scope is an authorization change.** Source staff repository and intake branch lookup grant Admin cross-branch visibility/access; source branch creation also auto-assigns Admin accounts. Preserve Visual branch-ownership behavior pending explicit group approval.
3. **Courier GPS is a new sensitive feature.** Source schema adds only `courier_locations`; source-only API/JS/map files and changed public tracking expose live coordinates. Keep all customer live-GPS paths out of integration unless separately approved after purpose, consent, retention and access-control review. The current review recommends rejection for customer tracking.
4. **Notification stack is unsafe as currently implemented.** Password-reset email bodies are archived in the outbox and rendered to staff; SMS API key is passed in a GET query; notification callers add delivery/QA/quote/intake messages. Do not import the mailer, outbox or notification callers until secrets/tokens are excluded from logs/outbox and regression-tested.
5. **Map tile endpoint is not safe as currently implemented.** It is shared by public and staff map views, unauthenticated, and lacks application-level rate limiting. Design separate public branch-map tile delivery from staff-only cache operations; enforce server-side limits and test boundaries.
6. **JSON POST CSRF remains open** on courier-location and viewport-tile-cache endpoints. Inventory all `php://input` endpoints and require shared CSRF validation on every session-authenticated write.
7. **QR scanner is a candidate, not an automatic import.** Review camera permission, explicit user activation/consent, browser support, fallback/manual entry, accessible operation and privacy before acceptance.
8. **Visual branch remains authoritative for UI/test maturity.** Preserve its theme/motion tokens, scoped reduced-motion behavior, 320px overflow diagnostics, additional 1024px viewport, payment rejection tests and technician assignment concurrency test.
9. **Research DOCX at repository root** is source-only. If retained, move it under `docs/research/` and update references; never serve it from application web root.

## Six mandatory blocker gates

| Gate | Required closure evidence | Status |
|---|---|---|
| Reset-email outbox token disclosure | No reset token or raw reset URL in outbox files, logs or staff UI; regression tests for storage and rendering | OPEN |
| Customer live courier GPS | Customer tracking cannot retrieve coordinates; no GPS markup/JS/API exposure; negative auth tests | OPEN |
| Tile endpoint exposure and abuse | Separate public tile route and protected cache operations; role tests, rate-limit tests, bounded work | OPEN |
| JSON POST CSRF | Missing/invalid token rejected and valid token accepted for each JSON/form write endpoint | OPEN |
| SMS API-key GET transport | Provider POST body only; URL/log redaction and bounded timeout tests | OPEN |
| Root research DOCX | Relocated under docs/research or otherwise excluded from web root; links updated | OPEN |

## What this completes — and what it does not

- **Completed:** all 295 source file paths checked against the Visual baseline; 275 shared path identities checked; 221 identical blobs and 54 changed blobs identified; all 20 source-only paths listed; all 54 differing shared paths assigned a semantic review note/disposition.
- **Not completed:** implementation/remediation of the six blockers; regression tests for those blockers; group decisions; selective feature imports; documentation/UAT/CI updates for accepted new features; full test execution on the resulting integration candidate.
- **Safety boundary:** no code feature imported, no schema migration run, no UAT/production branch changed, no deployment performed.