<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Helpers;

/**
 * Read-only, role-scoped explanations of the page that was actually rendered.
 * This catalog never grants route access or performs a workflow action.
 */
final class WalkthroughCatalog
{
    public const VERSION = 1;

    private const STAFF_ROLES = ['admin', 'cashier', 'technician'];
    private const GUIDE_ROLES = ['customer', 'cashier', 'technician', 'admin'];

    /** Reject arrays, unknown roles and other malformed query values cleanly. */
    public static function guideRole(mixed $requested, mixed $fallback = 'customer'): string
    {
        if (is_string($requested) && in_array($requested, self::GUIDE_ROLES, true)) {
            return $requested;
        }
        return is_string($fallback) && in_array($fallback, self::GUIDE_ROLES, true)
            ? $fallback : 'customer';
    }

    /**
     * Only a known staff role with a positive account ID identifies a staff
     * audience. A guide's educational role selection is never used here.
     */
    public static function staffRole(?array $staff): ?string
    {
        $id = $staff['id'] ?? null;
        $role = $staff['role'] ?? null;
        $validId = (is_int($id) && $id > 0)
            || (is_string($id) && preg_match('/^[1-9][0-9]*$/D', $id) === 1 && (int) $id > 0);
        return $validId && is_string($role) && in_array($role, self::STAFF_ROLES, true) ? $role : null;
    }

    /**
     * @return list<array{id: string, title: string, description: string, steps: array}>
     */
    public static function forTemplate(string $template, ?string $role, bool $customerAuthenticated = false): array
    {
        foreach (self::definitions() as $id => $definition) {
            if ($definition['template'] !== $template || !self::permitted($id, $role, $customerAuthenticated)) {
                continue;
            }
            return [self::tour($id, $role ?? 'customer')];
        }
        return [];
    }

    /** A request may start only a tour already allowed on this rendered page. */
    public static function autoStart(array $tours, mixed $requested): ?string
    {
        if (!is_string($requested) || strlen($requested) > 80
            || preg_match('/^[a-z][a-z0-9._-]*$/D', $requested) !== 1) {
            return null;
        }
        foreach ($tours as $tour) {
            if (($tour['id'] ?? null) === $requested) {
                return $requested;
            }
        }
        return null;
    }

    /** Data for the shared component; no ticket, credential or form data. */
    public static function payload(string $template, ?array $staff, bool $customerAuthenticated, mixed $requested = null): ?array
    {
        $customerPage = in_array($template, ['customer/home', 'customer/ticket'], true);
        $role = $customerPage ? 'customer' : self::staffRole($staff);
        $tours = self::forTemplate($template, $role, $customerAuthenticated);
        if ($tours === []) {
            return null;
        }
        return [
            'version' => self::VERSION,
            'audience' => $customerPage ? 'customer' : 'staff:' . (int) $staff['id'] . ':' . $role,
            'guideUrl' => Helpers::url('/guide?role=' . $role),
            'autoStart' => self::autoStart($tours, $requested),
            'tours' => $tours,
        ];
    }

    /**
     * Fixed local paths only. Contextual ticket tours cannot be deep linked
     * without a controller-authorized ticket, so their launch path is null.
     */
    public static function launchPath(string $id, ?string $staffRole, bool $customerAuthenticated = false): ?string
    {
        $definition = self::definitions()[$id] ?? null;
        if (!$definition || !$definition['path'] || !self::permitted($id, $staffRole, $customerAuthenticated)) {
            return null;
        }
        $path = $definition['path'];
        return $path . (str_contains($path, '?') ? '&' : '?') . 'tour=' . rawurlencode($id);
    }

