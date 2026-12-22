<?php
// ┘╪ص╪»╪» ╪د┘┘ Namespace ┘┘è╪╣┘â╪│ ┘à┘â╪د┘ ╪د┘┘à┘┘ ╪»╪د╪«┘ ┘à╪ش┘╪» Admin.
namespace App\Controllers\Admin;

// ╪د╪│╪ز┘è╪▒╪د╪» ╪د┘┘╪خ╪د╪ز ╪د┘╪ز┘è ╪│┘╪ص╪ز╪د╪ش┘ç╪د.
use App\Core\Controller;
use App\Core\Auth;
use App\Models\User; // ┘à┘ê╪»┘ ╪د┘┘à╪│╪ز╪«╪»┘à┘è┘ ┘╪ش┘╪ذ ╪د┘╪ذ┘è╪د┘╪د╪ز.
use App\Models\Role; // ┘à┘ê╪»┘ ╪د┘╪ث╪»┘ê╪د╪▒ ┘╪ش┘╪ذ ┘é╪د╪خ┘à╪ر ╪د┘╪ث╪»┘ê╪د╪▒ ┘┘┘╪د┘╪░╪ر ╪د┘┘à┘╪ذ╪س┘é╪ر.

/**
 * UserController
 * ┘à╪│╪ج┘ê┘ ╪╣┘ ╪ح╪»╪د╪▒╪ر ╪د┘┘à╪│╪ز╪«╪»┘à┘è┘ ┘ê╪ث╪»┘ê╪د╪▒┘ç┘à ┘à┘ ┘é╪ذ┘ ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à.
 */
class UserController extends Controller {

    /**
     * ╪»╪د┘╪ر ╪د┘╪ذ┘╪د╪ة (Constructor)
     * ╪ز╪╣┘à┘ ┘â╪ص╪د╪▒╪│ ╪ذ┘ê╪د╪ذ╪ر ┘┘ç╪░┘ç ╪د┘┘ê╪ص╪»╪ر ╪ذ╪ث┘â┘à┘┘ç╪د.
     */
    public function __construct() {
        // ╪د┘╪ذ┘╪» 7: ╪ص╪د╪▒╪│ ╪د┘┘ê╪╡┘ê┘ ┘é╪د╪خ┘à ╪╣┘┘ë ╪د┘╪╡┘╪د╪ص┘è╪د╪ز (data-driven).
        // ╪│╪د╪ذ┘é┘ï╪د ┘â╪د┘ ┘è┘╪░┘â╪▒ ╪ز╪ش╪د┘ê╪▓ ╪╣╪ذ╪▒ Auth::isAdmin() ظ¤ ┘┘à ┘è╪╣╪» ┘ç┘╪د┘â ╪ز╪ش╪د┘ê╪▓ ╪ذ╪▒┘à╪ش┘è╪ؤ
        // Admin ┘è┘à┘┘â ╪د┘╪╡┘╪د╪ص┘è╪د╪ز ┘à┘ role_permissions (╪د┘╪╕╪▒ OOS-18/CD-014).
        // ╪ص╪د╪▒╪│ ┘â┘ ╪╣┘à┘┘è╪ر (create/edit/delete) ┘à┘ê╪╢┘ê╪╣ ╪»╪د╪«┘ ╪»╪د┘╪ز┘ç╪د ┘╪ز╪ص╪»┘è╪» ╪د┘╪╣┘à┘┘è╪ر ╪د┘┘à╪│┘à┘ê╪ص╪ر.
        Auth::enforce('users.view');
    }

