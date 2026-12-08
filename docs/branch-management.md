# Branch management and initial manager appointment

## Purpose

Super Admin owns global branch governance. New branches are created with an initial Branch Manager rather than left unmanaged.

## Create branch

The Super Admin supplies a unique branch code, branch name, address and contact details, optional verified coordinates, and the initial Branch Manager's name and email. The interface uses a review-before-confirm workflow. The directory displays manager identity and activation state.

## Atomic persistence

`branchCreateWithManager()` is the supported branch-creation service. It performs fresh Super Admin authorization, branch validation and insertion, manager identity validation, inactive `BRANCH_MANAGER` account creation, exactly one home-branch assignment, one-time activation-token issuance, and audit writes in one transaction.

Any failure rolls back the branch, manager, assignment, token, and audit writes. Existing branch edits remain handled by `branchSave()`, which rejects attempts to create a new branch.

## Manager activation

The initial manager receives a one-time activation link that expires after 24 hours. Only the token hash is stored. The manager remains inactive until they choose a password through the activation page. The link is shown once after successful branch creation and must be shared privately; no email delivery is implied.

Editing an existing branch does not silently replace its manager. Manager replacement and cross-branch staff transfers remain separate governance operations requiring their own audited workflow.

## Deactivation

Branches with open repair tickets or active staff assignments cannot be deactivated. Historical tickets and audit records remain retained.