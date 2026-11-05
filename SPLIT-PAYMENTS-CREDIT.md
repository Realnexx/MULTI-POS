# Split payments and customer credit

## Install and enable

Back up the database and deploy the updated application. Install the existing POS QR Ph and payment-security migrations first, then import `tools/migrations/20261105-split-credit.sql` through phpMyAdmin. Import SQL files, not PHP scripts. With terminal access, use `php tools/migrate-split-credit.php --apply`. The migration adds tables and permissions without rewriting old sales, and can be run again without restoring revoked credit permissions.

Superadmin must open **Customer Credit / Utang**, choose a branch, expand **Configure business ownership**, and select its owning Admin or Superadmin. Branches with the same owner share customer credit. No owner is guessed from branch access; ambiguous/shared administrator assignments must be resolved explicitly. Financial history prevents silent ownership reassignment.

Assign permissions through Roles and Permissions. Existing POS roles receive `use_split_payments` once. Existing Admin and Superadmin roles receive the new credit-management permissions once. Other staff need explicit grants for viewing credit, creating profiles, charging credit or recording repayments. Refunds require existing `refund_sales`; credit reversals additionally require `reverse_customer_credit`. Staff remain subject to POS PIN, schedule and drawer checks.

## Checkout

The original Cash and full QR Ph checkout paths remain available. Choose **Split / Credit** for Cash + QR, Cash + Credit, QR + Credit, all three, or full Credit. Enter the exact allocations; their sum must equal the server-calculated total. Cash allocation means the net cash retained after returning any change. This first version does not calculate split cash change separately; use ordinary Cash checkout for the existing quick-cash/change flow.

Select a customer for the credit portion. Search within the selected branch's credit business, or create/match a profile using name and email/phone. An existing user is linked by matching email. A new credit profile is created automatically without login credentials or staff privileges. Do not create duplicate profiles to bypass a frozen account. New profiles start disabled with a zero limit; an authorized reviewer must approve credit terms first.

For cash-first payment, check **I have received the allocated cash amount**. The server creates/reserves the QR attempt, then records the received cash. For QR-first payment, leave it unchecked, let the customer pay the QR portion, then choose **Confirm cash received**. A sale is completed only after all portions are covered. Fully approved credit may cover the remainder, but credit is not counted as cash or electronic funds received.

The order is immutable while pending. Refreshes resume the saved plan. Credit availability and stock are reserved; double clicks and provider/webhook retries cannot create another sale, debt or stock deduction. The customer display shows only the QR amount. QR paid while cash remains is displayed as **QR portion received**, not a completed sale.

If an unpaid QR is cancelled, unused credit is released. Cash already collected must be explicitly returned by a cashier with refund permission; the plan remains locked until the cash return is acknowledged. If QR preparation fails, the saved plan remains visible for retry/cancellation instead of allowing an unknown second charge. A received QR cannot be silently cancelled to collect the same amount again. Use the existing Payment Security refund reconciliation for an abandoned QR-first order: issue the QR refund in PayMongo, then verify its reference, full QR amount and environment before releasing the order. Keep original merchant API keys/webhooks valid for unresolved attempts.

## Limits and repayments

Available credit is approved limit minus outstanding invoice balances minus pending credit holds. Frozen/disabled accounts and overdue debt block new credit purchases. Limits cannot be reduced below debt and reservations. No interest or late fees are added.

In **Customer Credit / Utang**, open an account and record Cash, QR Ph or combined repayments. Partial repayments are allowed and are allocated to the oldest due invoice first. Repayments produce collections, not new sales, and never consume stock. Refresh recovery uses the original collection reference. Only one pending repayment amount can reserve that portion of debt. Other customer plans must be resolved before starting a new cashier transaction.

Statements show invoices, due dates, outstanding balances, repayments, reversed collections and audit events. CSV and portrait print statements/collection receipts require `export_customer_credit`. The screen displays the latest 100 invoices and repayments; full statement exports include all entries.

Growth defaults to approval recommendations: at least three fully repaid on-time invoices, account age at least 30 days, at least 30 days between increases, and a 10% increase capped by business policy. Limits grow from successful repayments, not the number of times someone borrows. An authorized policy manager may explicitly enable automatic increases. Reversed invoices/collections do not count as successful repayments. Policies have bounded inputs and each applied change is audited.

Evaluate on the account page, automatically after a repayment, or schedule `php /absolute/path/tools/review-customer-credit.php` daily to catch accounts that become eligible with age. Continue running the existing POS reconciliation worker every minute for missed QR events. Both scripts reject HTTP execution.

## Reporting and refunds

Receipts record Cash, QR and Credit separately. Sales remain the full sale value; debt is a receivable, not another collection. Drawer totals and exports separate QR credit repayments from electronic sales, and cash repayments contribute only to drawer cash. Refunds reverse the original payment portions and never automatically return prepared stock.

A provider-confirmed refund of a QR repayment restores the allocated invoice debt and marks the collection refunded. Cash-only collections can be reversed on the account page with refund and credit-reversal permissions, a reason, password reauthentication and sufficient drawer cash. Refunding a sale's credit portion is supported when that invoice is still entirely unpaid. If the invoice has already been repaid, the action is blocked so the repayments can be reconciled separately rather than returning funds twice. Partial gateway refunds are not treated as full refunds. There is no debt write-off, interest/fee engine, automatic login registration, external lending integration or automated PayMongo refund initiation in this release.

## Verification

`php tools/tests/burger-integration.php` runs existing checkout/inventory/security checks plus split and credit scenarios in a disposable database with mocked PayMongo calls. `node tools/tests/pos-split-ui.cjs` verifies the new UI state handling; the existing QR UI checks remain applicable. Test-mode QR codes must be exercised with PayMongo simulation, not a real banking/e-wallet scan. Real merchant transactions require an authorized operational test before production use. No real charge or refund is made by the test suite.