    /**
     * ┘è╪╣╪▒╪╢ ╪╡┘╪ص╪ر ┘é╪د╪خ┘à╪ر ╪د┘┘à╪│╪ز╪«╪»┘à┘è┘.
     * ┘ç╪░┘ç ╪د┘╪»╪د┘╪ر ╪ز╪│╪ز╪ش┘è╪ذ ┘┘╪╖┘╪ذ GET /admin/users.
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
            'pageTitle' => '╪ح╪»╪د╪▒╪ر ╪د┘┘à╪│╪ز╪«╪»┘à┘è┘',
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
     * ==================================================
     *           ===>  ╪د┘╪»╪د┘╪ر ╪د┘╪ش╪»┘è╪»╪ر ┘ç┘╪د  <===
     * ==================================================
     * 
     * ┘è╪ص╪»┘ّ╪س ╪»┘ê╪▒ ┘à╪│╪ز╪«╪»┘à ┘à╪╣┘è┘.
     * ┘ç╪░┘ç ╪د┘╪»╪د┘╪ر ╪ز╪│╪ز╪ش┘è╪ذ ┘┘╪╖┘╪ذ POST /admin/users/update-role.
     */
    public function updateRole() {
        // ╪د┘╪ذ┘╪» 7: ╪ز╪║┘è┘è╪▒ ╪»┘ê╪▒ ┘à╪│╪ز╪«╪»┘à = ╪╣┘à┘┘è╪ر ╪ز╪╣╪»┘è┘╪î ╪ز╪ز╪╖┘╪ذ ╪╡┘╪د╪ص┘è╪ر `users.edit`.
        Auth::enforce('users.edit');
        // ╪د┘╪ز╪ث┘â╪» ┘à┘ ╪ث┘ ╪د┘╪╖┘╪ذ ┘ç┘ê POST ┘ê╪ث┘ ╪د┘╪ذ┘è╪د┘╪د╪ز ╪د┘┘à╪╖┘┘ê╪ذ╪ر ┘à┘ê╪ش┘ê╪»╪ر.
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['role_id'])) {
            
            // 1. ╪د┘╪ص╪╡┘ê┘ ╪╣┘┘ë ╪د┘╪ذ┘è╪د┘╪د╪ز ┘à┘ ╪د┘╪╖┘╪ذ.
            $userId = (int)$_POST['user_id'];
            $roleId = (int)$_POST['role_id'];

            // 2. ╪ح┘╪┤╪د╪ة ┘â╪د╪خ┘ ┘à┘ ┘à┘ê╪»┘ ╪د┘┘à╪│╪ز╪«╪»┘à.
            $userModel = new \App\Models\User();
            $roleModel = new \App\Models\Role();
            $actorIsAdmin = \App\Core\Auth::isAdmin();
            
            // (┘à┘è╪▓╪ر ╪ث┘à╪د┘ ╪ح╪╢╪د┘┘è╪ر) ┘╪د ╪ز╪│┘à╪ص ┘┘┘à╪»┘è╪▒ ╪ذ╪ز╪║┘è┘è╪▒ ╪»┘ê╪▒┘ç ╪ذ┘┘╪│┘ç ┘┘à┘╪╣ ┘é┘┘ ╪د┘╪ص╪│╪د╪ذ.
            if ($userId === \App\Core\Auth::id()) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_BLOCKED_SELF', $userId, 'users', [
                    'new_role_id' => $roleId,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Flash::set('┘╪د ┘è┘à┘â┘┘â ╪ز╪║┘è┘è╪▒ ╪»┘ê╪▒ ╪ص╪│╪د╪ذ┘â ╪د┘╪«╪د╪╡.', 'warning');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            $targetRole = $roleModel->findById($roleId);
            if (!$targetRole) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $userId, 'users', [
                    'role_id' => (int)$roleId,
                    'reason' => 'invalid_role_or_transaction_failed',
                ]);
                \App\Core\Flash::set('╪ز╪╣╪░┘ّ╪▒ ╪ز╪ص╪»┘è╪س ╪»┘ê╪▒ ╪د┘┘à╪│╪ز╪«╪»┘à: ╪د┘╪»┘ê╪▒ ╪د┘┘à╪ص╪»╪» ╪║┘è╪▒ ┘à┘ê╪ش┘ê╪».', 'danger');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            $targetIsAdmin = $userModel->isAdminUser($userId);
            $newRoleIsAdmin = ($targetRole->name === 'Admin' && (int)($targetRole->is_system_role ?? 0) === 1);

            // U1-A: ┘à╪│┘ّ ╪ص╪│╪د╪ذ Admin (╪ح╪│┘╪د╪»/╪│╪ص╪ذ/╪ز╪║┘è┘è╪▒) ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë Admin ╪د┘┘╪╕╪د┘à┘è.
            if (($targetIsAdmin || $newRoleIsAdmin) && !$actorIsAdmin) {
                \App\Core\Audit::log('USER_ROLE_UPDATE_BLOCKED_ADMIN_ONLY', $userId, 'users', [
                    'old_is_admin' => $targetIsAdmin,
                    'new_role_id' => $roleId,
                    'new_role_name' => $targetRole->name ?? null,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Flash::set('╪ح╪│┘╪د╪»/╪│╪ص╪ذ ╪»┘ê╪▒ ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à (Super Admin) ┘┘é╪╖.', 'danger');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            // ╪ذ┘╪» 3: ┘à┘╪╣ ╪«┘╪╢ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖ ╪ح┘┘ë ╪»┘ê╪▒ ╪║┘è╪▒ ╪ح╪»╪د╪▒┘è.
            if ($userModel->isLastActiveAdmin($userId) && !in_array($roleId, \App\Core\Auth::adminRoleIds(), true)) {
                \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $userId, 'users', [
                    'reason' => 'demote',
                    'new_role_id' => $roleId,
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                \App\Core\Auth::notifyAdmins(
                    '┘à╪ص╪د┘ê┘╪ر ╪«┘╪╢ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à',
                    '╪▒┘┘╪╢╪ز ┘à╪ص╪د┘ê┘╪ر ╪ز╪║┘è┘è╪▒ ╪»┘ê╪▒ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖ ╪ح┘┘ë ╪»┘ê╪▒ ╪║┘è╪▒ ╪ح╪»╪د╪▒┘è.'
                );
                \App\Core\Flash::set('┘╪د ┘è┘à┘â┘ ╪«┘╪╢ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖ ╪ح┘┘ë ╪»┘ê╪▒ ╪║┘è╪▒ ╪ح╪»╪د╪▒┘è.', 'danger');
                header('Location: ' . APP_URL . '/admin/users');
                exit();
            }

            // 3. ╪د╪│╪ز╪»╪╣╪د╪ة ╪»╪د┘╪ر ╪ز╪ص╪»┘è╪س ╪د┘╪»┘ê╪▒ ┘┘è ╪د┘┘à┘ê╪»┘.
            // ╪د┘╪ذ┘╪» 8: ╪ش┘╪ذ ╪د┘╪»┘ê╪▒ ╪د┘┘é╪»┘è┘à ┘é╪ذ┘ ╪د┘╪ز╪ص╪»┘è╪س (┘╪ث┘ User::updateRole ┘è╪ص╪░┘ ┘â┘ ╪د┘╪ث╪»┘ê╪د╪▒ ╪س┘à ┘è┘╪»╪▒╪ش ╪د┘╪ش╪»┘è╪»).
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
                    \App\Core\Flash::set('╪ز┘à ╪ز╪ص╪»┘è╪س ╪»┘ê╪▒ ╪د┘┘à╪│╪ز╪«╪»┘à ╪ذ┘╪ش╪د╪ص.', 'success');
                    $this->warnIfSingleActiveAdmin();
                } else {
                    // OOS-13: ┘╪┤┘ ╪د┘╪ز╪ص╪»┘è╪س ╪ذ┘╪د ╪د╪│╪ز╪س┘╪د╪ة (╪»┘ê╪▒ ╪║┘è╪▒ ┘à┘ê╪ش┘ê╪») ظ¤ ╪ذ╪╣╪» rollback ╪»╪د╪«┘┘è.
                    // ┘è┘╪│╪ش┘┘ّ┘ ╪ز╪»┘é┘è┘é ╪د┘┘╪┤┘ ╪ذ╪د┘╪┤┘â┘ ╪د┘┘à┘ê┘é┘ّ╪╣┘è╪î ┘ê┘è╪╣╪╖┘ë ╪د┘┘à╪│╪ز╪«╪»┘à ╪▒╪│╪د┘╪ر ┘à╪ص╪»╪»╪ر.
                    \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $userId, 'users', [
                        'role_id' => (int)$roleId,
                        'reason' => 'invalid_role_or_transaction_failed',
                    ]);
                    // 5. ┘┘è ╪ص╪د┘╪ر ╪د┘┘╪┤┘╪î ╪╣┘è┘ّ┘ ╪▒╪│╪د┘╪ر ╪«╪╖╪ث ┘ê╪د╪╢╪ص╪ر.
                    \App\Core\Flash::set('╪ز╪╣╪░┘ّ╪▒ ╪ز╪ص╪»┘è╪س ╪»┘ê╪▒ ╪د┘┘à╪│╪ز╪«╪»┘à: ╪د┘╪»┘ê╪▒ ╪د┘┘à╪ص╪»╪» ╪║┘è╪▒ ┘à┘ê╪ش┘ê╪».', 'danger');
                }
            } catch (\Exception $e) {
                // OOS-13: ╪«╪╖╪ث ╪║┘è╪▒ ┘à╪ز┘ê┘é╪╣ ╪ذ╪╣╪» rollback ظ¤ ┘è┘╪│╪ش┘┘ّ┘ ╪ز╪»┘é┘è┘é ╪د┘┘╪┤┘ ╪س┘à ┘è┘╪╣╪د╪» ╪ح┘┘é╪د╪ة ╪د┘╪د╪│╪ز╪س┘╪د╪ة.
                \App\Core\Audit::log('USER_ROLE_UPDATE_FAILED', $userId, 'users', [
                    'role_id' => (int)$roleId,
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }
        }

        // 6. ┘┘è ┘â┘ ╪د┘╪ص╪د┘╪د╪ز╪î ╪ث╪╣╪» ╪د┘╪ز┘ê╪ش┘è┘ç ╪ح┘┘ë ╪╡┘╪ص╪ر ┘é╪د╪خ┘à╪ر ╪د┘┘à╪│╪ز╪«╪»┘à┘è┘.
        header('Location: ' . APP_URL . '/admin/users');
        exit();
    }
    /**
     * ==================================================
     *           ===>  ╪د┘╪»╪د┘╪ر ╪د┘╪ش╪»┘è╪»╪ر ╪د┘╪ث┘ê┘┘ë ┘ç┘╪د  <===
     * ==================================================
     * 
     * ╪ز╪╣╪▒╪╢ ╪╡┘╪ص╪ر ┘┘à┘ê╪░╪ش ╪ح┘╪┤╪د╪ة ┘à╪│╪ز╪«╪»┘à ╪ش╪»┘è╪».
     */
public function create() {
    Auth::enforce('users.create');
    $userModel = new \App\Models\User();
    $roleModel = new \App\Models\Role();
    $employeeModel = new \App\Models\Employee();
    $branchModel = new \App\Models\Branch();

    $data = [
        'pageTitle' => '╪ح╪╢╪د┘╪ر ┘à╪│╪ز╪«╪»┘à ╪ش╪»┘è╪»',
        'roles' => $roleModel->getAll(),
        'employees' => $employeeModel->getUnlinkedEmployees(),
        'branches' => $branchModel->getAll(),
    ];

    $this->view('admin/users/create', $data);
}

/**
 * ==================================================
 *           ===>  ╪»╪د┘╪ر ╪ص┘╪╕ ╪د┘┘à╪│╪ز╪«╪»┘à ╪د┘╪ش╪»┘è╪»  <===
 * ==================================================
 * 
 * ╪ز┘é┘ê┘à ╪ذ┘à╪╣╪د┘╪ش╪ر ╪ذ┘è╪د┘╪د╪ز ╪د┘┘┘ê╪▒┘à ┘ê╪ص┘╪╕ ╪د┘┘à╪│╪ز╪«╪»┘à.
 */
public function store() {
    // ╪د┘╪ذ┘╪» 7: ╪ح┘╪┤╪د╪ة ┘à╪│╪ز╪«╪»┘à ┘è╪ز╪╖┘╪ذ ╪╡┘╪د╪ص┘è╪ر `users.create`.
    Auth::enforce('users.create');
    // ╪د┘╪ز╪ث┘â╪» ┘à┘ ╪ث┘ ╪د┘╪╖┘╪ذ ┘ç┘ê POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . APP_URL . '/admin/users/create');
        exit();
    }

    // 1. ╪ش┘à╪╣ ╪د┘╪ذ┘è╪د┘╪د╪ز ┘à┘ ╪د┘┘┘à┘ê╪░╪ش
    $data = [
        'username' => trim($_POST['username']),
        'email' => trim($_POST['email']),
        'password' => $_POST['password'],
        'password_confirm' => $_POST['password_confirm'],
        'role_id' => (int)$_POST['role_id'],
        'employee_id' => !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null,
    ];

    // 2. ╪د┘╪ز╪ص┘é┘é ┘à┘ ╪╡╪ص╪ر ╪د┘╪ذ┘è╪د┘╪د╪ز (Validation)
    if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
        \App\Core\Flash::set('╪د┘╪▒╪ش╪د╪ة ┘à┘╪ة ╪ش┘à┘è╪╣ ╪د┘╪ص┘é┘ê┘ ╪د┘╪ح┘╪▓╪د┘à┘è╪ر.', 'danger');
        header('Location: ' . APP_URL . '/admin/users/create');
        exit();
    }

    if ($data['password'] !== $data['password_confirm']) {
        \App\Core\Flash::set('┘â┘┘à╪ز╪د ╪د┘┘à╪▒┘ê╪▒ ╪║┘è╪▒ ┘à╪ز╪╖╪د╪ذ┘é╪ز┘è┘.', 'danger');
        header('Location: ' . APP_URL . '/admin/users/create');
        exit();
    }

    // ╪ذ┘╪» 11: ┘╪▒╪╢ ╪│┘è╪د╪│╪ر ┘â┘┘à╪ر ╪د┘┘à╪▒┘ê╪▒ ┘é╪ذ┘ ╪د┘╪ح┘╪┤╪د╪ة (╪▒╪│╪د╪خ┘ ┘à┘ê╪ص╪»╪ر ┘à┘ Auth)
    $policy = \App\Core\Auth::validatePasswordPolicy($data['password']);
    if (!$policy['ok']) {
        foreach ($policy['errors'] as $error) {
            \App\Core\Flash::set($error, 'danger');
        }
        header('Location: ' . APP_URL . '/admin/users/create');
        exit();
    }

    // ╪ذ┘╪» 10: ╪د┘╪ذ┘ê╪د╪ذ╪د╪ز ╪د┘┘à╪▒╪ش╪╣┘è╪ر ┘é╪ذ┘ ╪د┘╪د╪│╪ز╪»╪╣╪د╪ة ظ¤ ╪ز┘à┘╪╣ ╪ز┘à╪▒┘è╪▒ ┘é┘è┘à ╪║┘è╪▒ ┘à┘ê╪ش┘ê╪»╪ر ╪ث┘ê ┘à╪▒╪ز╪ذ╪╖╪ر ╪ح┘┘ë createUser.
    $roleGate = new \App\Models\Role();
    $targetRole = $roleGate->findById($data['role_id']);
    if (!$targetRole) {
        \App\Core\Audit::log('USER_CREATE_BLOCKED_INVALID_ROLE', null, 'users', [
            'username' => $data['username'],
            'role_id' => $data['role_id'],
        ]);
        \App\Core\Flash::set('╪د┘╪»┘ê╪▒ ╪د┘┘à╪ص╪»╪» ╪║┘è╪▒ ┘à┘ê╪ش┘ê╪».', 'danger');
        header('Location: ' . APP_URL . '/admin/users/create');
        exit();
    }

    // U1-A: ╪ح╪│┘╪د╪» ╪»┘ê╪▒ Admin ╪د┘┘╪╕╪د┘à┘è ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë Admin ╪د┘┘╪╕╪د┘à┘è ┘┘é╪╖.
    $newRoleIsAdmin = ($targetRole->name === 'Admin' && (int)($targetRole->is_system_role ?? 0) === 1);
    if ($newRoleIsAdmin && !\App\Core\Auth::isAdmin()) {
        \App\Core\Audit::log('USER_CREATE_BLOCKED_ADMIN_ONLY', null, 'users', [
            'username' => $data['username'],
            'role_id' => $data['role_id'],
            'actor_id' => \App\Core\Auth::id(),
        ]);
        \App\Core\Flash::set('╪ح╪│┘╪د╪» ╪»┘ê╪▒ ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à (Super Admin) ┘┘é╪╖.', 'danger');
        header('Location: ' . APP_URL . '/admin/users/create');
        exit();
    }

    // ╪د┘┘à┘ê╪╕┘ ╪د╪«╪ز┘è╪د╪▒┘è: ╪د┘╪ذ┘ê╪د╪ذ╪ز╪د┘ ╪د┘╪ز╪د┘┘è╪ز╪د┘ ╪ز╪╣┘à┘╪د┘ ┘┘é╪╖ ╪╣┘╪» ╪ح╪▒╪│╪د┘ employee_id.
    if ($data['employee_id'] !== null) {
        $employeeGate = new \App\Models\Employee();
        if (!$employeeGate->findById($data['employee_id'])) {
            \App\Core\Audit::log('USER_CREATE_BLOCKED_INVALID_EMPLOYEE', null, 'users', [
                'username' => $data['username'],
                'employee_id' => $data['employee_id'],
            ]);
            \App\Core\Flash::set('╪د┘┘à┘ê╪╕┘ ╪د┘┘à╪ص╪»╪» ╪║┘è╪▒ ┘à┘ê╪ش┘ê╪».', 'danger');
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }

        // ╪د┘┘à┘ê╪╕┘ ┘à┘ê╪ش┘ê╪»╪î ┘┘â┘┘ç ┘à╪▒╪ز╪ذ╪╖ ╪ذ╪ص╪│╪د╪ذ ┘à╪│╪ز╪«╪»┘à ╪ت╪«╪▒ (users.employee_id ┘╪▒┘è╪»).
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
            \App\Core\Flash::set('┘ç╪░╪د ╪د┘┘à┘ê╪╕┘ ┘à╪▒╪ز╪ذ╪╖ ╪ذ╪ص╪│╪د╪ذ ┘à╪│╪ز╪«╪»┘à ╪ت╪«╪▒.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/create');
            exit();
        }
    }

    // 3. ╪ح┘╪┤╪د╪ة ┘â╪د╪خ┘ ┘à┘ ┘à┘ê╪»┘ ╪د┘┘à╪│╪ز╪«╪»┘à
    $userModel = new \App\Models\User();

    // 4. ╪د╪│╪ز╪»╪╣╪د╪ة ╪»╪د┘╪ر ╪د┘╪ح┘╪┤╪د╪ة ┘┘è ╪د┘┘à┘ê╪»┘
    $newUserId = $userModel->createUser($data);

    if ($newUserId) {
        // ┘┘è ╪ص╪د┘╪ر ╪د┘┘╪ش╪د╪ص
        \App\Core\Audit::log('USER_CREATE', $newUserId, 'users', ['username' => $data['username'], 'role_id' => $data['role_id']]);
        \App\Core\Flash::set('╪ز┘à ╪ح┘╪┤╪د╪ة ╪د┘┘à╪│╪ز╪«╪»┘à ╪د┘╪ش╪»┘è╪» ╪ذ┘╪ش╪د╪ص.', 'success');
        header('Location: ' . APP_URL . '/admin/users'); // ╪ح╪╣╪د╪»╪ر ╪ز┘ê╪ش┘è┘ç ┘┘é╪د╪خ┘à╪ر ╪د┘┘à╪│╪ز╪«╪»┘à┘è┘
    } else {
        // ┘┘è ╪ص╪د┘╪ر ╪د┘┘╪┤┘ (╪║╪د┘╪ذ╪د┘ï ╪ذ╪│╪ذ╪ذ ╪د╪│┘à ┘à╪│╪ز╪«╪»┘à ╪ث┘ê ╪ذ╪▒┘è╪» ╪ح┘┘â╪ز╪▒┘ê┘┘è ┘à┘â╪▒╪▒)
        \App\Core\Flash::set('┘╪┤┘ ╪ح┘╪┤╪د╪ة ╪د┘┘à╪│╪ز╪«╪»┘à. ┘é╪» ┘è┘â┘ê┘ ╪د╪│┘à ╪د┘┘à╪│╪ز╪«╪»┘à ╪ث┘ê ╪د┘╪ذ╪▒┘è╪» ╪د┘╪ح┘┘â╪ز╪▒┘ê┘┘è ┘à╪│╪ز╪«╪»┘à╪د┘ï ╪ذ╪د┘┘╪╣┘.', 'danger');
        header('Location: ' . APP_URL . '/admin/users/create'); // ╪د┘╪ذ┘é╪د╪ة ┘┘è ╪╡┘╪ص╪ر ╪د┘╪ح┘╪┤╪د╪ة
    }
    exit();
}
/**
 * ==================================================
 *           ===>  ╪د┘╪»╪د┘╪ر ╪د┘╪ش╪»┘è╪»╪ر ┘ç┘╪د  <===
 * ==================================================
 * 
 * ╪ز┘é┘ê┘à ╪ذ╪ز╪║┘è┘è╪▒ ╪ص╪د┘╪ر ╪د┘┘à╪│╪ز╪«╪»┘à ╪ذ┘è┘ 'active' ┘ê 'suspended'.
 */
