<?php
/**
 * DIR-UAT-FIXES-PHASE2/1.2 — إزالة FK المقيّم نهائياً.
 *
 * القرار: evaluator_employee_id يبقى عموداً nullable بدون Foreign Key
 *        (يقبل موظفاً مسجلاً أو نصاً حراً).
 *
 * Usage:
 *   php database/migrations/2026_12_13_CD044_drop_evaluator_fk.php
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

    $check = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
          WHERE CONSTRAINT_SCHEMA = DATABASE()
            AND TABLE_NAME = 'evaluations'
            AND CONSTRAINT_NAME = 'eval_fk_evaluator'
            AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
    );
    $check->execute();

    if ((int)$check->fetchColumn() === 0) {
        echo "SKIP: eval_fk_evaluator does not exist (already removed).\n";
        exit(0);
    }

    $pdo->exec('ALTER TABLE evaluations DROP FOREIGN KEY eval_fk_evaluator');

    // يبقى الفهرس evaluator_employee_id للاستعلامات (لا نحذفه).
    $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
         VALUES (NULL, :action, :etype, NULL, :details, :ip)'
    )->execute([
        'action'  => 'EVALUATIONS_EVALUATOR_FK_DROPPED',
        'etype'   => 'evaluations',
        'details' => json_encode([
            'constraint' => 'eval_fk_evaluator',
            'reason'     => 'DIR-UAT-FIXES-PHASE2/1.2 — evaluator link is optional (free text allowed)',
        ], JSON_UNESCAPED_UNICODE),
        'ip'      => '127.0.0.1',
    ]);

    echo "OK: eval_fk_evaluator dropped. Column evaluator_employee_id remains nullable.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'CD-044 drop evaluator FK failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
