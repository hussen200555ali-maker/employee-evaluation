<?php
namespace App\Models;

use App\Core\Model;

/**
 * ظ…ظˆط¯ظ„ ط§ظ„ظ…ظˆط¸ظپ (Employee)
 * ظ…ط³ط¤ظˆظ„ ط¹ظ† ط§ظ„طھط¹ط§ظ…ظ„ ظ…ط¹ ط¬ط¯ظˆظ„ employees.
 */
class Employee extends Model {

    /**
     * ط¯ط§ظ„ط© ظ„ط¬ظ„ط¨ ط¬ظ…ظٹط¹ ط§ظ„ظ…ظˆط¸ظپظٹظ† ظ…ط¹ ظ…ط¹ظ„ظˆظ…ط§طھ ط¥ط¶ط§ظپظٹط© (ط§ط³ظ… ط§ظ„ظ‚ط³ظ… ظˆط§ظ„ظپط±ط¹).
     *
     * @return array - ظ…طµظپظˆظپط© ظ…ظ† ظƒط§ط¦ظ†ط§طھ ط§ظ„ظ…ظˆط¸ظپظٹظ†.
     */
      public function getAll() {
        // ===> ط§ظ„طھط¹ط¯ظٹظ„ ظ‡ظ†ط§: ط£ط¶ظپظ†ط§ LEFT JOIN ظ…ط¹ ط¬ط¯ظˆظ„ positions <===
        $sql = "SELECT e.*, 
                       p.title as position_title, -- ط¬ظ„ط¨ ط§ط³ظ… ط§ظ„ظ…ظ†طµط¨
                       d.name as department_name, 
                       b.name as branch_name, 
                       m.full_name as manager_name
                FROM employees e
                LEFT JOIN positions p ON e.position_id = p.id -- ط§ظ„ط±ط¨ط· ظ…ط¹ ط¬ط¯ظˆظ„ ط§ظ„ظ…ظ†ط§طµط¨
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN branches b ON e.branch_id = b.id
                LEFT JOIN employees m ON e.manager_id = m.id
                ORDER BY e.full_name ASC";
        
        $this->db->query($sql);
        return $this->db->fetchAll();
    }

