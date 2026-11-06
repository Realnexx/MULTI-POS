<?php
class BranchSettingsController {
 public function index(){
  require_permission('manage_settings');enforce_csrf();$actor=(int)$_SESSION['user']['id'];
  if(!User::access_context($actor)['admin'])access_denied('Admin role required.');
  require_once __DIR__.'/../models/RecipeInventory.php';require_once __DIR__.'/../models/Branch.php';
  $branches=Branch::for_current_user(false);$branch=User::scoped_branch($_POST['branch_id']??$_GET['branch_id']??null);User::assert_branch($branch);
  $sections=['profile'=>'manage_branch_profile','financial'=>'manage_branch_financial','pos'=>'manage_branch_pos','paymongo'=>'view_branch_payment_settings','appearance'=>'manage_branch_appearance','security'=>'manage_branch_security','backup'=>'export_branch_settings','password'=>'change_own_settings_password'];
  $allowedSections=array_filter($sections,static function($permission)use($actor){return User::has_permission($actor,$permission);});
  $section=$_POST['section']??$_GET['section']??(array_key_first($allowedSections)??'');
  if($section==='backup' && isset($_GET['download']) && isset($allowedSections['backup'])){
   header('Content-Type: application/json');header('Content-Disposition: attachment; filename="branch-settings.json"');header('Cache-Control: no-store');
   echo json_encode(['branch'=>Branch::find_by_id($branch),'settings'=>RecipeInventory::rows('SELECT setting_key,setting_value,category FROM branch_settings WHERE branch_id=?','i',[$branch])],JSON_PRETTY_PRINT);return;
  }
  if($_SERVER['REQUEST_METHOD']==='POST'){
   if(!isset($allowedSections[$section]))access_denied('Superadmin has not granted permission to configure this section.');
   try{
    if($section==='password'||$section==='security'){
     require_once __DIR__.'/../models/AuthSecurity.php';
     if(AuthSecurity::consume('branch-settings-reauth',(string)$actor,5,900))throw new DomainException('Too many attempts. Try again in 15 minutes.');
     if(!password_verify($_POST['current_password']??'',User::find_by_id($actor)['password']))throw new DomainException('Current password is incorrect.');
     if($section==='password'){
      if(($_POST['new_password']??'')!==($_POST['confirm_password']??''))throw new DomainException('Password confirmation does not match.');
      User::update_password($actor,$_POST['new_password']??'');
     }else{require_once __DIR__.'/../models/SystemPolicy.php';SystemPolicy::setPin($actor,$_POST['pin']??'');}
     set_flash('success','Your account security was updated.');redirect('?route=admin/settings&section='.$section);return;
    }
    if(in_array($section,['paymongo','backup'],true))throw new DomainException('This section does not accept configuration changes.');
    $values=[];
    if($section==='profile'){
     foreach(['name'=>100,'address'=>500,'phone'=>40] as $key=>$max){if(!is_string($_POST[$key]??null)||mb_strlen(trim($_POST[$key]))>$max)throw new DomainException('Invalid branch profile.');$values[$key]=trim($_POST[$key]);}if(!$values['name'])throw new DomainException('Branch name is required.');
    }elseif($section==='financial'){
     foreach(['tax_rate','service_charge','discount_max_percent'] as $key){$v=$_POST[$key]??'';if(!is_string($v)||!preg_match('/^[0-9]{1,3}([.][0-9]{1,2})?$/D',$v)||(float)$v>100)throw new DomainException('Rates must be between 0 and 100 with at most two decimal places.');$values[$key]=$v;}
     foreach(['tax_enabled','service_charge_enabled','discount_enabled'] as $key)$values[$key]=empty($_POST[$key])?'0':'1';
     $values['tax_mode']=$_POST['tax_mode']??'';if(!in_array($values['tax_mode'],['inclusive','exclusive'],true))throw new DomainException('Choose a valid tax mode.');
    }elseif($section==='appearance'){
     foreach(['primary_color','secondary_color'] as $key){$v=$_POST[$key]??'';if(!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v))throw new DomainException('Choose valid colors.');$values[$key]=$v;}
    }else{foreach(['receipt_header','receipt_footer'] as $key){$v=$_POST[$key]??'';if(!is_string($v)||mb_strlen($v)>300)throw new DomainException('Receipt text must be at most 300 characters.');$values[$key]=$v;}}
    RecipeInventory::atomic(function()use($values,$section,$branch,$actor){User::assert_branch($branch);
     if($section==='profile')RecipeInventory::query('UPDATE branches SET name=?,address=?,phone=? WHERE id=?','sssi',[$values['name'],$values['address'],$values['phone'],$branch]);
     else foreach($values as $key=>$value)RecipeInventory::query('INSERT INTO branch_settings(branch_id,setting_key,setting_value,category,updated_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)','isssi',[$branch,$key,$value,$section,$actor]);
    });ActivityLog::log('Branch Settings Updated','Updated '.$section.' for assigned branch #'.$branch);set_flash('success','Selected branch settings updated.');
   }catch(DomainException $e){set_flash('danger',$e->getMessage());}
   redirect('?route=admin/settings&branch_id='.$branch.'&section='.rawurlencode($section));return;
  }
  $profile=Branch::find_by_id($branch);require __DIR__.'/../views/modules/branch_settings.php';
 }
}
