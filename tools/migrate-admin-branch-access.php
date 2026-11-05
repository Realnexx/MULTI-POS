<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!in_array('--apply',$argv,true)) exit("Use --apply to install Admin branch assignments.\n");
session_save_path(__DIR__.'/../scratch');
require_once __DIR__.'/../config/db.php';
$firstInstall=$conn->query("SHOW TABLES LIKE 'admin_branch_access'")->num_rows===0;
$conn->query("CREATE TABLE IF NOT EXISTS admin_branch_access(user_id INT NOT NULL,branch_id INT NOT NULL,PRIMARY KEY(user_id,branch_id),KEY(branch_id)) ENGINE=InnoDB");
// Preserve explicit assignments only; never give every Admin every branch.
$admin="SELECT DISTINCT ur.user_id FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-',''))='admin'";
if($firstInstall) $conn->query("INSERT IGNORE INTO admin_branch_access(user_id,branch_id) SELECT u.id,u.branch_id FROM users u WHERE u.deleted_at IS NULL AND u.branch_id IS NOT NULL AND u.id IN ($admin)");
if($firstInstall) $conn->query("INSERT IGNORE INTO admin_branch_access(user_id,branch_id) SELECT b.manager_id,b.id FROM branches b WHERE b.manager_id IS NOT NULL AND b.manager_id IN ($admin)");
echo "Admin branch assignments installed. Existing primary and branch-manager assignments preserved. Unassigned Admins remain blocked.\n";
