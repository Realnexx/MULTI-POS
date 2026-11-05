CREATE TABLE IF NOT EXISTS credit_business_branches(branch_id INT PRIMARY KEY,owner_id INT NOT NULL,INDEX(owner_id)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_accounts(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,owner_id INT NOT NULL,user_id INT NULL,
 name VARCHAR(150) NOT NULL,email VARCHAR(254) NULL,phone VARCHAR(40) NULL,
 limit_cents BIGINT NOT NULL DEFAULT 0,status VARCHAR(16) NOT NULL DEFAULT 'disabled',terms_days INT NOT NULL DEFAULT 30,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,last_increase_at DATETIME NULL,
 UNIQUE KEY credit_email(owner_id,email),UNIQUE KEY credit_phone(owner_id,phone),UNIQUE KEY credit_user(owner_id,user_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS split_orders(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,request_key CHAR(32) NOT NULL UNIQUE,actor_id INT NOT NULL,branch_id INT NOT NULL,
 shift_id BIGINT UNSIGNED NULL,purpose VARCHAR(16) NOT NULL DEFAULT 'sale',account_id BIGINT UNSIGNED NULL,
 total_cents BIGINT NOT NULL,cash_cents BIGINT NOT NULL,qr_cents BIGINT NOT NULL,credit_cents BIGINT NOT NULL,
 cash_confirmed TINYINT NOT NULL DEFAULT 0,qr_confirmed TINYINT NOT NULL DEFAULT 0,
 cash_entry_id BIGINT UNSIGNED NULL,qr_payment_id BIGINT UNSIGNED NULL UNIQUE,sale_id INT NULL UNIQUE,
 state VARCHAR(24) NOT NULL DEFAULT 'pending',snapshot LONGTEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,completed_at DATETIME NULL,INDEX(actor_id,state),INDEX(account_id,state)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_holds(order_id BIGINT UNSIGNED PRIMARY KEY,account_id BIGINT UNSIGNED NOT NULL,amount_cents BIGINT NOT NULL,INDEX(account_id)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_invoices(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,account_id BIGINT UNSIGNED NOT NULL,branch_id INT NOT NULL,sale_id INT NOT NULL UNIQUE,
 amount_cents BIGINT NOT NULL,balance_cents BIGINT NOT NULL,due_at DATE NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,paid_at DATETIME NULL,
 INDEX(account_id,balance_cents,due_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_repayments(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL UNIQUE,account_id BIGINT UNSIGNED NOT NULL,branch_id INT NOT NULL,
 amount_cents BIGINT NOT NULL,status VARCHAR(16) NOT NULL DEFAULT 'received',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_allocations(repayment_id BIGINT UNSIGNED NOT NULL,invoice_id BIGINT UNSIGNED NOT NULL,amount_cents BIGINT NOT NULL,PRIMARY KEY(repayment_id,invoice_id)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_audit(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,account_id BIGINT UNSIGNED NULL,owner_id INT NOT NULL,actor_id INT NULL,event VARCHAR(60) NOT NULL,details TEXT NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX(account_id,id)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_policies(owner_id INT PRIMARY KEY,min_repayments INT NOT NULL DEFAULT 3,min_age_days INT NOT NULL DEFAULT 30,cooldown_days INT NOT NULL DEFAULT 30,increase_percent INT NOT NULL DEFAULT 10,max_limit_cents BIGINT NOT NULL DEFAULT 1000000,auto_increase TINYINT NOT NULL DEFAULT 0) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS credit_limit_reviews(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,account_id BIGINT UNSIGNED NOT NULL,old_limit BIGINT NOT NULL,proposed_limit BIGINT NOT NULL,status VARCHAR(16) NOT NULL DEFAULT 'pending',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,decided_by INT NULL,INDEX(account_id,status)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS sale_payment_parts(sale_id INT NOT NULL,method VARCHAR(20) NOT NULL,amount_cents BIGINT NOT NULL,reference VARCHAR(100) NULL,PRIMARY KEY(sale_id,method)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS split_credit_migrations(name VARCHAR(100) PRIMARY KEY);
SET @credit_sql=IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='credit_repayments' AND column_name='status')=0,'ALTER TABLE credit_repayments ADD COLUMN status VARCHAR(16) NOT NULL DEFAULT ''received''','SELECT 1');
PREPARE credit_stmt FROM @credit_sql; EXECUTE credit_stmt; DEALLOCATE PREPARE credit_stmt;
SET @credit_seed=NOT EXISTS(SELECT 1 FROM split_credit_migrations WHERE name='permissions-v1');
INSERT IGNORE INTO permissions(name,description,module) VALUES
('view_customer_credit','View Customer Credit Accounts and Statements','Customer Credit'),
('create_credit_customers','Create and Link Customer Credit Profiles','Customer Credit'),
('charge_customer_credit','Charge Sales to Approved Customer Credit','Customer Credit'),
('record_credit_repayments','Record Cash and Verified QR Ph Credit Repayments','Customer Credit'),
('manage_credit_limits','Approve Credit Limits and Freeze Accounts','Customer Credit'),
('manage_credit_policy','Manage Credit Limit Growth Policies','Customer Credit'),
('export_customer_credit','Export Customer Credit Statements','Customer Credit'),
('reverse_customer_credit','Reverse Credit Charges on Refunded Sales','Customer Credit'),
('use_split_payments','Accept Split Cash QR Ph and Credit Payments','POS');
INSERT IGNORE INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r JOIN permissions p ON (p.module='Customer Credit' OR p.name='use_split_payments')
 WHERE @credit_seed AND LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-','')) IN ('admin','superadmin');
INSERT IGNORE INTO role_permissions(role_id,permission_id)
 SELECT rp.role_id,p.id FROM role_permissions rp JOIN permissions oldp ON oldp.id=rp.permission_id AND oldp.name='access_pos'
 JOIN permissions p ON p.name='use_split_payments' WHERE @credit_seed;
INSERT IGNORE INTO split_credit_migrations(name) VALUES('permissions-v1');
