<?php
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Role; // استيراد المودل

class RoleController extends Controller {

    public function __construct() {
        // حماية كل دوال هذه الوحدة: صلاحية roles.manage + دور Admin النظامي فقط.
        Auth::enforce('roles.manage');
        Auth::enforceSystemAdmin();
    }

    /**
     * أسماء الأدوار النظامية المحجوزة التي لا يجوز إنشاؤها كأدوار مخصصة.
     *
     * @return string[]
     */
    private function reservedRoleNames(): array
    {
        return ['Admin', 'HR', 'Manager', 'Staff'];
    }

    /**
     * يمنع تعديل/حذف أدوار النظام (Admins, HR, Manager, Staff) ويسمح بالأدوار المخصصة فقط.
     */
    private function requireCustomRole(\App\Models\Role $roleModel, int $roleId, string $action): ?object
    {
        $role = $roleModel->findById($roleId);
        if (!$role) {
            \App\Core\Flash::set('الدور غير موجود.', 'danger');
            header('Location: ' . APP_URL . '/admin/roles');
            exit();
        }
        if ((int)($role->is_system_role ?? 0) === 1) {
            \App\Core\Audit::log($action, $roleId, 'roles', [
                'blocked' => true,
                'reason' => 'system_role_protected',
                'role_name' => $role->name,
                'actor_id' => Auth::id(),
            ]);
            \App\Core\Flash::set('لا يمكن تعديل أو حذف دور نظامي.', 'danger');
            header('Location: ' . APP_URL . '/admin/roles');
            exit();
        }
        return $role;
    }

    /**
     * ==================================================
     *           ===>  الدالة المحدّثة هنا  <===
     * ==================================================
     * 
     * يعرض صفحة إدارة الأدوار والصلاحيات.
     */
    public function index() {
        // 1. إنشاء كائن من مودل الأدوار.
        $roleModel = new Role();

        // 2. جلب كل الأدوار.
        $roles = $roleModel->getAll();
        
        // 3. جلب كل الصلاحيات المتاحة في النظام (مصنفة).
        $allPermissions = $roleModel->getAllPermissions();

        // 4. المرور على كل دور لجلب صلاحياته الخاصة.
        foreach ($roles as $role) {
            // إضافة خاصية جديدة لكل كائن دور تحتوي على مصفوفة IDs صلاحياته.
            $role->permissions = $roleModel->getRolePermissions($role->id);
        }

        // 5. تجهيز البيانات للـ View.
        $data = [
            'pageTitle' => 'إدارة الأدوار والصلاحيات',
            'roles' => $roles,
            'allPermissions' => $allPermissions
        ];

        // 6. عرض الـ View وتمرير البيانات إليه.
        $this->view('admin/roles/index', $data);
    }

    /**
 * ==================================================
 *           ===>  الدالة الجديدة هنا  <===
 * ==================================================
 * 
 * تحدّث صلاحية واحدة لدور معين (إضافة أو إزالة).
 * تستجيب للطلبات من نوع POST القادمة من JavaScript (AJAX).
 */
public function updatePermission() {
    // التأكد من أن الطلب هو POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405 ); // Method Not Allowed
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        exit();
    }

    // قراءة البيانات الخام من جسم الطلب (لأننا سنرسل JSON)
    $json = file_get_contents('php://input');
    $data = json_decode($json);

    // التحقق من وجود البيانات المطلوبة
    if (!isset($data->role_id) || !isset($data->permission_id) || !isset($data->is_checked)) {
        http_response_code(400 ); // Bad Request
        echo json_encode(['success' => false, 'message' => 'بيانات ناقصة.']);
        exit();
    }

    // تنظيف البيانات
    $roleId = (int)$data->role_id;
    $permissionId = (int)$data->permission_id;
    $isChecked = (bool)$data->is_checked;

    // إنشاء كائن من المودل
    $roleModel = new \App\Models\Role();

    // بند 6 (CD-006): تعديل الصلاحيات مقصور على دور Admin — يمنع تصعيد الصلاحيات
    // عبر أدوار أخرى قد تملك roles.manage مستقبلاً.
    if (!Auth::isAdmin()) {
        http_response_code(403 ); // Forbidden
        echo json_encode(['success' => false, 'message' => 'تعديل الصلاحيات مقصور على مدير النظام.']);
        exit();
    }

    // جلب الدور للتأكد من وجوده ولحماية دور Admin النظامي.
    $role = $roleModel->findById($roleId);
    if (!$role) {
        http_response_code(404); // Not Found
        echo json_encode(['success' => false, 'message' => 'الدور غير موجود.']);
        exit();
    }
    // يُمنع فقط تعديل صلاحيات دور Admin النظامي (حماية صلاحيات النظام الأساسية).
    // أدوار HR/Manager/Staff النظامية تبقى قابلة لتبديل الصلاحيات من قِبل Admin،
    // بينما منع تعديل/حذف هوية الدور (update/destroy) مطبَّق في مكان آخر.
    if ($role->name === 'Admin' && (int)($role->is_system_role ?? 0) === 1) {
        http_response_code(403 ); // Forbidden
        echo json_encode(['success' => false, 'message' => 'لا يمكن تعديل صلاحيات دور Admin النظامي.']);
        exit();
    }

