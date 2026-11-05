-- Run after 20261105-pos-qrph.sql. Safe to import again in phpMyAdmin.
CREATE TABLE IF NOT EXISTS auth_rate_limits (bucket CHAR(64) PRIMARY KEY,attempts INT UNSIGNED NOT NULL DEFAULT 0,expires_at DATETIME NOT NULL,INDEX(expires_at)) ENGINE=InnoDB;
SET @payment_sql=IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='pos_qr_payments' AND column_name='webhook_cipher')=0,'ALTER TABLE pos_qr_payments ADD COLUMN webhook_cipher TEXT NULL','SELECT 1');
PREPARE payment_stmt FROM @payment_sql; EXECUTE payment_stmt; DEALLOCATE PREPARE payment_stmt;
CREATE TABLE IF NOT EXISTS payment_audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, payment_id BIGINT UNSIGNED NULL,
 actor_id INT NULL, branch_id INT NULL, event VARCHAR(60) NOT NULL,
 details TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(payment_id,id), INDEX(branch_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_alerts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, payment_id BIGINT UNSIGNED NOT NULL,
 kind VARCHAR(60) NOT NULL, occurrences INT NOT NULL DEFAULT 1,
 first_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 resolved_at DATETIME NULL, UNIQUE KEY payment_alert(payment_id,kind)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_webhook_events (
 event_key CHAR(64) PRIMARY KEY, provider_event VARCHAR(100) NOT NULL,
 payment_id BIGINT UNSIGNED NOT NULL, event_type VARCHAR(60) NOT NULL, body_hash CHAR(64) NOT NULL,
 processed_at DATETIME NULL, received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(processed_at,received_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_stock_reservations (
 payment_id BIGINT UNSIGNED NOT NULL, product_id INT NOT NULL, branch_id INT NOT NULL,
 quantity BIGINT NOT NULL, PRIMARY KEY(payment_id,product_id), INDEX(product_id,branch_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_refund_checks (
 payment_id BIGINT UNSIGNED PRIMARY KEY, provider_ref VARCHAR(100) NOT NULL UNIQUE,
 amount_cents BIGINT NOT NULL, actor_id INT NOT NULL, verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_merchant_branches (
 merchant_key CHAR(64) NOT NULL, branch_id INT NOT NULL,
 PRIMARY KEY(merchant_key,branch_id)
) ENGINE=InnoDB;
INSERT IGNORE INTO permissions(name,description,module) VALUES
 ('view_payment_security','View Payment Security, Alerts and Audit History in Accessible Branches','Payments'),
 ('reconcile_payments','Verify and Reconcile Payments in Accessible Branches','Payments'),
 ('reconcile_payment_refunds','Reconcile Provider-Confirmed Full Refunds with Password Reauthentication','Payments');
-- New grants are seeded once; rerunning never restores revoked permissions.
CREATE TABLE IF NOT EXISTS payment_security_migrations (name VARCHAR(100) PRIMARY KEY);
SET @payment_seed=NOT EXISTS(SELECT 1 FROM payment_security_migrations WHERE name='permissions-v1');
INSERT IGNORE INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r JOIN permissions p ON p.name IN ('view_payment_security','reconcile_payments','reconcile_payment_refunds')
 WHERE @payment_seed AND LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-','')) IN ('superadmin','admin');
INSERT IGNORE INTO payment_security_migrations(name) VALUES('permissions-v1');
