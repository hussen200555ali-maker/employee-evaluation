<?php
namespace App\Models;
use App\Core\Model;

/**
 * CD-036 : TrainingProgram — unified programs (training_programs table)
 * Framework-matched: extends App\Core\Model, uses $this->db (FETCH_OBJ).
 */
class TrainingProgram extends Model {

    private const JOIN = "SELECT tp.*, b.name AS branch_name, d.name AS department_name, tc.name AS catalog_name
        FROM training_programs tp
        LEFT JOIN branches          b  ON b.id  = tp.executing_branch_id
        LEFT JOIN departments       d  ON d.id  = tp.executing_department_id
        LEFT JOIN training_catalogs tc ON tc.id = tp.catalog_id";

    public function all(?string $type = null): array {
        $sql  = self::JOIN;
        $params = [];
        if ($type !== null) { $sql .= " WHERE tp.type = :type"; $params[':type'] = $type; }
        $sql .= " ORDER BY tp.start_date DESC, tp.id DESC";
        $this->db->query($sql);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        return $this->db->fetchAll() ?: [];
    }

    public function find(int $id) {
        $this->db->query(self::JOIN . " WHERE tp.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->fetch() ?: null;
    }

    /** @return int|false new id */
    public function create(array $d) {
        $this->db->query("INSERT INTO training_programs
            (type, catalog_id, title, description, executing_branch_id, executing_department_id,
             start_date, end_date, responsible_person, status, created_by)
            VALUES (:type, :catalog_id, :title, :description, :branch_id, :dept_id,
                    :start_date, :end_date, :responsible, :status, :created_by)");
        $this->db->bind(':type', $d['type']);
        $this->db->bind(':catalog_id', $d['catalog_id'] ?? null);
        $this->db->bind(':title', $d['title']);
        $this->db->bind(':description', $d['description'] ?? null);
        $this->db->bind(':branch_id', $d['executing_branch_id']);
        $this->db->bind(':dept_id', $d['executing_department_id'] ?? null);
        $this->db->bind(':start_date', $d['start_date']);
        $this->db->bind(':end_date', $d['end_date']);
        $this->db->bind(':responsible', $d['responsible_person']);
        $this->db->bind(':status', $d['status'] ?? 'scheduled');
        $this->db->bind(':created_by', $d['created_by'] ?? null);
        if ($this->db->execute()) { return $this->db->lastInsertId(); }
        return false;
    }

    public function update(int $id, array $d): bool {
        $this->db->query("UPDATE training_programs SET
            type = :type, catalog_id = :catalog_id, title = :title, description = :description,
            executing_branch_id = :branch_id, executing_department_id = :dept_id,
            start_date = :start_date, end_date = :end_date,
            responsible_person = :responsible, status = :status
            WHERE id = :id");
        $this->db->bind(':type', $d['type']);
        $this->db->bind(':catalog_id', $d['catalog_id'] ?? null);
        $this->db->bind(':title', $d['title']);
        $this->db->bind(':description', $d['description'] ?? null);
        $this->db->bind(':branch_id', $d['executing_branch_id']);
        $this->db->bind(':dept_id', $d['executing_department_id'] ?? null);
        $this->db->bind(':start_date', $d['start_date']);
        $this->db->bind(':end_date', $d['end_date']);
        $this->db->bind(':responsible', $d['responsible_person']);
        $this->db->bind(':status', $d['status'] ?? 'scheduled');
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    /** Statistics for the details screen (Screen 4). */
    public function stats(int $id): array {
        $this->db->query("SELECT COUNT(*) FROM program_participants WHERE program_id = :id AND status = 'completed'");
        $this->db->bind(':id', $id);
        $evaluated = (int) $this->db->fetchColumn();

        $this->db->query("SELECT AVG(final_score) FROM program_participants WHERE program_id = :id AND final_score IS NOT NULL");
        $this->db->bind(':id', $id);
        $avg = $this->db->fetchColumn();

        $this->db->query("SELECT COUNT(*) FROM program_participants WHERE program_id = :id");
        $this->db->bind(':id', $id);
        $total = (int) $this->db->fetchColumn();

        return [
            'evaluated_count'    => $evaluated,
            'avg_score'          => ($avg !== null && $avg !== false) ? round((float) $avg, 1) : null,
            'completion_pct'     => $total > 0 ? (int) round(($evaluated / $total) * 100) : 0,
            'total_participants' => $total,
        ];
    }

    /* ============ CD-036.3 : Registry search + delete ============ */

    /**
     * Shared WHERE builder for the registry queries.
     * $includeType=false is used for facet counts so both course and workshop
     * totals are available while a type tab is active.
     */
    private function buildRegistryFilters(array $f, bool $includeType = true): array {
        $where = [];
        $params = [];

        $search = trim((string)($f['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(tp.title LIKE :search1 OR tc.name LIKE :search2)";
            $params[':search1'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
        }

        if ($includeType && !empty($f['type']) && in_array($f['type'], ['course','workshop'], true)) {
            $where[] = "tp.type = :type";
            $params[':type'] = $f['type'];
        }

        if (!empty($f['branch_id']))     { $where[] = "tp.executing_branch_id = :bid";     $params[':bid'] = (int)$f['branch_id']; }
        if (!empty($f['department_id'])) { $where[] = "tp.executing_department_id = :did"; $params[':did'] = (int)$f['department_id']; }
        if (!empty($f['from_date']))     { $where[] = "tp.start_date >= :fd";              $params[':fd'] = $f['from_date']; }
        if (!empty($f['to_date']))       { $where[] = "tp.end_date <= :td";                $params[':td'] = $f['to_date']; }

        return [implode(' AND ', $where), $params];
    }

    /** Allow-listed sort columns; nothing from the request reaches SQL directly. */
    private function buildRegistryOrder(array $f): string {
        $map = [
            'title'      => 'tp.title',
            'type'       => 'tp.type',
            'start_date' => 'tp.start_date',
            'end_date'   => 'tp.end_date',
            'branch'     => 'b.name',
        ];
        $sort = (string)($f['sort'] ?? '');
        $column = $map[$sort] ?? 'tp.start_date';
        $direction = (($f['dir'] ?? '') === 'asc') ? 'ASC' : 'DESC';
        return " ORDER BY {$column} {$direction}, tp.id DESC";
    }

    public function search(array $f = []): array {
        $sql = "SELECT tp.*, b.name AS branch_name, d.name AS department_name, tc.name AS catalog_name,
                   (SELECT COUNT(*) FROM program_participants pp WHERE pp.program_id = tp.id) AS participant_count
                FROM training_programs tp
                LEFT JOIN branches          b  ON b.id  = tp.executing_branch_id
                LEFT JOIN departments       d  ON d.id  = tp.executing_department_id
                LEFT JOIN training_catalogs tc ON tc.id = tp.catalog_id";
        [$whereSql, $params] = $this->buildRegistryFilters($f, true);
        if ($whereSql !== '') { $sql .= " WHERE " . $whereSql; }
        $sql .= $this->buildRegistryOrder($f);

        // Optional pagination: absent keys keep the previous "return everything" behaviour.
        if (isset($f['per_page'])) {
            $perPage = max(1, min(100, (int)$f['per_page']));
            $page    = max(1, (int)($f['page'] ?? 1));
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit']  = $perPage;
            $params[':offset'] = ($page - 1) * $perPage;
        }

        $this->db->query($sql);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        return $this->db->fetchAll() ?: [];
    }

    /** Facet counts for the type tabs; the active type filter is intentionally ignored. */
    public function countsByType(array $f = []): array {
        $sql = "SELECT tp.type AS type, COUNT(*) AS total
                 FROM training_programs tp
                 LEFT JOIN branches          b  ON b.id  = tp.executing_branch_id
                 LEFT JOIN departments       d  ON d.id  = tp.executing_department_id
                 LEFT JOIN training_catalogs tc ON tc.id = tp.catalog_id";
        [$whereSql, $params] = $this->buildRegistryFilters($f, false);
        if ($whereSql !== '') { $sql .= " WHERE " . $whereSql; }
        $sql .= " GROUP BY tp.type";
        $this->db->query($sql);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }

        $counts = ['all' => 0, 'course' => 0, 'workshop' => 0];
        foreach ($this->db->fetchAll() ?: [] as $row) {
            $type  = (string)($row->type ?? '');
            $total = (int)($row->total ?? 0);
            if ($type !== 'all' && array_key_exists($type, $counts)) {
                $counts[$type] = $total;
            }
            $counts['all'] += $total;
        }
        return $counts;
    }

    /** Total rows for the current filter set, including the active type tab. */
    public function countForFilters(array $f = [], bool $includeType = true): int {
        $sql = "SELECT COUNT(*) AS total
                 FROM training_programs tp
                 LEFT JOIN branches          b  ON b.id  = tp.executing_branch_id
                 LEFT JOIN departments       d  ON d.id  = tp.executing_department_id
                 LEFT JOIN training_catalogs tc ON tc.id = tp.catalog_id";
        [$whereSql, $params] = $this->buildRegistryFilters($f, $includeType);
        if ($whereSql !== '') { $sql .= " WHERE " . $whereSql; }
        $this->db->query($sql);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        $row = $this->db->fetch();
        return (int)($row->total ?? 0);
    }

    /** KPI values for the dashboard header, scoped to the current filters. */
    public function summaryStats(array $f = []): array {
        $today = date('Y-m-d');
        $sql = "SELECT SUM(CASE WHEN tp.start_date <= :today1 AND tp.end_date >= :today2 THEN 1 ELSE 0 END) AS active_count,
                       COALESCE(SUM(pc.participant_count), 0) AS participant_total
                 FROM training_programs tp
                 LEFT JOIN branches          b  ON b.id  = tp.executing_branch_id
                 LEFT JOIN departments       d  ON d.id  = tp.executing_department_id
                 LEFT JOIN training_catalogs tc ON tc.id = tp.catalog_id
                 LEFT JOIN (SELECT program_id, COUNT(*) AS participant_count FROM program_participants GROUP BY program_id) pc
                        ON pc.program_id = tp.id";
        [$whereSql, $params] = $this->buildRegistryFilters($f, true);
        if ($whereSql !== '') { $sql .= " WHERE " . $whereSql; }
        $params[':today1'] = $today;
        $params[':today2'] = $today;
        $this->db->query($sql);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        $row = $this->db->fetch();
        return [
            'active'      => (int)($row->active_count ?? 0),
            'participants' => (int)($row->participant_total ?? 0),
        ];
    }

    public function participantCount(int $id): int {
        $this->db->query("SELECT COUNT(*) FROM program_participants WHERE program_id = :id");
        $this->db->bind(':id', $id);
        return (int) $this->db->fetchColumn();
    }

    public function hasParticipants(int $id): bool {
        return $this->participantCount($id) > 0;
    }

    /** Caller MUST verify hasParticipants() === false first. */
    public function delete(int $id): bool {
        $this->db->query("DELETE FROM training_programs WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}
