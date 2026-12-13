<?php
/**
 * DIR-UAT-FIXES-PHASE2/2.2 — توحيد نوع القسم text → textarea (بيانات فقط).
 *
 * لا يمس المخطط. يحوّل أي قسم تقييمه 'text' إلى 'textarea' (الأنواع النصية الموحّدة).
 *
 * Usage:
 *   php database/migrations/2026_12_14_CD044_text_to_textarea.php            (dry-run — يعرض القائمة)
 *   php database/migrations/2026_12_14_CD044_text_to_textarea.php --apply    (تنفيذ)
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$apply = in_array('--apply', $argv ?? [], true);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $rows = $pdo->query(
        "SELECT s.id, s.criterion_id, c.template_id, s.section_name
           FROM criteria_sections s
           JOIN criteria c ON c.id = s.criterion_id
          WHERE s.evaluation_type = 'text'
          ORDER BY c.template_id, s.criterion_id, s.order_index, s.id"
    )->fetchAll();

    echo 'Affected text sections: ' . count($rows) . PHP_EOL;
    foreach ($rows as $row) {
        echo sprintf(
            "  section=%d criterion=%d template=%d (%s)\n",
            (int)$row['id'],
            (int)$row['criterion_id'],
            (int)$row['template_id'],
            (string)$row['section_name']
        );
    }

    if (!$apply) {
        echo "\nDRY RUN — no changes. Re-run with --apply to convert.\n";
        exit(0);
    }

    if ($rows === []) {
        echo "\nNothing to convert.\n";
        exit(0);
    }

    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare("UPDATE criteria_sections SET evaluation_type = 'textarea' WHERE id = :id AND evaluation_type = 'text'");
        $audit  = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
             VALUES (NULL, :action, :etype, :eid, :details, :ip)'
        );

        foreach ($rows as $row) {
            $update->execute(['id' => (int)$row['id']]);
            if ($update->rowCount() < 1) {
                continue;
            }
            $audit->execute([
                'action'  => 'SECTION_TYPE_TEXT_TO_TEXTAREA',
                'etype'   => 'criteria_sections',
                'eid'     => (int)$row['id'],
                'details' => json_encode([
                    'source'       => 'migration_CD044',
                    'template_id'  => (int)$row['template_id'],
                    'criterion_id' => (int)$row['criterion_id'],
                    'section_name' => (string)$row['section_name'],
                    'old_type'     => 'text',
                    'new_type'     => 'textarea',
                ], JSON_UNESCAPED_UNICODE),
                'ip'      => '127.0.0.1',
            ]);
            echo sprintf("CONVERTED section=%d\n", (int)$row['id']);
        }

        $pdo->commit();
        echo "\nOK: text → textarea conversion complete (" . count($rows) . " rows).\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'CD-044 text→textarea migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
