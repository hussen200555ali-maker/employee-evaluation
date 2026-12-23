<?php
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\User;
use App\Models\Role;

/**
 * UserController
 * مسؤول عن إدارة المستخدمين وأدوارهم من قبل مدير النظام.
 */
class UserController extends Controller {

    public function __construct() {
        // البند 7: حارس الوصول قائم على الصلاحيات (data-driven).
        Auth::enforce('users.view');
    }

    protected function json($data = [], $statusCode = 200)
    {
        http_response_code((int)$statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }

    /**
     * عرض صفحة قائمة المستخدمين.
     */
    public function index() {
        $userModel = new User();
        $roleModel = new Role();

        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'status' => trim((string)($_GET['status'] ?? '')),
            'role_id' => (int)($_GET['role_id'] ?? 0),
        ];
        $allowedStatus = ['', 'active', 'suspended'];
        if (!in_array($filters['status'], $allowedStatus, true)) {
            $filters['status'] = '';
        }
        if ($filters['role_id'] < 0) {
            $filters['role_id'] = 0;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = (int)($_GET['per_page'] ?? 20);
        if ($perPage < 5) { $perPage = 20; }
        if ($perPage > 100) { $perPage = 100; }

        $total = $userModel->countAllWithDetails($filters);
        $totalPages = max(1, (int)ceil($total / $perPage));
        if ($page > $totalPages) { $page = $totalPages; }
        $offset = ($page - 1) * $perPage;

        $data = [
            'pageTitle' => 'إدارة المستخدمين',
            'users' => $userModel->getAllWithDetails($filters, $perPage, $offset),
            'roles' => $roleModel->getAll(),
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
            'summary' => $userModel->getUsersSummaryCounts(),
        ];

        $this->view('admin/users/index', $data);
    }

    /**
     * يحدّث دور مستخدم معين.
     * POST /admin/users/update-role
     */
    public function updateRole() {
        Auth::enforce('users.edit');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['role_id'])) {

            $userId = (int)$_POST['user_id'];
            $roleId = (int)$_POST['role_id'];

            $userModel = new \App\Models\User();
            $roleModel = new \App\Models\Role();
            $actorIsAdmin = \App\Core\Auth::isAdmin();

            // لا يسمح للمدير بتغيير دوره بنفسه لمنع قفل الحساب.
            if ($userId === \App\Core\Auth::id()) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_BLOCKED_SELF', $userId, 'users', [
                    'new_role_id' => $roleId,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Flash::set('لا يمكنك تغيير دور حسابك الخاص.', 'warning');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            $targetRole = $roleModel->findById($roleId);
            if (!$targetRole) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $userId, 'users', [
                    'role_id' => (int)$roleId,
                    'reason' => 'invalid_role_or_transaction_failed',
                ]);
                \App\Core\Flash::set('تعذّر تحديث دور المستخدم: الدور المحدد غير موجود.', 'danger');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            $targetIsAdmin = $userModel->isAdminUser($userId);
            $newRoleIsAdmin = ($targetRole->name === 'Admin' && (int)($targetRole->is_system_role ?? 0) === 1);

