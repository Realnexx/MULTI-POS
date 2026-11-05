-- Import into the existing POS database using phpMyAdmin.
-- Existing assignments are seeded on FIRST installation only.
SET @admin_branch_first_install = (
 SELECT COUNT(*) = 0 FROM information_schema.tables
 WHERE table_schema = DATABASE() AND table_name = 'admin_branch_access'
);
CREATE TABLE IF NOT EXISTS admin_branch_access (
 user_id INT NOT NULL,
 branch_id INT NOT NULL,
 PRIMARY KEY (user_id, branch_id),
 KEY (branch_id)
) ENGINE=InnoDB;
INSERT IGNORE INTO admin_branch_access (user_id, branch_id)
 SELECT u.id, u.branch_id FROM users u
 WHERE @admin_branch_first_install = 1
 AND u.deleted_at IS NULL AND u.branch_id IS NOT NULL
 AND EXISTS (
  SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id
  WHERE ur.user_id=u.id
  AND LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-',''))='admin'
 );
INSERT IGNORE INTO admin_branch_access (user_id, branch_id)
 SELECT b.manager_id, b.id FROM branches b
 WHERE @admin_branch_first_install = 1 AND b.manager_id IS NOT NULL
 AND EXISTS (
  SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id
  WHERE ur.user_id=b.manager_id
  AND LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-',''))='admin'
 );
