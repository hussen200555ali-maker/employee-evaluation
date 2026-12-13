<?php
/**
 * DIR-UAT-FIXES-PHASE2/1.1 — إصلاح بيانات أوزان 99.99 (بيانات فقط).
 *
 * يضيف 0.01 لآخر بند/معيار مرجّح بحيث يصبح المجموع 100.00.
 *
 * Usage:
 *   php database/migrations/2026_12_13_CD044_fix_weight_99_99.php            (dry-run — يعرض القائمة فقط)
 *   php database/migrations/2026_12_13_CD044_fix_weight_99_99.php --apply    (تنفيذ بعد الاعتماد)
 *
 * لا تُشغّل --apply قبل اعتماد الإدارة لقائمة القوالب المتأثرة.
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

    // 1) المعايير التي مجموع أوزان بنودها 99.99
    $criteriaRows = $pdo->query(
        "SELECT c.id AS criterion_id, c.template_id, t.template_name,
                c.criterion_name, ROUND(SUM(s.section_weight), 2) AS total
           FROM criteria c
           JOIN form_templates t ON t.id = c.template_id
           JOIN criteria_sections s ON s.criterion_id = c.id
          GROUP BY c.id, c.template_id, t.template_name, c.criterion_name
         HAVING ABS(ROUND(SUM(s.section_weight), 2) - 99.99) < 0.0001
          ORDER BY c.template_id, c.id"
    )->fetchAll();

    // 2) القوالب التي مجموع أوزان معاييرها 99.99
    $templateRows = $pdo->query(
        "SELECT t.id AS template_id, t.template_name, ROUND(SUM(c.criterion_weight), 2) AS total
           FROM form_templates t
           JOIN criteria c ON c.template_id = t.id
          GROUP BY t.id, t.template_name
         HAVING ABS(ROUND(SUM(c.criterion_weight), 2) - 99.99) < 0.0001
          ORDER BY t.id"
    )->fetchAll();

    echo "Affected criteria (sections sum = 99.99): " . count($criteriaRows) . PHP_EOL;
    foreach ($criteriaRows as $row) {
        echo sprintf(
            "  template=%d (%s) criterion=%d (%s) total=%s\n",
            (int)$row['template_id'],
            (string)$row['template_name'],
            (int)$row['criterion_id'],
            (string)$row['criterion_name'],
            (string)$row['total']
        );
    }

    echo "Affected templates (criteria sum = 99.99): " . count($templateRows) . PHP_EOL;
    foreach ($templateRows as $row) {
        echo sprintf(
            "  template=%d (%s) total=%s\n",
            (int)$row['template_id'],
            (string)$row['template_name'],
            (string)$row['total']
        );
    }

    if (!$apply) {
        echo "\nDRY RUN — no changes. Re-run with --apply after management approval.\n";
        exit(0);
    }

    if ($criteriaRows === [] && $templateRows === []) {
        echo "\nNothing to fix.\n";
        exit(0);
    }

    $pdo->beginTransaction();
    try {
        $sectionPicker = $pdo->prepare(
            'SELECT id, section_name, section_weight
               FROM criteria_sections
              WHERE criterion_id = :cid AND section_weight > 0
              ORDER BY order_index ASC, id ASC'
        );

        foreach ($criteriaRows as $row) {
            $criterionId = (int)$row['criterion_id'];
            $sectionPicker->execute(['cid' => $criterionId]);
            $sections = $sectionPicker->fetchAll();
            if ($sections === []) {
                continue;
            }
            $last = end($sections);
            $oldWeight = (float)$last['section_weight'];
            $newWeight = round($oldWeight + 0.01, 2);

            $pdo->prepare('UPDATE criteria_sections SET section_weight = :w WHERE id = :id')
                ->execute(['w' => $newWeight, 'id' => (int)$last['id']]);

            $pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
                 VALUES (NULL, :action, :etype, :eid, :details, :ip)'
            )->execute([
                'action'  => 'TEMPLATE_WEIGHT_AUTO_ADJUSTED',
                'etype'   => 'criteria_sections',
                'eid'     => (int)$last['id'],
                'details' => json_encode([
                    'scope'          => 'section',
                    'source'         => 'migration_CD044',
                    'template_id'    => (int)$row['template_id'],
                    'criterion_id'   => $criterionId,
                    'criterion_name' => (string)$row['criterion_name'],
                    'section_id'     => (int)$last['id'],
                    'section_name'   => (string)$last['section_name'],
                    'old_sum'        => 99.99,
                    'new_sum'        => 100.00,
                    'old_weight'     => round($oldWeight, 2),
                    'new_weight'     => $newWeight,
                ], JSON_UNESCAPED_UNICODE),
                'ip'      => '127.0.0.1',
            ]);

            echo sprintf(
                "FIXED criterion=%d: section=%d weight %s -> %s\n",
                $criterionId,
                (int)$last['id'],
                number_format($oldWeight, 2, '.', ''),
                number_format($newWeight, 2, '.', '')
            );
        }

        $criterionPicker = $pdo->prepare(
            'SELECT id, criterion_name, criterion_weight
               FROM criteria
              WHERE template_id = :tid AND criterion_weight > 0
              ORDER BY order_index ASC, id ASC'
        );

        foreach ($templateRows as $row) {
            $templateId = (int)$row['template_id'];
            $criterionPicker->execute(['tid' => $templateId]);
            $criteria = $criterionPicker->fetchAll();
            if ($criteria === []) {
                continue;
            }
            $last = end($criteria);
            $oldWeight = (float)$last['criterion_weight'];
            $newWeight = round($oldWeight + 0.01, 2);

            $pdo->prepare('UPDATE criteria SET criterion_weight = :w WHERE id = :id')
                ->execute(['w' => $newWeight, 'id' => (int)$last['id']]);

            $pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
                 VALUES (NULL, :action, :etype, :eid, :details, :ip)'
            )->execute([
                'action'  => 'TEMPLATE_WEIGHT_AUTO_ADJUSTED',
                'etype'   => 'criteria',
                'eid'     => (int)$last['id'],
                'details' => json_encode([
                    'scope'          => 'criterion',
                    'source'         => 'migration_CD044',
                    'template_id'    => $templateId,
                    'criterion_id'   => (int)$last['id'],
                    'criterion_name' => (string)$last['criterion_name'],
                    'old_sum'        => 99.99,
                    'new_sum'        => 100.00,
                    'old_weight'     => round($oldWeight, 2),
                    'new_weight'     => $newWeight,
                ], JSON_UNESCAPED_UNICODE),
                'ip'      => '127.0.0.1',
            ]);

            echo sprintf(
                "FIXED template=%d: criterion=%d weight %s -> %s\n",
                $templateId,
                (int)$last['id'],
                number_format($oldWeight, 2, '.', ''),
                number_format($newWeight, 2, '.', '')
            );
        }

        $pdo->commit();
        echo "\nOK: weight data fixed to 100.00.\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'CD-044 weight fix failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
