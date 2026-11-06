<?php
require_once __DIR__.'/User.php';require_once __DIR__.'/RecipeInventory.php';require_once __DIR__.'/CheckoutPolicy.php';
class CustomerCreditValidation extends DomainException {
    public $fieldErrors;
    public function __construct(array $errors){$this->fieldErrors=$errors;parent::__construct(reset($errors));}
}
class CustomerCredit {
    public static function ready(){return (int)RecipeInventory::rows("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('credit_accounts','credit_business_branches','credit_holds','credit_invoices','credit_repayments','credit_allocations','credit_audit','credit_policies','credit_limit_reviews','sale_payment_parts','split_orders')")[0]['n']===11;}
    public static function permission($name){if(!User::has_permission($_SESSION['user']['id']??0,$name))throw new DomainException('Permission required: '.$name);}
    public static function owner($branch){
        User::assert_branch($branch);
        return RecipeInventory::atomic(function()use($branch){
            RecipeInventory::rows('SELECT id FROM branches WHERE id=? FOR UPDATE','i',[$branch]);
            $r=RecipeInventory::rows('SELECT owner_id FROM credit_business_branches WHERE branch_id=?','i',[$branch])[0]??null;
            if($r)return (int)$r['owner_id'];
            // Resolve from explicit Admin branch assignments, never from whichever staff member opens the page.
            $owners=RecipeInventory::rows("SELECT DISTINCT u.id FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.deleted_at IS NULL AND LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-',''))='admin' AND (u.branch_id=? OR EXISTS(SELECT 1 FROM admin_branch_access a WHERE a.user_id=u.id AND a.branch_id=?))",'ii',[$branch,$branch]);
            if(count($owners)!==1)throw new DomainException('This branch needs one unambiguous Admin owner. Superadmin must resolve its branch assignments.');
            $owner=(int)$owners[0]['id'];
            RecipeInventory::query('INSERT INTO credit_business_branches(branch_id,owner_id) VALUES(?,?)','ii',[$branch,$owner]);
            self::audit(['owner_id'=>$owner],'business_branch_assigned',['branch_id'=>$branch,'automatic'=>true]);
            return $owner;
        });
    }
    public static function scope($owner){$ctx=User::access_context($_SESSION['user']['id']??0);if($ctx['global'])return;foreach($ctx['branch_ids'] as $branch)if(RecipeInventory::rows('SELECT branch_id FROM credit_business_branches WHERE branch_id=? AND owner_id=?','ii',[$branch,$owner]))return;throw new DomainException('This customer belongs to another business.');}
    public static function account($id,$lock=false){$a=RecipeInventory::rows('SELECT * FROM credit_accounts WHERE id=?'.($lock?' FOR UPDATE':''),'i',[$id])[0]??null;if(!$a)throw new DomainException('Customer credit account not found.');self::scope($a['owner_id']);return $a;}
    public static function audit($a,$event,$details=[]){RecipeInventory::query('INSERT INTO credit_audit(account_id,owner_id,actor_id,event,details) VALUES(?,?,?,?,?)','iiiss',[$a['id']??null,$a['owner_id'],$_SESSION['user']['id']??null,$event,json_encode($details,JSON_THROW_ON_ERROR)]);}
    public static function canConfigureOwnership(){return User::is_product_branch_admin($_SESSION['user']['id']??0) && User::has_permission($_SESSION['user']['id']??0,'manage_credit_policy');}
    public static function bind($branch,$owner){
        if(!self::canConfigureOwnership())throw new DomainException('Admin role and Manage Credit Policy permission are required.');
        $actor=(int)($_SESSION['user']['id']??0);$super=User::is_superadmin($actor);
        if(!$super && (int)$owner!==$actor)throw new DomainException('Admins may configure credit ownership only for themselves.');
        $ctx=User::access_context($owner);if(!$ctx['global'] && (!$ctx['admin'] || !User::can_access_branch($owner,$branch)))throw new DomainException('Choose an Admin assigned to this branch or a Superadmin.');User::assert_branch($branch);
        RecipeInventory::atomic(function()use($branch,$owner,$super){RecipeInventory::rows('SELECT id FROM branches WHERE id=? FOR UPDATE','i',[$branch]);$old=RecipeInventory::rows('SELECT * FROM credit_business_branches WHERE branch_id=? FOR UPDATE','i',[$branch])[0]??null;
            if(!$super && $old && (int)$old['owner_id']!==$owner)throw new DomainException('This branch already belongs to another credit business. Contact Superadmin.');
            if($old && (int)$old['owner_id']!==$owner && (RecipeInventory::rows('SELECT id FROM credit_invoices WHERE branch_id=? LIMIT 1','i',[$branch]) || RecipeInventory::rows('SELECT id FROM split_orders WHERE branch_id=? LIMIT 1','i',[$branch])))throw new DomainException('This branch has financial history. Ownership must be migrated explicitly.');
            RecipeInventory::query('INSERT INTO credit_business_branches(branch_id,owner_id) VALUES(?,?) ON DUPLICATE KEY UPDATE owner_id=VALUES(owner_id)','ii',[$branch,$owner]);self::audit(['owner_id'=>$owner],'business_branch_assigned',['branch_id'=>$branch]);
        });
    }
    public static function normalizeProfile($name,$email,$phone,$parts=null){
        $errors=[];$email=is_string($email)?strtolower(trim($email)):'';$phone=is_string($phone)?trim($phone):'';
        if($parts!==null){
            $clean=[];foreach(['firstname'=>'First name','middlename'=>'Middle name','lastname'=>'Last name'] as $key=>$label){$value=is_string($parts[$key]??null)?preg_replace('/\s+/u',' ',trim($parts[$key])):'';
                if(($key!=='middlename' && $value==='') || ($value!=='' && (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M} .’'\-]*$/u",$value)||mb_strlen($value)>70)))$errors[$key]='Enter a valid '.$label.'.';$clean[$key]=$value;
            }
            $suffix=is_string($parts['suffix']??null)?trim($parts['suffix']):'';if(!in_array($suffix,['','Jr.','Sr.','II','III','IV','V','VI'],true))$errors['suffix']='Select a valid suffix.';
            $name=implode(' ',array_filter([$clean['firstname'],$clean['middlename'],$clean['lastname'],$suffix],static function($v){return $v!=='';}));
        }else $name=is_string($name)?preg_replace('/\s+/u',' ',trim($name)):'';
        if(!$name || mb_strlen($name)>150 || preg_match('/[<>\x00-\x1F]/u',$name))$errors['name']='Enter a full customer name of up to 150 characters.';
        if($email!=='' && (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)))$errors['email']='Enter a valid email address, such as name@example.com.';
        if($phone!==''){
            $phone=preg_replace('/[\s()\-]/','',$phone);
            if(!preg_match('/^\+?[0-9]{7,15}$/D',$phone))$errors['phone']='Enter 7–15 digits. A plus sign is allowed only at the start for a country code.';
            elseif(preg_match('/^\+?639[0-9]{9}$/D',$phone))$phone='0'.substr(ltrim($phone,'+'),2);
        }
        if($email===''&&$phone===''){$errors['email']='Provide an email address or phone number.';$errors['phone']='Provide a phone number or email address.';}
        if($errors)throw new CustomerCreditValidation($errors);
        return ['name'=>$name,'email'=>$email,'phone'=>$phone];
    }
    public static function create($branch,$name,$email,$phone,$userId=0,$parts=null){
        self::permission('create_credit_customers');$owner=self::owner($branch);$profile=self::normalizeProfile($name,$email,$phone,$parts);$name=$profile['name'];$email=$profile['email'];$phone=$profile['phone'];
        return RecipeInventory::atomic(function()use($owner,$name,$email,$phone,$userId){
            RecipeInventory::rows('SELECT id FROM users WHERE id=? FOR UPDATE','i',[$owner]);$linked=null;
            // Match only existing customer identities; no login/password or staff roles are created.
            if($email){$u=User::find_by_email($email);if($u){$linked=(int)$u['id'];$savedName=trim(implode(' ',array_filter([$u['firstname']??'', $u['middlename']??'', $u['lastname']??'', $u['extname']??''])));$name=$savedName!==''?$savedName:$u['name'];}}
            if($userId && $linked!==(int)$userId)throw new DomainException('The selected customer account must match the entered email.');
            $matches=RecipeInventory::rows("SELECT * FROM credit_accounts WHERE owner_id=? AND ((?<>'' AND email=?) OR (?<>'' AND phone=?) OR (? IS NOT NULL AND user_id=?)) FOR UPDATE",'issssii',[$owner,$email,$email,$phone,$phone,$linked,$linked]);
            if(count($matches)>1)throw new DomainException('Email and phone match different profiles. Resolve the duplicate before proceeding.');
            if($matches){$existing=$matches[0];if($email && $existing['email'] && $email!==$existing['email'])throw new DomainException('This phone is registered to a different email. Open the existing profile for review.');
                if($linked && !$existing['user_id'] && $email===$existing['email']){RecipeInventory::query('UPDATE credit_accounts SET user_id=? WHERE id=?','ii',[$linked,$existing['id']]);self::audit($existing,'customer_login_linked',['user_id'=>$linked]);}
                return (int)$existing['id'];}

            RecipeInventory::query('INSERT INTO credit_accounts(owner_id,user_id,name,email,phone) VALUES(?,?,?,?,?)','iisss',[$owner,$linked,$name,$email?:null,$phone?:null]);$id=(int)$GLOBALS['conn']->insert_id;self::audit(['id'=>$id,'owner_id'=>$owner],'profile_created',['linked_user'=>$linked]);return $id;
        });
    }
    public static function totals($id){
        $a=self::account($id,true);$debt=0;$overdue=0;
        foreach(RecipeInventory::rows('SELECT balance_cents,due_at,CURDATE() today FROM credit_invoices WHERE account_id=? FOR UPDATE','i',[$id]) as $invoice){$debt+=(int)$invoice['balance_cents'];if($invoice['balance_cents']>0 && $invoice['due_at']<$invoice['today'])$overdue++;}
        $holds=0;foreach(RecipeInventory::rows('SELECT amount_cents FROM credit_holds WHERE account_id=? FOR UPDATE','i',[$id]) as $h)$holds+=(int)$h['amount_cents'];
        return ['debt'=>$debt,'held'=>$holds,'available'=>max(0,(int)$a['limit_cents']-$debt-$holds),'overdue'=>$overdue];
    }
    public static function reserve($account,$order,$branch,$amount){self::permission('charge_customer_credit');$a=self::account($account,true);if((int)$a['owner_id']!==self::owner($branch))throw new DomainException('Customer credit belongs to another business.');$t=self::totals($account);if($a['status']!=='active'||$t['overdue']||$amount>$t['available'])throw new DomainException('Credit is disabled, overdue or exceeds the available limit.');RecipeInventory::query('INSERT INTO credit_holds(order_id,account_id,amount_cents) VALUES(?,?,?)','iii',[$order,$account,$amount]);self::audit($a,'credit_reserved',['order'=>$order,'cents'=>$amount]);}
    public static function charge($order,$sale){$a=self::account($order['account_id'],true);$hold=RecipeInventory::rows('SELECT * FROM credit_holds WHERE order_id=? FOR UPDATE','i',[$order['id']])[0]??null;if(!$hold || (int)$hold['amount_cents']!==(int)$order['credit_cents'])throw new DomainException('Credit reservation is missing.');RecipeInventory::query('INSERT INTO credit_invoices(account_id,branch_id,sale_id,amount_cents,balance_cents,due_at) VALUES(?,?,?,?,?,DATE_ADD(CURDATE(),INTERVAL ? DAY))','iiiiii',[$a['id'],$order['branch_id'],$sale,$order['credit_cents'],$order['credit_cents'],$a['terms_days']]);RecipeInventory::query('DELETE FROM credit_holds WHERE order_id=?','i',[$order['id']]);self::audit($a,'credit_charged',['sale'=>$sale,'cents'=>$order['credit_cents']]);}
    public static function repay($order){$a=self::account($order['account_id'],true);$amount=(int)$order['total_cents'];if($amount>self::totals($a['id'])['debt'])throw new DomainException('Repayment exceeds the current outstanding debt.');RecipeInventory::query('INSERT INTO credit_repayments(order_id,account_id,branch_id,amount_cents) VALUES(?,?,?,?)','iiii',[$order['id'],$a['id'],$order['branch_id'],$amount]);$rep=(int)$GLOBALS['conn']->insert_id;foreach(RecipeInventory::rows('SELECT * FROM credit_invoices WHERE account_id=? AND balance_cents>0 ORDER BY due_at,id FOR UPDATE','i',[$a['id']]) as $invoice){$take=min($amount,(int)$invoice['balance_cents']);if(!$take)break;RecipeInventory::query('INSERT INTO credit_allocations(repayment_id,invoice_id,amount_cents) VALUES(?,?,?)','iii',[$rep,$invoice['id'],$take]);RecipeInventory::query('UPDATE credit_invoices SET balance_cents=balance_cents-?,paid_at=IF(balance_cents=0,NOW(),NULL) WHERE id=?','ii',[$take,$invoice['id']]);$amount-=$take;}self::audit($a,'repayment_received',['order'=>$order['id'],'cents'=>$order['total_cents']]);self::evaluate($a['id']);}
    public static function setLimit($id,$limit,$status,$days,$reason){
        self::permission('manage_credit_limits');$errors=[];
        try{$limit=CheckoutPolicy::cents((string)$limit);}catch(DomainException $e){$errors['limit']='Enter a nonnegative amount with at most two decimal places.';}
        $validDays=filter_var($days,FILTER_VALIDATE_INT);
        if(!in_array($status,['active','disabled','frozen'],true))$errors['status']='Choose a valid credit status.';
        if($validDays===false||$validDays<1||$validDays>365)$errors['terms_days']='Enter a whole number from 1 to 365 days.';
        if(mb_strlen(trim($reason))<5||mb_strlen(trim($reason))>500)$errors['reason']='Enter a reason between 5 and 500 characters.';
        if($errors)throw new CustomerCreditValidation($errors);
        $days=$validDays;
        RecipeInventory::atomic(function()use($id,$limit,$status,$days,$reason){
            $a=self::account($id,true);$t=self::totals($id);$policy=self::policy($a['owner_id']);
            if($limit>(int)$policy['max_limit_cents'])throw new CustomerCreditValidation(['limit'=>'Maximum credit limit is PHP '.number_format($policy['max_limit_cents']/100,2).', as set by the business policy.']);
            if($limit<$t['debt']+$t['held'])throw new CustomerCreditValidation(['limit'=>'Limit cannot be lower than outstanding debt and reserved credit (PHP '.number_format(($t['debt']+$t['held'])/100,2).').']);
            RecipeInventory::query('UPDATE credit_accounts SET last_increase_at=IF(? > limit_cents,NOW(),last_increase_at),limit_cents=?,status=?,terms_days=? WHERE id=?','iisii',[$limit,$limit,$status,$days,$id]);self::audit($a,'limit_changed',['old'=>$a['limit_cents'],'new'=>$limit,'status'=>$status,'reason'=>$reason]);
        });
    }
    public static function policy($owner){return RecipeInventory::rows('SELECT * FROM credit_policies WHERE owner_id=?','i',[$owner])[0]??['owner_id'=>$owner,'min_repayments'=>3,'min_age_days'=>30,'cooldown_days'=>30,'increase_percent'=>10,'max_limit_cents'=>1000000,'auto_increase'=>0];}
    public static function savePolicy($owner,$input){self::permission('manage_credit_policy');self::scope($owner);$v=[];foreach(['min_repayments'=>[3,100],'min_age_days'=>[30,3650],'cooldown_days'=>[30,3650],'increase_percent'=>[1,25]] as $key=>$range){$n=filter_var($input[$key]??null,FILTER_VALIDATE_INT);if($n===false||$n<$range[0]||$n>$range[1])throw new DomainException('Invalid credit growth policy.');$v[$key]=$n;}$max=CheckoutPolicy::cents((string)($input['max_limit']??'0'));$auto=!empty($input['auto_increase'])?1:0;RecipeInventory::query('INSERT INTO credit_policies(owner_id,min_repayments,min_age_days,cooldown_days,increase_percent,max_limit_cents,auto_increase) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE min_repayments=VALUES(min_repayments),min_age_days=VALUES(min_age_days),cooldown_days=VALUES(cooldown_days),increase_percent=VALUES(increase_percent),max_limit_cents=VALUES(max_limit_cents),auto_increase=VALUES(auto_increase)','iiiiiii',[$owner,$v['min_repayments'],$v['min_age_days'],$v['cooldown_days'],$v['increase_percent'],$max,$auto]);self::audit(['owner_id'=>$owner],'growth_policy_updated',$v+['max'=>$max,'auto'=>$auto]);}
    private static function eligibleRepayments($id,$after){$count=0;foreach(RecipeInventory::rows('SELECT balance_cents,paid_at,due_at FROM credit_invoices WHERE account_id=? FOR UPDATE','i',[$id]) as $invoice)if((int)$invoice['balance_cents']===0 && $invoice['paid_at'] && substr($invoice['paid_at'],0,10)<=$invoice['due_at'] && (!$after || $invoice['paid_at']>$after))$count++;return $count;}
    public static function evaluate($id){$a=self::account($id,true);$p=self::policy($a['owner_id']);if($a['status']!=='active'||!$a['limit_cents']||self::totals($id)['overdue']||strtotime($a['created_at'])>time()-86400*$p['min_age_days']||($a['last_increase_at']&&strtotime($a['last_increase_at'])>time()-86400*$p['cooldown_days']))return;
        $good=self::eligibleRepayments($id,$a['last_increase_at']);if($good<$p['min_repayments'])return;$new=min((int)$p['max_limit_cents'],(int)$a['limit_cents']+intdiv((int)$a['limit_cents']*(int)$p['increase_percent'],100));if($new<=$a['limit_cents'])return;
        if($p['auto_increase']){RecipeInventory::query('UPDATE credit_accounts SET limit_cents=?,last_increase_at=NOW() WHERE id=?','ii',[$new,$id]);self::audit($a,'automatic_limit_increase',['old'=>$a['limit_cents'],'new'=>$new,'on_time_repayments'=>$good]);}
        elseif(!RecipeInventory::rows("SELECT id FROM credit_limit_reviews WHERE account_id=? AND status='pending'",'i',[$id])){RecipeInventory::query('INSERT INTO credit_limit_reviews(account_id,old_limit,proposed_limit) VALUES(?,?,?)','iii',[$id,$a['limit_cents'],$new]);self::audit($a,'limit_increase_recommended',['proposed'=>$new]);}
    }
    public static function review($id,$approve){self::permission('manage_credit_limits');RecipeInventory::atomic(function()use($id,$approve){$r=RecipeInventory::rows("SELECT * FROM credit_limit_reviews WHERE id=? AND status='pending' FOR UPDATE",'i',[$id])[0]??null;if(!$r)throw new DomainException('Recommendation already reviewed.');$a=self::account($r['account_id'],true);if($approve){$policy=self::policy($a['owner_id']);if(self::eligibleRepayments($a['id'],$a['last_increase_at'])<$policy['min_repayments'] || strtotime($a['created_at'])>time()-86400*$policy['min_age_days'] || ($a['last_increase_at']&&strtotime($a['last_increase_at'])>time()-86400*$policy['cooldown_days']))throw new DomainException('Repayment eligibility changed. Re-evaluate the recommendation.');if((int)$r['proposed_limit']>(int)$policy['max_limit_cents'])throw new DomainException('The growth policy changed. Re-evaluate this recommendation.');if($a['limit_cents']!==$r['old_limit']||self::totals($a['id'])['overdue']||$a['status']!=='active')throw new DomainException('Account changed. Re-evaluate the recommendation.');RecipeInventory::query('UPDATE credit_accounts SET limit_cents=?,last_increase_at=NOW() WHERE id=?','ii',[$r['proposed_limit'],$a['id']]);}RecipeInventory::query('UPDATE credit_limit_reviews SET status=?,decided_by=? WHERE id=?','sii',[$approve?'approved':'rejected',$_SESSION['user']['id'],$id]);self::audit($a,'limit_recommendation_reviewed',['approved'=>$approve,'review'=>$id]);});}
}