            // U1-A: مسّ حساب Admin (إسناد/سحب/تغيير) مقصور على Admin النظامي.
            if (($targetIsAdmin || $newRoleIsAdmin) && !$actorIsAdmin) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_BLOCKED_ADMIN_ONLY', $userId, 'users', [
                    'old_is_admin' => $targetIsAdmin,
                    'new_role_id' => $roleId,
                    'new_role_name' => $targetRole->name ?? null,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Flash::set('إسناد/سحب دور مدير النظام مقصور على مدير النظام (Super Admin) فقط.', 'danger');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            // بند 3: منع خفض آخر مدير نظام نشط إلى دور غير إداري.
            if ($userModel->isLastActiveAdmin($userId) && !in_array($roleId, \App\Core\Auth::adminRoleIds(), true)) {
                \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $userId, 'users', [
                    'reason' => 'demote',
                    'new_role_id' => $roleId,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Auth::notifyAdmins(
                    'محاولة خفض آخر مدير نظام',
                    'رُفضت محاولة تغيير دور آخر مدير نظام نشط إلى دور غير إداري.'
                );
                \App\Core\Flash::set('لا يمكن خفض آخر مدير نظام نشط إلى دور غير إداري.', 'danger');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            // جلب الدور القديم قبل التحديث.
            $dbAudit = \App\Core\Database::getInstance();
            $dbAudit->query("SELECT role_id FROM user_roles WHERE user_id = :user_id LIMIT 1");
            $dbAudit->bind(':user_id', $userId);
            $oldRoleRow = $dbAudit->fetch();
            $oldRoleId = $oldRoleRow ? (int)$oldRoleRow->role_id : null;

            try {
                if ($userModel->updateRole($userId, $roleId)) {
                    // U1-B consistency: role/permission change should invalidate active sessions immediately.
                    $userModel->bumpPermissionsVersion($userId);
                    \App\Core\Audit::log('USER_ROLE_UPDATE', $userId, 'users', [
                        'old' => ['role_id' => $oldRoleId],
                        'new' => ['role_id' => (int)$roleId],
                    ]);
                    \App\Core\Flash::set('تم تحديث دور المستخدم بنجاح.', 'success');
                    $this->warnIfSingleActiveAdmin();
                } else {
                    \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $userId, 'users', [
                        'role_id' => (int)$roleId,
                        'reason' => 'invalid_role_or_transaction_failed',
                    ]);
                    \App\Core\Flash::set('تعذّر تحديث دور المستخدم: الدور المحدد غير موجود.', 'danger');
                }
            } catch (\Exception $e) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $userId, 'users', [
                    'role_id' => (int)$roleId,
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }
        }