public function toggleStatus() {
    // ╪د┘╪ذ┘╪» 7: ╪ز┘╪╣┘è┘/╪ز╪╣╪╖┘è┘ ┘à╪│╪ز╪«╪»┘à = ╪╣┘à┘┘è╪ر ╪ز╪╣╪»┘è┘╪î ╪ز╪ز╪╖┘╪ذ ╪╡┘╪د╪ص┘è╪ر `users.edit`.
    Auth::enforce('users.edit');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $json = file_get_contents('php://input');
        $data = json_decode($json);

        if (!isset($data->user_id)) {
            http_response_code(400 );
            echo json_encode(['success' => false, 'message' => '╪ذ┘è╪د┘╪د╪ز ┘╪د┘é╪╡╪ر.']);
            exit();
        }

        $userId = (int)$data->user_id;
        $userModel = new \App\Models\User();

        // ┘╪د ╪ز╪│┘à╪ص ┘┘┘à╪»┘è╪▒ ╪ذ╪ز╪╣┘┘è┘é ╪ص╪│╪د╪ذ┘ç ╪د┘╪«╪د╪╡
        if ($userId === \App\Core\Auth::id()) {
            http_response_code(403 );
            echo json_encode(['success' => false, 'message' => '┘╪د ┘è┘à┘â┘┘â ╪ز╪╣┘┘è┘é ╪ص╪│╪د╪ذ┘â ╪د┘╪«╪د╪╡.']);
            exit();
        }

        // U1-A: ┘à╪│┘ّ ╪ص╪│╪د╪ذ Admin ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë Admin ╪د┘┘╪╕╪د┘à┘è.
        if ($userModel->isAdminUser($userId) && !\App\Core\Auth::isAdmin()) {
            http_response_code(403 );
            echo json_encode(['success' => false, 'message' => '╪ح╪»╪د╪▒╪ر ╪ص╪│╪د╪ذ╪د╪ز ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à ┘à┘é╪╡┘ê╪▒╪ر ╪╣┘┘ë ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à (Super Admin) ┘┘é╪╖.']);
            exit();
        }

        // ╪ذ┘╪» 3: ┘à┘╪╣ ╪ز╪╣┘┘è┘é ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖.
        if ($userModel->isLastActiveAdmin($userId)) {
            \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $userId, 'users', [
                'reason' => 'suspend',
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Auth::notifyAdmins(
                '┘à╪ص╪د┘ê┘╪ر ╪ز╪╣┘┘è┘é ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à',
                '╪▒┘┘╪╢╪ز ┘à╪ص╪د┘ê┘╪ر ╪ز╪╣┘┘è┘é ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖.'
            );
            http_response_code(403 );
            echo json_encode(['success' => false, 'message' => '┘╪د ┘è┘à┘â┘ ╪ز╪╣┘┘è┘é ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖.']);
            exit();
        }

        // ╪د┘╪ذ┘╪» 8: ╪د┘╪ز┘é╪د╪╖ ╪د┘╪ص╪د┘╪ر ╪د┘┘é╪»┘è┘à╪ر ┘é╪ذ┘ ╪د┘╪ز╪║┘è┘è╪▒ (findById ┘è┘╪▒╪ش╪╣ u.* ┘ê┘à┘┘ç╪د status).
        $userBefore = $userModel->findById($userId);
        $oldStatus = $userBefore ? $userBefore->status : null;

        $newStatus = $userModel->toggleStatus($userId);

        if ($newStatus) {
            $action = ($newStatus === 'active') ? 'USER_ACTIVATED' : 'USER_SUSPENDED';
            // ╪د┘╪ذ┘╪» 8: ╪ز╪│╪ش┘è┘ ╪د┘┘é┘è┘à ╪د┘┘é╪»┘è┘à╪ر/╪د┘╪ش╪»┘è╪»╪ر.
            \App\Core\Audit::log($action, $userId, 'users', [
                'old' => ['status' => $oldStatus],
                'new' => ['status' => $newStatus],
            ]);
            $this->warnIfSingleActiveAdmin();
            echo json_encode(['success' => true, 'newStatus' => $newStatus, 'message' => '╪ز┘à ╪ز╪║┘è┘è╪▒ ╪ص╪د┘╪ر ╪د┘┘à╪│╪ز╪«╪»┘à ╪ذ┘╪ش╪د╪ص.']);
        } else {
            http_response_code(500 );
            echo json_encode(['success' => false, 'message' => '┘╪┤┘ ╪ز╪║┘è┘è╪▒ ╪ص╪د┘╪ر ╪د┘┘à╪│╪ز╪«╪»┘à.']);
        }
        exit();
    }
}


