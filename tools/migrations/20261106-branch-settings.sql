CREATE TABLE IF NOT EXISTS branch_settings (
 branch_id INT NOT NULL, setting_key VARCHAR(100) NOT NULL, setting_value TEXT NOT NULL,
 category VARCHAR(30) NOT NULL, updated_by INT NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(branch_id,setting_key)
) ENGINE=InnoDB;
INSERT IGNORE INTO permissions(name,description,module) VALUES
 ('manage_branch_profile','Configure Own Branch Store Profile','Branch Settings'),
 ('manage_branch_financial','Configure Own Branch Tax and Discount Rules','Branch Settings'),
 ('manage_branch_pos','Configure Own Branch Receipt Text','Branch Settings');
-- No automatic Admin grants. Superadmin assigns each section through Roles.
