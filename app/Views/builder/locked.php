<?php
// DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/1.4
// صفحة إشعار قفل القالب: القوالب المستخدمة في تقييمات مكتملة (approved/completed) لا تُعدّل مباشرة.
require_once APP_ROOT . '/app/Views/layouts/header-builder.php';

$templateId = (int)($template['id'] ?? 0);
$templateName = htmlspecialchars((string)($template['template_name'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?php echo APP_URL; ?>/public/css/builder.css">
<style>
.tpl-lock-wrap{max-width:860px;margin:48px auto;padding:0 16px;}
.tpl-lock-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 8px 24px rgba(15,23,42,.06);overflow:hidden;}
.tpl-lock-head{padding:24px 28px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#fffaf0 0%,#fff 100%);}
.tpl-lock-icon{width:52px;height:52px;border-radius:14px;display:inline-flex;align-items:center;justify-content:center;background:#fff3cd;color:#92400e;font-size:22px;margin-bottom:14px;}
.tpl-lock-title{margin:0 0 8px;font-size:1.35rem;font-weight:800;color:#0f172a;}
.tpl-lock-sub{margin:0;color:#475569;line-height:1.8;font-size:.96rem;}
.tpl-lock-body{padding:24px 28px;}
.tpl-lock-name{display:inline-block;padding:.35rem .7rem;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;color:#0f172a;font-weight:700;}
.tpl-lock-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px;}
.tpl-lock-actions .btn{border-radius:10px;font-weight:700;}
.tpl-lock-note{margin-top:18px;padding:14px 16px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;color:#475569;font-size:.92rem;line-height:1.8;}
</style>

<div class="tpl-lock-wrap">
    <div class="tpl-lock-card">
        <div class="tpl-lock-head">
            <div class="tpl-lock-icon"><i class="fas fa-lock"></i></div>
            <h1 class="tpl-lock-title">القالب مقفل ضد التعديل المباشر</h1>
            <p class="tpl-lock-sub">
                القالب <span class="tpl-lock-name"><?= $templateName !== '' ? $templateName : 'بدون اسم' ?></span>
                مستخدم في تقييمات مكتملة (<strong>approved/completed</strong>). للحفاظ على سلامة السجلات التاريخية، لا يمكن تعديل هذا القالب مباشرة.
            </p>
        </div>
        <div class="tpl-lock-body">
            <div class="tpl-lock-note">
                <i class="fas fa-info-circle text-warning me-1"></i>
                يمكنك إنشاء نسخة جديدة من القالب وتعديلها بحرية، بينما يبقى القالب الأصلي كما هو. النسخة الجديدة تُنشأ معطلة افتراضيًا (<code>is_active=0</code>) حتى تتم مراجعتها قبل التفعيل.
            </div>

            <div class="tpl-lock-actions">
                <form method="POST" action="<?= APP_URL ?>/templates/duplicate" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="template_id" value="<?= $templateId ?>">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-copy me-1"></i> إنشاء نسخة جديدة
                    </button>
                </form>

                <a href="<?= APP_URL ?>/evaluations?template_id=<?= $templateId ?>" class="btn btn-outline-primary">
                    <i class="fas fa-clipboard-check me-1"></i> مراجعة التقييمات
                </a>

                <a href="<?= APP_URL ?>/templates" class="btn btn-light border">
                    <i class="fas fa-arrow-right me-1"></i> العودة للقائمة
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/app/Views/layouts/footer-builder.php'; ?>
