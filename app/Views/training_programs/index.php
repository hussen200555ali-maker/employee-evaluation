<?php
/* CD-036.3 : training_programs/index.php — Programs Registry (CRUD + filters)
 * 2026-12-15: unified registry with course/workshop facets (no new routes, no i18n).
 */
require_once APP_ROOT . '/app/Views/layouts/header.php';
require_once APP_ROOT . '/app/Views/layouts/_flash_messages.php';

$programs    = $programs ?? [];
$filters     = $filters ?? [];
$branches    = $branches ?? [];
$departments = $departments ?? [];
$typeCounts  = $typeCounts ?? ['all' => count($programs), 'course' => 0, 'workshop' => 0];

$activeType = in_array(($filters['type'] ?? ''), ['course', 'workshop'], true) ? $filters['type'] : 'all';
$hasFilters = trim((string)($filters['search'] ?? '')) !== ''
    || !empty($filters['branch_id'])
    || !empty($filters['department_id'])
    || trim((string)($filters['from_date'] ?? '')) !== ''
    || trim((string)($filters['to_date'] ?? '')) !== '';

$basePath  = isset($_SERVER['REQUEST_URI']) ? strtok($_SERVER['REQUEST_URI'], '?') : '';
$canManage = App\Core\Auth::userHasPermission('training.manage');

$courseCount  = (int)($typeCounts['course'] ?? 0);
$workshopCount = (int)($typeCounts['workshop'] ?? 0);
$allCount     = (int)($typeCounts['all'] ?? ($courseCount + $workshopCount));

$typeTabs = [
    'all'      => ['الكل',    'fas fa-layer-group'],
    'course'   => ['الدورات', 'fas fa-book-open'],
    'workshop' => ['الورش',   'fas fa-trophy'],
];
$tabCounts = ['all' => $allCount, 'course' => $courseCount, 'workshop' => $workshopCount];
$typeNames = ['all' => 'برامج', 'course' => 'دورات', 'workshop' => 'ورش'];

$tpTypeUrl = function (string $type) use ($basePath, $filters): string {
    $params = [];
    foreach (['search', 'branch_id', 'department_id', 'from_date', 'to_date'] as $key) {
        $value = $filters[$key] ?? '';
        if ($value !== '' && $value !== null) {
            $params[$key] = $value;
        }
    }
    if ($type !== 'all') {
        $params['type'] = $type;
    }
    return $basePath . ($params ? '?' . http_build_query($params) : '');
};

$emptyMessage = $hasFilters
    ? 'لا توجد ' . $typeNames[$activeType] . ' مطابقة للفلاتر الحالية.'
    : ($activeType === 'all'
        ? 'لا توجد برامج بعد — أنشئ دورة أو ورشة.'
        : 'لا توجد ' . $typeNames[$activeType] . ' بعد — أنشئ واحدة الآن.');