    /** Educational cards may describe every role; links respect the session. */
    public static function guideTours(string $guideRole, ?string $staffRole, bool $customerAuthenticated = false): array
    {
        $guideRole = self::guideRole($guideRole);
        $cards = [];
        foreach (self::definitions() as $id => $definition) {
            if (!in_array($guideRole, $definition['guide_roles'], true)) {
                continue;
            }
            $permitted = self::permitted($id, $staffRole, $customerAuthenticated);
            $tour = self::tour($id, $permitted ? ($staffRole ?? 'customer') : $guideRole);
            $path = self::launchPath($id, $staffRole, $customerAuthenticated);
            $label = 'Start guided tour';
            $requirement = $definition['requirement'];
            $kind = $path !== null ? 'tour' : 'locked';
            if ($permitted && $definition['context_path']) {
                $path = $id === 'technician-ticket' && $staffRole === 'admin'
                    ? '/admin/quotes' : $definition['context_path'];
                $label = $id === 'cashier-ticket' ? 'Open cash desk'
                    : ($staffRole === 'admin' ? 'Open quote validation' : 'Open my bench');
                $kind = 'context';
            } elseif ($id === 'customer-portal' && !$customerAuthenticated) {
                $path = '/track';
                $label = 'Open tracker';
                $kind = 'context';
            } elseif (!$permitted) {
                $requirement = $staffRole === null
                    ? 'Sign in with a permitted staff account to open this tour. ' . $requirement
                    : 'This page is outside your current staff role. ' . $requirement;
            }
            $cards[] = [
                'id' => $id,
                'title' => $tour['title'],
                'description' => $tour['description'],
                'steps' => count($tour['steps']),
                'requirement' => $requirement,
                'path' => $path,
                'label' => $label,
                'kind' => $kind,
            ];
        }
        return $cards;
    }

    private static function permitted(string $id, ?string $role, bool $customerAuthenticated): bool
    {
        $definition = self::definitions()[$id] ?? null;
        if (!$definition) {
            return false;
        }
        if ($id === 'customer-tracker') {
            return true;
        }
        if ($id === 'customer-portal') {
            return $customerAuthenticated;
        }
        return $role !== null && in_array($role, $definition['roles'], true);
    }

    private static function definitions(): array
    {
        return [
            'admin-overview' => ['template' => 'admin/dashboard', 'roles' => ['admin'], 'guide_roles' => ['admin'], 'path' => '/admin', 'context_path' => null, 'requirement' => 'Administrator access. Hidden dashboard widgets are explained without changing your layout.'],
            'cashier-queue' => ['template' => 'cashier/dashboard', 'roles' => ['cashier', 'admin'], 'guide_roles' => ['cashier'], 'path' => '/cashier', 'context_path' => null, 'requirement' => 'Cashier or administrator access. An empty queue is fine.'],
            'cashier-intake' => ['template' => 'cashier/intake', 'roles' => ['cashier'], 'guide_roles' => ['cashier'], 'path' => '/cashier/intake', 'context_path' => null, 'requirement' => 'Cashier access. The tour explains the form without creating a ticket.'],
            'cashier-ticket' => ['template' => 'cashier/ticket', 'roles' => ['cashier', 'admin'], 'guide_roles' => ['cashier'], 'path' => null, 'context_path' => '/cashier', 'requirement' => 'Open an accessible ticket from the cash desk, then choose Start page tour. Available actions depend on its stage.'],
            'technician-queue' => ['template' => 'technician/dashboard', 'roles' => ['technician'], 'guide_roles' => ['technician'], 'path' => '/technician', 'context_path' => null, 'requirement' => 'Technician access. The queue shows tickets assigned to your account.'],
            'technician-ticket' => ['template' => 'technician/ticket', 'roles' => ['technician', 'admin'], 'guide_roles' => ['technician'], 'path' => null, 'context_path' => '/technician', 'requirement' => 'Open an accessible ticket, then choose Start page tour. Administrators review bench work; technicians perform bench actions.'],
            'status-board' => ['template' => 'shared/board', 'roles' => self::STAFF_ROLES, 'guide_roles' => self::STAFF_ROLES, 'path' => '/board', 'context_path' => null, 'requirement' => 'Staff access. The board uses your permitted branch scope.'],
            'supplies' => ['template' => 'shared/supplies', 'roles' => self::STAFF_ROLES, 'guide_roles' => self::STAFF_ROLES, 'path' => '/supplies?tab=catalog', 'context_path' => null, 'requirement' => 'Staff access. Stock, request and receiving controls depend on your role.'],
            'settings' => ['template' => 'shared/settings', 'roles' => self::STAFF_ROLES, 'guide_roles' => self::STAFF_ROLES, 'path' => '/settings?tab=tabs', 'context_path' => null, 'requirement' => 'Staff access. You choose when to save any account changes.'],
            'customer-tracker' => ['template' => 'customer/home', 'roles' => [], 'guide_roles' => ['customer'], 'path' => '/track', 'context_path' => null, 'requirement' => 'Available before sign-in. Have the Ticket Code and Portal PIN from your intake details ready when you want to open a repair.'],
            'customer-portal' => ['template' => 'customer/ticket', 'roles' => [], 'guide_roles' => ['customer'], 'path' => '/portal/ticket', 'context_path' => null, 'requirement' => 'Enter your Ticket Code and Portal PIN first. Then use Start page tour on your authenticated ticket.'],
        ];
    }