    // جلب الصلاحية المطلوبة (للتحقق من وجودها ولتسجيل اسمها).
    $permission = $roleModel->findPermissionById($permissionId);
    if (!$permission) {
        http_response_code(404 ); // Not Found
        echo json_encode(['success' => false, 'message' => 'الصلاحية غير موجودة.']);
        exit();
    }

    // بند 6 (CD-006): لا يمنح المُنفِّذ صلاحية لا يملكها (طبقة حماية إضافية لتصعيد الصلاحيات).
    if ($isChecked && !Auth::userHasPermission($permission->name)) {
        http_response_code(403 ); // Forbidden
        echo json_encode(['success' => false, 'message' => 'لا يمكنك منح صلاحية لا تملكها.']);
        exit();
    }

    // استدعاء الدالة المناسبة في المودل بناءً على حالة مربع الاختيار
    if ($isChecked) {
        // إذا تم تحديد المربع، أضف الصلاحية
        $success = $roleModel->addPermissionToRole($roleId, $permissionId);
        $action = 'PERMISSION_ADDED';
    } else {
        // إذا تم إلغاء تحديد المربع، احذف الصلاحية
        $success = $roleModel->removePermissionFromRole($roleId, $permissionId);
        $action = 'PERMISSION_REMOVED';
    }

    // إعداد الاستجابة كـ JSON
    header('Content-Type: application/json');

    if ($success) {
        // البند 8 (CD-006): تسجيل القيم قبل/بعد (old/new) مع اسم الصلاحية والمنفّذ.
        // الشكل المعتمد: الإضافة = new فقط، الإزالة = old فقط.
        $permPair = ['role_id' => (int)$roleId, 'permission_id' => (int)$permissionId];
        \App\Core\Audit::log($action, $roleId, 'roles', [
            'permission_id' => $permissionId,
            'permission_name' => $permission->name,
            'old' => $isChecked ? null : $permPair,
            'new' => $isChecked ? $permPair : null,
            'actor_id' => Auth::id(),
        ]);
        if (method_exists(Auth::class, 'clearAdminRoleIdsCache')) {
            Auth::clearAdminRoleIdsCache();
        }
        echo json_encode(['success' => true, 'message' => 'تم تحديث الصلاحية بنجاح.']);
    } else {
        http_response_code(500 ); // Internal Server Error
        echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء تحديث الصلاحية.']);
    }
    exit();

  }
  // في ملف App\Controllers\Admin\RoleController.php

// ... (بعد دالة index وقبل دالة updatePermission)

/**
 * ==================================================
 *           ===>  الدالة الجديدة الأولى هنا  <===
 * ==================================================
 * 
 * تعرض صفحة نموذج إنشاء دور جديد.
 */
public function create() {
    $data = [
        'pageTitle' => 'إضافة دور جديد'
    ];
    $this->view('admin/roles/create', $data);
}

/**
 * ==================================================
 *           ===>  الدالة الجديدة الثانية هنا  <===
 * ==================================================
 * 
 * تعالج بيانات النموذج وتقوم بحفظ الدور الجديد.
 */
