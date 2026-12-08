<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="RepairTrack keeps computer repair check-ins, service updates, and store teams in one clear place.">
    <meta name="theme-color" content="#fef3c7">
    <title>RepairTrack | Clear updates for every repair</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/landing.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="landing-body">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <a class="site-brand" href="#top" aria-label="RepairTrack home">
            <span class="brand-mark"><i class="fa-solid fa-microchip" aria-hidden="true"></i></span>
            <span>RepairTrack</span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="sr-only">Open navigation</span>
            <span aria-hidden="true">☰</span>
        </button>
        <nav class="site-nav" id="site-nav" aria-label="Main navigation">
            <a href="track.php">Track a repair</a>
            <a href="#how-it-works">How it works</a>
            <a href="#prepare">Before your visit</a>
            <a href="#questions">Questions</a>
            <a href="learn.php">Customer guide</a>
            <a class="nav-cta" href="admin/login.php" data-staff-login>Staff sign in <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </nav>
    </header>

    <div class="scroll-progress" aria-hidden="true"><span></span></div>

    <main id="main">
        <section class="hero rt-hero-dark rt-hero-premium" id="top" aria-labelledby="hero-title">
            <div class="hero-blueprint" aria-hidden="true"></div>
            <div class="hero-css-art" aria-hidden="true"><span></span><span></span><span></span></div>
            <div class="hero-shade" aria-hidden="true"></div>
            <div class="hero-layout">
                <div class="hero-content">
                    <p class="eyebrow"><span></span> A clearer view of every repair</p>
                    <h1 id="hero-title">A better repair experience.<br><em>From check-in to collection.</em></h1>
                    <p class="hero-lede">Keep the device details, estimate decisions and service updates together. RepairTrack helps customers and staff follow the recorded steps from intake through collection.</p>
                    <div class="hero-actions">
                        <a class="button button-primary" href="track.php">Track your repair <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        <a class="button button-quiet" href="#how-it-works">See how it works</a>
                    </div>
                    <div class="hero-trust" aria-label="Key capabilities">
                        <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Private code + PIN</span>
                        <span><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Itemized estimate decisions</span>
                        <span><i class="fa-solid fa-code-branch" aria-hidden="true"></i> Branch custody history</span>
                    </div>
                    <div class="hero-meta"><span class="live-dot"></span> A shared record for customers and repair teams</div>
                </div>
                <aside class="hero-showcase" aria-label="Illustration of a repair record">
                    <div class="showcase-glow" aria-hidden="true"></div>
                    <figure class="showcase-photo"><img src="assets/hero-workshop.jpg" alt="Technician carefully working on a laptop at a repair bench" loading="eager" fetchpriority="high"><figcaption>Careful work. Clear records.</figcaption></figure>
                    <div class="showcase-top"><span class="showcase-mark"><i class="fa-solid fa-microchip" aria-hidden="true"></i></span><span>REPAIR RECORD <b>OVERVIEW</b></span><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></div>
                    <div class="showcase-device"><div class="device-screen"><span class="device-camera"></span><i class="fa-solid fa-laptop" aria-hidden="true"></i><small>DEVICE INTAKE</small></div><div class="device-base"></div></div>
                    <div class="showcase-ticket"><div><small>REPAIR JOURNEY</small><strong>One device. Clear handoffs.</strong></div><span class="showcase-lock"><i class="fa-solid fa-lock" aria-hidden="true"></i> Private</span></div>
                    <div class="showcase-timeline" aria-hidden="true">
                        <div class="timeline-step is-complete"><span><i class="fa-solid fa-check"></i></span><div><b>Checked in</b><small>Device and condition recorded</small></div><i class="fa-solid fa-check timeline-check"></i></div>
                        <div class="timeline-step is-current"><span><i class="fa-solid fa-clipboard-check"></i></span><div><b>Estimate review</b><small>Itemized decision through tracking</small></div><i class="fa-solid fa-circle-dot timeline-check"></i></div>
                        <div class="timeline-step"><span><i class="fa-solid fa-screwdriver-wrench"></i></span><div><b>Repair and QA</b><small>Progress recorded by the team</small></div><i class="fa-regular fa-circle timeline-check"></i></div>
                    </div>
                    <p class="showcase-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Illustrative workflow preview—not live ticket data.</p>
                </aside>
            </div>
            <a class="scroll-cue" href="#services" aria-label="Scroll to interactive hardware teardown"><span></span></a>
        </section>

        <section class="section rt-teardown-section" id="services" aria-labelledby="services-title">
            <div class="section-heading rt-choreo">
                <p class="eyebrow">Interactive hardware teardown</p>
                <h2 id="services-title">See what careful repair work involves.</h2>
                <p>A repair may involve several components and checks. The illustration below is a simplified view of common laptop assemblies—not a diagnostic result for any particular device.</p>
            </div>
            <div class="rt-teardown-stage" id="rt-teardown-stage" style="--scroll-p: 0;">
                <div class="rt-teardown-visual">
                    <figure class="teardown-photo"><img src="assets/services-repair.jpg" alt="Computer repair service work in progress" loading="lazy"><figcaption>Illustrative repair-work imagery</figcaption></figure>
                    <div class="rt-exploded-rig" aria-hidden="true">
                        <div class="rt-layer rt-layer-screen">
                            <span class="rt-layer-tag">01 · Display &amp; Hinge</span>
                            <div class="rt-screen-glass"><span>LCD / eDP</span></div>
                        </div>
                        <div class="rt-layer rt-layer-keyboard">
                            <span class="rt-layer-tag">02 · Top Case &amp; Input</span>
                            <div class="rt-key-grid"><i></i><i></i><i></i><i></i><i></i><i></i></div>
                            <div class="rt-trackpad"></div>
                        </div>
                        <div class="rt-layer rt-layer-board">
                            <span class="rt-layer-tag">03 · Logic Board &amp; CPU</span>
                            <div class="rt-pcb-die"><span>CPU</span></div>
                            <div class="rt-pcb-traces"></div>
                        </div>
                        <div class="rt-layer rt-layer-modules">
                            <span class="rt-layer-tag">04 · NVMe, RAM &amp; Cooling</span>
                            <div class="rt-module-row"><span>NVMe SSD</span><span>DDR5 RAM</span><span>Fan</span></div>
                        </div>
                        <div class="rt-layer rt-layer-chassis">
                            <span class="rt-layer-tag">05 · Base Chassis &amp; Battery</span>
                            <div class="rt-battery-pack"><span>Serial &amp; Custody Tag</span></div>
                        </div>
                    </div>
                </div>
                <div class="rt-teardown-steps">
                    <article class="rt-teardown-card rt-choreo is-active" data-teardown-step="0">
                        <span class="step-number">01</span>
                        <h3>Display &amp; hinge check</h3>
                        <p>Backlight, panel fractures, cable flex, and hinge tension are documented at intake before disassembly.</p>
                    </article>
                    <article class="rt-teardown-card rt-choreo" data-teardown-step="1">
                        <span class="step-number">02</span>
                        <h3>Keyboard &amp; liquid trace</h3>
                        <p>Top case switches, trackpad response, and corrosion indicators are inspected and logged with evidence.</p>
                    </article>
                    <article class="rt-teardown-card rt-choreo" data-teardown-step="2">
                        <span class="step-number">03</span>
                        <h3>Board-level diagnostics</h3>
                        <p>Power rails, charging ICs, and thermal paste are tested. Itemized quotes require your approval before work starts.</p>
                    </article>
                    <article class="rt-teardown-card rt-choreo" data-teardown-step="3">
                        <span class="step-number">04</span>
                        <h3>Parts, upgrades &amp; QA</h3>
                        <p>Compatible memory, storage, and replacement modules are reserved per branch and verified through QA testing.</p>
                        <a class="text-link" href="track.php">Open tracking <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    </article>
                </div>
            </div>
            <div class="process-grid rt-choreo">
                <article class="process-card"><h3>Laptops and desktops</h3><p>Power problems, slow performance, startup failures and overheating.</p></article>
                <article class="process-card"><h3>Device diagnostics</h3><p>Describe the symptoms and let the technician inspect the cause.</p></article>
                <article class="process-card"><h3>Parts and upgrades</h3><p>Ask about compatible memory, storage and replacement components.</p></article>
                <article class="process-card"><h3>Repair updates</h3><p>Use your tracking code and phone PIN to check progress and messages from the service team.</p><a href="track.php">Open tracking →</a></article>
            </div>
        </section>
        <section class="section process-section" id="how-it-works" aria-labelledby="process-title">
            <div class="section-heading reveal">
                <p class="eyebrow">A simple service path</p>
                <h2 id="process-title">Start with an accurate check-in.</h2>
                <p>The current intake workflow keeps the customer, device, condition and branch location together.</p>
            </div>
            <div class="process-grid">
                <article class="process-card reveal">
                    <span class="step-number">01</span>
                    <div class="process-icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></div>
                    <h3>Check in</h3>
                    <p>A staff member records the customer, device, reported problem, and visible condition.</p>
                </article>
                <article class="process-card reveal">
                    <span class="step-number">02</span>
                    <div class="process-icon"><i class="fa-solid fa-magnifying-glass-chart" aria-hidden="true"></i></div>
                    <h3>Review the details</h3>
                    <p>Review the reported problem, device identifiers and visible condition together before the draft is saved.</p>
                </article>
                <article class="process-card reveal">
                    <span class="step-number">03</span>
                    <div class="process-icon"><i class="fa-solid fa-bell" aria-hidden="true"></i></div>
                    <h3>Complete intake checks</h3>
                    <p>An administrator records accessories, a condition photo, signed intake paperwork and where the device is stored.</p>
                </article>
                <article class="process-card reveal">
                    <span class="step-number">04</span>
                    <div class="process-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></div>
                    <h3>Keep your reference</h3>
                    <p>An issued intake has a unique reference. Keep your copy and quote it when asking the branch about your device.</p>
                </article>
            </div>
        </section>

        <section class="section audience-section" id="for-everyone" aria-labelledby="audience-title">
            <div class="section-heading reveal">
                <p class="eyebrow">One shared record</p>
                <h2 id="audience-title">One repair record. Two clear perspectives.</h2>
            </div>
            <div class="audience-grid">
                <article class="audience-card customer-card reveal">
                    <div class="audience-heading"><span class="audience-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span><span>For customers</span></div>
                    <h3>Know what to expect.</h3>
                    <ul>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i> Bring the device and any related accessories.</li>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i> Describe what happened in your own words.</li>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i> Keep the repair reference given at check-in.</li>
                    </ul>
                    <a class="text-link" href="#service-flow">View the check-in steps <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </article>
                <article class="audience-card team-card reveal">
                    <div class="audience-heading"><span class="audience-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span><span>For the service team</span></div>
                    <h3>Keep handoffs in one place.</h3>
                    <ul>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i> Administrators capture and review a consistent intake.</li>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i> Staff members use individual accounts and assigned branches.</li>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i> Administrators review issued records and manage staff access.</li>
                    </ul>
                    <a class="text-link" href="admin/login.php" data-staff-login>Go to staff sign in <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </article>
            </div>
        </section>

        <section class="section service-flow" id="service-flow" aria-labelledby="service-title">
            <div class="service-copy reveal">
                <p class="eyebrow">A better check-in</p>
                <h2 id="service-title">Start with the details that help the repair.</h2>
                <p>An administrator can find an existing customer or add a new one, record the device and reported issue, then save a draft. Condition evidence, accessories and signed paperwork are checked before a ticket reference is issued. A draft is not yet a confirmed intake ticket.</p>
                <a class="button button-primary" href="admin/login.php" data-staff-login>Admin: start an intake <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="service-preview reveal" aria-label="Intake flow preview">
                <div class="preview-top"><span><i class="fa-solid fa-circle"></i><i class="fa-solid fa-circle"></i><i class="fa-solid fa-circle"></i></span><small>Repair intake</small></div>
                <div class="preview-progress" role="tablist" aria-label="Intake preview steps">
                    <button type="button" class="preview-step is-done" data-preview-step="0" aria-selected="true">1 <small>Customer</small></button><i></i>
                    <button type="button" class="preview-step" data-preview-step="1" aria-selected="false">2 <small>Device</small></button><i></i>
                    <button type="button" class="preview-step" data-preview-step="2" aria-selected="false">3 <small>Review</small></button>
                </div>
                <div class="preview-stage" id="rt-preview-stage">
                    <strong class="preview-stage-title">Customer &amp; contact</strong>
                    <p class="preview-stage-copy">Match an existing customer record or capture a verified name and phone number.</p>
                    <div class="preview-fields"><span>Phone PIN</span><span>Branch: Main</span></div>
                </div>
                <div class="preview-button">Save draft</div>
            </div>
        </section>

        <section class="section preparation-section" id="prepare" aria-labelledby="prepare-title">
            <div class="section-heading reveal"><p class="eyebrow">Before your visit</p><h2 id="prepare-title">Help the team understand the problem.</h2><p>You do not need to diagnose the fault yourself. Describe what you noticed and let the team record it accurately.</p></div>
            <div class="preparation-grid">
                <article class="preparation-card reveal"><span class="step-number">01</span><h3>Bring the device</h3><p>Bring the charger or accessories related to the problem. Review the received-accessory list with the person accepting your device.</p></article>
                <article class="preparation-card reveal"><span class="step-number">02</span><h3>Explain what happened</h3><p>Note when the issue started, error messages and anything that makes it happen again. Mention drops, liquid exposure or recent changes.</p></article>
                <article class="preparation-card reveal"><span class="step-number">03</span><h3>Prepare your information</h3><p>Have one reliable phone number or email ready. If the device is usable, back up important files before handing it over.</p></article>
                <article class="preparation-card reveal"><span class="step-number">04</span><h3>Check the record together</h3><p>Review visible damage, device identifiers, accessories and the branch’s intake terms. Ask about access to your files and any information the technician actually needs.</p></article>
            </div>
        </section>
        <section class="section capability-section" id="available" aria-labelledby="available-title">
            <div class="section-heading reveal"><p class="eyebrow">What this version supports</p><h2 id="available-title">Clear expectations, from the start.</h2></div>
            <div class="capability-grid">
                <article class="capability-card reveal"><h3>Available now</h3><ul><li>Private customer tracking with branch custody, published repair updates and history.</li><li>Itemized repair estimates that customers can approve or decline through their private tracking session.</li><li>Authorized staff intake, quick menus, review, draft editing and evidence-backed ticket issuance.</li><li>Staff account creation, branch assignments and separate role-specific workspaces.</li><li>Technician assignment, diagnosis, repair-stage updates and customer-safe progress notes.</li><li>Manager billing, cashier counter-cash settlement and recorded in-person pickup.</li><li>Searchable workbench, customer summaries and branch-scoped reports.</li></ul></article>
                <article class="capability-card reveal"><h3>Still being built</h3><ul><li>A dedicated in-app camera scanner (phone cameras can already open the printed tracking QR).</li><li>Cash-on-delivery and automated SMS/email alerts.</li><li>Quote proof attachments and changes to approved work after repair has started.</li><li>A public branch map and live location tracking.</li></ul><p>Private tracking supports itemized estimate decisions, messages with the service team, and upgrade, customization or cancellation requests. Staff must review requests; approval does not automatically change a quote, repair or bill. Payments are handled in person at the branch.</p></article>
            </div>
        </section>
        <section class="section journey-section" id="repair-journey" aria-labelledby="journey-title">
            <div class="section-heading reveal">
                <p class="eyebrow">The repair journey</p>
                <h2 id="journey-title">From first report to careful handover.</h2>
                <p>Each stage adds context to the same repair record, so the customer and authorized team can refer to the details already recorded.</p>
            </div>
            <div class="journey-grid">
                <article class="journey-card reveal"><span class="journey-index">01</span><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i><h3>Intake and custody</h3><p>Record the reported issue, device condition, received accessories and where the device is stored. Confirm the intake before it becomes an issued ticket.</p></article>
                <article class="journey-card reveal"><span class="journey-index">02</span><i class="fa-solid fa-file-invoice" aria-hidden="true"></i><h3>Diagnosis and estimate</h3><p>The team assesses the fault and prepares an itemized estimate. Review the available decision through your private tracking session before approved work proceeds.</p></article>
                <article class="journey-card reveal"><span class="journey-index">03</span><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i><h3>Repair and quality checks</h3><p>Authorized staff record repair progress, parts activity and QA review. A saved status is a recorded update, not a live view inside the workshop.</p></article>
                <article class="journey-card reveal"><span class="journey-index">04</span><i class="fa-solid fa-receipt" aria-hidden="true"></i><h3>Billing and collection</h3><p>Review the final bill with the branch. Payments and pickup are recorded by authorized staff at the counter.</p></article>
            </div>
        </section>
        <section class="section record-section" id="repair-record" aria-labelledby="record-title">
            <div class="record-copy reveal">
                <p class="eyebrow">A record you can refer back to</p>
                <h2 id="record-title">Follow the work, not just a status.</h2>
                <p>A repair can involve several people, decisions and handoffs. RepairTrack brings the recorded details together so the next person does not have to rely on memory alone.</p>
                <ul class="record-list">
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i><span><b>Repair history</b><small>See the saved progress updates shared with your tracking access.</small></span></li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i><span><b>Estimate decisions</b><small>Review itemized charges and submit an approval or decline for the presented revision.</small></span></li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i><span><b>Messages and requests</b><small>Continue a device-specific conversation and send requests for staff review.</small></span></li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i><span><b>Recorded custody</b><small>Refer to recorded branch and device handoffs where the workflow captures them.</small></span></li>
                </ul>
            </div>
            <aside class="record-panel reveal" aria-label="Illustrative repair record features">
                <div class="record-panel-head"><span><i class="fa-solid fa-layer-group" aria-hidden="true"></i> REPAIR RECORD</span><span class="record-private"><i class="fa-solid fa-lock" aria-hidden="true"></i> Private access</span></div>
                <div class="record-panel-row"><span class="record-panel-icon"><i class="fa-solid fa-clock-rotate-left"></i></span><span><b>Progress history</b><small>Saved updates in sequence</small></span><i class="fa-solid fa-chevron-right"></i></div>
                <div class="record-panel-row"><span class="record-panel-icon"><i class="fa-solid fa-file-invoice-dollar"></i></span><span><b>Estimate review</b><small>Itemized decision record</small></span><i class="fa-solid fa-chevron-right"></i></div>
                <div class="record-panel-row"><span class="record-panel-icon"><i class="fa-solid fa-comments"></i></span><span><b>Service conversation</b><small>Messages linked to the device</small></span><i class="fa-solid fa-chevron-right"></i></div>
                <p class="record-disclaimer"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Concept illustration only. No customer information or live repair data is shown.</p>
            </aside>
        </section>
        <section class="section privacy-section" id="privacy" aria-labelledby="privacy-title">
            <div class="section-heading reveal">
                <p class="eyebrow">Access with care</p>
                <h2 id="privacy-title">Your tracking details are private. Keep them that way.</h2>
                <p>Customer tracking uses a private code and a PIN based on the recorded phone number. Share these only with people you trust.</p>
            </div>
            <div class="privacy-grid">
                <article class="privacy-card reveal"><i class="fa-solid fa-key" aria-hidden="true"></i><h3>Use your private code</h3><p>Ask the branch for your tracking code. A receipt number alone does not grant access to the private tracking session.</p></article>
                <article class="privacy-card reveal"><i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i><h3>Verify with your phone PIN</h3><p>Enter the last four digits of the phone number recorded for the repair. Contact the branch if that number needs correction.</p></article>
                <article class="privacy-card reveal"><i class="fa-solid fa-user-shield" aria-hidden="true"></i><h3>Staff access is role-based</h3><p>Staff use individual accounts and assigned permissions. Do not share staff passwords or activation links.</p></article>
            </div>
        </section>
        <section class="section faq-section" id="questions" aria-labelledby="questions-title">
            <div class="section-heading reveal"><p class="eyebrow">Common questions</p><h2 id="questions-title">Know what happens next.</h2></div>
            <div class="faq-list">
                <details><summary>Do I need an account to bring in a device?</summary><p>No customer account is needed for the current counter-intake workflow. An administrator records your details and links your device to the intake.</p></details>
                <details><summary>Can I track a repair online yet?</summary><p>Yes. Ask your branch for a private tracking code, then choose Track your repair and enter the last four digits of your recorded phone number as your PIN. Your receipt number alone does not grant access. Tracking shows saved staff updates; it does not follow a courier by GPS.</p></details>
                <details><summary>What if I cannot find the serial number?</summary><p>Tell the person accepting the device. They can record other identifying marks or specifications before issuing the intake. Do not guess a serial number.</p></details>
                <details><summary>Is an intake reference a repair quote or payment receipt?</summary><p>No. It identifies the accepted device and intake record. When the branch shares an estimate, use private tracking to review the itemized charges and approve or decline that revision. Payment is recorded by the cashier at the branch. Online payment and cash-on-delivery are not available.</p></details>
                <details><summary>Can I ask for an upgrade, change or cancellation online?</summary><p>Yes. Open private tracking and send an upgrade, customization or cancellation request for the specific device. The service team can reply and update the request status. A request is not an automatic approval: approved upgrades still need the appropriate estimate, and cancellation still follows the branch’s billing and handover procedure. Withdrawing a request does not cancel the repair.</p></details>
                <details><summary>Can I message the service team?</summary><p>Yes. Private tracking includes a continuing conversation for each device. Refresh the page to see staff replies. Keep the tracking code and PIN private.</p></details>
                <details><summary>How long will the repair take?</summary><p>The branch needs to assess the fault, parts availability and workload before giving an estimate. The website does not promise a fixed turnaround time.</p></details>
                <details><summary>How do new staff get access?</summary><p>An administrator creates the account and privately shares a one-use activation link. The staff member chooses their own password. A staff role does not automatically grant administrator access.</p></details>
                <details><summary>Where can I find branch hours and contact details?</summary><p>Confirm these directly with the branch accepting your device. Verified public branch listings and opening hours have not been published here yet.</p></details>
            </div>
        </section>

        <section class="closing-cta reveal" aria-labelledby="closing-title">
            <div>
                <p class="eyebrow">Repair work, made easier to follow</p>
                <h2 id="closing-title">Have a repair reference? Check its latest update.</h2>
            </div>
            <a class="button button-primary" href="track.php">Track your repair <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </section>
    </main>

    <footer class="site-footer">
        <a class="site-brand" href="#top"><span class="brand-mark"><i class="fa-solid fa-microchip" aria-hidden="true"></i></span><span>RepairTrack</span></a>
        <p>Computer repair tracking for people and service teams.</p>
        <a href="#top">Back to top <i class="fa-solid fa-arrow-up" aria-hidden="true"></i></a>
    </footer>

    <dialog class="rt-staff-dialog" id="staff-login-dialog" aria-labelledby="staff-dialog-title">
      <div class="staff-dialog-panel">
        <div class="staff-dialog-head">
            <div><span class="staff-dialog-kicker">REPAIRTRACK WORKSPACE</span><h2 id="staff-dialog-title">Staff sign in</h2></div>
            <button class="staff-dialog-close" type="button" data-close-staff-login aria-label="Close staff sign in">×</button>
        </div>
        <div class="staff-dialog-stage">
            <div class="staff-login-loading" id="staff-login-loading" role="status" aria-live="polite">
                <span class="loader-orbit" aria-hidden="true"><i></i><i></i><i></i></span>
                <b>Preparing secure sign in</b><small>Loading the staff access form…</small>
                <div class="loader-track"><span></span></div>
            </div>
            <div class="staff-login-error" id="staff-login-error" role="alert" hidden>
                <span class="error-symbol"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                <h3>Sign-in form did not load</h3><p>Check that the local RepairTrack server is running, then try again. You can close this panel and continue exploring the page.</p>
                <button class="button button-primary" type="button" data-retry-staff-login>Try again</button>
            </div>
            <div class="staff-login-content" id="staff-login-content" aria-live="polite"></div>
        </div>
        <p class="staff-dialog-foot"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> The landing page remains scrollable while this form loads.</p>
      </div>
    </dialog>
    <script src="js/landing.js"></script>
    <script src="js/rt-tour.js" defer></script>
</body>
</html>

