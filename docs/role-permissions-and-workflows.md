# RepairTrack role permissions and workflows

**Applies to:** integrity-review-2026-12-04  
**Policy source:** app/authorization/policy.php plus route/service authorization and branch/resource checks.  
**Status:** Source-level description; not proof that every endpoint has completed its authorization audit.

## Canonical roles

| Canonical role | Intended scope | Explicit capabilities and workflow boundaries |
|---|---|---|
| **SUPER_ADMIN** | Platform governance; no automatic operational branch access | Platform settings and branch governance, branch-manager administration, platform audit/reports and staff oversight. Does not receive routine intake, cashier, technician, stock or courier duties. Platform authority does not bypass branch-operational checks. |
| **BRANCH_MANAGER** | Explicitly assigned active branches only | Branch staff management, operations/reports/audit, intake and ticket issuance, customer tracking, quote review/communication, repair queue and technician assignment, independent QA, billing, financial exception request/approval, inventory and transfer management, delivery management/remittance review, locations. Sensitive approval still requires maker/checker separation. |
| **FRONT_DESK** | Explicitly assigned active branches only | Intake and ticket issuance, customer tracking and quote communication, counter payment recording, paid pickup completion, financial exception requests, COD remittance receipt, cash report view. Cannot approve their own financial exceptions or perform technician/stock-management work. |
| **TECHNICIAN** | Devices assigned to the technician in an explicitly assigned active branch | Assigned-device viewing, diagnosis/progress updates, parts requests and installation, testing, technical quote preparation and own reports. Cannot independently approve their own QA release or access another technician's private notes. |
| **COURIER** | Explicitly assigned delivery runs and branch/resource scope | Assigned delivery viewing/execution, COD collection and device-transfer receipt. Device custody receipt is not inventory receipt; courier permissions do not grant stock posting or general branch access. |
| **VIEWER** | Explicitly assigned active branches | Read-only branch status/location view. No intake, customer contact, signatures, private notes or state-changing operations. |

## Legacy role compatibility

The database enum and older accounts may still contain legacy values. The policy normalizes these without silently rewriting stored account rows:

- ADMIN → SUPER_ADMIN
- MANAGER → BRANCH_MANAGER
- INTAKE_AGENT and CASHIER → FRONT_DESK

These aliases are a compatibility mechanism, not separate approved roles. Preserve existing user IDs, branch assignments and historical actor attribution during any future account migration.

## Authorization rules applying to every role

1. A role capability is necessary but not sufficient. The application must also check the active account, explicit active branch assignment, resource ownership/assignment and current workflow state.
2. Posted role names, branch IDs, hidden navigation links and client-side controls never grant access.
3. Read and write routes must authorize direct URL/API access. Domain services repeat authorization on state-changing operations.
4. Inactive accounts and deactivated/reassigned branches must lose access; session scope fingerprints are rechecked.
5. Cross-branch access is denied by default. SUPER_ADMIN platform governance is not a wildcard branch-operations capability.
6. Refunds, voids, reversals, exceptional discounts and write-offs use separate maker/checker authorization. The requester cannot approve their own request; approval is by a different authorized Branch Manager within the applicable branch. SUPER_ADMIN is not an operational approval fallback.
7. Audit attribution records the actual acting account. Do not rewrite historic actor identity when normalizing legacy roles.

## Core workflows

### Intake and ticket issuance
FRONT_DESK or BRANCH_MANAGER registers/matches a customer, records device/problem/condition details, captures required evidence and signed-form acknowledgement, reviews and issues the ticket in an assigned branch. Intake drafts are not issued repair tickets. SUPER_ADMIN has no routine intake role.

### Estimate and customer response
A Branch Manager or assigned Technician may prepare an estimate within the permitted workflow. The manager/Front Desk communicates the revision to the customer. The customer may approve/decline the latest unexpired shared revision through private tracking; authorized staff may record a response received at the counter. A declined or expired estimate does not authorize repair. A revised estimate is a new revision and requires a fresh decision. Quote approval is not a bill or payment.

### Repair, parts and QA
Technicians work only on assigned devices. They diagnose, update allowed repair stages, request parts, install approved parts and submit work for testing. A separate authorized Branch Manager records QA Pass/Fail; the assigned technician cannot approve their own device. A failed QA result returns the device to rework with a reason. A pass releases the device to Ready for pickup only after relevant parts checks.

### Billing, counter payment and pickup
A Branch Manager issues the final bill only when all devices on the ticket meet the approved estimate/ready conditions. FRONT_DESK records counter payments and completes pickup only after full settlement and handover checks. Payment retries are idempotent for an exact same request key/actor/payload; reusing a key for different data is rejected. Online payment is not implemented.

### COD and courier custody
A Branch Manager manages delivery assignment/reassignment and dispatch. An assigned Courier executes delivery attempts and may collect exact COD due. FRONT_DESK receives and records the courier remittance; a Branch Manager independently reviews it. Failed attempts do not silently collect cash or release custody. Device-transfer receipt is a custody event, not stock receipt.

### Financial exceptions
Eligible void/refund/correction requests are persisted with reasons and audit history. The maker cannot approve their own request. A different active Branch Manager with authority in the accountable branch reviews the request. Stale or ineligible requests fail closed. Paid bills use correction/refund ledgers, not unpaid-bill voiding.

### Inventory and stock
Branch Managers oversee inventory, stock adjustments, reservations, transfer and exception review. Technicians request and install parts within assigned repair work. Couriers can receive device transfers but do not post destination stock. Inventory exceptions and sensitive dispositions require independent review where the workflow defines it.

### Customer requests and conversations
Customers can use private tracking for per-device conversations and upgrade/customization/cancellation requests. Staff responses are branch/resource scoped. Approval of a request does not itself change repair work, cancel a ticket, alter a bill or issue a refund; the corresponding authorized workflow is still required.

## Known policy/implementation boundary

This document describes the canonical policy and implemented workflows evidenced on this branch. The complete endpoint-by-endpoint authorization inventory and all direct-access negative combinations remain part of the open security review (#72). Do not treat this matrix as proof that every legacy route has already been converted or tested.
