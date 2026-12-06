# Staff consoles and operational boundaries

This guide summarizes the role-specific workspaces on the current integrity-review branch. For the complete capability matrix, legacy-role mapping and workflow detail, see [role permissions and workflows](role-permissions-and-workflows.md).

## Canonical roles

| Role | Console and responsibility |
|---|---|
| SUPER_ADMIN | Platform governance, branch governance, platform audit/report oversight and staff oversight. No routine branch intake, cashier, technician, inventory or courier duties. |
| BRANCH_MANAGER | Operational management within explicitly assigned active branches: intake, staff, repair assignment, independent QA, billing, financial exception review, inventory, transfers, delivery/remittance review and branch reports. |
| FRONT_DESK | Assigned-branch intake and ticket issuance, customer tracking/quote communication, counter payments, paid pickup, financial exception requests and COD remittance receipt. This combines the former intake-agent and cashier responsibilities. |
| TECHNICIAN | Assigned devices only: diagnosis, repair progress, parts requests/installation, testing and technical estimate preparation. Cannot approve own QA release. |
| COURIER | Assigned delivery runs, delivery execution, COD collection and device-transfer custody receipt. Device custody receipt is not stock receipt. |
| VIEWER | Read-only branch status/location view; no customer contact, private notes, intake or state-changing operations. |

Legacy stored roles normalize as ADMIN → SUPER_ADMIN, MANAGER → BRANCH_MANAGER, and INTAKE_AGENT/CASHIER → FRONT_DESK. They are compatibility aliases, not separate target roles. Existing user IDs, branch assignments and audit actor attribution must be preserved.

## Workflow summary

- **Intake:** FRONT_DESK or BRANCH_MANAGER matches the customer, records device and condition details, captures required evidence and signed-form acknowledgement, reviews and issues the ticket.
- **Estimate:** BRANCH_MANAGER or assigned TECHNICIAN prepares an estimate. The latest unexpired shared revision needs a customer decision before repair starts.
- **Repair and QA:** assigned TECHNICIAN diagnoses, progresses work and handles permitted parts actions. BRANCH_MANAGER independently records QA Pass/Fail; the assigned technician cannot approve their own device.
- **Billing and pickup:** BRANCH_MANAGER issues the final bill when all ticket devices meet readiness/estimate conditions. FRONT_DESK records counter cash and confirms fully paid pickup.
- **COD:** BRANCH_MANAGER assigns and dispatches; assigned COURIER attempts delivery and collects exact COD; FRONT_DESK receives remittance; BRANCH_MANAGER independently reviews it.
- **Financial exceptions:** eligible void/refund/correction actions use persisted maker/checker requests. A requester cannot approve their own request; a different authorized BRANCH_MANAGER in the accountable branch reviews it.
- **Inventory:** BRANCH_MANAGER manages branch stock, transfers and exception review. TECHNICIAN requests/installs parts. COURIER receives device custody but does not post stock.

## Universal access rules

Every request must enforce active account, explicit active branch assignment and resource/workflow scope on the server. Hidden navigation and posted role/branch values do not grant access. Sensitive domain services repeat authorization on writes. Platform governance does not grant SUPER_ADMIN automatic operational branch access.

The endpoint-by-endpoint direct-access audit is not complete. This guide describes approved policy; it is not a substitute for the open security verification tracked in issue #72.

## UI and test notes

The workspaces provide role-specific queues and actions, responsive layouts and selected browser regressions. Use only disposable repairtrack_test_* databases and synthetic fixtures for tests. Refer to [automated test coverage and CI evidence](test-coverage-and-ci.md) for the exact test map. Browser tests do not certify host configuration or replace human operational evaluation.
