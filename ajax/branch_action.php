<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Branch.php';
require_once __DIR__ . '/../models/ActivityLog.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
require_once __DIR__ . '/../middleware/access_policy.php';
authorize_action('branch_action', $action);

if ($action === 'list') {
    $branches = Branch::for_current_user(false);
    $stats = Branch::get_stats();
    if(!User::is_superadmin($_SESSION['user']['id'])) { $stats=['total'=>count($branches),'active'=>count(array_filter($branches,static function($b){return $b['status']==='Active';})),'offline'=>count(array_filter($branches,static function($b){return $b['status']!=='Active';})),'regions'=>count($branches),'top_performing'=>'Assigned branches']; }
    foreach ($branches as &$b) {
        $b['full_image_url'] = get_branch_image($b['image_url'], $b['id']);
        $b['manager_name'] = $b['manager_name'] ?? 'Unassigned';
    }
    echo json_encode([
        'success' => true, 
        'data' => $branches,
        'stats' => $stats
    ]);
    exit;
}

if ($action === 'get') {
    $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
    $branch = Branch::find_by_id($id);
    if ($branch) {
        $branch['full_image_url'] = get_branch_image($branch['image_url'], $branch['id']);
    }
    echo json_encode(['success' => (bool)$branch, 'data' => $branch]);
    exit;
}

if ($action === 'overview') {
    require_once __DIR__.'/../models/BranchOverview.php';
    try { echo json_encode(['success'=>true,'data'=>BranchOverview::load($_GET['id'] ?? '',$_GET['from'] ?? null,$_GET['to'] ?? null)]); }
    catch(DomainException $error){http_response_code(422);echo json_encode(['success'=>false,'message'=>$error->getMessage()]);}
    catch(Throwable $error){error_log('Branch overview: '.$error->getMessage());http_response_code(500);echo json_encode(['success'=>false,'message'=>'Unable to load the branch overview. Please try again.']);}
    exit;
}

if ($action === 'get_managers') {
    $managers = Branch::get_potential_managers();
    if(!User::is_superadmin($_SESSION['user']['id'])) $managers=array_values(array_filter($managers,static function($u){return User::can_manage_user($_SESSION['user']['id'],$u['id']);}));
    echo json_encode(['success' => true, 'data' => $managers]);
    exit;
}

if ($action === 'get_staff') {
    $branch_id = intval($_GET['branch_id'] ?? 0);
    User::assert_branch($branch_id);
    $potential = Branch::get_potential_staff();
    if(!User::is_superadmin($_SESSION['user']['id'])) $potential=array_values(array_filter($potential,static function($u){return User::can_manage_user($_SESSION['user']['id'],$u['id']);}));
    $assigned = Branch::get_assigned_users($branch_id);
    echo json_encode(['success' => true, 'potential' => $potential, 'assigned' => $assigned]);
    exit;
}

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Active');
    $manager_id = !empty($_POST['manager_id']) ? intval($_POST['manager_id']) : null;
    if (!User::is_superadmin($_SESSION['user']['id']) && $manager_id) access_denied('Create your branch first, then assign authorized staff.');
    $staff_ids = isset($_POST['staff_ids']) ? $_POST['staff_ids'] : [];
    if(!User::is_superadmin($_SESSION['user']['id']) && $staff_ids) access_denied('Create your branch first, then assign authorized staff.');
    
    $data = [
        'name' => $name,
        'address' => $address,
        'phone' => $phone,
        'status' => $status,
        'manager_id' => $manager_id
    ];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $targetDir = __DIR__ . '/../assets/img/branches/';
        if (!file_exists($targetDir)) mkdir($targetDir, 0755, true);
        
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetDir . $filename)) {
            $data['image_url'] = 'assets/img/branches/' . $filename;
        }
    }

    $new_id = Branch::create($data);
    if ($new_id) {
        if (!empty($staff_ids)) {
            Branch::assign_users($new_id, $staff_ids);
        }
        ActivityLog::log('Branch Created', "Created branch '{$name}' (ID: {$new_id})");
        echo json_encode(['success' => true, 'message' => 'New branch established and personnel transitioned successfully.', 'branch_id' => $new_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to establish new branch']);
    }
    exit;
}

if ($action === 'validate_delete') {
    echo json_encode(['success'=>true,'data'=>Branch::deletion_validation($_GET['id'] ?? 0)]);
    exit;
}

if ($action === 'delete') {
    $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
    $branch = Branch::find_by_id($id);
    $branch_name = $branch ? $branch['name'] : "ID {$id}";
    if (Branch::delete($id)) {
        ActivityLog::log('Branch Deleted', "Deleted branch '{$branch_name}' (ID: {$id})");
        echo json_encode(['success' => true, 'message' => 'Branch decommissioned successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'This branch has linked records and cannot be deleted. Set its status to Offline instead.', 'validation'=>Branch::deletion_validation($id)]);
    }
    exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['branch_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Active');
    $manager_id = !empty($_POST['manager_id']) ? intval($_POST['manager_id']) : null;
    if (!User::is_superadmin($_SESSION['user']['id'])) { $existing=Branch::find_by_id((int)($_POST['branch_id']??0)); if ($manager_id !== ($existing['manager_id'] ? (int)$existing['manager_id'] : null)) access_denied('Only Superadmin can reassign branch managers.'); }
    $staff_ids = isset($_POST['staff_ids']) ? $_POST['staff_ids'] : [];
    
    $data = [
        'name' => $name,
        'address' => $address,
        'phone' => $phone,
        'status' => $status,
        'manager_id' => $manager_id
    ];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $targetDir = __DIR__ . '/../assets/img/branches/';
        if (!file_exists($targetDir)) mkdir($targetDir, 0755, true);
        
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetDir . $filename)) {
            $data['image_url'] = 'assets/img/branches/' . $filename;
        }
    }

    if (Branch::update($id, $data)) {
        Branch::assign_users($id, $staff_ids);
        ActivityLog::log('Branch Updated', "Updated branch '{$name}' (ID: {$id})");
        echo json_encode(['success' => true, 'message' => 'Operational changes saved and staff redeployed successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update branch']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
