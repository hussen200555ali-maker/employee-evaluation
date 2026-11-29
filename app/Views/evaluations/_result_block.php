<?php
/**
 * CD-043-EVAL-DOC-RESULT-V1.0 — بطاقة «النتيجة النهائية والتقدير العام».
 * تتوقع $evResult من _result_data.php، وتستخدم $toArabic / $sectionNum إن وُجدا.
 * الدورة الوصفية: التقدير فقط. بقية الأنواع: النتيجة النهائية + التقدير العام.
 */
$evCard = isset($evResult) && is_array($evResult) ? $evResult : [
    'descriptive_course' => false,
    'score_text' => '—',
    'label_text' => '—',
    'value_text' => '—',
    'badge_class' => 'badge-na',
];
$evNum = (isset($toArabic) && isset($sectionNum)) ? $toArabic(++$sectionNum) : '';
$evSingle = !empty($evCard['descriptive_course']);
?>
<div class="section ev-result-section">
  <div class="section-head">
    <?php if ($evNum !== ''): ?><div class="section-num"><?php echo $evNum; ?></div><?php endif; ?>
    <h2><?php echo $evSingle ? 'التقدير العام' : 'النتيجة النهائية والتقدير العام'; ?></h2>
    <div class="line"></div>
  </div>
  <div class="ev-result-card<?php echo $evSingle ? ' ev-result-card--single' : ''; ?>">
    <div class="ev-result-grid">
      <?php if (!$evSingle): ?>
      <div class="ev-result-cell">
        <div class="ev-result-label"><i class="fas fa-chart-line"></i> النتيجة النهائية</div>
        <div class="ev-result-value" dir="ltr">
          <?php echo htmlspecialchars((string)$evCard['score_text'], ENT_QUOTES, 'UTF-8'); ?>
          <?php if (($evCard['score'] ?? null) !== null): ?><span class="ev-result-unit">/ 100</span><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="ev-result-cell">
        <div class="ev-result-label"><i class="fas fa-award"></i> التقدير العام</div>
        <div>
          <span class="badge <?php echo htmlspecialchars((string)$evCard['badge_class'], ENT_QUOTES, 'UTF-8'); ?> ev-result-badge"><?php echo htmlspecialchars((string)$evCard['label_text'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php if (!$evSingle && ($evCard['value'] ?? null) !== null): ?>
        <div class="ev-result-sub">الدرجة الرقمية: <?php echo htmlspecialchars((string)$evCard['value_text'], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
