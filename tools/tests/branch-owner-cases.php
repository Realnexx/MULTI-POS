<?php
require_once $workspace.'/models/Branch.php';require_once $workspace.'/models/User.php';
$conn->query("CREATE TABLE IF NOT EXISTS admin_branch_access(user_id INT NOT NULL,branch_id INT NOT NULL,PRIMARY KEY(user_id,branch_id)) ENGINE=InnoDB");
$conn->query("INSERT INTO roles(id,name) VALUES(7201,'Admin')");
$conn->query("INSERT INTO users(id,name,email,password,branch_id) VALUES(7201,'New owner','ownerfixture@invalid.local','unused',NULL),(7202,'Other owner','otherowner@invalid.local','unused',NULL)");
$conn->query('INSERT INTO user_roles(user_id,role_id) VALUES(7201,7201),(7202,7201)');
$conn->query("INSERT IGNORE INTO permissions(name,description,module) VALUES('manage_branches','Manage branches','Branches')");
$conn->query("INSERT INTO role_permissions(role_id,permission_id) SELECT 7201,id FROM permissions WHERE name='manage_branches'");
$_SESSION['user']=['id'=>7201];$id=Branch::create(['name'=>'Owner first branch','address'=>'Fixture address','phone'=>'09123456789','status'=>'Active']);
check(User::can_access_branch(7201,$id),'new branch assigned to creator');
check((int)User::find_by_id(7201)['branch_id']===$id,'first branch becomes owner primary branch');
check(count(Branch::for_current_user(false))===1,'created branch appears in scoped list');
check(!User::can_access_branch(7202,$id),'another admin cannot access new branch');
check(!User::can_access_branch(7201,1),'new owner cannot access existing unrelated branch');

require_once $workspace.'/models/CustomerCredit.php';
check(CustomerCredit::owner($id)===7201,'credit ownership automatically resolves to the branch Admin');
check(CustomerCredit::owner($id)===7201,'automatic credit ownership is idempotent');
$conn->query("INSERT INTO admin_branch_access(user_id,branch_id) VALUES(7202,$id)");
check(CustomerCredit::owner($id)===7201,'existing credit ownership cannot be overwritten by another assigned Admin');

$conn->multi_query(file_get_contents($root.'/tools/migrations/20261106-branch-settings.sql'));do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result());
require_once $workspace.'/models/CheckoutPolicy.php';
Setting::set('tax_enabled','0','financial');Setting::set('service_charge_enabled','0','financial');
RecipeInventory::query("INSERT INTO branch_settings(branch_id,setting_key,setting_value,category,updated_by) VALUES(?,'tax_enabled','1','financial',7201),(?,'tax_rate','10','financial',7201)",'ii',[$id,$id]);
$a=CheckoutPolicy::calculate(10000,10000,'0',$id);$b=CheckoutPolicy::calculate(10000,10000,'0',1);
check($a['tax_cents']===1000&&$b['tax_cents']===0,'branch tax override cannot affect another branch');
check(Setting::get('tax_enabled')==='0','branch override preserves global settings');