public function store() {
    // التأكد من أن الطلب هو POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // 1. تنظيف البيانات القادمة من النموذج
        $roleName = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        // 2. تحقق خادمي صارم من الاسم والوصف
        if ($roleName === '' || $description === ''
            || strlen($roleName) < 3 || strlen($roleName) > 50
            || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $roleName)) {
            \App\Core\Flash::set('اسم الدور يجب أن يكون 3-50 حرفًا إنجليزيًا/رقمًا/underscore ويبدأ بحرف، والوصف مطلوب.', 'danger');
            header('Location: ' . APP_URL . '/admin/roles/create');
            exit();
        }

        // منع الأسماء المحجوزة للأدوار النظامية (case-insensitive)
        if (in_array(strtolower($roleName), array_map('strtolower', $this->reservedRoleNames()), true)) {
            \App\Core\Audit::log('ROLE_CREATE', null, 'roles', [
                'blocked' => true,
                'reason' => 'reserved_role_name',
                'name' => $roleName,
                'actor_id' => Auth::id(),
            ]);
            \App\Core\Flash::set('اسم الدور محجوز لنظام الأدوار.', 'danger');
            header('Location: ' . APP_URL . '/admin/roles/create');
            exit();
        }

        // الأدوار المخصصة فقط: أي محاولة لتمرير is_system_role=1 تُرفض بوضوح.
        if (isset($_POST['is_system_role']) && (string)$_POST['is_system_role'] !== '0') {
            \App\Core\Audit::log('ROLE_CREATE', null, 'roles', [
                'blocked' => true,
                'reason' => 'system_role_flag_rejected',
                'name' => $roleName,
                'actor_id' => Auth::id(),
            ]);
            \App\Core\Flash::set('لا يمكن إنشاء دور نظامي من الواجهة.', 'danger');
            header('Location: ' . APP_URL . '/admin/roles/create');
            exit();
        }

        // 3. إنشاء كائن من المودل
        $roleModel = new \App\Models\Role();

        // 4. استدعاء دالة الإنشاء في المودل (تفرض is_system_role=0)
        if ($roleModel->createRole($roleName, $description)) {
            $newRole = $roleModel->findByName($roleName);
            $newId = (int)($newRole->id ?? 0);
            // في حالة النجاح، سجل الإجراء وعيّن رسالة نجاح
            \App\Core\Audit::log('ROLE_CREATE', $newId ?: null, 'roles', [
                'old' => null,
                'new' => ['id' => $newId, 'name' => $roleName, 'description' => $description, 'is_system_role' => 0],
                'name' => $roleName,
                'actor_id' => Auth::id(),
            ]);
            if (method_exists(Auth::class, 'clearAdminRoleIdsCache')) {
                Auth::clearAdminRoleIdsCache();
            }
            \App\Core\Flash::set('تم إنشاء الدور الجديد بنجاح.', 'success');
        } else {
            // في حالة الفشل، عيّن رسالة خطأ
            \App\Core\Flash::set('حدث خطأ أثناء إنشاء الدور. قد يكون الاسم مستخدماً بالفعل.', 'danger');
        }

        // 5. أعد التوجيه إلى صفحة قائمة الأدوار
        header('Location: ' . APP_URL . '/admin/roles');
        exit();
    }
}
// في ملف App\Controllers\Admin\RoleController.php

// ... (بعد دالة store)

public function update() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['id'] ?? 0);
        $description = trim((string)($_POST['description'] ?? ''));
        if ($id < 1 || $description === '') {
            \App\Core\Flash::set('بيانات تعديل الدور غير صالحة.', 'danger');
            header('Location: ' . APP_URL . '/admin/roles');
            exit();
        }

        $roleModel = new \App\Models\Role();
        // الأدوار النظامية محمية — يُسمح بتعديل الأدوار المخصصة فقط.
        $roleBefore = $this->requireCustomRole($roleModel, $id, 'ROLE_UPDATE');
        $old = [
            'id' => (int)$roleBefore->id,
            'name' => $roleBefore->name,
            'description' => $roleBefore->description,
            'is_system_role' => (int)$roleBefore->is_system_role,
        ];

        if ($roleModel->updateRole($id, $description)) {
          //تجسل العملية
          // البند 8: تسجيل الوصف القديم/الجديد.
          \App\Core\Audit::log('ROLE_UPDATE', $id, 'roles', [
            'old' => $old,
            'new' => ['id' => $id, 'name' => $roleBefore->name, 'description' => $description, 'is_system_role' => 0],
            'actor_id' => Auth::id(),
          ]);
          if (method_exists(Auth::class, 'clearAdminRoleIdsCache')) {
              Auth::clearAdminRoleIdsCache();
          }
          \App\Core\Flash::set('تم تحديث وصف الدور بنجاح.', 'success');
        } else {
            \App\Core\Flash::set('حدث خطأ أثناء تحديث الدور.', 'danger');
        }
        header('Location: ' . APP_URL . '/admin/roles');
        exit();
    }
}

public function destroy() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            \App\Core\Flash::set('بيانات حذف الدور غير صالحة.', 'danger');
            header('Location: ' . APP_URL . '/admin/roles');
            exit();
        }

        $roleModel = new \App\Models\Role();
        // الأدوار النظامية محمية — يُسمح بحذف الأدوار المخصصة فقط.
        $role = $this->requireCustomRole($roleModel, $id, 'ROLE_DELETE');
        $old = [
            'id' => (int)$role->id,
            'name' => $role->name,
            'description' => $role->description,
            'is_system_role' => (int)$role->is_system_role,
        ];

        if ($roleModel->deleteRole($id)) {
          //تجسيل عملية الحذف  
          \App\Core\Audit::log('ROLE_DELETE', $id, 'roles', [
            'old' => $old,
            'new' => null,
            'actor_id' => Auth::id(),
          ]);
          if (method_exists(Auth::class, 'clearAdminRoleIdsCache')) {
              Auth::clearAdminRoleIdsCache();
          }
            \App\Core\Flash::set('تم حذف الدور بنجاح.', 'success');
        } else {
            \App\Core\Flash::set('لا يمكن حذف هذا الدور، قد يكون مرتبطاً بمستخدمين.', 'danger');
        }
        header('Location: ' . APP_URL . '/admin/roles');
        exit();
    }
}



}

