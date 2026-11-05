# Admin branch-isolation audit

Date: 5 November 2026
Scope: local source in C:/xampp/htdocs/pos. Findings first; no authorization code or database records changed. This is not a claim that every vulnerability in the application has been found. Hosted deployment and its role assignments have not been inspected.

## Conclusion
An account carrying the Admin role currently receives global branch access, including when users.branch_id is assigned. Superadmin also receives global access. Creating another Admin therefore repeats this behavior immediately; assignment is not an isolation boundary. Individual operations still require their relevant action permissions and may have workflow restrictions (PIN, open shift, approval, inventory availability).

## Confirmed findings

1. HIGH — Admin is explicitly global. models/User.php access_context normalizes Admin and Superadmin and sets global=true for both. has_all_branch_access inherits that value. middleware/access_policy.php enforce_branch_context returns early for global users, so branch parameters are neither restricted nor overwritten for Admin. Omitting a filter can request all branches. This is the root policy mismatch.

2. HIGH — Branch directory, detail and management lack ownership enforcement for Admin. middleware/access_policy.php branch_action guard accepts has_all_branch_access; ajax/branch_action.php list calls Branch::get_all, get uses arbitrary id, overview accepts arbitrary id, and update/delete use supplied identifiers. manage_branches is required, but an Admin holding it can act on other branches. models/BranchOverview.php also treats the same global flag as authorization. Branch deletion has linked-record checks, which do not constitute branch authorization.

3. HIGH — Financial and operational data crosses branch boundaries. Branch::for_current_user returns all branches for Admin. controllers/AdminController.php reports and reportsPrint, ajax/report_action.php, controllers/InventoryController.php logs/printLogs and controllers/ExpenseController.php permit Admin-selected branch scopes or all branches. Dashboard selectors and share images inherit the same access policy. Data exposure includes revenue, expenses, inventory valuation, cashier details and report exports. Share images can further disseminate data already visible to the Admin.

4. HIGH — POS and operational write guards inherit the global exemption. controllers/PosController.php index allows an Admin to select another POS branch. models/RecipeInventory.php branch permits global actors to request other branches; models/CashShift.php actor/scope, models/Purchasing.php actor/scope, models/StockTransfer.php and models/Promotion.php use global in their scope checks. With the relevant action permissions an Admin can enter other branches' workflows, including stock operations, purchasing, shifts and discount approvals. Existing workflow and independent-review restrictions still apply.

5. HIGH — User directory and account changes have no branch ownership boundary. models/User.php get_dt_users and counts are global (Superadmin is hidden from the directory). controllers/AdminController.php getSingleUser and validateUserAccess protect Superadmin and compare permission levels, but never compare the actor's branch to the target's. User::can_manage_user similarly only compares permissions. With manage_users an Admin can view other branch staff; if the target's permissions are a subset of the actor's, the Admin can edit their details, password, PIN and role assignments or delete them. Another Admin with equal permissions is not branch-protected. A target with greater permissions remains blocked.

6. HIGH — Staff reassignment can disrupt other branches and protected accounts. ajax/branch_action.php get_staff exposes potential staff; models/Branch.php assign_users clears everyone currently assigned to the target branch, clears selected users' previous branches, then assigns the selected IDs. No per-user authority or Superadmin exclusion is present in this assignment method. Branch::update/create can clear an existing manager assignment elsewhere. This means a branch manager assignment is not ownership enforcement, and branch reassignment can remove access from staff or alter a Superadmin's assignment even though normal user editing protects that account.

7. HIGH — Global role edits affect users in other branches. controllers/AdminController.php validateRoleAccess prevents editing Superadmin and granting permissions the actor lacks, but the role records and role_permissions are global. An Admin with manage_roles can modify an eligible shared role and affect accounts across branches. Permission comparison alone cannot provide independent Admin/branch isolation.

8. MEDIUM/HIGH — Role names are trusted to grant scope. User::access_context derives global scope from normalized role names. validateRoleAccess reserves Superadmin, but does not reserve Admin-equivalent names or separate branch scope from editable roles. A non-global actor with manage_roles can potentially rename/create an eligible role to an Admin-equivalent name and obtain global scope once assigned. Exploitability depends on their actual permissions, role-name uniqueness and assignment access. This is a code-supported escalation path requiring a targeted isolated test before calling it dynamically reproduced.

9. MEDIUM/HIGH — Global settings and override PIN are not branch-owned. models/Setting.php stores settings without a branch key; controllers/AdminController.php settings allows manage_settings users to change allowed global categories. SystemPolicy::canOverridePosPin recognizes both Admin and Superadmin for the shared master PIN. Restricting branch dropdowns will not isolate shared settings or the master credential. Sensitive subfeatures have additional checks; those checks were not assumed absent. Decide which settings and overrides are Superadmin-only versus branch-specific.

10. MEDIUM — Global/shared catalog entities require an explicit policy. Categories are globally stored, suppliers include shared/global records, and products may use NULL branch ownership. A branch filter alone cannot make these resources independent. Whether branch Admins may edit shared resources must be defined and enforced at the resource layer, not inferred from page access.

## Protections already present

- Superadmin has its own is_superadmin helper and a database-backed permission override in User::has_permission.
- Direct Superadmin user/role changes are protected from non-Superadmin through normal AdminController paths.
- Non-global staff normally have database-refreshed branch context and missing-assignment rejection. This protection is skipped for Admin today.
- Branch-aware models generally validate ownership of the requested operation for non-global users.
- CSRF and permission checks exist. They do not replace per-record branch authorization.
- Same-cashier/self-review safeguards exist for shift closing approval; preserve them unless intentionally changed.

## Ownership design limitation

The reviewed access context uses a single users.branch_id. Branch management also stores branches.manager_id. There is no authorization mapping used by these guards for an Admin owning multiple dedicated branches. If one Admin should manage multiple branches, introduce a database-backed Admin-to-branch assignment set. If only one branch per Admin is intended, consistently enforce users.branch_id. Superadmin remains global in either design.

## Validation performed

Read-only trace of role resolution, page/AJAX guards, branch CRUD/staff assignment, POS selection, inventory branch guards, reports and print routes, user/role management, purchasing, transfers, shift scope, promotion approvals and shared settings. Ran tools/tests/burger-integration.php --bundles-only: 40 checks passed in disposable fixtures; source business data unchanged. One existing assertion explicitly verifies Admin can oversee all branches despite an assigned branch. Passing that assertion confirms the current behavior contradicts the requested policy, rather than proving the requested isolation is secure. No production exploitation or hosted account modifications performed.

## Required remediation order (not implemented)

1. Reserve global branch access for Superadmin, and define one-branch versus multi-branch Admin assignments.
2. Add reusable authorized-branch and authorized-resource checks for every read/write/export/print endpoint, including aliases and supplied entity IDs.
3. Scope user directory, account changes, branch updates and staff assignment; protect privileged accounts in all assignment paths.
4. Restrict shared role and global settings changes to appropriate Superadmin capabilities; prevent role renaming from granting scope.
5. Define shared product/category/supplier rules and PIN override scope.
6. Replace global-Admin test assumptions and add two equal-permission Admins in different branches, a newly created Admin, an unassigned Admin, forged branch parameters, foreign record IDs, exports, shift prints and reassignment attempts. Verify Superadmin still sees and manages all branches and that workflow safeguards survive.
