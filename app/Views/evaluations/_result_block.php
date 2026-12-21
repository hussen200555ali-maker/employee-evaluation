<?php
/**
 * CD-043-EVAL-DOC-RESULT (compact)
 * Expects $evResult from _result_data.php, and $toArabic/$sectionNum from caller.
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
$scoreText = htmlspecialchars((string)($evCard['score_text'] ?? '—'), ENT_QUOTES, 'UTF-8');
$labelText = htmlspecialchars((string)($evCard['label_text'] ?? '—'), ENT_QUOTES, 'UTF-8');
$valueText = htmlspecialchars((string)($evCard['value_text'] ?? '—'), ENT_QUOTES, 'UTF-8');
$badgeClass = htmlspecialchars((string)($evCard['badge_class'] ?? 'badge-na'), ENT_QUOTES, 'UTF-8');
$hasScore = ($evCard['score'] ?? null) !== null;
$hasValue = ($evCard['value'] ?? null) !== null;
?>
<div class="section ev-result-section">
  <div class="section-head">
    <?php if ($evNum !== ''): ?><div class="section-num"><?php echo $evNum; ?></div><?php endif; ?>
    <h2><?php echo $evSingle ? 'النتيجة النهائية' : 'النتيجة النهائية والتقدير العام'; ?></h2>
    <div class="line"></div>
  </div>
  <div class="ev-result-card<?php echo $evSingle ? ' ev-result-card--single' : ''; ?>">
    <div class="ev-result-grid">
      <?php if (!$evSingle): ?>
      <div class="ev-result-cell">
        <span class="ev-result-label"><i class="fas fa-chart-line"></i> النتيجة النهائية</span>
        <span class="ev-result-value" dir="ltr"><?php echo $scoreText; ?></span>
      </div>
      <?php endif; ?>
      <div class="ev-result-cell">
        <span class="ev-result-label"><i class="fas fa-award"></i> التقدير العام</span>
        <span class="badge <?php echo $badgeClass; ?> ev-result-badge"><?php echo $labelText; ?></span>

      </div>
    </div>
  </div>
</div>
