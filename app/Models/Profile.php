<?php
namespace App\Models;

use App\Core\Model;

/**
 * استعلامات قراءة فقط لصفحة «حسابي».
 *
 * لا تحتوي هذه الفئة على أي عملية UPDATE/INSERT/DELETE، ولا تُعيد password_hash
 * أو تفاصيل audit_logs الخام إلى الطبقة العليا.
 */
class Profile extends Model {

    /** بيانات الحساب الأساسية للمستخدم الحالي (بدون أسرار المصادقة). */
    public function getAccount(int $userId) {
        $this->db->query("SELECT u.id, u.username, u.email, u.status, u.employee_id,
                                 u.last_login_at, u.created_at, u.updated_at
                          FROM users u
                          WHERE u.id = :uid
                          LIMIT 1");
        $this->db->bind(':uid', $userId, \PDO::PARAM_INT);
        return $this->db->fetch();
    }

    /** أسماء الأدوار فقط — لا مفاتيح صلاحيات ولا تفاصيل تقنية. */
    public function getRoles(int $userId): array {
        $this->db->query("SELECT DISTINCT r.name
                          FROM roles r
                          JOIN user_roles ur ON ur.role_id = r.id
                          WHERE ur.user_id = :uid
                          ORDER BY r.name ASC");
        $this->db->bind(':uid', $userId, \PDO::PARAM_INT);

        $roles = [];
        foreach ($this->db->fetchAll() as $row) {
            $name = trim((string)($row->name ?? ''));
            if ($name !== '') {
                $roles[] = $name;
            }
        }
        return $roles;
    }

    /** بيانات الموظف المرتبط بالمستخدم نفسه فقط، بدون تقييمات أو تقارير. */
    public function getLinkedEmployee(int $employeeId) {
        $employeeId = (int)$employeeId;
        if ($employeeId <= 0) {
            return null;
        }

        $this->db->query("SELECT e.id, e.emp_code, e.full_name, e.is_active,
                                 p.title AS position_title,
                                 d.name AS department_name,
                                 b.name AS branch_name
                          FROM employees e
                          LEFT JOIN positions p ON p.id = e.position_id
                          LEFT JOIN departments d ON d.id = e.department_id
                          LEFT JOIN branches b ON b.id = e.branch_id
                          WHERE e.id = :eid
                          LIMIT 1");
        $this->db->bind(':eid', $employeeId, \PDO::PARAM_INT);
        return $this->db->fetch();
    }

    /**
     * أحداث مختصرة تخص المستخدم الحالي فقط.
     *
     * audit_logs.user_id = الفاعل، بينما entity_id = المستخدم المتأثر في أحداث
     * الإدارة. لذلك يُقبل الحدث إن كان المستخدم فاعلاً أو كان هو السجل المتأثر،
     * ويُقيَّد بنوع معروف مسبقاً حتى لا تُعرض أحداث غير ذات صلة.
     */
    public function getRecentActivity(int $userId, int $limit = 5): array {
        $limit = max(1, min(10, $limit));
        $sql = "SELECT a.action, a.created_at
                FROM audit_logs a
                WHERE a.action IN (
                    'USER_LOGIN_SUCCESS',
                    'USER_PASSWORD_CHANGE',
                    'USER_PASSWORD_RESET',
                    'USER_UPDATE',
                    'USER_ROLE_UPDATE',
                    'USER_ACTIVATED',
                    'USER_SUSPENDED'
                )
                AND (
                    a.user_id = :uid_actor
                    OR (a.entity_type = 'users' AND a.entity_id = :uid_entity)
                )
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT {$limit}";

        $this->db->query($sql);
        // مسندات مختلفة لنفس القيمة: PDO لا يقبل تكرار الاسم نفسه في استعلام واحد.
        $this->db->bind(':uid_actor', $userId, \PDO::PARAM_INT);
        $this->db->bind(':uid_entity', $userId, \PDO::PARAM_INT);
        return $this->db->fetchAll();
    }

    /**
     * آخر تغيير موثوق لكلمة المرور من سجل التدقيق، أو null إن لم يوجد سجل.
     * يُعرض السطر في الواجهة فقط عند وجود قيمة فعلية.
     */
    public function getLastPasswordChange(int $userId) {
        $this->db->query("SELECT MAX(a.created_at)
                          FROM audit_logs a
                          WHERE a.entity_type = 'users'
                            AND a.entity_id = :uid
                            AND a.action IN ('USER_PASSWORD_CHANGE', 'USER_PASSWORD_RESET')");
        $this->db->bind(':uid', $userId, \PDO::PARAM_INT);
        $value = $this->db->fetchColumn();
        return ($value && $value !== '0000-00-00 00:00:00') ? (string)$value : null;
    }
}