    public function getFiltered(array $filters = [], int $limit = 25, int $offset = 0): array {
        $sql = "SELECT e.*, p.title as position_title, d.name as department_name, b.name as branch_name, m.full_name as manager_name
                FROM employees e
                LEFT JOIN positions p ON e.position_id = p.id
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN branches b ON e.branch_id = b.id
                LEFT JOIN employees m ON e.manager_id = m.id
                WHERE 1=1";
        $params = [];
        if (!empty($filters['search'])) {
            $sql .= " AND (e.full_name LIKE :search_name OR e.emp_code LIKE :search_code OR e.nickname LIKE :search_nick)";
            $params[':search_name'] = '%' . $filters['search'] . '%';
            $params[':search_code'] = '%' . $filters['search'] . '%';
            $params[':search_nick'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['branch_id'])) { $sql .= " AND e.branch_id = :branch_id"; $params[':branch_id']=(int)$filters['branch_id']; }
        if (!empty($filters['department_id'])) { $sql .= " AND e.department_id = :department_id"; $params[':department_id']=(int)$filters['department_id']; }
        if (!empty($filters['position_id'])) { $sql .= " AND e.position_id = :position_id"; $params[':position_id']=(int)$filters['position_id']; }
        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) { $sql .= " AND e.is_active = :is_active"; $params[':is_active']=(int)$filters['is_active']; }
        $allowedSort=['full_name','emp_code','created_at','id']; $sort=in_array($filters['sort'] ?? 'full_name',$allowedSort)?$filters['sort']:'full_name'; $dir=strtoupper($filters['dir'] ?? 'ASC')==='DESC'?'DESC':'ASC';
        $sql .= " ORDER BY e.$sort $dir LIMIT :lim OFFSET :off";
        $this->db->query($sql);
        foreach($params as $k=>$v) $this->db->bind($k,$v);
        $this->db->bind(':lim',$limit); $this->db->bind(':off',$offset);
        return $this->db->fetchAll();
    }

    public function countFiltered(array $filters = []): int {
        $sql = "SELECT COUNT(*) as cnt FROM employees e WHERE 1=1";
        $params=[];
        if (!empty($filters['search'])) { $sql.=" AND (e.full_name LIKE :search_name OR e.emp_code LIKE :search_code OR e.nickname LIKE :search_nick)"; $params[':search_name']='%'.$filters['search'].'%'; $params[':search_code']='%'.$filters['search'].'%'; $params[':search_nick']='%'.$filters['search'].'%'; }
        if (!empty($filters['branch_id'])) { $sql.=" AND e.branch_id=:branch_id"; $params[':branch_id']=(int)$filters['branch_id']; }
        if (!empty($filters['department_id'])) { $sql.=" AND e.department_id=:department_id"; $params[':department_id']=(int)$filters['department_id']; }
        if (!empty($filters['position_id'])) { $sql.=" AND e.position_id=:position_id"; $params[':position_id']=(int)$filters['position_id']; }
        if (isset($filters['is_active']) && $filters['is_active']!=='' && $filters['is_active']!==null) { $sql.=" AND e.is_active=:is_active"; $params[':is_active']=(int)$filters['is_active']; }
        $this->db->query($sql);
        foreach($params as $k=>$v) $this->db->bind($k,$v);
        $r=$this->db->fetch(); return (int)($r->cnt ?? 0);
    }
    /**
      * ط¯ط§ظ„ط© ظ„ظ„ط¨ط­ط« ط¹ظ† ظ…ظˆط¸ظپ ظ…ط­ط¯ط¯ ط¨ظˆط§ط³ط·ط© ID.
     * (ط³ظ†ط­طھط§ط¬ظ‡ط§ ظ„ط§ط­ظ‚ط§ظ‹ ظ„طµظپط­ط© ط§ظ„ظ…ظ„ظپ ط§ظ„ط´ط®طµظٹ).
     *
     * @param int $id - ظ…ط¹ط±ظپ ط§ظ„ظ…ظˆط¸ظپ.
     * @return mixed - ظƒط§ط¦ظ† ط§ظ„ظ…ظˆط¸ظپ ط£ظˆ false.
     */
        public function findById($id) {
        // ===> ط§ظ„طھط¹ط¯ظٹظ„ ظ‡ظ†ط§: ط£ط¶ظپظ†ط§ LEFT JOIN ظ…ط¹ ط¬ط¯ظˆظ„ positions <===
        $sql = "SELECT e.*, 
                       p.title as position_title, -- ط¬ظ„ط¨ ط§ط³ظ… ط§ظ„ظ…ظ†طµط¨
                       d.name as department_name, 
                       b.name as branch_name, 
                       m.full_name as manager_name
                FROM employees e
                LEFT JOIN positions p ON e.position_id = p.id -- ط§ظ„ط±ط¨ط· ظ…ط¹ ط¬ط¯ظˆظ„ ط§ظ„ظ…ظ†ط§طµط¨
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN branches b ON e.branch_id = b.id
                LEFT JOIN employees m ON e.manager_id = m.id
                WHERE e.id = :id";

        $this->db->query($sql);
        $this->db->bind(':id', $id);
        return $this->db->fetch();
    }

    /**
     * CD-009: يجلب معرف المدير المباشر لموظف (أو null).
     * @param int $employeeId
     * @return int|null
     */
    public function getManagerId($employeeId) {
        $this->db->query("SELECT manager_id FROM employees WHERE id = :id");
        $this->db->bind(':id', (int)$employeeId);
        $row = $this->db->fetch();
        if (!$row || $row->manager_id === null) {
            return null;
        }
        return (int)$row->manager_id;
    }

    /**
     * CD-009: يفحص هل تعيين $managerId كمدير لـ $employeeId يُنشئ حلقة مفرغة.
     * يمنع اختيار الموظف لنفسه كمدير، ويمنع السلاسل الدائرية (A→B→A أو أطول).
     * يتحرك صاعدًا من المدير المقترح عبر manager_id، ويتوقف عند:
     *   - بلوغ معرف الموظف نفسه (حلقة) → true
     *   - بلوغ NULL (نهاية السلسلة) → false
     *   - بلوغ $cap خطوة (حماية من سلاسل تالفة/دائرية قائمة) → true
     *
     * @param int $employeeId
     * @param int|null $managerId
     * @return bool
     */
    public function wouldCreateManagerCycle($employeeId, $managerId) {
        if ($managerId === null || $managerId === '' || (int)$managerId === 0) {
            return false;
        }
        $employeeId = (int)$employeeId;
        $current = (int)$managerId;
        $visited = [];
        $cap = 100;
        $steps = 0;
        while ($current !== null && $steps < $cap) {
            if ($current === $employeeId) {
                return true;
            }
            if (isset($visited[$current])) {
                return true;
            }
            $visited[$current] = true;
            $current = $this->getManagerId($current);
            $steps++;
        }
        if ($steps >= $cap) {
            return true;
        }
        return false;
    }

    /**
     * CD-009: يحصي المرؤوسين المباشرين لموظف (من manager_id = $id).
     * يُستخدم لمنع حذف مدير لديه مرؤوسون (FK manager_id = ON DELETE SET NULL
     * كان ييتّمهم بصمت).
     * @param int $employeeId
     * @return int
     */
    public function countDirectReports($employeeId) {
        $this->db->query("SELECT COUNT(*) FROM employees WHERE manager_id = :id");
        $this->db->bind(':id', (int)$employeeId);
        return (int)$this->db->fetchColumn();
    }

           /**
     * ط¯ط§ظ„ط© ظ„ط¥ط¶ط§ظپط© ظ…ظˆط¸ظپ ط¬ط¯ظٹط¯ ط¥ظ„ظ‰ ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ (ط§ظ„ظ†ط³ط®ط© ط§ظ„ظ…ط­ط¯ط«ط©).
     *
     * @param array $data - ظ…طµظپظˆظپط© طھط­طھظˆظٹ ط¹ظ„ظ‰ ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ظˆط¸ظپ.
     * @return mixed - ID ط§ظ„ظ…ظˆط¸ظپ ط§ظ„ط¬ط¯ظٹط¯ ط¹ظ†ط¯ ط§ظ„ظ†ط¬ط§ط­, ط£ظˆ false ط¹ظ†ط¯ ط§ظ„ظپط´ظ„.
     */
    public function create($data) {
        $sql = "INSERT INTO employees (emp_code, full_name, nickname, department_id, branch_id, manager_id, position_id, is_active) 
                VALUES (:emp_code, :full_name, :nickname, :department_id, :branch_id, :manager_id, :position_id, :is_active)";
    
        $this->db->query($sql);

        $this->db->bind(':emp_code', $data['emp_code']);
        $this->db->bind(':full_name', $data['full_name']);
        $this->db->bind(':nickname', $data['nickname']); // ط§ظ„ط­ظ‚ظ„ ط§ظ„ط¬ط¯ظٹط¯
        $this->db->bind(':department_id', $data['department_id']);
        $this->db->bind(':branch_id', $data['branch_id']);
        $this->db->bind(':manager_id', $data['manager_id']);
        $this->db->bind(':position_id', $data['position_id']);
        $this->db->bind(':is_active', 1); // ط§ظ„ظ…ظˆط¸ظپ ط§ظ„ط¬ط¯ظٹط¯ ظ†ط´ط· ط¯ط§ط¦ظ…ط§ظ‹

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

// ...
  /**
     * ظٹط­ط¯ظ‘ط« ط¨ظٹط§ظ†ط§طھ ظ…ظˆط¸ظپ ظ…ظˆط¬ظˆط¯ ظپظٹ ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ.
     *
     * @param int $id - ظ…ط¹ط±ظپ ط§ظ„ظ…ظˆط¸ظپ ط§ظ„ظ…ط±ط§ط¯ طھط­ط¯ظٹط«ظ‡.
     * @param array $data - ظ…طµظپظˆظپط© طھط­طھظˆظٹ ط¹ظ„ظ‰ ط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ط¬ط¯ظٹط¯ط© ظ„ظ„ظ…ظˆط¸ظپ.
     * @return bool - true ط¹ظ†ط¯ ط§ظ„ظ†ط¬ط§ط­, false ط¹ظ†ط¯ ط§ظ„ظپط´ظ„.
     */
       /**
     * ظٹط­ط¯ظ‘ط« ط¨ظٹط§ظ†ط§طھ ظ…ظˆط¸ظپ ظ…ظˆط¬ظˆط¯ ظپظٹ ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ (ط§ظ„ظ†ط³ط®ط© ط§ظ„ظ…ط­ط¯ط«ط©).
     *
     * @param int $id - ظ…ط¹ط±ظپ ط§ظ„ظ…ظˆط¸ظپ ط§ظ„ظ…ط±ط§ط¯ طھط­ط¯ظٹط«ظ‡.
     * @param array $data - ظ…طµظپظˆظپط© طھط­طھظˆظٹ ط¹ظ„ظ‰ ط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ط¬ط¯ظٹط¯ط© ظ„ظ„ظ…ظˆط¸ظپ.
     * @return bool - true ط¹ظ†ط¯ ط§ظ„ظ†ط¬ط§ط­, false ط¹ظ†ط¯ ط§ظ„ظپط´ظ„.
     */
   public function update($id, $data) {
        $sql = "UPDATE employees 
                SET 
                    emp_code = :emp_code, 
                    full_name = :full_name, 
                    nickname = :nickname,
                    department_id = :department_id, 
                    branch_id = :branch_id, 
                    manager_id = :manager_id, 
                    position_id = :position_id,
                    is_active = :is_active
                WHERE 
                    id = :id";
        
        $this->db->query($sql);

        $this->db->bind(':id', $id);
        $this->db->bind(':emp_code', $data['emp_code']);
        $this->db->bind(':full_name', $data['full_name']);
        $this->db->bind(':nickname', $data['nickname']); // ط§ظ„ط­ظ‚ظ„ ط§ظ„ط¬ط¯ظٹط¯
        $this->db->bind(':department_id', $data['department_id']);
        $this->db->bind(':branch_id', $data['branch_id']);
        $this->db->bind(':manager_id', $data['manager_id']);
        $this->db->bind(':position_id', $data['position_id']);
        $this->db->bind(':is_active', $data['is_active']);

        return $this->db->execute();
    }

  
  
    /**
     * ظٹط­ط°ظپ ظ…ظˆط¸ظپط§ظ‹ ظ…ظ† ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ.
     *
     * @param int $id - ظ…ط¹ط±ظپ ط§ظ„ظ…ظˆط¸ظپ ط§ظ„ظ…ط±ط§ط¯ ط­ط°ظپظ‡.
     * @return bool - true ط¹ظ†ط¯ ط§ظ„ظ†ط¬ط§ط­, false ط¹ظ†ط¯ ط§ظ„ظپط´ظ„.
     */
    public function delete($id) {
        $this->db->query('DELETE FROM employees WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
 /**
     * ==================================================
     *           ===>  ط§ظ„ط¯ط§ظ„ط© ط§ظ„ط¬ط¯ظٹط¯ط© ظ‡ظ†ط§  <===
     * ==================================================
     * 
     * ظٹط¬ظ„ط¨ ظ‚ط§ط¦ظ…ط© ط¨ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ط°ظٹظ† ظ„ظٹط³ ظ„ط¯ظٹظ‡ظ… ط­ط³ط§ط¨ ظ…ط³طھط®ط¯ظ… ظ…ط±طھط¨ط· ط¨ظ‡ظ… ط¨ط¹ط¯.
     * طھط¬ظ„ط¨ ظپظ‚ط· ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ط°ظٹظ† ظ„ظٹط³ ظ„ط¯ظٹظ‡ظ… ط­ط³ط§ط¨ ظ…ط³طھط®ط¯ظ… ظ…ط±طھط¨ط· ط¨ظ‡ظ…طŒ ط­طھظ‰ ظ„ط§ طھط±ط¨ط· ظ…ظˆط¸ظپط§ظ‹ ظˆط§ط­ط¯ط§ظ‹ ط¨ط­ط³ط§ط¨ظٹظ† ط¹ظ† ط·ط±ظٹظ‚ ط§ظ„ط®ط·ط£.
     * @return array
     */
    public function getUnlinkedEmployees() {
        $sql = "SELECT e.id, e.full_name, e.emp_code,
                       e.branch_id, e.department_id,
                       b.name AS branch_name, d.name AS department_name
                FROM employees e
                LEFT JOIN users u ON e.id = u.employee_id
                LEFT JOIN branches b ON e.branch_id = b.id
                LEFT JOIN departments d ON e.department_id = d.id
                WHERE u.id IS NULL
                ORDER BY e.full_name ASC";

        $this->db->query($sql);
        return $this->db->fetchAll();
    }

    public function getAvailableEmployeesForUser($currentEmployeeId) {
    $sql = "SELECT e.id, e.full_name, e.emp_code,
                   e.branch_id, e.department_id,
                   b.name AS branch_name, d.name AS department_name
            FROM employees e
            LEFT JOIN users u ON e.id = u.employee_id
            LEFT JOIN branches b ON e.branch_id = b.id
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE u.id IS NULL OR e.id = :current_employee_id
            ORDER BY e.full_name ASC";
    $this->db->query($sql);
    $this->db->bind(':current_employee_id', $currentEmployeeId);
    return $this->db->fetchAll();
}
/**
 * =================================================================
 * ط¯ط§ظ„ط© ط¬ط¯ظٹط¯ط©: ط¬ظ„ط¨ ظƒظ„ طھظپط§طµظٹظ„ ط§ظ„ظ…ظˆط¸ظپ ظ„ط¥ظ†ط´ط§ط، "ظ†ط³ط®ط© طھط§ط±ظٹط®ظٹط©"
 * =================================================================
 * ظ‡ط°ظ‡ ط§ظ„ط¯ط§ظ„ط© طھط¬ظ„ط¨ ظƒظ„ ط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط·ظ„ظˆط¨ط© ظ„طھط®ط²ظٹظ†ظ‡ط§ ظپظٹ ط¬ط¯ظˆظ„ ط§ظ„طھظ‚ظٹظٹظ…ط§طھطŒ
 * ظ…ظ…ط§ ظٹط¶ظ…ظ† ط¯ظ‚ط© ط§ظ„طھظ‚ط§ط±ظٹط± ط§ظ„طھط§ط±ظٹط®ظٹط©.
 *
 * @param int $id - ظ…ط¹ط±ظپ ط§ظ„ظ…ظˆط¸ظپ.
 * @return object|false - ظƒط§ط¦ظ† ظٹط­طھظˆظٹ ط¹ظ„ظ‰ ظƒظ„ طھظپط§طµظٹظ„ ط§ظ„ظ…ظˆط¸ظپ ط£ظˆ false.
 */
public function getDetailsForSnapshot($id) {
    $sql = "SELECT 
                e.full_name, 
                e.emp_code,
                e.nickname,
                b.name as branch_name,
                d.name as department_name,
                p.title as position_title
            FROM 
                employees e
            LEFT JOIN 
                branches b ON e.branch_id = b.id
            LEFT JOIN 
                departments d ON e.department_id = d.id
            LEFT JOIN 
                positions p ON e.position_id = p.id
            WHERE 
                e.id = :id";

    $this->db->query($sql);
    $this->db->bind(':id', $id);
    return $this->db->fetch();
}

/**
 * =================================================================
 * ط¯ط§ظ„ط© ط¬ط¯ظٹط¯ط©: ظ„ظ„ط¨ط­ط« ط¹ظ† ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ظ†ط´ط·ظٹظ† (ظ„ظ„ط¥ظƒظ…ط§ظ„ ط§ظ„طھظ„ظ‚ط§ط¦ظٹ) - ط§ظ„ظ†ط³ط®ط© ط§ظ„ظ…طµط­ط­ط©
 * =================================================================
 * @param string $query - ط§ظ„ظ†طµ ط§ظ„ط°ظٹ ظٹطھظ… ط§ظ„ط¨ط­ط« ط¹ظ†ظ‡.
 * @return array - ظ…طµظپظˆظپط© ظ…ظ† ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ظ…طھط·ط§ط¨ظ‚ظٹظ†.
 */
    /**
     * Find employees by department ID
     */
    public function findByDepartment($departmentId): array
    {
        $this->db->query("SELECT e.*, p.title as position_title, d.name as department_name, b.name as branch_name
                          FROM employees e
                          LEFT JOIN positions p ON e.position_id = p.id
                          LEFT JOIN departments d ON e.department_id = d.id
                          LEFT JOIN branches b ON e.branch_id = b.id
                          WHERE e.department_id = :dept_id
                          ORDER BY e.full_name ASC");
        $this->db->bind(':dept_id', $departmentId);
        return $this->db->fetchAll();
    }

public function search($query, $limit = 10, $offset = 0) {
    // CD-040.2: JOIN branches/departments/positions so the unified
    // evaluation page can display and filter results by branch/dept.
    // DEF-V2-05: symmetric Arabic normalization (hamza/taa marbuta/alef maqsura/tashkeel/spaces).
    $query = trim((string)$query);
    if ($query === '') {
        return [];
    }
    $limit = max(1, min(50, (int)$limit));
    $needle = \App\Services\EmployeeMatcher::normalizeKey($query);
    $codeNeedle = mb_strtolower(trim($query), 'UTF-8');

    $sql = "SELECT e.id, e.emp_code, e.full_name, e.position_id,
                   e.branch_id, b.name AS branch_name,
                   e.department_id, d.name AS department_name,
                   p.title AS position_title
            FROM employees e
            LEFT JOIN branches b ON e.branch_id = b.id
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            WHERE e.is_active = 1
            ORDER BY e.full_name ASC";

    $this->db->query($sql);
    $rows = $this->db->fetchAll() ?: [];
    $out = [];
    foreach ($rows as $row) {
        $name = (string)($row->full_name ?? '');
        $code = (string)($row->emp_code ?? '');
        $nameNorm = \App\Services\EmployeeMatcher::normalizeKey($name);
        $codeNorm = mb_strtolower(trim($code), 'UTF-8');
        $nameMatch = ($needle !== '' && mb_strpos($nameNorm, $needle) !== false);
        $codeMatch = ($codeNeedle !== '' && mb_strpos($codeNorm, $codeNeedle) !== false);
        if ($nameMatch || $codeMatch) {
            $out[] = $row;
            if (count($out) >= $limit) {
                break;
            }
        }
    }
    return $out;
}

 
    /**
     * =================================================================
     * ط¯ط§ظ„ط© ط¬ظ„ط¨ ط§ظ„ظ…ظˆط¸ظپظٹظ† ظ…ط¹ ظ…ظ„ط®طµ ظ„طھظ‚ظٹظٹظ…ط§طھظ‡ظ… (ط§ظ„ظ†ط³ط®ط© ط§ظ„ظ…طµط­ط­ط©)
     * =================================================================
     * @param array $filters - ظ…طµظپظˆظپط© طھط­طھظˆظٹ ط¹ظ„ظ‰ ظپظ„ط§طھط± ط§ظ„ط¨ط­ط«
     * @return array
     */
    /* =================================================================
       CD-043-EF: أدوات فلاتر صفحة ملفات الأداء — محصورة في هذه الشاشة فقط.
       ================================================================= */
    private function efNormalizeArabic($value){
        return str_replace(['أ','إ','آ','ة','ـ'], ['ا','ا','ا','ه',''], (string)$value);
    }

    private function efArabicExpr($column){
        return "REPLACE(REPLACE(REPLACE(REPLACE($column,'أ','ا'),'إ','ا'),'آ','ا'),'ة','ه')";
    }

    private function efTypeTargets($type){
        $map = [
            'employee' => ['employee'],
            'course'   => ['employee_in_course','course'],
            'workshop' => ['employee_in_workshop','workshop'],
            'skill'    => ['skill'],
        ];
        return isset($map[$type]) ? $map[$type] : [];
    }

    private function efEmployeeClauses($filters, $prefix){
        $parts=[]; $params=[];

        $search=$this->efNormalizeArabic(trim((string)($filters['search'] ?? '')));
        if(function_exists('mb_substr')){ $search=mb_substr($search,0,100); } else { $search=substr($search,0,100); }
        if($search!==''){
            $like='%'.$search.'%';
            $name=$this->efArabicExpr('e.full_name');
            $pos=$this->efArabicExpr('p.title');
            $branch=$this->efArabicExpr('b.name');
            $dept=$this->efArabicExpr('d.name');
            $parts[]="($name LIKE :{$prefix}_search_name OR e.emp_code LIKE :{$prefix}_search_code OR $pos LIKE :{$prefix}_search_pos OR $branch LIKE :{$prefix}_search_branch OR $dept LIKE :{$prefix}_search_dept)";
            $params[":{$prefix}_search_name"]=$like;
            $params[":{$prefix}_search_code"]=$like;
            $params[":{$prefix}_search_pos"]=$like;
            $params[":{$prefix}_search_branch"]=$like;
            $params[":{$prefix}_search_dept"]=$like;
        }

        if(!empty($filters['branch_id']) && (int)$filters['branch_id']>0){
            $parts[]="e.branch_id = :{$prefix}_branch";
            $params[":{$prefix}_branch"]=(int)$filters['branch_id'];
        }
        if(!empty($filters['department_id']) && (int)$filters['department_id']>0){
            $parts[]="e.department_id = :{$prefix}_dept";
            $params[":{$prefix}_dept"]=(int)$filters['department_id'];
        }

        return [implode(' AND ', $parts), $params];
    }

    private function efEvaluationClauses($filters, $prefix, $evalAlias, $tplAlias, $inJoin){
        $parts=[]; $params=[];

        if(!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$filters['date_from'])){
            $parts[]="{$evalAlias}.evaluation_date >= :{$prefix}_date_from";
            $params[":{$prefix}_date_from"]=(string)$filters['date_from'];
        }
        if(!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$filters['date_to'])){
            $parts[]="{$evalAlias}.evaluation_date <= :{$prefix}_date_to";
            $params[":{$prefix}_date_to"]=(string)$filters['date_to'];
        }

        $allowedStatus=['draft','pending_review','approved','completed','archived','expired'];
        if(!empty($filters['status']) && in_array($filters['status'],$allowedStatus,true)){
            $parts[]="{$evalAlias}.status = :{$prefix}_status";
            $params[":{$prefix}_status"]=(string)$filters['status'];
        }

        if(isset($filters['score_min']) && $filters['score_min']!=='' && is_numeric($filters['score_min'])){
            $parts[]="{$evalAlias}.final_score >= :{$prefix}_score_min";
            $params[":{$prefix}_score_min"]=(float)$filters['score_min'];
        }
        if(isset($filters['score_max']) && $filters['score_max']!=='' && is_numeric($filters['score_max'])){
            $parts[]="{$evalAlias}.final_score <= :{$prefix}_score_max";
            $params[":{$prefix}_score_max"]=(float)$filters['score_max'];
        }

        if(!empty($filters['template_id']) && (int)$filters['template_id']>0){
            $parts[]="{$evalAlias}.template_id = :{$prefix}_template";
            $params[":{$prefix}_template"]=(int)$filters['template_id'];
        }

        if(!empty($filters['type'])){
            $targets=$this->efTypeTargets((string)$filters['type']);
            if(!empty($targets)){
                $ph=[];
                foreach($targets as $i=>$target){
                    $key=":{$prefix}_type_{$i}";
                    $ph[]=$key;
                    $params[$key]=$target;
                }
                if($inJoin){
                    $parts[]="{$evalAlias}.template_id IN (SELECT id FROM form_templates WHERE target_type IN (".implode(',',$ph)."))";
                }else{
                    $parts[]="{$tplAlias}.target_type IN (".implode(',',$ph).")";
                }
            }
        }

        return [implode(' AND ', $parts), $params];
    }

    /**
     * CD-043-EF: قائمة الموظفين مع ملخص تقييماتهم — فلاتر وترتيب خادمي.
     */
    public function getEmployeesWithEvaluationSummary($filters = [], $page = 1, $perPage = 15) {
        list($empCond, $empParams) = $this->efEmployeeClauses($filters, 'm');
        list($evalCond, $evalParams) = $this->efEvaluationClauses($filters, 'm', 'eval', null, true);
        list($subCond, $subParams) = $this->efEvaluationClauses($filters, 's', 'ev2', 'ft2', false);

        $evalJoin = " LEFT JOIN evaluations eval ON e.id = eval.evaluated_employee_id";
        if ($evalCond !== '') { $evalJoin .= " AND " . $evalCond; }

        $subWhere = " WHERE ev2.evaluated_employee_id = e.id";
        if ($subCond !== '') { $subWhere .= " AND " . $subCond; }

        $sql = "SELECT
                    e.id,
                    e.full_name,
                    e.emp_code,
                    p.title as position_title,
                    b.name as branch_name,
                    d.name as department_name,
                    COUNT(eval.id) as evaluations_count,
                    MAX(eval.evaluation_date) as last_evaluation_date,
                    AVG(eval.final_score) as average_score,
                    (
                        SELECT GROUP_CONCAT(DISTINCT
                            CASE
                                WHEN ft2.target_type = 'skill' THEN 'skill'
                                WHEN ft2.target_type IN ('employee_in_workshop','workshop') THEN 'workshop'
                                WHEN ft2.target_type IN ('employee_in_course','course') THEN 'course'
                                WHEN ft2.target_type = 'employee' THEN 'employee'
                                ELSE ft2.target_type
                            END
                            ORDER BY ft2.target_type SEPARATOR ','
                        )
                        FROM evaluations ev2
                        LEFT JOIN form_templates ft2 ON ft2.id = ev2.template_id
                        " . $subWhere . "
                    ) as eval_types
                FROM employees e
                LEFT JOIN positions p ON e.position_id = p.id
                LEFT JOIN branches b ON e.branch_id = b.id
                LEFT JOIN departments d ON e.department_id = d.id
                " . $evalJoin . "
                WHERE 1=1" . ($empCond !== '' ? " AND " . $empCond : "") . "
                GROUP BY e.id, e.full_name, e.emp_code, p.title, b.name, d.name";

        // CD-043-EF: أي فلتر على التقييمات يستبعد الموظفين بلا تقييم مطابق،
        // بينما تبقى شاشة بدون فلاتر تعرض الموظفين غير المقيّمين.
        $coverage = (string)($filters['coverage'] ?? '');
        if ($coverage === 'none') { $sql .= " HAVING COUNT(eval.id) = 0"; }
        elseif ($coverage === 'has' || $evalCond !== '') { $sql .= " HAVING COUNT(eval.id) > 0"; }

        // CD-043-EF: ترتيب خادمي موسّع — نفس المفاتيح المستخدمة في واجهة «الترتيب»
        // وروابط رأس الجدول. nulls تضع غير المقيّمين في النهاية دائماً.
        $sortMap = [
            'name'            => ['col' => 'e.full_name',          'dir' => 'ASC'],
            'count'           => ['col' => 'evaluations_count',     'dir' => 'DESC'],
            // MySQL لا يسمح باستخدام alias داخل تعبير ORDER BY ... IS NULL،
            // لذلك نكرّر التعبير التجميعي هنا مع إبقاء الاسم المعروض في SELECT.
            'score'           => ['col' => 'AVG(eval.final_score)',       'dir' => 'DESC', 'nulls' => 'AVG(eval.final_score) IS NULL ASC, '],
            'last_date'       => ['col' => 'MAX(eval.evaluation_date)',  'dir' => 'DESC', 'nulls' => 'MAX(eval.evaluation_date) IS NULL ASC, '],
            'branch_name'     => ['col' => 'b.name',                'dir' => 'ASC'],
            'department_name' => ['col' => 'd.name',                'dir' => 'ASC'],
            'position_title'  => ['col' => 'p.title',               'dir' => 'ASC'],
            'emp_code'        => ['col' => 'e.emp_code',            'dir' => 'ASC'],
        ];
        $sort = (string)($filters['sort'] ?? '');
        if (isset($sortMap[$sort])) {
            $dir = strtoupper((string)($filters['dir'] ?? ''));
            if ($dir !== 'ASC' && $dir !== 'DESC') { $dir = $sortMap[$sort]['dir']; }
            $nulls = isset($sortMap[$sort]['nulls']) ? $sortMap[$sort]['nulls'] : '';
            $sql .= " ORDER BY " . $nulls . $sortMap[$sort]['col'] . " " . $dir . ", e.id ASC";
        } else {
            $sql .= " ORDER BY MAX(eval.evaluation_date) IS NULL ASC, MAX(eval.evaluation_date) DESC, e.full_name ASC";
        }

        $offset = max(0, ($page - 1) * $perPage);
        $sql .= " LIMIT :limit OFFSET :offset";

        $params = $empParams + $evalParams + $subParams;
        $this->db->query($sql);
        foreach ($params as $key => $value) { $this->db->bind($key, $value); }
        $this->db->bind(':limit', (int)$perPage);
        $this->db->bind(':offset', (int)$offset);

        return $this->db->fetchAll();
    }

    /**
     * CD-043-EF: العدّ الكامل بعد تطبيق نفس الفلاتر، للترقيم الصحيح.
     */
    public function getEmployeesWithEvaluationSummaryCount($filters = []) {
        list($empCond, $empParams) = $this->efEmployeeClauses($filters, 'c');
        list($evalCond, $evalParams) = $this->efEvaluationClauses($filters, 'c', 'eval', null, true);

        $evalJoin = " LEFT JOIN evaluations eval ON e.id = eval.evaluated_employee_id";
        if ($evalCond !== '') { $evalJoin .= " AND " . $evalCond; }

        $sql = "SELECT COUNT(*) FROM (
                    SELECT e.id
                    FROM employees e
                    LEFT JOIN positions p ON e.position_id = p.id
                    LEFT JOIN branches b ON e.branch_id = b.id
                    LEFT JOIN departments d ON e.department_id = d.id
                    " . $evalJoin . "
                    WHERE 1=1" . ($empCond !== '' ? " AND " . $empCond : "") . "
                    GROUP BY e.id";

        // نفس قاعدة الاستبعاد هنا حتى يطابق العددُ الصفوفَ المعروضة دائماً.
        $coverage = (string)($filters['coverage'] ?? '');
        if ($coverage === 'none') { $sql .= " HAVING COUNT(eval.id) = 0"; }
        elseif ($coverage === 'has' || $evalCond !== '') { $sql .= " HAVING COUNT(eval.id) > 0"; }
        $sql .= " ) AS ef_directory_count";

        $params = $empParams + $evalParams;
        $this->db->query($sql);
        foreach ($params as $key => $value) { $this->db->bind($key, $value); }
        return (int)$this->db->fetchColumn();
    }
// ظپظٹ ظ…ظ„ظپ: app/Models/Employee.php
public function getEmployeesWithCompletedEvaluations() {
    $sql = "SELECT DISTINCT e.id, e.full_name, e.emp_code 
            FROM employees e
            JOIN evaluations eval ON e.id = eval.evaluated_employee_id
            WHERE eval.status IN ('approved','completed')
            ORDER BY e.full_name ASC";
    $this->db->query($sql);
    return $this->db->fetchAll();
}
  

        /**
     * =================================================================
     *            ===>  ط§ظ„ط¯ظˆط§ظ„ ط§ظ„ط¬ط¯ظٹط¯ط© ظ„ظ„طھط­ظ„ظٹظ„ ط§ظ„ط¬ظ…ط§ط¹ظٹ  <===
     * =================================================================
     */

    /**
     * ظٹط¬ظ„ط¨ IDs ط¬ظ…ظٹط¹ ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ظ†ط´ط·ظٹظ† ظپظٹ ظ‚ط³ظ… ظ…ط¹ظٹظ†.
     *
     * @param int $departmentId
     * @return array
     */
  public function getEmployeeIdsByDepartment($departmentId) {
    $this->db->query("SELECT id FROM employees WHERE department_id = :dept_id AND is_active = 1");
    $this->db->bind(':dept_id', (int)$departmentId);
    $results = $this->db->fetchAll();
    return array_map(function($row) {
        return $row->id;
    }, $results);
}

    /**
     * ظٹط¬ظ„ط¨ IDs ط¬ظ…ظٹط¹ ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ظ†ط´ط·ظٹظ† ظپظٹ ظپط±ط¹ ظ…ط¹ظٹظ†.
     *
     * @param int $branchId
     * @return array
     */
public function getEmployeeIdsByBranch($branchId) {
    $this->db->query("SELECT id FROM employees WHERE branch_id = :branch_id AND is_active = 1");
    $this->db->bind(':branch_id', (int)$branchId);
    $results = $this->db->fetchAll();
    return array_map(function($row) {
        return $row->id;
    }, $results);
}


    /**
     * ظٹط¬ظ„ط¨ IDs ط¬ظ…ظٹط¹ ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ظ†ط´ط·ظٹظ† ظپظٹ ط§ظ„ط´ط±ظƒط©.
     *
     * @return array
     */
public function getAllActiveEmployeeIds() {
    $this->db->query("SELECT id FROM employees WHERE is_active = 1");
    $results = $this->db->fetchAll();
    return array_map(function($row) {
        return $row->id;
    }, $results);
}
 /**
     * ==================================================
     *           ===>  ط§ظ„ط¯ط§ظ„ط© ط§ظ„ط¬ط¯ظٹط¯ط© ظ‡ظ†ط§  <===
     * ==================================================
     * 
     * ظٹط¨ط­ط« ط¹ظ† ظ…ظˆط¸ظپ ط¨ظˆط§ط³ط·ط© ط§ظ„ط±ظ‚ظ… ط§ظ„ظˆط¸ظٹظپظٹ.
     *
     * @param string $empCode ط§ظ„ط±ظ‚ظ… ط§ظ„ظˆط¸ظٹظپظٹ ظ„ظ„ظ…ظˆط¸ظپ.
     * @return mixed ظƒط§ط¦ظ† ط§ظ„ظ…ظˆط¸ظپ ط¥ط°ط§ طھظ… ط§ظ„ط¹ط«ظˆط± ط¹ظ„ظٹظ‡, ط£ظˆ false ط¥ط°ط§ ظ„ظ… ظٹطھظ….
     */
    public function findByEmpCode($empCode) {
        // ظ„ط§ ظ†ظ†ظپط° ط§ظ„ط§ط³طھط¹ظ„ط§ظ… ط¥ط°ط§ ظƒط§ظ† ط§ظ„ط±ظ‚ظ… ط§ظ„ظˆط¸ظٹظپظٹ ظپط§ط±ط؛ظ‹ط§
        if (empty($empCode)) {
            return false;
        }

        $this->db->query("SELECT id, emp_code FROM employees WHERE emp_code = :emp_code");
        $this->db->bind(':emp_code', $empCode);
        return $this->db->fetch();
    }
}