    private static function step(string $id, string $title, string $body, string $target, ?string $fallback = null, bool $optional = false): array
    {
        $step = compact('id', 'title', 'body', 'target');
        if ($fallback !== null) {
            $step['fallback'] = $fallback;
        }
        if ($optional) {
            $step['optional'] = true;
        }
        return $step;
    }

    private static function tour(string $id, string $role): array
    {
        $isAdmin = $role === 'admin';
        $isTech = $role === 'technician';
        [$title, $description, $steps] = match ($id) {
            'admin-overview' => ['Operations overview', 'Understand branch scope, operational totals, and your dashboard layout.', [
                self::step('scope', 'Start with the branch scope', 'The dashboard summarizes the branch shown here. Use the branch menu in the workspace header to switch between one branch and all branches.', '.rt-dashboard__toolbar'),
                self::step('attention', 'Find work awaiting review', 'Open tickets and pending quote validation help you spot the next handoff. The quote link opens administrator review; it does not approve a quote.', '[data-dashboard-widget="open_tickets"]', 'This widget is hidden in your saved layout. Open tickets and pending quote validation are available when you show Open tickets in Customize.'),
                self::step('payments', 'Read collected payments accurately', 'Revenue represents recorded payments. The daily payment chart includes a data table when payment history is available.', '[data-dashboard-widget="revenue"]', 'The revenue widget is hidden in your layout. It reports recorded payments and provides a table when payment history is available.'),
                self::step('workload', 'Follow stage and team workload', 'The status, branch and technician widgets give different views of the recorded tickets. Use their links to reach the relevant workspace for details.', '#dashboardWidgets'),
                self::step('layout', 'Arrange the information you need', 'Customize lets you choose widgets, resize them, and reorder them with handles or arrow buttons. Changes are stored only when you save the layout.', '#dashboardCustomize', 'Dashboard customization needs JavaScript. Your saved widgets remain readable on this page.'),
                self::step('refresh', 'Refresh when you need current totals', 'Use Refresh to request updated dashboard totals. The status board provides the separate view for following active repairs across stages.', '.rt-dashboard__actions a'),
            ]],
            'cashier-queue' => ['Cash desk queues', 'Find a ticket and understand the front desk handoff it needs.', [
                self::step('scope', 'Your front desk workspace', 'Check the branch context before opening a repair. Cashiers work within their branch; administrators can review the wider cash desk.', '[data-staff-workspace="cashier-queue"] .rt-staff-header'),
                self::step('queues', 'Choose the next handoff', 'These queues group intake and diagnosis, receipt validation, payment, and release or return. A ticket can appear in more than one queue when work overlaps.', '.rt-staff-queue-tabs'),
                self::step('search', 'Search across the queues', 'Search by ticket code, customer, or device model. Search includes completed handoffs within your permitted branch scope.', '#staffQueueSearch'),
                self::step('counts', 'Read the current result set', 'The heading identifies the selected queue or search. The page count shows how many records are loaded and the total matching your current view.', '.rt-staff-queue-heading'),
                self::step('ticket', 'Open a ticket at its next step', 'Each ticket row shows its current status and suggested next action. Open takes you to that section of the ticket for review.', '.rt-ticket-row', 'This view has no matching tickets. When a ticket appears, its row will show the current status, next action, and an Open link.'),
                self::step('arrival', $isAdmin ? 'Move from review to the ticket' : 'Register a new arrival', $isAdmin ? 'Administrators can review cash desk tickets. New device intake is performed by the cashier account for the receiving branch.' : 'New intake opens the customer, device, arrival, and review form. Creating a ticket is a separate action after checking those details.', '[data-staff-workspace="cashier-queue"] .rt-staff-header'),
            ]],
            'cashier-intake' => ['New device intake', 'Understand the four intake sections before creating a repair ticket.', [
                self::step('steps', 'A four-part intake', 'Work through Customer, Device & issues, Arrival, and Review & create. The form checks required details as you continue. This tour keeps the current form step in place.', '#intakeStepNav', 'The intake form has four sections: customer, device and issues, arrival, then review and create.'),
                self::step('customer', 'Confirm the customer details', 'Look up a returning customer or enter their name, phone and email. The last four phone digits become the Portal PIN. Verify the details with the customer before continuing.', '#intake-step-0', 'Customer details are on the Customer step. Search for a returning customer or enter the name, phone and email; the last four phone digits become the Portal PIN.'),
                self::step('device', 'Describe the device and problem', 'Choose catalog values or Other, record the serial or IMEI, list accessories, and select or describe the reported issues. Technician choices are limited to this branch.', '#intake-step-1', 'Device & issues contains the catalog choices, serial or IMEI, accessories, reported problems, and optional technician assignment. It will appear when you reach that form step.'),
                self::step('arrival', 'Record how the device arrived', 'Choose Walk-in or Mail-in. Mail-in devices require the courier and tracking or booking number; arrival notes and a photo are optional.', '#intake-step-2', 'Arrival details appears on the Arrival step. Mail-in requires courier and tracking details; condition notes and a photo are optional.'),
                self::step('review', 'Review before creating the ticket', 'Check the summary and confirm the device condition, accessories, and unclaimed storage policy with the customer. Creating the ticket opens its printable intake slip.', '#intake-step-3', 'Review & create appears after the earlier sections. Confirm the summary and customer acknowledgement before using Create ticket. This tour does not submit the form.'),
            ]],
            'cashier-ticket' => ['Cashier ticket workspace', 'Review assignment, charges, payment, and the final customer handoff.', [
                self::step('next', 'Follow the current handoff', 'The next-action card uses this ticket’s recorded stage and billing state. It may ask you to act or explain which role is handling the next step.', '.rt-staff-next'),
                self::step('assignment', 'Check the device and technician', 'Review the customer and device details. If assignment is available, choose an active technician from the same branch and save the assignment yourself.', '#staffAssignment'),
                self::step('receipt', 'Compare the quote and actual work', 'Review the accepted quote beside the technician’s final receipt. Resolve differences and validate the receipt before recording repair payment.', '#staffReceipt'),
                self::step('payment', 'Use the recorded billing amount', 'Billing is based on the recorded receipt or diagnostic fee. Check the balance, enter the payment actually collected, and record its method and reference when payment is available.', '#staffPayment'),
                self::step('release', 'Verify the final handoff', 'Payment and release-handler checks apply before dispatch or release. Verify the matching Ticket Code and Portal PIN, or record the government-ID verification performed.', '#staffRelease', 'Release controls depend on the ticket stage and assigned handler. Review the current handoff above; complete billing and customer verification before release.'),
                self::step('history', 'Keep the repair conversation in context', 'History records stage changes, while Messages holds the conversation for this ticket. Review them when handing work to another staff member.', '#staffHistory'),
            ]],
            'technician-queue' => ['My bench', 'Read your assigned repairs and open the right next step.', [
                self::step('scope', 'Your assigned repairs', 'My bench shows tickets assigned to your account. The branch in the header helps identify the workspace you are using.', '[data-staff-workspace="technician-queue"] .rt-staff-header'),
                self::step('queue', 'Read the queue totals', 'The queue includes all stages, including completed handoffs, and starts with the most recently updated records. Page totals distinguish loaded rows from all assigned tickets.', '.rt-staff-queue-heading'),
                self::step('stage', 'Understand the next bench step', 'Each row pairs the recorded repair status with guidance such as begin diagnosis, prepare a quote, or wait for approval. Waiting states indicate a handoff to someone else.', '.rt-ticket-row__stage', 'No ticket rows are visible yet. Assigned repairs will show their status and the next bench step here.'),
                self::step('open', 'Open the relevant ticket section', 'Open takes you to the recommended section of the ticket. Review the device and current handoff before performing a bench action.', '.rt-ticket-row__open', 'When a repair is assigned, its Open link will lead to the relevant section. You do not need to create a ticket to complete this tour.'),
                self::step('board', 'Check wider branch activity', 'The status board shows repairs within your permitted branch scope. Use it to follow the pipeline while My bench stays focused on your assigned tickets.', '[data-staff-workspace="technician-queue"] .rt-staff-header > a'),
            ]],
            'technician-ticket' => [$isAdmin ? 'Bench record review' : 'Technician ticket workspace', 'Understand diagnosis, quote approval, parts, repair progress, and the final receipt.', [
                self::step('next', 'Read the current handoff', $isAdmin ? 'This administrator view explains the recorded bench work. Technicians perform diagnosis, quote submission, repair, and final-receipt actions.' : 'The next-action card follows the ticket stage and quote decision. Begin diagnosis, wait for validation, or continue the approved repair as appropriate.', '.rt-staff-next'),
                self::step('bench', 'Review device details and parts', 'Device details, compatible branch stock, and part-request controls sit with the bench actions. A request records what is needed; it does not mean stock has arrived.', '#staffDetails'),
                self::step('quote', 'Keep the approval sequence clear', 'The technician itemizes parts, services and labor, including optional items. The administrator validates the quote before the customer can approve or decline it.', '#staffQuote'),
                self::step('repair', 'Record actual repair work', 'Repair starts after customer approval. The final receipt records the actual parts and labor used and sends completed work to the cashier for validation.', '#staffReceipt'),
                self::step('progress', 'Add a useful customer update', 'Progress notes explain what happened on the bench. Use clear language and check the update before saving; ticket messages provide the separate conversation.', '#staffProgress'),
                self::step('history', 'Review the recorded sequence', 'History shows the ticket’s stage changes and timestamps. Use it to understand earlier handoffs without treating the workflow phase strip as a completed-step checklist.', '#staffHistory'),
            ]],
            'status-board' => ['Status board', 'Find active repairs, change the view, and read ticket details in context.', [
                self::step('scope', 'Check the board scope', $isAdmin ? 'The board can show all branches or one selected branch. The scope label and branch selector identify which records you are reviewing.' : 'The board shows the branch records your account can access. The scope label identifies the current branch.', '.bd-workspace-header'),
                self::step('filters', 'Narrow the repair list', 'Search active tickets by code, customer, device or technician. Combine the search with device and quick filters, then use Clear filters to restore the full active view.', '.bd-filter-fields'),
                self::step('attention', 'Focus on the next handoff', 'Mine, Needs action, and Overdue help narrow the work. Needs action follows your role; a waiting ticket may require a different role before you can proceed.', '.bd-filter-chips'),
                self::step('view', 'Choose how to read the pipeline', 'Board, Table, and Compact present the same filtered records. Order and row settings change the view; account defaults are available in Settings.', '.bd-display-controls'),
                self::step('tickets', 'Open details before changing a stage', 'Ticket cards or rows open a detail drawer with the permitted next actions and a link to the full ticket. Stage changes still enforce quote, payment, and workflow requirements.', '#bdMainView', 'Active repairs appear in the board area. When a ticket is available, open its detail drawer to review the permitted actions and full-ticket link.'),
                self::step('refresh', 'Know when the board is current', 'Automatic refresh runs every 30 seconds while the tab is visible. Refresh now, Pause updates, and the sync indicator help you control the view.', '.bd-monitor-controls'),
                self::step('completed', 'Find completed handoffs separately', 'Completed opens released tickets separately from the active pipeline. You can review a completed record without adding it back to the active view.', '#bdCompletedBtn'),
            ]],
            'supplies' => [$isAdmin ? 'Supplies & stock receiving' : ($isTech ? 'Parts for your repairs' : 'Price & stock lookup'), 'Understand branch stock, available quantities, and the part-request handoff.', [
                self::step('role', 'Supplies for your role', $isAdmin ? 'Administrators maintain branch parts, review requests, receive supplier deliveries, and correct stock counts.' : ($isTech ? 'Technicians check branch stock, request missing parts or restocks, and follow the requests their repairs need.' : 'Cashiers look up selling prices, available quantities, and request progress for their branch.'), '.rt-supply-header'),
                self::step('summary', 'Read the branch summary', 'Summary totals cover the branch scope and do not change with catalog search filters. Open requests include Pending, Approved, and Ordered.', '.rt-supply-summary'),
                self::step('sections', 'Move between supply records', $isAdmin ? 'Parts catalog, Part requests, Supplier invoices, and Stock ledger each describe a different inventory record. Use the branch scope to focus the view.' : 'Use the catalog to check prices and availability, and Part requests to see whether required parts are waiting for approval or delivery.', '.rt-supply-tools'),
                self::step('lookup', 'Find a suitable part', 'Search by SKU, name or compatible device, then narrow by category or available stock. Check compatibility and the branch before relying on a result.', '.rt-supply-filters', 'Part search is on the catalog tab. Search by SKU, part name or compatible device, then apply category and available-stock filters.'),
                self::step('available', 'Separate on-hand and available stock', 'Available is on hand minus reservations, with a minimum of zero. Reserved units are already held for repairs; approval of a request is not receipt of stock.', '.rt-supply-stock-guide', 'The catalog explains availability: on hand minus reservations, with a minimum of zero. A part request remains separate from the stock actually received.'),
                self::step('handoff', $isAdmin ? 'Record a delivery when it arrives' : ($isTech ? 'Make a part request with enough detail' : 'Check the request before promising a part'), $isAdmin ? 'Receive stock records the supplier, branch and received quantities in an invoice. Saving adds stock and completes linked requests. Use Adjust only for a stock-count correction.' : ($isTech ? 'Request an existing part or describe a missing one with its quantity, compatibility and urgency. Follow the request until delivery; you can cancel your own pending requests.' : 'Request progress helps you explain whether a part is awaiting approval, on order or received. Only administrators manage receiving and stock adjustments.'), '.rt-supply-actions'),
            ]],
            'settings' => ['Your account & workspace', 'Find profile, password, navigation, and display preferences.', [
                self::step('sections', 'Choose a settings section', 'These links open the profile, security, and workspace sections. Your settings belong to the current signed-in account.', '#rtSettingsTabs'),
                self::step('profile', 'Keep profile and contact details current', 'Profile & Contact contains your display name, email and phone, plus contact-verification controls. Role and branch are shown for reference and are not edited here.', '#rtSettingsProfileLink'),
                self::step('security', 'Update your password deliberately', 'Security & Password asks for your current password and confirmation of the new one. Use the account form when you intend to change it.', '#rtSettingsSecurityLink'),
                self::step('workspace', 'Personalize your workspace', 'Customize Tabs & Workspace lets you show, hide or reorder permitted navigation and choose theme, accent, density, typography, and board defaults.', '#rtSettingsWorkspaceLink'),
                self::step('save', 'Review the active section before saving', 'Each settings form has its own save control. Preview the available choices, then save only the change you intend. Completing this tour does not save a preference.', '#rtSettingsContent'),
            ]],
            'customer-tracker' => ['Find your repair', 'Understand the ticket details needed to open the customer portal.', [
                self::step('tracker', 'Your private repair entry point', 'Use the tracker to open the repair linked to your intake details. The tour explains the form without entering credentials or signing in for you.', '#track-form'),
                self::step('code', 'Enter the Ticket Code', 'Copy the Ticket Code from your intake slip, QR label, or confirmation details. A scanned QR can fill the code; the Portal PIN is still required.', '#ticket_code'),
                self::step('pin', 'Use the Portal PIN', 'Enter the exact Portal PIN associated with your ticket. New tickets use the last four digits of the recorded mobile number; imported demo records may have six-digit PINs. Ask the branch for help if the details do not match.', '#portal_pin'),
                self::step('open', 'Open the ticket when you are ready', 'Open My Repair Ticket verifies the code and PIN. Repeated failed attempts temporarily lock access, so check your intake details before trying again.', '#trackForm button[type="submit"]'),
                self::step('help', 'Understand what happens next', 'Once signed in, you can review the quote, recorded repair progress, and messages for that ticket. The workflow section below explains the main handoffs.', '#workflow'),
            ]],
            'customer-portal' => ['Your repair portal', 'Read the quote, progress, messages, and collection details for your ticket.', [
                self::step('ticket', 'Check the ticket you opened', 'The branch, device, Ticket Code and current repair status identify this repair. The portal is scoped to the ticket authenticated with your code and PIN.', '.rt-portal-hero'),
                self::step('quote', 'Review the validated quote', 'The quote section shows the current customer-visible quote. When a response is available, review required and optional items, then review and confirm your own approval or decline.', '#rtTicketQuote'),
                self::step('progress', 'Read recorded repair progress', 'The timeline lists recorded stage changes and customer-visible updates, newest first. Use the timestamps to understand when each event happened.', '#rtTicketTimeline'),
                self::step('messages', 'Ask the repair team a question', 'Messages keeps the conversation attached to this ticket. Write and send a message when you need clarification; the tour does not send a message.', '#rt-chat-widget'),
                self::step('collection', 'Choose pickup or delivery when available', 'At a release or return stage, the portal can offer a pickup or delivery preference. The cashier still handles billing, dispatch, and final verification.', '#rtReleaseMethod', 'Release preference appears when the ticket reaches an eligible release or return stage. Billing and the final handoff are handled by the cashier.'),
            ]],
            default => throw new \InvalidArgumentException('Unknown walkthrough.'),
        };
        foreach ($steps as &$step) {
            $step['id'] = $id . '.' . $step['id'];
        }
        unset($step);
        return compact('id', 'title', 'description', 'steps');
    }
}
