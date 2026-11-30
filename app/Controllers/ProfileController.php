<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\Profile;

/**
 * صفحة «حسابي» — عرض فقط للمستخدم المسجّل دخوله.
 * لا توجد أي عملية كتابة أو مسار POST في هذا المتحكم.
 */
class ProfileController extends Controller {

    public function __construct() {
        if (!Auth::check()) {
            header('Location: ' . APP_URL . '/login');
            exit();
        }
    }

    public function show() {
        $userId = (int)Auth::id();
        $model = new Profile();

        try {
            $account = $model->getAccount($userId);
        } catch (\Throwable $e) {
            $account = null;
        }

        // فحص الحالة من DB في كل طلب — لا نعتمد على نسخة الجلسة القديمة.
        if (!$account || (string)($account->status ?? '') !== 'active') {
            $message = $account
                ? 'حسابك غير نشط حالياً — يرجى مراجعة مسؤول النظام.'
                : 'تعذّر التحقق من حسابك — يرجى تسجيل الدخول مجدداً.';
            $this->invalidateAndRedirect($message);
        }

        $queryError = false;
        try {
            $roles = $model->getRoles($userId);
            $employee = !empty($account->employee_id)
                ? $model->getLinkedEmployee((int)$account->employee_id)
                : null;
            $activity = $model->getRecentActivity($userId, 5);
            $lastPasswordChange = $model->getLastPasswordChange($userId);
        } catch (\Throwable $e) {
            // لا تُعرض بيانات جزئية قد تكون مضللة؛ بطاقات فارغة + رسالة واضحة.
            $queryError = true;
            $roles = [];
            $employee = null;
            $activity = [];
            $lastPasswordChange = null;
        }

        $displayName = '';
        if ($employee && trim((string)($employee->full_name ?? '')) !== '') {
            $displayName = (string)$employee->full_name;
        } else {
            $displayName = (string)($account->username ?? '');
        }
        $displayName = trim($displayName) !== '' ? $displayName : 'مستخدم';

        $statusLabels = [
            'active'   => 'نشط',
            'suspended'=> 'موقوف',
            'invited'  => 'مدعو',
        ];

        $activityLabels = [
            'USER_LOGIN_SUCCESS'  => ['label' => 'تسجيل دخول ناجح', 'icon' => 'fa-sign-in-alt', 'tone' => 'mint'],
            'USER_PASSWORD_CHANGE'=> ['label' => 'تغيير كلمة المرور', 'icon' => 'fa-key', 'tone' => 'gold'],
            'USER_PASSWORD_RESET' => ['label' => 'إعادة تعيين كلمة المرور بواسطة المسؤول', 'icon' => 'fa-key', 'tone' => 'gold'],
            'USER_UPDATE'         => ['label' => 'تحديث بيانات الحساب بواسطة المسؤول', 'icon' => 'fa-user-edit', 'tone' => 'blue'],
            'USER_ROLE_UPDATE'    => ['label' => 'تحديث دور الحساب بواسطة المسؤول', 'icon' => 'fa-user-shield', 'tone' => 'blue'],
            'USER_ACTIVATED'      => ['label' => 'تفعيل الحساب', 'icon' => 'fa-check-circle', 'tone' => 'mint'],
            'USER_SUSPENDED'      => ['label' => 'إيقاف الحساب', 'icon' => 'fa-pause-circle', 'tone' => 'red'],
        ];

        $this->view('profile/show', [
            'pageTitle'          => 'حسابي',
            'account'            => $account,
            'roles'              => $roles,
            'employee'           => $employee,
            'activity'           => $activity,
            'lastPasswordChange' => $lastPasswordChange,
            'displayName'        => $displayName,
            'avatarInitial'      => mb_substr($displayName, 0, 1, 'UTF-8'),
            'statusLabel'        => $statusLabels[(string)$account->status] ?? (string)$account->status,
            'activityLabels'     => $activityLabels,
            'queryError'         => $queryError,
        ]);
    }

    /** نفس نمط Auth::invalidateSessionIfPermissionsChanged(): تطهير + تجديد ID + رسالة. */
    private function invalidateAndRedirect(string $message): void {
        session_unset();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Flash::set($message, 'warning');
        header('Location: ' . APP_URL . '/login');
        exit();
    }
}