public function edit($id) {
    // ╪╡┘╪د╪ص┘è╪ر ╪ز╪╣╪»┘è┘ ╪د┘┘à╪│╪ز╪«╪»┘à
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
        \App\Core\Flash::set('┘╪د ┘è┘à┘â┘ ╪ز╪╣╪»┘è┘ ╪ص╪│╪د╪ذ ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à ╪ح┘╪د ╪ذ┘ê╪د╪│╪╖╪ر ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à (Super Admin).', 'danger');
        header('Location: ' . APP_URL . '/admin/users');
        exit();
    }

    $data = [
        'pageTitle' => '╪ز╪╣╪»┘è┘ ╪د┘┘à╪│╪ز╪«╪»┘à',
        'user' => $user,
        'roles' => $roleModel->getAll(),
        // ╪د┘┘à┘ê╪╕┘┘ê┘ ╪د┘┘à╪ز╪د╪ص┘ê┘ ┘┘╪▒╪ذ╪╖ + ╪د┘┘à┘ê╪╕┘ ╪د┘┘à╪▒╪ز╪ذ╪╖ ╪ص╪د┘┘è┘ï╪د (╪ح┘ ┘ê╪ش╪»)
        'employees' => $employeeModel->getAvailableEmployeesForUser($user->employee_id),
        'branches' => $branchModel->getAll(),
    ];
    $this->view('admin/users/edit', $data);
}