?>
<style>
.tr-card{background:#fff;border:1px solid #e6dfcf;border-radius:12px;padding:22px;margin-bottom:20px;box-shadow:0 1px 3px rgba(12,40,35,.08);}
.tr-title{color:#0c2823;font-size:18px;font-weight:800;margin:0 0 2px;}
.tr-sub{color:#6b6b6b;font-size:13px;margin:0 0 14px;}
.tr-label{font-weight:700;color:#0c2823;font-size:13px;margin-bottom:2px;display:block;}
.tr-input{width:100%;padding:11px 13px;border:1px solid #d4d0c8;border-radius:8px;font-family:'Cairo',sans-serif;font-size:15px;box-sizing:border-box;min-height:42px;background:#fff;color:#1a1a1a;}
.tr-filters{display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end;}
.tr-ff{display:flex;flex-direction:column;}
.tr-note{font-size:12px;color:#8a8a8a;margin-top:10px;}
.tr-btn{padding:10px 18px;border-radius:8px;font-weight:700;cursor:pointer;border:none;font-family:'Cairo',sans-serif;text-decoration:none;display:inline-block;font-size:14px;}
.tr-btn-out{background:transparent;border:1.5px solid #0c2823;color:#0c2823;}
.tr-btn-gold{background:#c8943f;color:#0c2823;}
.tr-btn-sm{padding:8px 13px;font-size:13px;}
.tr-table{width:100%;border-collapse:collapse;margin-top:14px;}
.tr-table th{background:#0c2823;color:#fff;padding:11px 12px;text-align:right;font-size:13px;}
.tr-table td{padding:10px 12px;border-bottom:1px solid #e6dfcf;font-size:14px;}
.tr-table tbody tr:nth-child(even) td{background:#faf8f3;}
.tr-table tbody tr:hover td{background:#f0ede4;}
.tr-act{display:inline-flex;gap:12px;flex-wrap:wrap;}
.tr-act a{color:#0c2823;text-decoration:none;font-size:13px;font-weight:700;cursor:pointer;}
.tr-act a.del{color:#a14b3b;}
.tr-act a.disabled{opacity:.5;cursor:not-allowed;color:#8a8a8a;}
.empty{text-align:center;color:#8a8a8a;padding:18px;}
.table-responsive{overflow-x:auto;}

/* 2026-12-15: type facets */
.tp-create-group{display:flex;gap:8px;flex-wrap:wrap;}
.tp-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 10px;padding-bottom:2px;}
.tp-tab{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:999px;border:1.5px solid #e6dfcf;background:#faf8f3;color:#0c2823;text-decoration:none;font-weight:800;font-size:13px;line-height:1;transition:all .18s ease;white-space:nowrap;}
.tp-tab:hover{border-color:#0d5e52;color:#0d5e52;}
.tp-tab.active{background:#0c2823;border-color:#0c2823;color:#fff;box-shadow:0 3px 10px rgba(12,40,35,.18);}
.tp-tab.active.tp-tab-course{background:#0d5e52;border-color:#0d5e52;}
.tp-tab.active.tp-tab-workshop{background:#c8943f;border-color:#c8943f;color:#0c2823;}
.tp-count{display:inline-flex;align-items:center;justify-content:center;min-width:24px;height:22px;padding:0 7px;border-radius:999px;background:rgba(12,40,35,.08);font-size:11px;font-weight:800;}
.tp-tab.active .tp-count{background:rgba(255,255,255,.2);color:#fff;}
.tp-tab.active.tp-tab-workshop .tp-count{background:rgba(12,40,35,.12);color:#0c2823;}
.tp-context{margin:2px 0 12px;font-size:12px;color:#6b6b6b;}
.tp-context strong{color:#0c2823;}
.tp-summary{margin-top:10px;font-size:13px;color:#35524c;background:#f6faf8;border:1px solid #dce7e2;border-radius:8px;padding:9px 12px;}
.tp-summary strong{color:#0c2823;}
.tp-type-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:999px;font-size:12px;font-weight:800;border:1px solid;white-space:nowrap;}
.tp-type-course{background:#ecfdf5;color:#065f46;border-color:#a7f3d0;}
.tp-type-workshop{background:#fff7ed;color:#9a3412;border-color:#fed7aa;}
@media(max-width:640px){
  .tp-tabs{flex-wrap:nowrap;overflow-x:auto;padding-bottom:6px;}
  .tp-tab{flex:0 0 auto;}
  .tp-create-group{width:100%;}
  .tr-filters{flex-direction:column;align-items:stretch;}
  .tr-table{font-size:12px;}
}
</style>

<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <h2><i class="fas fa-list"></i> 📋 سجل البرامج التدريبية</h2>
    <?php if ($canManage): ?>
        <div class="tp-create-group">
            <?php if ($activeType === 'course'): ?>
                <a class="tr-btn tr-btn-gold tr-btn-sm" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
            <?php elseif ($activeType === 'workshop'): ?>
                <a class="tr-btn tr-btn-gold tr-btn-sm" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
            <?php else: ?>
                <a class="tr-btn tr-btn-gold tr-btn-sm" href="<?php echo APP_URL; ?>/training/programs/create/course"><i class="fas fa-plus"></i> دورة جديدة</a>
                <a class="tr-btn tr-btn-out tr-btn-sm" href="<?php echo APP_URL; ?>/training/programs/create/workshop"><i class="fas fa-plus"></i> ورشة جديدة</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<div class="tr-card">
    <!-- Type facets: server-rendered links keep filters in the URL -->
    <nav class="tp-tabs" aria-label="وجهات نوع البرنامج">
        <?php foreach ($typeTabs as $key => $tab): ?>
            <a class="tp-tab <?php echo $key === 'all' ? 'tp-tab-all' : ($key === 'course' ? 'tp-tab-course' : 'tp-tab-workshop'); ?><?php echo $activeType === $key ? ' active' : ''; ?>"
               href="<?php echo htmlspecialchars($tpTypeUrl($key), ENT_QUOTES, 'UTF-8'); ?>"
               <?php echo $activeType === $key ? 'aria-current="page"' : ''; ?>>
                <i class="<?php echo $tab[1]; ?>"></i>
                <span><?php echo $tab[0]; ?></span>
                <span class="tp-count"><?php echo $tabCounts[$key]; ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($activeType !== 'all'): ?>
        <div class="tp-context">
            النوع الحالي: <strong><?php echo $typeTabs[$activeType][0]; ?></strong> — لتغييره استخدم التبويبات أعلاه.
        </div>
    <?php endif; ?>

    <div class="tr-title">الفلاتر</div>
    <form method="GET" action="" class="tr-filters">
        <?php if ($activeType !== 'all'): ?>
            <input type="hidden" name="type" value="<?php echo htmlspecialchars($activeType, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif; ?>
        <div class="tr-ff" style="flex:1 1 200px;min-width:160px"><label class="tr-label">🔍 بحث بالاسم</label><input class="tr-input" type="text" name="search" value="<?php echo htmlspecialchars($filters['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="اسم البرنامج أو التصنيف..."></div>
        <div class="tr-ff" style="flex:1 1 150px;min-width:130px"><label class="tr-label">🏢 الفرع</label><select class="tr-input" name="branch_id"><option value="">الكل</option><?php foreach ($branches as $b): ?><option value="<?php echo (int)$b->id; ?>" <?php echo ((int)($filters['branch_id'] ?? 0) === (int)$b->id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($b->name, ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select></div>
        <div class="tr-ff" style="flex:1 1 150px;min-width:130px"><label class="tr-label">📋 القسم</label><select class="tr-input" name="department_id"><option value="">الكل</option><?php foreach ($departments as $d): ?><option value="<?php echo (int)$d->id; ?>" <?php echo ((int)($filters['department_id'] ?? 0) === (int)$d->id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d->name, ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select></div>
        <div class="tr-ff" style="flex:1 1 140px;min-width:120px"><label class="tr-label">📅 من</label><input class="tr-input" type="date" name="from_date" value="<?php echo htmlspecialchars($filters['from_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div class="tr-ff" style="flex:1 1 140px;min-width:120px"><label class="tr-label">📅 إلى</label><input class="tr-input" type="date" name="to_date" value="<?php echo htmlspecialchars($filters['to_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div class="tr-ff" style="flex:0 0 auto"><button type="submit" class="tr-btn tr-btn-gold">🔍 بحث</button> <a class="tr-btn tr-btn-out tr-btn-sm" href="<?php echo htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8'); ?>" style="margin-right:6px">↺ تفريغ</a></div>
    </form>

    <div class="tp-summary">
        عرض <strong><?php echo count($programs); ?></strong> <?php echo $typeNames[$activeType]; ?>
        <?php if ($activeType === 'all'): ?>
            &nbsp;— <strong><?php echo $courseCount; ?></strong> دورة · <strong><?php echo $workshopCount; ?></strong> ورشة
        <?php endif; ?>
        <?php if ($hasFilters): ?>&nbsp;— الفلاتر مفعّلة.<?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="tr-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>النوع</th>
                    <th>اسم البرنامج</th>
                    <th>الجهة المنفّذة</th>
                    <th>البدء</th>
                    <th>الانتهاء</th>
                    <th>المقيّمون</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($programs as $i => $p): ?>
                <?php
                    $isWorkshop = ($p->type === 'workshop');
                    $typeLabel  = $isWorkshop ? 'ورشة' : 'دورة';
                    $typeClass  = $isWorkshop ? 'tp-type-workshop' : 'tp-type-course';
                    $typeIcon   = $isWorkshop ? 'fas fa-trophy' : 'fas fa-book-open';
                    $pc         = (int)($p->participant_count ?? 0);
                    $pid        = (int)$p->id;
                    $dept       = !empty($p->department_name) ? ' — ' . htmlspecialchars($p->department_name, ENT_QUOTES, 'UTF-8') : '';
                ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td><span class="tp-type-badge <?php echo $typeClass; ?>"><i class="<?php echo $typeIcon; ?>"></i> <?php echo $typeLabel; ?></span></td>
                    <td><?php echo htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($p->branch_name ?? '—', ENT_QUOTES, 'UTF-8') . $dept; ?></td>
                    <td><?php echo htmlspecialchars($p->start_date ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($p->end_date ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo $pc; ?></td>
                    <td>
                        <div class="tr-act">
                            <a href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>">👁️ عرض</a>
                            <?php if ($canManage): ?>
                                <a href="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/edit">✏️ تعديل</a>
                                <?php if ($pc > 0): ?>
                                    <a class="del disabled" title="لا يمكن الحذف: البرنامج لديه مشاركون مقيّمون" onclick="return false">🗑️ حذف</a>
                                <?php else: ?>
                                    <form method="POST" action="<?php echo APP_URL; ?>/training/programs/<?php echo $pid; ?>/delete" style="display:inline" onsubmit="return confirm('حذف البرنامج «<?php echo htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8'); ?>»؟ لا يمكن التراجع.')">
                                        <?php echo csrf_field(); ?>
                                        <a class="del" href="#" onclick="this.closest('form').requestSubmit();return false" title="حذف">🗑️ حذف</a>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$programs): ?>
                <tr><td colspan="8" class="empty"><?php echo htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8'); ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
