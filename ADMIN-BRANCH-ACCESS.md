# Admin branch assignments

Only Superadmin has unrestricted branch access. Each Admin has a database-backed list of assigned active branches. Admins can switch among that list; a missing filter defaults to a permitted active branch, never every branch in the system. Cross-branch consolidated totals remain Superadmin-only. Branch selectors list assigned branches rather than all system branches.

## Deployment

Deploy the changed PHP, JS and CSS files and run:

    php tools/migrate-admin-branch-access.php --apply

The CLI-only migration adds admin_branch_access. On first installation only, it preserves explicit users.branch_id and branches.manager_id assignments for existing Admin accounts. It does not assume all existing branches belong to one particular Admin. It never assigns all branches to a newly created Admin.

Sign in as Superadmin, open Users, edit the Admin, and check every branch in Assigned branches. Select all three branches for an Admin who should manage three branches; assign a different list to another Admin. Assignments can overlap only when Superadmin deliberately selects the same branch for both. Admin account maintenance and assignment changes are Superadmin-only. Saving updates the primary branch and takes effect on subsequent requests without re-login.

Until migration is installed, Admin access fails closed to its existing primary assignment. Superadmin retains global access. An unassigned Admin cannot open administrative branch pages; Superadmin can still assign it through Users.

## Enforcement

- Database-refreshed branch membership, request branch checks and validated POS selection.
- Branch list/detail/update and user-account access respect assigned branch sets.
- Revenue, expense and stock report model helpers reject unauthorized branch scopes; print routes retain the same restrictions.
- Purchasing, cashier shifts and stock operations validate requested branches.
- Transfer destinations for Admins must be assigned; staff transfers require an explicit common Admin assignment for source and destination branches.
- Admin assignment and privileged role assignment are Superadmin-only.
- Shared roles, system settings, website configuration, pricing/demo administration and shared product/category configuration are Superadmin-only because their storage is global.
- Non-Superadmin activity-log browsing is limited to the actor's own records because legacy log rows do not record an immutable branch.
- Shared catalog items may still be used for branch stock/sales, but branch Admins cannot edit their global configuration.

## Validation

New isolated fixtures cover two equal-role Admins in different branches, forged revenue/stock requests, directory access, self-grant rejection, an unassigned Admin, explicit multi-branch selection, immediate revocation and Superadmin access. Legacy system-wide operation fixtures now explicitly use Superadmin. Business fixture data is disposable; the local source migration changes only branch-access schema/assignments.

Latest verification: 634 full integration checks and 53 bundle/isolation checks passed. PHP syntax and the Users page inline JavaScript passed validation. Live browser verification was unavailable in this session.