public function update() {
    // بند 7: تحديث بيانات مستخدم يتطلب صلاحية `users.edit`.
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

        // U1-A: تعيين/سحب دور Admin النظامي مسموح فقط لـ Super Admin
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

        // منع إزالة آخر مدير نظام نشط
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

    // 2. التحقق من كلمة المرور (فقط إذا لم تكن فارغة)
    if (!empty($data['password'])) {
        if ($data['password'] !== (string)($_POST['password_confirm'] ?? '')) {
            \App\Core\Flash::set('كلمتا المرور الجديدتان غير متطابقتين.', 'danger');
            header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
            exit();
        }
        // بند 11: فرض سياسة كلمة المرور قبل التعديل (رسائل موحدة من Auth)
        $policy = \App\Core\Auth::validatePasswordPolicy($data['password']);
        if (!$policy['ok']) {
            foreach ($policy['errors'] as $error) {
                \App\Core\Flash::set($error, 'danger');
            }
            header('Location: ' . APP_URL . '/admin/users/edit/' . $data['id']);
            exit();
        }
    }

    // U1-A: التحقق من employee_id (موجود + غير مرتبط بمستخدم آخر) كما في store().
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

    // 3. استدعاء المودل للتحديث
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
        // U1-B consistency: role/permission change should invalidate active sessions immediately.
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
        // CD-026: إزالة كلمات المرور النصية من سجل التدقيق — تسجيل وصف آمن فقط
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
    // ╪د┘╪ذ┘╪» 7: ╪ص╪░┘ ┘à╪│╪ز╪«╪»┘à ┘è╪ز╪╖┘╪ذ ╪╡┘╪د╪ص┘è╪ر `users.delete`.
    Auth::enforce('users.delete');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)$_POST['id'];

        // ┘╪د ╪ز╪│┘à╪ص ┘┘┘à╪»┘è╪▒ ╪ذ╪ص╪░┘ ╪ص╪│╪د╪ذ┘ç
        if ($id === \App\Core\Auth::id()) {
            \App\Core\Flash::set('┘╪د ┘è┘à┘â┘┘â ╪ص╪░┘ ╪ص╪│╪د╪ذ┘â ╪د┘╪«╪د╪╡.', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        $userModel = new \App\Models\User();

        // U1-A: ┘à╪│┘ّ ╪ص╪│╪د╪ذ Admin ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë Admin ╪د┘┘╪╕╪د┘à┘è.
        if ($userModel->isAdminUser($id) && !\App\Core\Auth::isAdmin()) {
            \App\Core\Audit::log('USER_DELETE_BLOCKED_ADMIN_ONLY', $id, 'users', [
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Flash::set('╪ص╪░┘ ╪ص╪│╪د╪ذ╪د╪ز ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à (Super Admin) ┘┘é╪╖.', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        // ╪ذ┘╪» 3: ┘à┘╪╣ ╪ص╪░┘ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖.
        if ($userModel->isLastActiveAdmin($id)) {
            \App\Core\Audit::log('LAST_ADMIN_PROTECTED', $id, 'users', [
                'reason' => 'delete',
                'actor_id' => \App\Core\Auth::id(),
            ]);
            \App\Core\Auth::notifyAdmins(
                '┘à╪ص╪د┘ê┘╪ر ╪ص╪░┘ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à',
                '╪▒┘┘╪╢╪ز ┘à╪ص╪د┘ê┘╪ر ╪ص╪░┘ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖. ┘è╪ش╪ذ ╪ح╪ذ┘é╪د╪ة ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖ ┘ê╪د╪ص╪» ╪╣┘┘ë ╪د┘╪ث┘é┘.'
            );
            \App\Core\Flash::set('┘╪د ┘è┘à┘â┘ ╪ص╪░┘ ╪ت╪«╪▒ ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖.', 'danger');
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        // ╪د┘╪ذ┘╪» 12-b / U1-A: ┘à┘╪╣ ╪ص╪░┘ ┘à╪│╪ز╪«╪»┘à ╪ز╪▒╪ز╪ذ╪╖ ╪ذ┘ç ╪│╪ش┘╪د╪ز RESTRICT ╪ح┘┘ë users.
        // ┘é┘è┘ê╪» RESTRICT ╪د┘┘à╪ج┘â╪»╪ر: evaluations.created_by_user_id,
        // evaluation_import_batches.uploaded_by_user_id,
        // report_snapshots.created_by_user_id.
        $dbGate = \App\Core\Database::getInstance();
        // placeholders ┘à┘┘╪╡┘╪ر ╪╣┘à╪»┘ï╪د: PDO ╪ذ┘ê╪╢╪╣ EMULATE_PREPARES=false ┘╪د ┘è┘é╪ذ┘
        // ╪ز┘â╪▒╪د╪▒ ┘┘╪│ ╪د┘╪د╪│┘à ┘┘è ╪د┘╪ش┘à┘╪ر ╪د┘┘ê╪د╪ص╪»╪ر.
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
                $parts[] = $evalCount === 1 ? '╪ز┘é┘è┘è┘à ┘ê╪د╪ص╪»' : $evalCount . ' ╪ز┘é┘è┘è┘à╪د╪ز';
            }
            if ($batchCount > 0) {
                $parts[] = $batchCount === 1 ? '╪»┘╪╣╪ر ╪د╪│╪ز┘è╪▒╪د╪» ┘ê╪د╪ص╪»╪ر' : $batchCount . ' ╪»┘╪╣╪د╪ز ╪د╪│╪ز┘è╪▒╪د╪»';
            }
            if ($snapshotCount > 0) {
                $parts[] = $snapshotCount === 1 ? '┘┘é╪╖╪ر ╪ز┘é╪▒┘è╪▒ ┘ê╪د╪ص╪»╪ر' : $snapshotCount . ' ┘┘é╪╖╪د╪ز ╪ز┘é╪د╪▒┘è╪▒';
            }
            \App\Core\Audit::log('USER_DELETE_BLOCKED_REFERENCES', $id, 'users', [
                'evaluations_count'      => $evalCount,
                'import_batches_count'   => $batchCount,
                'report_snapshots_count' => $snapshotCount,
                'actor_id'               => \App\Core\Auth::id(),
            ]);
            \App\Core\Flash::set(
                '┘╪د ┘è┘à┘â┘ ╪ص╪░┘ ╪د┘┘à╪│╪ز╪«╪»┘à ┘╪د╪▒╪ز╪ذ╪د╪╖┘ç ╪ذ┘ ' . implode(' ┘ê', $parts)
                . '. ╪د╪│╪ز╪«╪»┘à ╪د┘╪ز╪╣┘┘è┘é (Suspended) ╪ذ╪»┘┘ï╪د ┘à┘ ╪د┘╪ص╪░┘ ┘┘╪ص┘╪د╪╕ ╪╣┘┘ë ╪د┘╪│╪ش┘ ╪د┘╪ز╪د╪▒┘è╪«┘è.',
                'danger'
            );
            header('Location: ' . APP_URL . '/admin/users');
            exit();
        }

        if ($userModel->deleteUser($id)) {
            \App\Core\Audit::log('USER_DELETE', $id, 'users');
            \App\Core\Flash::set('╪ز┘à ╪ص╪░┘ ╪د┘┘à╪│╪ز╪«╪»┘à ╪ذ┘╪ش╪د╪ص.', 'success');
            $this->warnIfSingleActiveAdmin();
        } else {
            \App\Core\Flash::set('┘╪┤┘ ╪ص╪░┘ ╪د┘┘à╪│╪ز╪«╪»┘à.', 'danger');
        }
        header('Location: ' . APP_URL . '/admin/users');
        exit();
    }
}
/**
 * ==================================================
 *           ===>  ╪د┘╪»╪د┘╪ر ╪د┘╪ش╪»┘è╪»╪ر ┘ç┘╪د  <===
 * ==================================================
 * 
 * ╪ز┘é┘ê┘à ╪ذ╪ح╪╣╪د╪»╪ر ╪ز╪╣┘è┘è┘ ┘â┘┘à╪ر ┘à╪▒┘ê╪▒ ┘à╪│╪ز╪«╪»┘à ┘ê╪ح┘╪┤╪د╪ة ┘â┘┘à╪ر ┘à╪▒┘ê╪▒ ╪╣╪┤┘ê╪د╪خ┘è╪ر ╪ش╪»┘è╪»╪ر.
 */
public function resetPassword() {
    // ╪د┘╪ذ┘╪» 7: ╪ح╪╣╪د╪»╪ر ╪ز╪╣┘è┘è┘ ┘â┘┘à╪ر ╪د┘┘à╪▒┘ê╪▒ = ╪╣┘à┘┘è╪ر ╪ز╪╣╪»┘è┘╪î ╪ز╪ز╪╖┘╪ذ ╪╡┘╪د╪ص┘è╪ر `users.edit`.
    Auth::enforce('users.edit');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $json = file_get_contents('php://input');
        $data = json_decode($json);

        if (!isset($data->user_id)) {
            http_response_code(400 );
            echo json_encode(['success' => false, 'message' => '╪ذ┘è╪د┘╪د╪ز ┘╪د┘é╪╡╪ر.']);
            exit();
        }

        $userId = (int)$data->user_id;
        $userModel = new \App\Models\User();

        // ┘╪د ╪ز╪│┘à╪ص ┘┘┘à╪»┘è╪▒ ╪ذ╪ح╪╣╪د╪»╪ر ╪ز╪╣┘è┘è┘ ┘â┘┘à╪ر ┘à╪▒┘ê╪▒┘ç ╪ذ┘ç╪░┘ç ╪د┘╪╖╪▒┘è┘é╪ر
        if ($userId === \App\Core\Auth::id()) {
            http_response_code(403 );
            echo json_encode(['success' => false, 'message' => '┘╪د ┘è┘à┘â┘┘â ╪د╪│╪ز╪«╪»╪د┘à ┘ç╪░┘ç ╪د┘┘à┘è╪▓╪ر ╪╣┘┘ë ╪ص╪│╪د╪ذ┘â.']);
            exit();
        }

        // U1-A: ┘à╪│┘ّ ╪ص╪│╪د╪ذ Admin ┘à┘é╪╡┘ê╪▒ ╪╣┘┘ë Admin ╪د┘┘╪╕╪د┘à┘è.
        if ($userModel->isAdminUser($userId) && !\App\Core\Auth::isAdmin()) {
            http_response_code(403 );
            echo json_encode(['success' => false, 'message' => '╪ح╪»╪د╪▒╪ر ╪ص╪│╪د╪ذ╪د╪ز ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à ┘à┘é╪╡┘ê╪▒╪ر ╪╣┘┘ë ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à (Super Admin) ┘┘é╪╖.']);
            exit();
        }

        // 1. ╪ح┘╪┤╪د╪ة ┘â┘┘à╪ر ┘à╪▒┘ê╪▒ ╪╣╪┤┘ê╪د╪خ┘è╪ر ┘é┘ê┘è╪ر ┘à╪╖╪د╪ذ┘é╪ر ┘╪│┘è╪د╪│╪ر ╪ذ┘╪» 11
        $newPassword = \App\Core\Auth::generateStrongPassword(12);

        // 2. ╪ز╪ص╪»┘è╪س ┘â┘┘à╪ر ╪د┘┘à╪▒┘ê╪▒ ┘┘è ┘é╪د╪╣╪»╪ر ╪د┘╪ذ┘è╪د┘╪د╪ز (╪ذ┘╪» 9: ╪ح┘╪▓╪د┘à ╪د┘╪ز╪║┘è┘è╪▒ ╪╣┘╪» ╪د┘╪»╪«┘ê┘ ╪د┘╪ز╪د┘┘è)
        if ($userModel->updatePassword($userId, $newPassword, true)) {
            // 3. ╪ز╪│╪ش┘è┘ ╪د┘╪ح╪ش╪▒╪د╪ة
            \App\Core\Audit::log('USER_PASSWORD_RESET', $userId, 'users');
            
            // 4. ╪ح╪▒╪ش╪د╪╣ ┘â┘┘à╪ر ╪د┘┘à╪▒┘ê╪▒ ╪د┘╪ش╪»┘è╪»╪ر ╪ح┘┘ë ╪د┘┘ê╪د╪ش┘ç╪ر ╪د┘╪ث┘à╪د┘à┘è╪ر
            echo json_encode(['success' => true, 'newPassword' => $newPassword, 'message' => '╪ز┘à ╪ح╪╣╪د╪»╪ر ╪ز╪╣┘è┘è┘ ┘â┘┘à╪ر ╪د┘┘à╪▒┘ê╪▒ ╪ذ┘╪ش╪د╪ص. ┘è╪ش╪ذ ╪╣┘┘ë ╪د┘┘à╪│╪ز╪«╪»┘à ╪ز╪║┘è┘è╪▒┘ç╪د ╪╣┘╪» ╪د┘╪»╪«┘ê┘ ╪د┘╪ز╪د┘┘è.']);
        } else {
            http_response_code(500 );
            $failMsg = !empty($userModel->lastPasswordErrors)
                ? implode(' ', $userModel->lastPasswordErrors)
                : '┘╪┤┘ ╪ح╪╣╪د╪»╪ر ╪ز╪╣┘è┘è┘ ┘â┘┘à╪ر ╪د┘┘à╪▒┘ê╪▒.';
            echo json_encode(['success' => false, 'message' => $failMsg]);
        }
        exit();
    }
    }

    /**
     * ╪ذ┘╪» 3: ╪ز┘╪ذ┘è┘ç ╪د┘┘à╪┤╪▒┘┘è┘ ╪╣┘╪» ┘ç╪ذ┘ê╪╖ ╪╣╪»╪» ┘à╪»╪▒╪د╪ة ╪د┘┘╪╕╪د┘à ╪د┘┘╪┤╪╖┘è┘ ╪ح┘┘ë ┘ê╪د╪ص╪».
     */
    /**
     * U1-C: Force logout by bumping permissions_version (U1-B invalidates session on next request).
     */
    public function forceLogout() {
        Auth::enforce('users.edit');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json);

            if (!isset($data->user_id)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => '╪ذ┘è╪د┘╪د╪ز ┘╪د┘é╪╡╪ر.']);
                exit();
            }

            $userId = (int)$data->user_id;
            $userModel = new \App\Models\User();
            $target = $userModel->findById($userId);
            if (!$target) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => '╪د┘┘à╪│╪ز╪«╪»┘à ╪║┘è╪▒ ┘à┘ê╪ش┘ê╪».']);
                exit();
            }

            if ($userId === \App\Core\Auth::id()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => '┘╪د ┘è┘à┘â┘┘â ╪ح┘┘ç╪د╪ة ╪ش┘╪│╪ز┘â ╪ذ┘ç╪░┘ç ╪د┘╪╖╪▒┘è┘é╪ر. ╪د╪│╪ز╪«╪»┘à ╪ز╪│╪ش┘è┘ ╪د┘╪«╪▒┘ê╪ش.']);
                exit();
            }

            if ($userModel->isAdminUser($userId) && !\App\Core\Auth::isAdmin()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => '╪ح╪»╪د╪▒╪ر ╪ص╪│╪د╪ذ╪د╪ز ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à ┘à┘é╪╡┘ê╪▒╪ر ╪╣┘┘ë ┘à╪»┘è╪▒ ╪د┘┘╪╕╪د┘à (Super Admin) ┘┘é╪╖.']);
                exit();
            }

            $oldVersion = (int)($target->permissions_version ?? 0);
            if ($userModel->bumpPermissionsVersion($userId)) {
                \App\Core\Audit::log('USER_FORCE_LOGOUT', $userId, 'users', [
                    'old' => ['permissions_version' => $oldVersion],
                    'new' => ['permissions_version' => $oldVersion + 1],
                    'actor_id' => \App\Core\Auth::id(),
                ]);
                echo json_encode(['success' => true, 'message' => '╪ز┘à ╪ح┘┘ç╪د╪ة ╪ش┘╪│╪د╪ز ╪د┘┘à╪│╪ز╪«╪»┘à. ╪│┘è┘╪╖┘╪ذ ┘à┘┘ç ╪ز╪│╪ش┘è┘ ╪د┘╪»╪«┘ê┘ ┘à╪ش╪»╪»┘ï╪د ╪╣┘╪» ╪د┘╪╖┘╪ذ ╪د┘╪ز╪د┘┘è.']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => '┘╪┤┘ ╪ح┘┘ç╪د╪ة ╪ش┘╪│╪د╪ز ╪د┘┘à╪│╪ز╪«╪»┘à.']);
            }
            exit();
        }
    }
    private function warnIfSingleActiveAdmin() {
        $userModel = new \App\Models\User();
        if ($userModel->activeAdminCount() === 1) {
            \App\Core\Auth::notifyAdmins(
                '╪ز┘╪ذ┘è┘ç: ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘ê╪د╪ص╪» ┘┘é╪╖',
                '┘┘à ┘è╪ذ┘é┘ ╪│┘ê┘ë ┘à╪»┘è╪▒ ┘╪╕╪د┘à ┘╪┤╪╖ ┘ê╪د╪ص╪». ┘è┘┘╪╡╪ص ╪ذ╪ح╪╢╪د┘╪ر ┘à╪»┘è╪▒ ┘╪╕╪د┘à ╪ت╪«╪▒ ┘╪ز┘╪د╪»┘è ┘┘é╪»╪د┘ ╪د┘┘ê╪╡┘ê┘.'
            );
        }
    }
}
