-- Import this SQL file in phpMyAdmin. Do not import a PHP runner.
-- Requires existing users, branches, permissions, roles and role_permissions tables.
CREATE TABLE IF NOT EXISTS merchant_payout_settings (
 id TINYINT PRIMARY KEY, enabled TINYINT NOT NULL DEFAULT 0,
 minimum_cents BIGINT NOT NULL DEFAULT 10000, maximum_cents BIGINT NOT NULL DEFAULT 10000000,
 daily_cents BIGINT NOT NULL DEFAULT 10000000, cooldown_hours INT NOT NULL DEFAULT 24
) ENGINE=InnoDB;
INSERT IGNORE INTO merchant_payout_settings(id) VALUES(1);
CREATE TABLE IF NOT EXISTS merchant_payout_accounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL UNIQUE,
 enabled TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS merchant_payout_assignments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, account_id BIGINT UNSIGNED NOT NULL,
 branch_id INT NOT NULL, merchant_key CHAR(64) NOT NULL,
 active_key CHAR(64) NULL UNIQUE, valid_from DATETIME NOT NULL, valid_until DATETIME NULL,
 created_by INT NOT NULL, INDEX(branch_id,merchant_key,valid_from),
 FOREIGN KEY(account_id) REFERENCES merchant_payout_accounts(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS merchant_payout_destinations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, account_id BIGINT UNSIGNED NOT NULL,
 details_cipher TEXT NOT NULL, masked_label VARCHAR(200) NOT NULL,
 state VARCHAR(20) NOT NULL DEFAULT 'pending', created_by INT NOT NULL,
 verified_by INT NULL, verified_at DATETIME NULL, eligible_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(account_id) REFERENCES merchant_payout_accounts(id), INDEX(account_id,state)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS merchant_payout_sources (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, account_id BIGINT UNSIGNED NOT NULL,
 assignment_id BIGINT UNSIGNED NOT NULL, branch_id INT NOT NULL,
 source_type VARCHAR(12) NOT NULL, source_id BIGINT UNSIGNED NOT NULL,
 payment_id VARCHAR(100) NOT NULL UNIQUE, gross_cents BIGINT NOT NULL,
 net_cents BIGINT NOT NULL DEFAULT 0, state VARCHAR(20) NOT NULL DEFAULT 'pending',
 settlement_reference VARCHAR(180) NULL, settlement_by INT NULL, cleared_by INT NULL,
 checked_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(source_type,source_id), INDEX(account_id,state),
 FOREIGN KEY(account_id) REFERENCES merchant_payout_accounts(id),
 FOREIGN KEY(assignment_id) REFERENCES merchant_payout_assignments(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS merchant_payout_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, public_ref CHAR(32) NOT NULL UNIQUE,
 account_id BIGINT UNSIGNED NOT NULL, requested_by INT NOT NULL,
 request_key CHAR(64) NOT NULL UNIQUE, amount_cents BIGINT NOT NULL,
 destination_id BIGINT UNSIGNED NOT NULL, destination_cipher TEXT NOT NULL,
 destination_label VARCHAR(200) NOT NULL, state VARCHAR(20) NOT NULL DEFAULT 'submitted',
 approved_by INT NULL, transfer_by INT NULL, reconciled_by INT NULL,
 transfer_reference VARCHAR(180) NULL UNIQUE, transfer_evidence VARCHAR(500) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(account_id) REFERENCES merchant_payout_accounts(id),
 FOREIGN KEY(destination_id) REFERENCES merchant_payout_destinations(id), INDEX(account_id,state,created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS merchant_payout_allocations (
 request_id BIGINT UNSIGNED NOT NULL, source_id BIGINT UNSIGNED NOT NULL,
 amount_cents BIGINT NOT NULL, PRIMARY KEY(request_id,source_id),
 FOREIGN KEY(request_id) REFERENCES merchant_payout_requests(id),
 FOREIGN KEY(source_id) REFERENCES merchant_payout_sources(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS merchant_payout_ledger (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, account_id BIGINT UNSIGNED NOT NULL,
 source_id BIGINT UNSIGNED NULL, request_id BIGINT UNSIGNED NULL,
 event_key VARCHAR(150) NOT NULL UNIQUE, amount_cents BIGINT NOT NULL,
 entry_type VARCHAR(24) NOT NULL, actor_id INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(account_id) REFERENCES merchant_payout_accounts(id),
 FOREIGN KEY(source_id) REFERENCES merchant_payout_sources(id),
 FOREIGN KEY(request_id) REFERENCES merchant_payout_requests(id), INDEX(account_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS merchant_payout_audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, account_id BIGINT UNSIGNED NULL,
 actor_id INT NOT NULL, action VARCHAR(40) NOT NULL, details TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(account_id,id)
) ENGINE=InnoDB;
SET @seed_merchant_payouts = (SELECT COUNT(*)=0 FROM permissions WHERE module='Merchant Payouts');
INSERT IGNORE INTO permissions(name,description,module) VALUES
 ('view_merchant_payouts','View Own Merchant Payouts and Statements','Merchant Payouts'),
 ('request_merchant_payouts','Request Withdrawals for Explicitly Owned Funds','Merchant Payouts'),
 ('configure_merchant_payouts','Configure Payout Ownership Destinations and Limits','Merchant Payouts'),
 ('reconcile_merchant_funds','Reconcile Settled Online Funds for Payout','Merchant Payouts'),
 ('review_merchant_payouts','Approve or Reject Merchant Withdrawals','Merchant Payouts'),
 ('disburse_merchant_payouts','Record and Independently Reconcile Disbursements','Merchant Payouts');
-- New permissions only: safe to rerun without restoring revoked grants.
-- Grants are intentionally NOT assigned to Admin, Manager or Cashier roles.
INSERT IGNORE INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
 WHERE LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-',''))='superadmin'
 AND p.module='Merchant Payouts' AND @seed_merchant_payouts=1;
