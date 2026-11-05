<?php
require_once __DIR__.'/CustomerCredit.php';require_once __DIR__.'/CashShift.php';
class SplitPayment {
    private static $settling=null;
    public static function ready(){return (bool)RecipeInventory::rows("SHOW TABLES LIKE 'split_orders'");}
    public static function active($actor){if(!self::ready())return null;return RecipeInventory::rows("SELECT * FROM split_orders WHERE actor_id=? AND state IN ('pending','review') ORDER BY id DESC LIMIT 1",'i',[$actor])[0]??null;}
    public static function owned($id){$o=RecipeInventory::rows('SELECT * FROM split_orders WHERE id=?','i',[$id])[0]??null;if(!$o || (int)$o['actor_id']!==(int)($_SESSION['user']['id']??0))throw new DomainException('This payment plan belongs to another cashier.');User::assert_branch($o['branch_id']);return $o;}
    public static function context(){return self::$settling;}
    public static function allows($key,$actor,$branch){$o=self::$settling;return $o && $o['request_key']===$key && (int)$o['actor_id']===(int)$actor && (int)$o['branch_id']===(int)$branch;}
    public static function money($c){return number_format($c/100,2,'.','');}
    public static function start($input){
        CustomerCredit::permission('use_split_payments');if(!self::ready())throw new DomainException('Install the split payments migration.');
        $actor=(int)$_SESSION['user']['id'];$branch=RecipeInventory::branch(($input['purpose']??'sale')==='repayment'?($input['branch_id']??null):($_SESSION['pos_branch_id']??null));$key=(string)($input['request_key']??'');if(!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Invalid checkout key. Reload and retry.');
        if($active=self::active($actor))return self::summary($active);
        if($prior=RecipeInventory::rows('SELECT * FROM split_orders WHERE request_key=?','s',[$key])[0]??null){self::owned($prior['id']);return self::summary($prior);}
        require_once __DIR__.'/PosQrPayment.php';if(PosQrPayment::active($actor))throw new DomainException('Complete or cancel the existing QR Ph payment first.');
        $cash=CheckoutPolicy::cents((string)($input['cash']??'0'));$qr=CheckoutPolicy::cents((string)($input['qr']??'0'));$credit=CheckoutPolicy::cents((string)($input['credit']??'0'));$account=(int)($input['account_id']??0);$purpose=$input['purpose']??'sale';
        if(!in_array($purpose,['sale','repayment'],true)||($qr>0&&$qr<100))throw new DomainException('QR Ph portions must be at least PHP 1.00.');
        if($purpose==='repayment'){CustomerCredit::permission('record_credit_repayments');if($credit)throw new DomainException('Debt cannot be repaid using new credit.');}
        if($credit)CustomerCredit::permission('charge_customer_credit');
        return RecipeInventory::atomic(function()use($actor,$branch,$key,$cash,$qr,$credit,$account,$purpose,$input){
            RecipeInventory::rows('SELECT id FROM users WHERE id=? FOR UPDATE','i',[$actor]);if($active=self::active($actor))return self::summary($active);
            $shift=CashShift::context($actor,$branch,CashShift::posIntegrated());$items=[];$quotes=[];$needs=[];$ids=[];
            if($purpose==='sale'){
                if(!hash_equals($_SESSION['pos_checkout_key']??'',$key))throw new DomainException('The cart changed. Reload before starting split payment.');
                foreach($_SESSION['pos_cart']??[] as $item)$items[]=['product_id'=>(int)($item['product_id']??$item['id']),'quantity'=>$item['quantity'],'modifiers'=>$item['modifiers']??[]];if(!$items)throw new DomainException('Cart is empty.');
                $quotes=Promotion::posQuotes($_SESSION['pos_cart'],$branch);foreach($quotes as $q){foreach($q['needs'] as $id=>$qty)$needs[$id]=($needs[$id]??0)+$qty;$ids=array_merge($ids,[$q['product']['id']],array_keys($q['needs']),$q['lock_ids']??[]);}RecipeInventory::lockProducts($ids);
                $promo=['code'=>$_SESSION['pos_promo_code']??'','customer_id'=>$_SESSION['pos_promo_customer']??null,'approval_id'=>$_SESSION['pos_discount_approval']??null];$discount=(string)($_SESSION['pos_discount']??'0');
                $f=Promotion::financial(Promotion::posQuotes($_SESSION['pos_cart'],$branch),$branch,'pos',$promo['customer_id'],$promo['code'],$discount,false,$actor,$promo['approval_id']);$total=$f['total_cents'];
                if(isset($_SESSION['pos_expected_total'])&&(int)$_SESSION['pos_expected_total']!==$total)throw new DomainException('The cart total changed. Reload before paying.');$promo['expected_total']=$total;
                $snapshot=['items'=>$items,'discount'=>$discount,'order_type'=>$_SESSION['pos_order_type']??'Dine-in','promo'=>$promo,'config_ids'=>array_values(array_unique(array_map('intval',$ids))),'needs'=>$needs];
            }else{
                $a=CustomerCredit::account($account,true);if((int)$a['owner_id']!==CustomerCredit::owner($branch))throw new DomainException('Repayments must be recorded in the customer business.');$total=$cash+$qr;
                // Serialize concurrent debt collections using a temporary pending order reservation.
                $pending=0;foreach(RecipeInventory::rows("SELECT total_cents FROM split_orders WHERE account_id=? AND purpose='repayment' AND state IN ('pending','review') FOR UPDATE",'i',[$account]) as $pendingOrder)$pending+=(int)$pendingOrder['total_cents'];
                if($total>CustomerCredit::totals($account)['debt']-$pending)throw new DomainException('Repayment exceeds unreserved outstanding debt.');$snapshot=['items'=>[],'needs'=>[],'config_ids'=>[]];
            }
            if($total<=0 || $cash+$qr+$credit!==$total)throw new DomainException('Cash, QR Ph and credit allocations must equal the order total exactly.');
            RecipeInventory::query('INSERT INTO split_orders(request_key,actor_id,branch_id,shift_id,purpose,account_id,total_cents,cash_cents,qr_cents,credit_cents,snapshot) VALUES(?,?,?,?,?,?,?,?,?,?,?)','siiisiiiiis',[$key,$actor,$branch,$shift['id']??null,$purpose,$account?:null,$total,$cash,$qr,$credit,json_encode($snapshot,JSON_THROW_ON_ERROR)]);$id=(int)$GLOBALS['conn']->insert_id;
            if($credit)CustomerCredit::reserve($account,$id,$branch,$credit);
            if(!$cash)RecipeInventory::query('UPDATE split_orders SET cash_confirmed=1 WHERE id=?','i',[$id]);
            if(!$qr)RecipeInventory::query('UPDATE split_orders SET qr_confirmed=1 WHERE id=?','i',[$id]);
            CustomerCredit::audit(['id'=>$account?:null,'owner_id'=>$account?CustomerCredit::account($account)['owner_id']:0],'payment_plan_created',['order'=>$id,'cash'=>$cash,'qr'=>$qr,'credit'=>$credit]);
            // Without QR, no network wait: confirm cash and settle atomically in one request.
            if(!$qr){if($cash && empty($input['cash_received']))throw new DomainException('Confirm the allocated cash has been received.');if($cash)self::confirmCashLocked(self::owned($id));self::finish($id);}
            return self::summary(self::owned($id));
        });
    }
    public static function qrSpec($id){$o=self::owned($id);if($o['state']!=='pending'||!$o['qr_cents'])throw new DomainException('This plan cannot start a QR payment.');return $o;}
    public static function attachQr($id,$qrId){RecipeInventory::query('UPDATE split_orders SET qr_payment_id=? WHERE id=? AND (qr_payment_id IS NULL OR qr_payment_id=?)','iii',[$qrId,$id,$qrId]);}
    public static function confirmCash($id){$o=self::owned($id);if($o['qr_payment_id'])return PaymentSecurity::lock($o['qr_payment_id'],function()use($id){return self::confirmCashTransaction($id);});return self::confirmCashTransaction($id);}
    private static function confirmCashTransaction($id){return RecipeInventory::atomic(function()use($id){self::owned($id);$o=RecipeInventory::rows('SELECT * FROM split_orders WHERE id=? FOR UPDATE','i',[$id])[0];if($o['state']==='complete')return self::summary($o);if($o['state']!=='pending')throw new DomainException('This payment plan needs reconciliation.');self::confirmCashLocked($o);if($o['qr_confirmed']){
                // Re-enter verified QR settlement so the provider context remains authoritative.
                if($o['qr_payment_id'])return null;
                self::finish($id);
            }return self::summary(self::owned($id));});}
    private static function confirmCashLocked($o){if($o['cash_confirmed']||!$o['cash_cents'])return;$shift=CashShift::context((int)$o['actor_id'],(int)$o['branch_id'],CashShift::posIntegrated());if(($shift?(int)$shift['id']:null)!==($o['shift_id']?(int)$o['shift_id']:null))throw new DomainException('Use the original cashier shift to collect this payment.');$entry=null;
        if($shift){RecipeInventory::query("INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,actor_id,reason) VALUES(?,'cash_in',?,'Cash',?,?)",'isis',[$shift['id'],self::money($o['cash_cents']),$o['actor_id'],'Cash received for payment plan #'.$o['id']]);$entry=(int)$GLOBALS['conn']->insert_id;}
        RecipeInventory::query('UPDATE split_orders SET cash_confirmed=1,cash_entry_id=? WHERE id=?','ii',[$entry,$o['id']]);
    }
    public static function receivedQr($qr){$snapshot=json_decode($qr['snapshot'],true);$id=(int)($snapshot['split_id']??0);$o=self::owned($id);if((int)$o['qr_payment_id']!==(int)$qr['id'] || (int)$o['qr_cents']!==(int)$qr['amount_cents'])throw new DomainException('Split QR amount or reference mismatch.');RecipeInventory::query('UPDATE split_orders SET qr_confirmed=1 WHERE id=?','i',[$id]);if(!$o['cash_confirmed'])return null;return self::finish($id);}
    public static function finish($id){
        $o=RecipeInventory::rows('SELECT * FROM split_orders WHERE id=? FOR UPDATE','i',[$id])[0];self::owned($id);if($o['state']==='complete')return $o['sale_id']?(int)$o['sale_id']:0;if(!$o['cash_confirmed']||!$o['qr_confirmed'])throw new DomainException('Every payment portion must be confirmed before completion.');
        if($o['qr_cents'] && (!class_exists('PosQrPayment',false)||!PosQrPayment::allowsCheckout($o['request_key'],$o['actor_id'],$o['branch_id'])))throw new DomainException('Verified QR settlement context is required.');
        self::$settling=$o;try{
            if($o['purpose']==='repayment'){CustomerCredit::repay($o);self::repaymentLedger($o);$sale=null;}
            else{$s=json_decode($o['snapshot'],true);$sale=RecipeInventory::checkout((int)$o['actor_id'],(int)$o['branch_id'],$s['items'],$s['discount'],self::money($o['total_cents']),$o['credit_cents']===$o['total_cents']?'Credit':'Split',$s['order_type'],$o['request_key'],CashShift::posIntegrated(),$s['promo']);
                RecipeInventory::query('UPDATE sales SET amount_tendered=?,change_amount=0 WHERE id=?','si',[self::money($o['cash_cents']+$o['qr_cents']),$sale]);
                foreach(['Cash'=>$o['cash_cents'],'QR Ph'=>$o['qr_cents'],'Credit'=>$o['credit_cents']] as $method=>$amount)if($amount)RecipeInventory::query('INSERT INTO sale_payment_parts(sale_id,method,amount_cents,reference) VALUES(?,?,?,?)','isis',[$sale,$method,$amount,$method==='QR Ph'?'posqr:'.$o['qr_payment_id']:null]);
                if($o['credit_cents'])CustomerCredit::charge($o,$sale);
                $receipt=CheckoutPolicy::forSale($sale);unset($receipt['number']);$receipt['payment_parts']=self::parts($sale);$receipt['credit_account_id']=$o['account_id'];RecipeInventory::query('UPDATE sale_receipts SET snapshot=? WHERE sale_id=?','si',[json_encode($receipt,JSON_THROW_ON_ERROR),$sale]);
            }
            RecipeInventory::query("UPDATE split_orders SET state='complete',sale_id=?,completed_at=NOW() WHERE id=?",'ii',[$sale,$id]);return $sale?:0;
        }finally{self::$settling=null;}
    }
    public static function recordSale($shift,$sale){$o=self::$settling;if(!$o)return false;if($o['cash_entry_id'])RecipeInventory::query("UPDATE cash_drawer_entries SET kind='cash_sale',sale_id=?,reason=? WHERE id=?",'isi',[$sale,'Cash portion of sale #'.$sale,$o['cash_entry_id']]);if($shift && $o['qr_cents'])RecipeInventory::query("INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,sale_id,actor_id,reason) VALUES(?,'electronic_sale',?,'QR Ph',?,?,?)",'isiis',[$shift['id'],self::money($o['qr_cents']),$sale,$o['actor_id'],'QR portion of sale #'.$sale]);return true;}
    private static function repaymentLedger($o){if($o['cash_entry_id'])RecipeInventory::query("UPDATE cash_drawer_entries SET kind='credit_repayment_cash',reason=? WHERE id=?",'si',['Customer credit repayment #'.$o['id'],$o['cash_entry_id']]);if($o['shift_id'] && $o['qr_cents'])RecipeInventory::query("INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,actor_id,reason) VALUES(?,'credit_repayment_qr',?,'QR Ph',?,?)",'isis',[$o['shift_id'],self::money($o['qr_cents']),$o['actor_id'],'Credit repayment #'.$o['id']]);}
    public static function cancel($id){$o=self::owned($id);if($o['state']==='cancelled')return self::summary($o);if($o['state']==='complete'||$o['qr_confirmed'])throw new DomainException('Payment has been received. Complete the remaining portion or reconcile a refund.');if($o['cash_confirmed']&&$o['cash_cents'])CustomerCredit::permission('refund_sales');if($o['qr_payment_id']){$r=PosQrPayment::cancel($o['qr_payment_id']);if(!in_array($r['state'],['cancelled','expired'],true))throw new DomainException('QR payment was received or is unresolved. Check status before cancelling.');}self::cancelledQr($id);return self::summary(self::owned($id));}
    public static function cancelledQr($id){RecipeInventory::atomic(function()use($id){$o=RecipeInventory::rows('SELECT * FROM split_orders WHERE id=? FOR UPDATE','i',[$id])[0];if($o['state']==='cancelled')return;if($o['qr_confirmed']||$o['state']==='complete')throw new DomainException('Cannot cancel a received split payment.');
            if($o['cash_confirmed'] && $o['cash_cents']>0){RecipeInventory::query("UPDATE split_orders SET state='review' WHERE id=?",'i',[$id]);return;}
            RecipeInventory::query('DELETE FROM credit_holds WHERE order_id=?','i',[$id]);RecipeInventory::query("UPDATE split_orders SET state='cancelled' WHERE id=?",'i',[$id]);
        });}
    public static function returnCash($id){
        CustomerCredit::permission('refund_sales');return RecipeInventory::atomic(function()use($id){
            self::owned($id);$o=RecipeInventory::rows('SELECT * FROM split_orders WHERE id=? FOR UPDATE','i',[$id])[0];
            if($o['state']!=='review'||$o['qr_confirmed']||!$o['cash_confirmed']||!$o['cash_cents'])throw new DomainException('No cancelled cash portion is awaiting return.');
            $shift=CashShift::context((int)$o['actor_id'],(int)$o['branch_id'],$o['shift_id']!==null);
            if(($shift?(int)$shift['id']:null)!==($o['shift_id']?(int)$o['shift_id']:null))throw new DomainException('Return cash using the original drawer.');
            if($shift){
                if(CashShift::detail($shift['id'])['totals']['expected_cents']<$o['cash_cents'])throw new DomainException('Insufficient drawer cash.');
                RecipeInventory::query("INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,actor_id,reason) VALUES(?,'cash_out',?,'Cash',?,?)",'isis',[$shift['id'],self::money(-$o['cash_cents']),$o['actor_id'],'Returned cash for cancelled plan #'.$id]);
            }
            CustomerCredit::audit(['id'=>$o['account_id'],'owner_id'=>$o['account_id']?CustomerCredit::account($o['account_id'])['owner_id']:0],'cash_portion_returned',['order'=>$id,'cents'=>$o['cash_cents']]);
            RecipeInventory::query('DELETE FROM credit_holds WHERE order_id=?','i',[$id]);RecipeInventory::query("UPDATE split_orders SET state='cancelled' WHERE id=?",'i',[$id]);return self::summary(self::owned($id));
        });
    }
    public static function parts($sale){return self::ready()?RecipeInventory::rows('SELECT method,amount_cents,reference FROM sale_payment_parts WHERE sale_id=? ORDER BY method','i',[$sale]):[];}
    public static function refundCashCollection($id,$password,$reason){
        CustomerCredit::permission('refund_sales');CustomerCredit::permission('reverse_customer_credit');$actor=(int)$_SESSION['user']['id'];PaymentSecurity::limit('refund',$actor);
        $user=User::find_by_id($actor);if(!is_string($password)||strlen($password)>1024||!password_verify($password,$user['password']))throw new DomainException('Confirm your current password to reverse a collection.');
        if(!is_string($reason)||strlen(trim($reason))<5||strlen($reason)>500)throw new DomainException('Explain the collection reversal in 5–500 characters.');
        return RecipeInventory::atomic(function()use($id,$actor,$reason){
            $o=RecipeInventory::rows('SELECT * FROM split_orders WHERE id=? FOR UPDATE','i',[$id])[0]??null;
            if(!$o||$o['purpose']!=='repayment'||$o['qr_cents']||$o['state']!=='complete')throw new DomainException('Only a completed cash-only debt collection can be reversed here.');
            User::assert_branch($o['branch_id']);$a=CustomerCredit::account($o['account_id'],true);$shift=CashShift::context($actor,(int)$o['branch_id'],$o['shift_id']!==null);
            if($shift && CashShift::detail($shift['id'])['totals']['expected_cents']<$o['cash_cents'])throw new DomainException('Insufficient drawer cash to return the collection.');
            $rep=RecipeInventory::rows("SELECT * FROM credit_repayments WHERE order_id=? AND status='received' FOR UPDATE",'i',[$id])[0]??null;if(!$rep)throw new DomainException('Collection already reversed.');
            foreach(RecipeInventory::rows('SELECT * FROM credit_allocations WHERE repayment_id=? ORDER BY invoice_id FOR UPDATE','i',[$rep['id']]) as $allocation)RecipeInventory::query('UPDATE credit_invoices SET balance_cents=balance_cents+?,paid_at=NULL WHERE id=?','ii',[$allocation['amount_cents'],$allocation['invoice_id']]);
            if($shift)RecipeInventory::query("INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,actor_id,reason) VALUES(?,'credit_repayment_cash',?,'Cash',?,?)",'isis',[$shift['id'],self::money(-$o['cash_cents']),$actor,'Reversed credit collection #'.$id]);
            RecipeInventory::query("UPDATE credit_repayments SET status='refunded' WHERE id=?",'i',[$rep['id']]);RecipeInventory::query("UPDATE split_orders SET state='refunded' WHERE id=?",'i',[$id]);CustomerCredit::audit($a,'cash_collection_reversed',['order'=>$id,'reason'=>$reason,'cents'=>$o['cash_cents']]);
        });
    }
    public static function refundCollectionOrPending($qr,$actor){
        if(!self::ready())return;
        $o=RecipeInventory::rows('SELECT * FROM split_orders WHERE qr_payment_id=? FOR UPDATE','i',[$qr['id']])[0]??null;
        if(!$o || $o['sale_id'])return;
        User::assert_branch($o['branch_id']);if($o['state']==='refunded')return;
        $shift=CashShift::context($actor,(int)$o['branch_id'],$o['shift_id']!==null);
        if($shift && $o['cash_confirmed'] && $o['cash_cents']>CashShift::detail($shift['id'])['totals']['expected_cents'])throw new DomainException('Insufficient drawer cash to return the cash portion.');
        if($o['purpose']==='repayment' && $o['state']==='complete'){
            CustomerCredit::permission('reverse_customer_credit');$account=CustomerCredit::account($o['account_id'],true);
            $rep=RecipeInventory::rows('SELECT * FROM credit_repayments WHERE order_id=? FOR UPDATE','i',[$o['id']])[0]??null;
            if(!$rep || $rep['status']!=='received')throw new DomainException('The debt collection needs administrator reconciliation.');
            foreach(RecipeInventory::rows('SELECT * FROM credit_allocations WHERE repayment_id=? ORDER BY invoice_id FOR UPDATE','i',[$rep['id']]) as $allocation)RecipeInventory::query('UPDATE credit_invoices SET balance_cents=balance_cents+?,paid_at=NULL WHERE id=?','ii',[$allocation['amount_cents'],$allocation['invoice_id']]);
            RecipeInventory::query("UPDATE credit_repayments SET status='refunded' WHERE id=?",'i',[$rep['id']]);
            CustomerCredit::audit($account,'repayment_refunded',['order'=>$o['id'],'cents'=>$o['total_cents']]);
        }
        if($shift){
            if($o['cash_confirmed'] && $o['cash_cents'])RecipeInventory::query("INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,actor_id,reason) VALUES(?,?,?,'Cash',?,?)",'issis',[$shift['id'],$o['purpose']==='repayment' && $o['state']==='complete'?'credit_repayment_cash':'cash_out',self::money(-$o['cash_cents']),$actor,'Cash returned on payment plan refund #'.$o['id']]);
            if($o['purpose']==='repayment' && $o['state']==='complete')RecipeInventory::query("INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,actor_id,reason) VALUES(?,'credit_repayment_qr',?,'QR Ph',?,?)",'isis',[$shift['id'],self::money(-$o['qr_cents']),$actor,'Reversed QR credit collection #'.$o['id']]);
        }
        RecipeInventory::query('DELETE FROM credit_holds WHERE order_id=?','i',[$o['id']]);RecipeInventory::query("UPDATE split_orders SET state='refunded' WHERE id=?",'i',[$o['id']]);
    }
    public static function refund($sale,$gatewayConfirmed=false){
        if(!self::ready())return false;
        $o=RecipeInventory::rows('SELECT * FROM split_orders WHERE sale_id=? FOR UPDATE','i',[$sale['id']])[0]??null;if(!$o)return false;
        User::assert_branch($o['branch_id']);CustomerCredit::permission('refund_sales');
        if($o['qr_cents']&&!$gatewayConfirmed)throw new DomainException('Refund the QR portion through PayMongo first, then reconcile the full refund in Payment Security.');
        if($o['state']==='refunded')return true;if($o['state']!=='complete')throw new DomainException('Only a completed split sale can be refunded.');
        if($o['credit_cents']){
            CustomerCredit::permission('reverse_customer_credit');$a=CustomerCredit::account($o['account_id'],true);
            $invoice=RecipeInventory::rows('SELECT * FROM credit_invoices WHERE sale_id=? FOR UPDATE','i',[$sale['id']])[0]??null;
            if(!$invoice || (int)$invoice['balance_cents']!==(int)$invoice['amount_cents'])throw new DomainException('This credit invoice already has repayments. Reconcile those collections separately before refunding the original sale.');
            RecipeInventory::query('UPDATE credit_invoices SET balance_cents=0,paid_at=NULL WHERE id=?','i',[$invoice['id']]);CustomerCredit::audit($a,'credit_invoice_reversed',['sale'=>$sale['id'],'cents'=>$invoice['amount_cents']]);
        }
        $tracked=$o['shift_id']!==null;$shift=CashShift::context((int)$_SESSION['user']['id'],(int)$o['branch_id'],$tracked);
        if($shift && $o['cash_cents']>CashShift::detail($shift['id'])['totals']['expected_cents'])throw new DomainException('The drawer has insufficient cash for the cash portion refund.');
        if($shift)foreach(['Cash'=>$o['cash_cents'],'QR Ph'=>$o['qr_cents']] as $method=>$amount)if($amount)RecipeInventory::query('INSERT INTO cash_drawer_entries(shift_id,kind,amount,payment_method,sale_id,actor_id,reason) VALUES(?,?,?,?,?,?,?)','isssiis',[$shift['id'],$method==='Cash'?'cash_refund':'electronic_refund',self::money(-$amount),$method,$sale['id'],$_SESSION['user']['id'],'Split refund for sale #'.$sale['id']]);
        RecipeInventory::query("UPDATE split_orders SET state='refunded' WHERE id=?",'i',[$o['id']]);return true;
    }
    public static function summary($o){return ['id'=>(int)$o['id'],'request_key'=>$o['request_key'],'state'=>$o['state'],'purpose'=>$o['purpose'],'total'=>self::money($o['total_cents']),'cash'=>self::money($o['cash_cents']),'qr'=>self::money($o['qr_cents']),'credit'=>self::money($o['credit_cents']),'cash_confirmed'=>(bool)$o['cash_confirmed'],'qr_confirmed'=>(bool)$o['qr_confirmed'],'account_id'=>$o['account_id']?(int)$o['account_id']:null,'qr_payment_id'=>$o['qr_payment_id']?(int)$o['qr_payment_id']:null,'sale_id'=>$o['sale_id']?(int)$o['sale_id']:null];}
}
