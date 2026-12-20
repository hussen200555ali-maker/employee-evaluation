<?php 
// بند 10: شاشة تغيير كلمة المرور — تُفتح إما إلزامًا بعد إعادة تعيين Admin (بند 9) أو طوعًا من أي جلسة موثقة
require_once APP_ROOT . '/app/Views/layouts/header.php'; 
?>

<div class="login-page-container">
    <div class="login-card">
        <div class="login-header">
            <i class="fas fa-key"></i>
            <h3>تغيير كلمة المرور</h3>
            <p>اختر كلمة مرور جديدة قوية لمتابعة استخدام النظام</p>
        </div>

        <div class="login-body">
            <?php if (!empty($policyErrors ?? [])): ?>
                <section class="cp-policy-alert" role="alert" aria-labelledby="cpPolicyErrorsTitle">
                    <div class="cp-policy-alert__head">
                        <span class="cp-policy-alert__icon" aria-hidden="true"><i class="fas fa-shield-alt"></i></span>
                        <div class="cp-policy-alert__heading">
                            <h4 id="cpPolicyErrorsTitle">كلمة المرور لا تستوفي السياسة المعتمدة</h4>
                            <p>يرجى تصحيح النقاط التالية قبل المتابعة:</p>
                        </div>
                    </div>
                    <ul class="cp-policy-alert__list">
                        <?php foreach ($policyErrors as $policyError): ?>
                            <li>
                                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars((string)$policyError, ENT_QUOTES, 'UTF-8'); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if (!empty($formAlert ?? null)): ?>
                <section class="cp-policy-alert" role="alert" aria-labelledby="cpFormAlertTitle">
                    <div class="cp-policy-alert__head">
                        <span class="cp-policy-alert__icon" aria-hidden="true"><i class="fas fa-exclamation-triangle"></i></span>
                        <div class="cp-policy-alert__heading">
                            <h4 id="cpFormAlertTitle"><?php echo htmlspecialchars($formAlert['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <p>يرجى تصحيح النقاط التالية قبل المتابعة:</p>
                        </div>
                    </div>
                    <ul class="cp-policy-alert__list">
                        <?php foreach ($formAlert['points'] as $formAlertPoint): ?>
                            <li>
                                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars((string)$formAlertPoint, ENT_QUOTES, 'UTF-8'); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <form action="<?php echo APP_URL; ?>/change-password" method="POST" class="login-form">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="current_password">كلمة المرور الحالية</label>
                    <div class="input-with-icon cp-password-field">
                        <i class="fas fa-lock" aria-hidden="true"></i>
                        <input type="password" id="current_password" name="current_password" placeholder="••••••••" required autofocus autocomplete="current-password">
                        <button type="button" class="cp-password-toggle" data-password-toggle="current_password" aria-controls="current_password" aria-label="إظهار كلمة المرور" aria-pressed="false" title="إظهار كلمة المرور">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">كلمة المرور الجديدة</label>
                    <div class="input-with-icon cp-password-field">
                        <i class="fas fa-shield-alt" aria-hidden="true"></i>
                        <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="new-password" aria-describedby="cpPolicyGuideTitle">
                        <button type="button" class="cp-password-toggle" data-password-toggle="password" aria-controls="password" aria-label="إظهار كلمة المرور" aria-pressed="false" title="إظهار كلمة المرور">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password_confirm">تأكيد كلمة المرور الجديدة</label>
                    <div class="input-with-icon cp-password-field">
                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                        <input type="password" id="password_confirm" name="password_confirm" placeholder="••••••••" required autocomplete="new-password">
                        <button type="button" class="cp-password-toggle" data-password-toggle="password_confirm" aria-controls="password_confirm" aria-label="إظهار كلمة المرور" aria-pressed="false" title="إظهار كلمة المرور">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <!-- بند 11: مرجع سياسة كلمة المرور المعتمدة — صياغة موحّدة مع رسائل التحقق -->
                <section class="cp-policy-guide" aria-labelledby="cpPolicyGuideTitle">
                    <div class="cp-policy-guide__head">
                        <span class="cp-policy-guide__icon" aria-hidden="true"><i class="fas fa-clipboard-check"></i></span>
                        <div class="cp-policy-guide__heading">
                            <h4 id="cpPolicyGuideTitle">متطلبات كلمة المرور المعتمدة</h4>
                            <p>الالتزام بهذه الضوابط يحمي حسابك وبيانات النظام.</p>
                        </div>
                    </div>
                    <ul class="cp-policy-guide__list">
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i><span><?php echo htmlspecialchars($policy['min_length'] ?? 'الطول الأدنى: 8 أحرف.', ENT_QUOTES, 'UTF-8'); ?></span></li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i><span><?php echo htmlspecialchars($policy['variety'] ?? '3 من 4 أنواع.', ENT_QUOTES, 'UTF-8'); ?></span></li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i><span><?php echo htmlspecialchars($policy['common'] ?? 'الكلمات الشائعة غير مسموحة.', ENT_QUOTES, 'UTF-8'); ?></span></li>
                        <li><i class="fas fa-check-circle" aria-hidden="true"></i><span><?php echo htmlspecialchars($policy['history'] ?? 'رفض آخر 3 كلمات سابقة.', ENT_QUOTES, 'UTF-8'); ?></span></li>
                    </ul>
                </section>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-check"></i>
                    تغيير كلمة المرور
                </button>
            </form>
        </div>
        <div class="login-assurance"><i class="fas fa-user-lock"></i> سيُطلب منك هذا التغيير عند إعادة تعيين الإدارة لكلمة مرورك</div>
    </div>
</div>

<script>
    // إظهار/إخفاء كلمات المرور — بدون jQuery وبدون أي حقل إضافي في النموذج.
    document.addEventListener('DOMContentLoaded', function () {
        var toggles = document.querySelectorAll('.cp-password-toggle[data-password-toggle]');
        Array.prototype.forEach.call(toggles, function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-password-toggle'));
                if (!input) { return; }

                var reveal = input.getAttribute('type') === 'password';
                input.setAttribute('type', reveal ? 'text' : 'password');

                var label = reveal ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور';
                button.setAttribute('aria-label', label);
                button.setAttribute('title', label);
                button.setAttribute('aria-pressed', reveal ? 'true' : 'false');

                var icon = button.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye', !reveal);
                    icon.classList.toggle('fa-eye-slash', reveal);
                }
            });
        });
    });
</script>

<?php 
require_once APP_ROOT . '/app/Views/layouts/footer.php'; 
?>