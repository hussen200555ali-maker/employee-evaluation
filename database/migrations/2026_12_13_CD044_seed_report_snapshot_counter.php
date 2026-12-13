<?php
/**
 * DIR-UAT-FIXES-PHASE2/1.4 — زرع عدّاد التقارير (بيانات فقط).
 *
 * القرار: لا مساس بـ ReportSnapshotService أو المخطط الأساسي.
 *        زرع الصف (1, 0) في report_snapshot_counters إن لم يكن موجوداً.
 *
 * Usage:
 *   php database/migrations/2026_12_13_CD044_seed_report_snapshot_counter.php
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->beginTransaction();
    try {
        $existing = $pdo->query('SELECT COUNT(*) FROM report_snapshot_counters WHERE id = 1')->fetchColumn();
        $pdo->exec('INSERT INTO report_snapshot_counters (id, last_number) VALUES (1, 0) ON DUPLICATE KEY UPDATE id = id');

        if ((int)$existing === 0) {
            $pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
                 VALUES (NULL, :action, :etype, 1, :details, :ip)'
            )->execute([
                'action'  => 'REPORT_SNAPSHOT_COUNTER_SEEDED',
                'etype'   => 'report_snapshot_counters',
                'details' => json_encode(['id' => 1, 'last_number' => 0], JSON_UNESCAPED_UNICODE),
                'ip'      => '127.0.0.1',
            ]);
        }

        $pdo->commit();
        echo ((int)$existing === 0 ? 'OK: counter (1,0) inserted.' : 'SKIP: counter (1,0) already exists.') . "\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'CD-044 seed report counter failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
