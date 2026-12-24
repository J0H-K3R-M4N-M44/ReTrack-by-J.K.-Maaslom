<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Track your repair | RepairTrack</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/landing.css">
    <link rel="stylesheet" href="css/landing-refresh.css">
    <link rel="stylesheet" href="css/public.css">
    <link rel="stylesheet" href="css/tracking-page.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <?php if ($repair): ?>
    <link rel="stylesheet" href="assets/css/leaflet.css">
    <?php endif; ?>
</head>
<body class="landing-body public-body tracking-page-body">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header tracking-site-header">
    <a class="site-brand" href="index.php" aria-label="RepairTrack home">
        <span class="brand-mark"><i class="fa-solid fa-microchip" aria-hidden="true"></i></span>
        <span>RepairTrack</span>
    </a>
    <nav class="site-nav" aria-label="Customer navigation">
        <a href="index.php#services">Services</a>
        <a href="index.php#how-it-works">How it works</a>
        <a href="index.php#prepare">Visit checklist</a>
        <a href="learn.php">Customer guide</a>
        <a href="track.php" aria-current="page">Track repair</a>
        <a class="nav-cta" href="admin/login.php">Staff sign in <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </nav>
</header>
<main id="main" class="public-page tracking-main" tabindex="-1">
    <section class="tracking-intro" aria-labelledby="tracking-page-title">
        <p class="eyebrow"><span aria-hidden="true"></span> Private repair updates</p>
        <h1 id="tracking-page-title"><?= $repair ? 'Your repair, clearly recorded.' : 'Your repair, clearly tracked.' ?></h1>
        <p><?= $repair
            ? 'Review the latest updates shared by your service team, check each device and take action when needed.'
            : 'A clear view of your repair journey, from the latest recorded stage to estimates and messages from your service team.' ?></p>
        <div class="tracking-intro-meta">
            <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Private code + PIN</span>
            <span><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Staff-recorded updates</span>
            <span><i class="fa-solid fa-comments" aria-hidden="true"></i> Direct service messages</span>
        </div>
    </section>
    <?php if ($error): ?><p id="tracking-error" class="public-notice" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p class="public-notice" role="status"><?= h($notice) ?></p><?php endif; ?>
    <?php if (!$repair): ?>
    <section class="public-card">
        <h2>Use your tracking code and PIN</h2>
        <p>Enter the code your service branch shared with you. The RT receipt number alone cannot open a repair.</p>
        <form method="post" id="tracking-form">
            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
            <label for="tracking-code">Tracking code</label>
            <input id="tracking-code" name="tracking_code" required minlength="5" maxlength="64" pattern="([a-fA-F0-9]{5}|[a-fA-F0-9]{64})" value="<?= h($enteredCode) ?>" title="Use five hexadecimal characters or your original 64-character private code." autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="tracking-help<?= $errorField === 'tracking-code' ? ' tracking-error' : '' ?>" <?= $errorField === 'tracking-code' ? 'aria-invalid="true" autofocus' : '' ?>>
            <p id="tracking-help">Enter the five-character code from your branch (for example A3F90).</p>
            <details><summary>Using an older tracking code?</summary><p>Enter your full 64-character private code. You can leave the PIN blank.</p></details>
            <label for="portal-pin">Portal PIN</label>
            <input id="portal-pin" name="portal_pin" type="password" inputmode="numeric" minlength="4" maxlength="4" pattern="[0-9]{4}" autocomplete="off" aria-describedby="pin-help<?= $errorField === 'portal-pin' ? ' tracking-error' : '' ?>" <?= $errorField === 'portal-pin' ? 'aria-invalid="true" autofocus' : '' ?>>
            <p id="pin-help">Last four digits of the phone number recorded when your code was issued. If your number changed, ask the branch for new access.</p>
            <div class="public-estimate-buttons">
                <button class="public-button" type="submit">View repair</button>
                <button class="public-button secondary" type="button" data-qr-scan-target="tracking-code">Scan QR</button>
            </div>
        </form>
    </section>
    <?php else: ?>
    <div class="public-toolbar">
        <p><strong><?= h($repair['ticket_code']) ?></strong> · <?= h($repair['branch_name']) ?></p>
        <div class="public-toolbar">
            <a class="public-button secondary" href="track.php">Refresh updates</a>
            <form method="post"><input type="hidden" name="csrf_token" value="<?= h(
                csrfToken(),
            ) ?>"><button class="public-button secondary" name="action" value="close">Close tracking</button></form>
        </div>
    </div>
    <p>Updates reflect staff records, not live GPS. Refresh to load the latest saved status, location and timeline.</p>
    <section class="public-devices" aria-labelledby="public-devices-heading">
        <div class="public-section-heading">
            <h2 id="public-devices-heading">Devices on this ticket</h2>
            <p>Each device has its own repair stage, estimate and next step.<?php if (count($repair['devices']) > 1): ?> Final billing and counter handover cover all <?= count($repair['devices']) ?> devices on this ticket together as one bundle.<?php endif; ?></p>
        </div>
        <div class="public-grid">
        <?php foreach ($repair['devices'] as $deviceIndex => $device): ?>
            <section class="public-card public-device-card" data-item-code="<?= h($device['item_code']) ?>" aria-labelledby="public-device-title-<?= $deviceIndex + 1 ?>">
                <header class="public-device-heading">
                    <p class="eyebrow public-device-label">Device <?= $deviceIndex + 1 ?> of <?= count($repair['devices']) ?> · <?= h($device['item_code']) ?></p>
                    <h3 id="public-device-title-<?= $deviceIndex + 1 ?>"><?= h(dashboardDeviceLabel($device)) ?></h3>
                </header>
                <div class="public-device-status">
                    <p class="eyebrow public-stage-label">Current repair stage</p>
                    <p class="public-status"><?= h(publicStageLabel($device)) ?></p>
                </div>
                <h4>Device location</h4>
                <p><?= h(publicCustody($device)) ?></p>
                <?php if (
                    $device['custody_state'] === 'AT_LOCATION' &&
                    $device['location_latitude'] !== null &&
                    $device['location_longitude'] !== null
                ): ?>
                    <?php
                    $locationQuery = rawurlencode($device['location_latitude'] . ',' . $device['location_longitude']);
                    $locationMapData = [
                        'name' => (string) ($device['location_branch'] ?: 'Recorded service branch'),
                        'address' => (string) ($device['location_address'] ?? ''),
                        'latitude' => (float) $device['location_latitude'],
                        'longitude' => (float) $device['location_longitude'],
                    ];
                    ?>
                    <section class="public-location-section" aria-label="Recorded branch location">
                        <p><strong>Recorded branch location</strong> — this marks the branch recorded for device custody, not the device's live position.</p>
                        <div id="public-device-map-<?= $deviceIndex + 1 ?>" class="public-location-map"
                             role="region" aria-label="Map of the recorded branch location"
                             data-api-key="<?= h($googleMapsApiKey) ?>"
                             data-map-name="<?= h($locationMapData['name']) ?>"
                             data-map-latitude="<?= h((string) $locationMapData['latitude']) ?>"
                             data-map-longitude="<?= h((string) $locationMapData['longitude']) ?>">
                            <p class="public-location-fallback" role="status">Interactive map is unavailable. Use the directions link below.</p>
                        </div>
                        <p><?= h($device['location_branch']) ?><?= $device['location_address'] ? ' · ' . h($device['location_address']) : '' ?></p>
                        <a href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= $locationQuery ?>"
                           target="_blank" rel="noopener noreferrer">Get directions to this branch</a>
                    </section>
                <?php endif; ?>
                <?php if (!empty($device['delivery'])): ?>
                <section class="public-delivery-progress" aria-labelledby="delivery-heading-<?= $deviceIndex + 1 ?>">
                    <h4 id="delivery-heading-<?= $deviceIndex + 1 ?>">Delivery progress</h4>
                    <p class="public-status"><?= h($device['delivery']['label']) ?></p>
                    <p><?= h($device['delivery']['summary']) ?></p>
                    <?php if ($device['delivery']['attempts']): ?>
                    <ol class="public-delivery-attempts">
                        <?php foreach ($device['delivery']['attempts'] as $attempt): ?>
                            <?php $attemptTime = (new DateTimeImmutable($attempt['attempted_at'], new DateTimeZone('UTC')))
                                ->setTimezone(new DateTimeZone('Asia/Manila')); ?>
                            <li>
                                <strong><?= h($attempt['label']) ?></strong>
                                <p><?= h($attempt['summary']) ?></p>
                                <time datetime="<?= h($attemptTime->format(DATE_ATOM)) ?>"><?= h($attemptTime->format('M j, Y · g:i a')) ?> PH time</time>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                    <?php endif; ?>
                </section>
                <?php if (in_array($device['delivery']['run_status'] ?? '', ['ASSIGNED', 'DISPATCHED', 'IN_PROGRESS'], true)): ?>
                <section class="public-live-courier-section" aria-label="Live courier map">
                    <div class="rt-map-toolbar">
                        <strong>Live courier location</strong>
                        <button type="button" class="public-button secondary rt-map-mode-btn" data-map-mode-toggle>Offline mode: Off</button>
                    </div>
                    <div id="public-courier-map-<?= $deviceIndex + 1 ?>"
                         class="public-location-map rt-courier-live-map"
                         data-ticket-id="<?= (int) $repair['ticket_id'] ?>"
                         data-branch-name="<?= h($repair['branch_name']) ?>"
                         data-branch-lat="<?= h((string) ($device['location_latitude'] ?? '10.3869')) ?>"
                         data-branch-lng="<?= h((string) ($device['location_longitude'] ?? '124.9830')) ?>">
                        <p class="public-location-fallback" role="status">Waiting for courier location...</p>
                    </div>
                    <p class="rt-map-status" data-courier-status>Waiting for courier location...</p>
                </section>
                <?php endif; ?>
                <?php endif; ?>
                <?php if ($device['estimate']): ?>
                <div class="public-estimate">
                    <h4>Current shared estimate</h4>
                    <p class="public-estimate-status"><?= h(publicEstimateLabel($device['estimate'])) ?> · Revision <?= (int) $device['estimate']['revision'] ?></p>
                    <dl class="public-estimate-items">
                        <?php foreach ($device['estimate']['items'] as $item): ?>
                        <div>
                            <dt>
                                <?= h($item['description']) ?>
                                <small><?= h($item['item_type']) ?> · Qty <?= h($item['quantity']) ?> ×
                                    <?= h($device['estimate']['currency']) ?> <?= h(number_format((float) $item['unit_price'], 2)) ?></small>
                            </dt>
                            <dd><?= h($device['estimate']['currency']) ?> <?= h(number_format((float) $item['line_total'], 2)) ?></dd>
                        </div>
                        <?php endforeach; ?>
                    </dl>
                    <p class="public-estimate-total"><span>Estimated total</span><strong><?= h($device['estimate']['currency']) ?> <?= h(number_format((float) $device['estimate']['total'], 2)) ?></strong></p>
                    <p class="public-estimate-note">This is an estimate, not a bill or payment request. Payment is handled separately at the branch.</p>
                    <?php if (
                        $device['estimate']['status'] === 'AWAITING_CUSTOMER' &&
                        !$device['estimate']['expired'] &&
                        $device['repair_status'] === 'AWAITING_CUSTOMER_APPROVAL' &&
                        $device['custody_state'] !== 'WITH_CUSTOMER'
                    ): ?>
                    <div class="public-estimate-actions">
                        <p>Review the amount and details above. Choose one response for this estimate revision.</p>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="device_id" value="<?= (int) $device['ticket_device_id'] ?>">
                            <input type="hidden" name="quote_version" value="<?= (int) $device['estimate']['revision'] ?>">
                            <label for="estimate-comment-<?= $deviceIndex + 1 ?>">Optional message to the branch</label>
                            <textarea id="estimate-comment-<?= $deviceIndex + 1 ?>" name="comment" rows="3" maxlength="500"></textarea>
                            <div class="public-estimate-buttons">
                                <button class="public-button" type="submit" name="action" value="approve_quote">Approve estimate</button>
                                <button class="public-button secondary" type="submit" name="action" value="decline_quote">Decline estimate</button>
                            </div>
                        </form>
                        <p class="public-estimate-note">Your response is saved for this revision only. It does not create a bill or collect payment.</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <p class="public-empty-estimate">No current estimate has been shared for this device.</p>
                <?php endif; ?>
                <h4>Next step</h4>
                <p><?= h(publicNextStep($device)) ?></p>
                <?php if ($device['public_summary']): ?>
                    <h4>Message from the service team</h4>
                    <p class="public-message"><?= h($device['public_summary']) ?></p>
                <?php endif; ?>
                <?php if ($interactionStorageReady): ?>
                <section class="public-interactions" data-live-refresh="conversation" data-refresh-revision="<?= h(hash('sha256', json_encode(array_map(static function (array $thread): array { $messageIds = array_column($thread['messages'], 'message_id'); return [(int) $thread['thread_id'], (string) $thread['response_state'], $messageIds ? (int) max($messageIds) : 0]; }, $device['interactions']), JSON_THROW_ON_ERROR))) ?>" aria-labelledby="interactions-heading-<?= $deviceIndex + 1 ?>">
                    <h4 id="interactions-heading-<?= $deviceIndex + 1 ?>">Messages and service requests</h4>
                    <p>Use this private thread to ask the team a question or request a change. A request is not an automatic approval or repair cancellation.</p>
                    <?php foreach ($device['interactions'] as $thread): ?>
                        <article class="public-thread" data-thread-id="<?= (int) $thread['thread_id'] ?>">
                            <header>
                                <strong><?= h(match ($thread['thread_type']) {
                                    'CONVERSATION' => 'Conversation',
                                    'UPGRADE' => 'Upgrade request',
                                    'CUSTOMIZATION' => 'Customization request',
                                    'CANCELLATION' => 'Cancellation request',
                                    default => 'Customer request',
                                }) ?> · <?= h(str_replace('_', ' ', $thread['status'])) ?></strong>
                                <span class="public-thread-state"><?= h(match ($thread['response_state']) {
                                    'NEW' => 'New message received',
                                    'IN_REVIEW' => 'Under review',
                                    'WAITING_CUSTOMER' => 'Your response is needed',
                                    'WAITING_INTERNAL' => 'The service team is coordinating your repair',
                                    'RESOLVED' => 'Conversation resolved',
                                    default => 'Conversation update',
                                }) ?></span>
                                <p><?= h($thread['subject']) ?></p>
                                <?php if ($thread['request_category'] !== null): ?>
                                    <p class="report-note">Request area: <?= h(customerInteractionRequestCategories()[$thread['request_category']] ?? 'Other') ?></p>
                                <?php endif; ?>
                            </header>
                            <ol class="public-thread-messages">
                                <?php foreach ($thread['messages'] as $message): ?>
                                    <?php $messageTime = (new DateTimeImmutable($message['created_at'], new DateTimeZone('UTC')))
                                        ->setTimezone(new DateTimeZone('Asia/Manila')); ?>
                                    <li>
                                        <strong><?= h($message['sender_label']) ?></strong>
                                        <p class="public-message"><?= h($message['message_body']) ?></p>
                                        <time datetime="<?= h($messageTime->format(DATE_ATOM)) ?>"><?= h($messageTime->format('M j, Y · g:i a')) ?> PH time</time>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                            <?php if ($thread['can_reply']): ?>
                                <form method="post" class="public-thread-reply">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="device_id" value="<?= (int) $device['ticket_device_id'] ?>">
                                    <input type="hidden" name="thread_id" value="<?= (int) $thread['thread_id'] ?>">
                                    <label for="reply-<?= (int) $thread['thread_id'] ?>">Reply</label>
                                    <textarea id="reply-<?= (int) $thread['thread_id'] ?>" name="message" rows="3" maxlength="2000" required></textarea>
                                    <button class="public-button" type="submit" name="action" value="reply_interaction">Send reply</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($thread['can_withdraw']): ?>
                                <form method="post" class="public-thread-withdraw">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="device_id" value="<?= (int) $device['ticket_device_id'] ?>">
                                    <input type="hidden" name="thread_id" value="<?= (int) $thread['thread_id'] ?>">
                                    <button class="public-button secondary" type="submit" name="action" value="withdraw_interaction">Withdraw request</button>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                    <?php
                    $canRequest = $repair['case_state'] === 'OPEN' &&
                        !in_array($device['repair_status'], ['COMPLETED', 'CANCELLED'], true) &&
                        $device['custody_state'] !== 'WITH_CUSTOMER';
                    ?>
                    <?php if ($canRequest || $device['repair_status'] !== 'CANCELLED'): ?>
                        <form method="post" class="public-thread-create">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="device_id" value="<?= (int) $device['ticket_device_id'] ?>">
                            <label for="interaction-type-<?= $deviceIndex + 1 ?>">Start a message or request</label>
                            <select id="interaction-type-<?= $deviceIndex + 1 ?>" name="interaction_type">
                                <option value="CONVERSATION">Ask the service team a question</option>
                                <?php if ($canRequest): ?>
                                    <option value="UPGRADE">Request an upgrade</option>
                                    <option value="CUSTOMIZATION">Request customization</option>
                                    <option value="CANCELLATION">Request repair cancellation</option>
                                <?php endif; ?>
                            </select>
                            <label for="interaction-category-<?= $deviceIndex + 1 ?>">Upgrade / customization area</label>
                            <select id="interaction-category-<?= $deviceIndex + 1 ?>" name="request_category">
                                <option value="">Choose a category when requesting an upgrade or customization</option>
                                <?php foreach (customerInteractionRequestCategories() as $value => $label): ?>
                                    <option value="<?= h($value) ?>"><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="interaction-subject-<?= $deviceIndex + 1 ?>">Additional details <span>(optional for upgrades and customization)</span></label>
                            <input id="interaction-subject-<?= $deviceIndex + 1 ?>" name="subject" maxlength="160">
                            <label for="interaction-message-<?= $deviceIndex + 1 ?>">Message</label>
                            <textarea id="interaction-message-<?= $deviceIndex + 1 ?>" name="message" rows="3" maxlength="2000" required></textarea>
                            <button class="public-button" type="submit" name="action" value="create_interaction">Send to the service team</button>
                        </form>
                    <?php endif; ?>
                </section>
                <?php else: ?>
                <section class="public-interactions">
                    <h4>Messages and service requests</h4>
                    <p>Customer messaging is not enabled on this database yet. Please contact the service branch while the database upgrade is pending.</p>
                </section>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
        </div>
    </section>
    <section class="public-card">
        <h2>Repair timeline</h2>
        <p>Newest updates across all devices first. Each update names the device it refers to. Times are shown in Philippine time.</p>
        <?php if (!$repair['events']): ?>
            <p class="public-empty-history">No customer updates have been published yet.</p>
        <?php endif; ?>
        <ol class="public-timeline">
        <?php foreach ($repair['events'] as $event): ?>
            <?php
                $eventTime = (new DateTimeImmutable($event['created_at'], new DateTimeZone('UTC')))
                    ->setTimezone(new DateTimeZone('Asia/Manila'));
            ?>
            <li>
                <article class="public-timeline-entry">
                    <h3 class="public-timeline-title">
                        <span><?= h(dashboardStatusLabel($event['to_status'])) ?></span>
                        <span class="public-timeline-device">Item <?= h($event['item_code']) ?></span>
                    </h3>
                    <p class="public-message"><?= h($event['public_summary'] ?: 'Repair stage updated.') ?></p>
                    <time datetime="<?= h($eventTime->format(DATE_ATOM)) ?>">Updated <?= h($eventTime->format('M j, Y')) ?> · <?= h($eventTime->format('g:i a')) ?></time>
                </article>
            </li>
        <?php endforeach; ?>
        </ol>
        <nav class="public-toolbar" aria-label="Timeline pages"><span>Showing <?= $repair[
            'history_page'
        ]['from'] ?>–<?= $repair['history_page']['to'] ?> of <?= $repair['history_page'][
     'total'
 ] ?></span>
        <?php foreach (
            [
                'Previous' => $repair['history_page']['page'] - 1,
                'Next' => $repair['history_page']['page'] + 1,
            ]
            as $label => $number
        ):
            if ($number < 1 || $number > $repair['history_page']['pages']) {
                continue;
            } ?>
            <a href="?history_page=<?= $number ?>"><?= h($label) ?></a>
        <?php
        endforeach; ?></nav>
    </section>
    <section class="public-card public-contact-card">
        <h2>Need help with this repair?</h2>
        <p>Contact <?= h($repair['branch_name']) ?> and quote <?= h($repair['ticket_code']) ?>.</p>
        <?php if ($repair['phone']): ?>
            <p class="public-branch-phone">Branch phone:
                <a aria-label="Call <?= h($repair['branch_name']) ?> at <?= h($repair['phone']) ?>" href="tel:<?= h(preg_replace('/[^0-9+]/', '', (string) $repair['phone'])) ?>"><?= h($repair['phone']) ?></a>
            </p>
        <?php else: ?>
            <p>A branch phone number is not listed on this tracking page. Use the contact details on your service receipt or visit the branch.</p>
        <?php endif; ?>
        <p>Please confirm collection arrangements and any amount due with staff. This page does not take payments.</p>
    </section>
    <?php endif; ?>
    <p class="tracking-back-home"><a class="button button-quiet" href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to RepairTrack home</a></p>
</main>
<?php if ($repair): ?>
<script src="assets/js/leaflet.js"></script>
<script src="js/leaflet-offline-map.js"></script>
<script src="js/public-location-map.js"></script>
<?php endif; ?>
<script src="js/vendor/sweetalert2.all.min.js"></script>
<script src="assets/js/jsqr.min.js"></script>
<script src="js/qr-scanner.js"></script>
<script src="js/public-tracking.js"></script>
<script src="js/customer-conversation-refresh.js" defer></script>
<script src="js/rt-tour.js" defer></script>
</body>
</html>
