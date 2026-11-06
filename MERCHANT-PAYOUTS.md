# Merchant payouts

Open `?route=pos/payouts` (Merchant Payouts in the sidebar and mobile More).

## Database installation

Local migration has been applied. For hosting, back up the database, upload the changed application files, then select the application database in phpMyAdmin and import **tools/migrations/20261106-merchant-payouts.sql**. Import the SQL file, not the PHP runner. The SQL uses CREATE TABLE IF NOT EXISTS and permission inserts; it does not move existing sales or funds.

CLI alternative: `C:\xampp\php\php.exe tools/migrate-merchant-payouts.php --apply`.

## New tables

- merchant_payout_settings: enabled switch and withdrawal limits.
- merchant_payout_accounts: explicit fund owner and account freeze state.
- merchant_payout_assignments: dated branch/merchant ownership history.
- merchant_payout_destinations: encrypted bank details, verification and cooldown.
- merchant_payout_sources: unique live provider payments and settlement review.
- merchant_payout_requests: withdrawal lifecycle and frozen destination.
- merchant_payout_allocations: payments reserved by each withdrawal.
- merchant_payout_ledger: append-only application financial entries in integer centavos.
- merchant_payout_audit: append-only application action history.

No existing table columns are altered. Six permissions are inserted into existing permissions; initial Superadmin grants are inserted into role_permissions. Rerunning this migration preserves revoked payout grants.

## Activation

1. Grant owners View Own Merchant Payouts and Request Withdrawals through Roles. No Admin receives these automatically.
2. Configure live PayMongo keys. Assign each branch to its actual business owner in Payouts > Configuration. The owner must already have branch access.
3. Owner nominates a destination. A different authorized Superadmin checks the complete account details and ownership, verifies it, and waits for the 24-hour cooldown.
4. Import online funds. Only live paid payment attempts created after the dated assignment qualify. Run again for additional batches of 100 per channel. Historical funds require a separately reviewed migration; they are not silently attributed.
5. One Superadmin records a deposited merchant settlement reference from PayMongo and the bank statement. Another Superadmin independently clears it. Net proceeds use the provider net amount.
6. Configure request limits and enable payouts. Owner requests reserve specific source funds atomically.
7. Superadmin approves or rejects. Start disbursement assigns a transfer operator. That operator views the frozen destination, manually transfers the exact amount through their bank/wallet, then records its unique reference. Another Superadmin confirms the bank outcome. Unknown outcomes remain reserved.

At least two authorized Superadmins are required for independent settlement and disbursement reviews. An owner cannot review their own funds. Approval does not send money. Automatic PayMongo transfers are not implemented.

## Reconciliation and limits

Schedule `php tools/reconcile-merchant-payouts.php --actor=SUPERADMIN_USER_ID` regularly using an authorized service reviewer. It only checks provider resources and places conservative holds; it never clears funds or transfers money. Provider errors fail closed. The current implementation caps each account verification at 200 cleared/proposed sources and blocks further payouts above that size pending a batch-reconciliation extension.

Refunded or changed cleared sources are held and their credit reversed once; a refund after payout can produce a negative owner balance. Resolve holds with financial review; there is intentionally no arbitrary balance edit or hold-release action. Disputes must also be reviewed operationally against PayMongo statements; this module does not implement a complete automated dispute feed.

The ledger is immutable through application actions, not against a database administrator. Restrict database access and retain backups. Keep config/paymongo.key backed up securely: existing encrypted payment credentials and destinations require it.

## Validation

31 isolated payout integration checks passed, including separate-process concurrent requests, cross-owner isolation, idempotency, cooldown, permission revocation, independent review and refund liability. Existing 129 QR/split/credit checks passed. No real provider calls or money transfers were made. Live browser empty/configuration states and drawer checked at mobile/tablet/desktop widths; populated financial flows tested in disposable database fixtures.