        header('Location: ' . APP_URL . '/admin/users');
        exit();
    }

    /**
     * يعرض صفحة نموذج إنشاء مستخدم جديد.
     */
    public function create() {
        Auth::enforce('users.create');
        $roleModel = new \App\Models\Role();
        $employeeModel = new \App\Models\Employee();
        $branchModel = new \App\Models\Branch();

        $data = [
            'pageTitle' => 'إضافة مستخدم جديد',
            'roles' => $roleModel->getAll(),
            'employees' => $employeeModel->getUnlinkedEmployees(),
            'branches' => $branchModel->getAll(),
        ];

        $this->view('admin/users/create', $data);
    }

    /**
     * يقوم بمعالجة بيانات الفورم وحفظ المستخدم.
     */
    public function store() {
        Auth::enforce('users.create');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }

        $data = [
            'username' => trim((string)($_POST['username'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'password' => (string)($_POST['password'] ?? ''),
            'password_confirm' => (string)($_POST['password_confirm'] ?? ''),
            'role_id' => (int)($_POST['role_id'] ?? 0),
            'employee_id' => !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null,
        ];

        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            \App\Core\Flash::set('يرجى ملء جميع الحقول الإلزامية.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }

        if ($data['password'] !== $data['password_confirm']) {
            \App\Core\Flash::set('كلمتا المرور غير متطابقتين.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }

        $policy = \App\Core\Auth::validatePasswordPolicy($data['password']);
        if (!$policy['ok']) {
            foreach ($policy['errors'] as $error) {
                \App\Core\Flash::set($error, 'danger');
            }
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }

        $roleGate = new \App\Models\Role();
        $targetRole = $roleGate->findById($data['role_id']);
        if (!$targetRole) {
            \App\Core\Audit::log('USER_CREATE_BLOCKED_INVALID_ROLE', null, 'users', [
                'username' => $data['username'],
                'role_id' => $data['role_id'],
            ]);
            \App\Core\Flash::set('الدور المحدد غير موجود.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }

        $newRoleIsAdmin = ($targetRole->name === 'Admin' && (int)($targetRole->is_system_role ?? 0) === 1);
        if ($newRoleIsAdmin && !\App\Core\Auth::isAdmin()) {
            \App\Core\Audit::log('USER_CREATE_BLOCKED_ADMIN_ONLY', null, 'users', [
                'username' => $data['username'],
                'role_id' => $data['role_id'],
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Flash::set('إسناد دور مدير النظام مقصور على مدير النظام (Super Admin) فقط.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }

        if ($data['employee_id'] !== null) {
            $employeeGate = new \App\Models\Employee();
            if (!$employeeGate->findById($data['employee_id'])) {
                \App\Core\Audit::log('USER_CREATE_BLOCKED_INVALID_EMPLOYEE', null, 'users', [
                    'username' => $data['username'],
                    'employee_id' => $data['employee_id'],
                ]);
                \App\Core\Flash::set('الموظف المحدد غير موجود.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/create');
                exit();
            }

            $dbGate = \App\Core\Database::getInstance();
            $dbGate->query("SELECT id FROM users WHERE employee_id = :emp_id LIMIT 1");
            $dbGate->bind(':emp_id', $data['employee_id']);
            $linkedUser = $dbGate->fetch();
            if ($linkedUser) {
                \App\Core\Audit::log('USER_CREATE_BLOCKED_EMPLOYEE_TAKEN', null, 'users', [
                    'username' => $data['username'],
                    'employee_id' => $data['employee_id'],
                    'linked_user_id' => (int)$linkedUser->id,
                ]);
                \App\Core\Flash::set('هذا الموظف مرتبط بحساب مستخدم آخر.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/create');
                exit();
            }
        }

        $userModel = new \App\Models\User();
        $newUserId = $userModel->createUser($data);

        if ($newUserId) {
            \App\Core\Audit::log('USER_CREATE', $newUserId, 'users', ['username' => $data['username'], 'role_id' => $data['role_id']]);
            \App\Core\Flash::set('تم إنشاء المستخدم الجديد بنجاح.', 'success');
            header('Location: ' . APP_URL . '/admin/users');
        } else {
            \App\Core\Flash::set('فشل إنشاء المستخدم. قد يكون اسم المستخدم أو البريد الإلكتروني مستخدمًا بالفعل.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/create');
        }
        exit();
    }

    /**
     * يقوم بتغيير حالة المستخدم بين 'active' و 'suspended'.
     */
    public function toggleStatus() {
        Auth::enforce('users.edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'طريقة الطلب غير صحيحة.'], 405);
        }

        $json = file_get_contents('php://input');
        $data = json_decode($json);

        if (!isset($data->user_id)) {
            $this->json(['success' => false, 'message' => 'بيانات ناقصة.'], 400);
        }

        $userId = (int)$data->user_id;
        $userModel = new \App\Models\User();

        if ($userId === \App\Core\Auth::id()) {
            $this->json(['success' => false, 'message' => 'لا يمكنك تعليق حسابك الخاص.'], 403);
        }

        // U1-A: مسّ حساب Admin مقصور على Admin النظامي.
        if ($userModel->isAdminUser($userId) && !\App\Core\Auth::isAdmin()) {
            \App\Core\Audit::log('USER_STATUS_TOGGLE_BLOCKED_ADMIN_ONLY', $userId, 'users', [
                'actor_id' => \App\Core\Auth::id(),
            ]);
            $this->json(['success' => false, 'message' => 'إدارة حسابات مدير النظام مقصورة على مدير النظام (Super Admin) فقط.'], 403);
        }

        // بند 3: منع تعليق آخر مدير نظام نشط.
        if ($userModel->isLastActiveAdmin($userId)) {
            \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $userId, 'users', [
                'reason' => 'suspend',
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Auth::notifyAdmins(
                'محاولة تعليق آخر مدير نظام',
                'رُفضت محاولة تعليق آخر مدير نظام نشط.'
            );
            $this->json(['success' => false, 'message' => 'لا يمكن تعليق آخر مدير نظام نشط.'], 403);
        }

        $userBefore = $userModel->findById($userId);
        $oldStatus = $userBefore ? $userBefore->status : null;

        $newStatus = $userModel->toggleStatus($userId);

        if ($newStatus) {
            $action = ($newStatus === 'active') ? 'USER_ACTIVATED' : 'USER_SUSPENDED';
            \App\Core\Audit::log($action, $userId, 'users', [
                'old' => ['status' => $oldStatus],
                'new' => ['status' => $newStatus],
            ]);
            $this->warnIfSingleActiveAdmin();
            $this->json(['success' => true, 'newStatus' => $newStatus, 'message' => 'تم تغيير حالة المستخدم بنجاح.']);
        }

        $this->json(['success' => false, 'message' => 'فشل تغيير حالة المستخدم.'], 500);
    }

    public function edit($id) {
        Auth::enforce('users.edit');
        $userModel = new \App\Models\User();
        $employeeModel = new \App\Models\Employee();
        $branchModel = new \App\Models\Branch();
        $roleModel = new \App\Models\Role();

        $user = $userModel->findById($id);
        if (!$user) {
            return (new \App\Controllers\ErrorController())->notFound();
        }
        if ($userModel->isAdminUser((int)$id) && !\App\Core\Auth::isAdmin()) {
            \App\Core\Flash::set('لا يمكن تعديل حساب مدير النظام إلا بواسطة مدير النظام (Super Admin).', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        $data = [
            'pageTitle' => 'تعديل المستخدم',
            'user' => $user,
            'roles' => $roleModel->getAll(),
            'employees' => $employeeModel->getAvailableEmployeesForUser($user->employee_id),
            'branches' => $branchModel->getAll(),
        ];
        $this->view('admin/users/edit', $data);
    }

    public function update() {
        Auth::enforce('users.edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        $data = [
            'id' => (int)($_POST['id'] ?? 0),
            'username' => trim((string)($_POST['username'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'employee_id' => !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null,
            'password' => (string)($_POST['password'] ?? ''),
        ];

        $userModel = new \App\Models\User();
        $roleModel = new \App\Models\Role();
        $oldUser = $userModel->findById($data['id']);
        if (!$oldUser) {
            return (new \App\Controllers\ErrorController())->notFound();
        }

        $actorIsAdmin = \App\Core\Auth::isAdmin();
        $targetIsAdmin = $userModel->isAdminUser($data['id']);
        if ($targetIsAdmin && !$actorIsAdmin) {
            \App\Core\Audit::log('USER_UPDATE_BLOCKED_ADMIN_ONLY', $data['id'], 'users', [
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Flash::set('تعديل حسابات مدير النظام مقصور على مدير النظام (Super Admin) فقط.', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        if ($data['username'] === '' || $data['email'] === '') {
            \App\Core\Flash::set('يرجى ملء اسم المستخدم والبريد الإلكتروني.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
            exit();
        }

        $oldRoleId = isset($oldUser->role_id) ? (int)$oldUser->role_id : 0;
        $roleIdPosted = array_key_exists('role_id', $_POST) && (string)$_POST['role_id'] !== '';
        $roleId = $roleIdPosted ? (int)$_POST['role_id'] : $oldRoleId;
        $roleChanged = false;
        $newRoleIsAdmin = $targetIsAdmin;
        $targetRole = null;

        if ($roleIdPosted) {
            $targetRole = $roleModel->findById($roleId);
            if (!$targetRole) {
                \App\Core\Audit::log('USER_UPDATE_BLOCKED_INVALID_ROLE', $data['id'], 'users', [
                    'role_id' => $roleId,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Flash::set('الدور المحدد غير صالح.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }

            $newRoleIsAdmin = (($targetRole->name ?? '') === 'Admin' && (int)($targetRole->is_system_role ?? 0) === 1);
            $roleChanged = ($roleId > 0 && $roleId !== $oldRoleId);

            if ($roleChanged && $data['id'] === \App\Core\Auth::id()) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_BLOCKED_SELF', $data['id'], 'users', [
                    'new_role_id' => $roleId,
                    'actor_id' => \App\Core\Auth::id(),
                    'source' => 'users.edit',
                ]);
                \App\Core\Flash::set('لا يمكنك تغيير دورك من هنا.', 'warning');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }

            if (($targetIsAdmin || $newRoleIsAdmin) && !$actorIsAdmin) {
                \App\Core\Audit::log('USER_UPDATE_BLOCKED_ADMIN_ONLY', $data['id'], 'users', [
                    'old_is_admin' => $targetIsAdmin,
                    'new_role_id' => $roleId,
                    'new_role_name' => $targetRole->name ?? null,
                    'actor_id' => \App\Core\Auth::id(),
                    'source' => 'users.edit',
                ]);
                \App\Core\Flash::set('تعيين/سحب دور مدير النظام مقصور على مدير النظام (Super Admin) فقط.', 'danger');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            if ($roleChanged && $userModel->isLastActiveAdmin($data['id']) && !in_array($roleId, \App\Core\Auth::adminRoleIds(), true)) {
                \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $data['id'], 'users', [
                    'reason' => 'demote',
                    'new_role_id' => $roleId,
                    'actor_id' => \App\Core\Auth::id(),
                    'source' => 'users.edit',
                ]);
                \App\Core\Auth::notifyAdmins(
                    'محاولة إزالة آخر مدير نظام',
                    'تم منع محاولة سحب دور مدير نظام من آخر مدير نظام نشط.'
                );
                \App\Core\Flash::set('لا يمكن إزالة دور آخر مدير نظام نشط.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }
        }

        if (!empty($data['password'])) {
            if ($data['password'] !== (string)($_POST['password_confirm'] ?? '')) {
                \App\Core\Flash::set('كلمتا المرور الجديدتان غير متطابقتين.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }
            $policy = \App\Core\Auth::validatePasswordPolicy($data['password']);
            if (!$policy['ok']) {
                foreach ($policy['errors'] as $error) {
                    \App\Core\Flash::set($error, 'danger');
                }
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }
        }

        if ($data['employee_id'] !== null) {
            $employeeGate = new \App\Models\Employee();
            if (!$employeeGate->findById($data['employee_id'])) {
                \App\Core\Audit::log('USER_UPDATE_BLOCKED_INVALID_EMPLOYEE', $data['id'], 'users', [
                    'employee_id' => $data['employee_id'],
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Flash::set('الموظف المحدد غير موجود.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }
            $dbGate = \App\Core\Database::getInstance();
            $dbGate->query("SELECT id FROM users WHERE employee_id = :emp_id AND id <> :uid LIMIT 1");
            $dbGate->bind(':emp_id', $data['employee_id']);
            $dbGate->bind(':uid', $data['id']);
            $linkedUser = $dbGate->fetch();
            if ($linkedUser) {
                \App\Core\Audit::log('USER_UPDATE_BLOCKED_EMPLOYEE_TAKEN', $data['id'], 'users', [
                    'employee_id' => $data['employee_id'],
                    'linked_user_id' => (int)$linkedUser->id,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Flash::set('هذا الموظف مرتبط بحساب مستخدم آخر.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }
        }

        $userUpdated = $userModel->updateUser($data);
        $roleUpdated = false;

        if ($userUpdated && $roleIdPosted && $roleChanged) {
            try {
                $roleUpdated = $userModel->updateRole($data['id'], $roleId);
            } catch (\Throwable $e) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $data['id'], 'users', [
                    'role_id' => $roleId,
                    'error' => $e->getMessage(),
                    'source' => 'users.edit',
                ]);
                \App\Core\Flash::set('تم تحديث بيانات المستخدم لكن فشل تحديث الدور.', 'danger');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }
            if (!$roleUpdated) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $data['id'], 'users', [
                    'role_id' => $roleId,
                    'reason' => 'invalid_role_or_transaction_failed',
                    'source' => 'users.edit',
                ]);
                \App\Core\Flash::set('تم تحديث بيانات المستخدم لكن فشل تحديث الدور (الدور غير صالح).', 'danger');
                header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
                exit();
            }
            $userModel->bumpPermissionsVersion($data['id']);
            \App\Core\Audit::log('USER_ROLE_CHANGED', $data['id'], 'users', [
                'old_role_id' => $oldRoleId ?: null,
                'new_role_id' => $roleId,
                'new_role_name' => $targetRole->name ?? null,
                'actor_id' => \App\Core\Auth::id(),
                'source' => 'users.edit',
            ]);
        }

        if ($userUpdated) {
            $changes = [];
            if ($oldUser->username !== $data['username']) $changes['username'] = ['old' => $oldUser->username, 'new' => $data['username']];
            if ($oldUser->email !== $data['email']) $changes['email'] = ['old' => $oldUser->email, 'new' => $data['email']];
            $oldEmp = $oldUser->employee_id ?? null;
            if ((string)$oldEmp !== (string)$data['employee_id']) $changes['employee_id'] = ['old' => $oldEmp, 'new' => $data['employee_id']];
            if (!empty($data['password'])) $changes['password'] = 'changed';
            if ($roleUpdated) $changes['role_id'] = ['old' => $oldRoleId ?: null, 'new' => $roleId];
            \App\Core\Audit::log('USER_UPDATE', $data['id'], 'users', ['changes' => $changes]);
            if ($roleUpdated) {
                $this->warnIfSingleActiveAdmin();
            }
            \App\Core\Flash::set($roleUpdated ? 'تم تحديث بيانات المستخدم والدور بنجاح.' : 'تم تحديث بيانات المستخدم بنجاح.', 'success');
            header('Location: ' . APP_URL . '/admin/users');
        } else {
            \App\Core\Flash::set('حدث خطأ أثناء تحديث المستخدم.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
        }
        exit();
    }

    public function destroy() {
        Auth::enforce('users.delete');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        $id = (int)($_POST['id'] ?? 0);

        if ($id === \App\Core\Auth::id()) {
            \App\Core\Flash::set('لا يمكنك حذف حسابك الخاص.', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        $userModel = new \App\Models\User();

        if ($userModel->isAdminUser($id) && !\App\Core\Auth::isAdmin()) {
            \App\Core\Audit::log('USER_DELETE_BLOCKED_ADMIN_ONLY', $id, 'users', [
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Flash::set('حذف حسابات مدير النظام مقصور على مدير النظام (Super Admin) فقط.', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        if ($userModel->isLastActiveAdmin($id)) {
            \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $id, 'users', [
                'reason' => 'delete',
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Auth::notifyAdmins(
                'محاولة حذف آخر مدير نظام',
                'رُفضت محاولة حذف آخر مدير نظام نشط. يجب إبقاء مدير نظام نشط واحد على الأقل.'
            );
            \App\Core\Flash::set('لا يمكن حذف آخر مدير نظام نشط.', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        $dbGate = \App\Core\Database::getInstance();
        $dbGate->query("SELECT
                            (SELECT COUNT(*) FROM evaluations WHERE created_by_user_id = :id1) AS evals,
                            (SELECT COUNT(*) FROM evaluation_import_batches WHERE uploaded_by_user_id = :id2) AS batches,
                            (SELECT COUNT(*) FROM report_snapshots WHERE created_by_user_id = :id3) AS snapshots");
        $dbGate->bind(':id1', $id);
        $dbGate->bind(':id2', $id);
        $dbGate->bind(':id3', $id);
        $refs = $dbGate->fetch();
        $evalCount = (int)($refs->evals ?? 0);
        $batchCount = (int)($refs->batches ?? 0);
        $snapshotCount = (int)($refs->snapshots ?? 0);

        if ($evalCount > 0 || $batchCount > 0 || $snapshotCount > 0) {
            $parts = [];
            if ($evalCount > 0) {
                $parts[] = $evalCount === 1 ? 'تقييم واحد' : $evalCount . ' تقييمات';
            }
            if ($batchCount > 0) {
                $parts[] = $batchCount === 1 ? 'دفعة استيراد واحدة' : $batchCount . ' دفعات استيراد';
            }
            if ($snapshotCount > 0) {
                $parts[] = $snapshotCount === 1 ? 'لقطة تقرير واحدة' : $snapshotCount . ' لقطات تقارير';
            }
            \App\Core\Audit::log('USER_DELETE_BLOCKED_REFERENCES', $id, 'users', [
                'evaluations_count'      => $evalCount,
                'import_batches_count'   => $batchCount,
                'report_snapshots_count' => $snapshotCount,
                'actor_id'               => \App\Core\Auth::id(),
            ]);
            \App\Core\Flash::set(
                'لا يمكن حذف المستخدم لارتباطه بـ ' . implode(' و', $parts)
                . '. استخدم التعليق (Suspended) بدلًا من الحذف للحفاظ على السجل التاريخي.',
                'danger'
            );
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        if ($userModel->deleteUser($id)) {
            \App\Core\Audit::log('USER_DELETE', $id, 'users');
            \App\Core\Flash::set('تم حذف المستخدم بنجاح.', 'success');
            $this->warnIfSingleActiveAdmin();
        } else {
            \App\Core\Flash::set('فشل حذف المستخدم.', 'danger');
        }
        header('Location: ' . APP_URL . '/admin/users');
        exit();
    }

    /**
     * إعادة تعيين كلمة مرور مستخدم وإنشاء كلمة مرور عشوائية جديدة.
     */
    public function resetPassword() {
        Auth::enforce('users.edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'طريقة الطلب غير صحيحة.'], 405);
        }

        $json = file_get_contents('php://input');
        $data = json_decode($json);

        if (!isset($data->user_id)) {
            $this->json(['success' => false, 'message' => 'بيانات ناقصة.'], 400);
        }

        $userId = (int)$data->user_id;
        $userModel = new \App\Models\User();

        if ($userId === \App\Core\Auth::id()) {
            $this->json(['success' => false, 'message' => 'لا يمكنك استخدام هذه الميزة على حسابك.'], 403);
        }

        // U1-A: مسّ حساب Admin مقصور على Admin النظامي.
        if ($userModel->isAdminUser($userId) && !\App\Core\Auth::isAdmin()) {
            \App\Core\Audit::log('USER_PASSWORD_RESET_BLOCKED_ADMIN_ONLY', $userId, 'users', [
                'actor_id' => \App\Core\Auth::id(),
            ]);
            $this->json(['success' => false, 'message' => 'إدارة حسابات مدير النظام مقصورة على مدير النظام (Super Admin) فقط.'], 403);
        }

        $newPassword = \App\Core\Auth::generateStrongPassword(12);

        if ($userModel->updatePassword($userId, $newPassword, true)) {
            \App\Core\Audit::log('USER_PASSWORD_RESET', $userId, 'users');
            $this->json([
                'success' => true,
                'newPassword' => $newPassword,
                'message' => 'تم إعادة تعيين كلمة المرور بنجاح. يجب على المستخدم تغييرها عند الدخول التالي.'
            ]);
        }

        $failMsg = !empty($userModel->lastPasswordErrors)
            ? implode(' ', $userModel->lastPasswordErrors)
            : 'فشل إعادة تعيين كلمة المرور.';
        $this->json(['success' => false, 'message' => $failMsg], 500);
    }

    /**
     * إنهاء جلسات مستخدم (Force logout).
     */
    public function forceLogout() {
        Auth::enforce('users.edit');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'طريقة الطلب غير صحيحة.'], 405);
        }

        $json = file_get_contents('php://input');
        $data = json_decode($json);

        if (!isset($data->user_id)) {
            $this->json(['success' => false, 'message' => 'بيانات ناقصة.'], 400);
        }

        $userId = (int)$data->user_id;
        $userModel = new \App\Models\User();

        if ($userId === \App\Core\Auth::id()) {
            $this->json(['success' => false, 'message' => 'لا يمكنك إنهاء جلستك بهذه الطريقة. استخدم تسجيل الخروج.'], 403);
        }

        // U1-A: مسّ حساب Admin مقصور على Admin النظامي.
        if ($userModel->isAdminUser($userId) && !\App\Core\Auth::isAdmin()) {
            \App\Core\Audit::log('USER_FORCE_LOGOUT_BLOCKED_ADMIN_ONLY', $userId, 'users', [
                'actor_id' => \App\Core\Auth::id(),
            ]);
            $this->json(['success' => false, 'message' => 'إدارة حسابات مدير النظام مقصورة على مدير النظام (Super Admin) فقط.'], 403);
        }

        // DEF-V2-01: منع إنهاء جلسة آخر مدير نظام نشط (حماية توافر الحساب الإداري).
        if ($userModel->isLastActiveAdmin($userId)) {
            \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $userId, 'users', [
                'reason' => 'force_logout',
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Auth::notifyAdmins(
                'محاولة إنهاء جلسة آخر مدير نظام',
                'رُفضت محاولة إنهاء جلسة آخر مدير نظام نشط.'
            );
            $this->json(['success' => false, 'message' => 'لا يمكن إنهاء جلسة آخر مدير نظام نشط.'], 403);
        }

        // رفع permissions_version يضمن فشل جلساته الحالية فورًا عبر U1-B check.
        $userModel->bumpPermissionsVersion($userId);
        \App\Core\Audit::log('USER_FORCE_LOGOUT', $userId, 'users');
        $this->json(['success' => true, 'message' => 'تم إنهاء جلسات المستخدم. سيُطلب منه تسجيل الدخول مجددًا عند الطلب التالي.']);
    }

    private function warnIfSingleActiveAdmin(): void
    {
        $db = \App\Core\Database::getInstance();
        $db->query("SELECT COUNT(*) AS c
                    FROM users u
                    JOIN user_roles ur ON ur.user_id = u.id
                    WHERE ur.role_id = 1 AND u.status = 'active'");
        $row = $db->fetch();
        $count = (int)($row->c ?? 0);

        if ($count <= 1) {
            $msg = $count === 0
                ? 'تحذير أمني: لا يوجد أي مدير نظام نشط حاليًا.'
                : 'تنبيه أمني: يوجد مدير نظام نشط واحد فقط. يُنصح بوجود مدير نظام بديل.';
            \App\Core\Flash::set($msg, 'warning');
            \App\Core\Audit::log('SINGLE_ADMIN_WARNING', null, 'users', ['active_admin_count' => $count]);
        }
    }
}
