<?php
/**
 * @file
 * @brief واجهة عرض وإدارة الأدوار والصلاحيات.
 *
 * @description
 * تعرض هذه الصفحة كل الأدوار الموجودة في النظام على شكل بطاقات.
 * كل بطاقة تحتوي على صلاحيات الدور، مع إمكانية تعديلها بشكل فوري (AJAX).
 * كما توفر الصفحة وظائف لإنشاء، تعديل، وحذف الأدوار المخصصة.
 */

// تضمين الهيدر المشترك للتطبيق.
require_once APP_ROOT . '/app/Views/layouts/header.php';
?>

<!-- ================================================== -->
<!--                 1. رأس الصفحة (Header)              -->
<!-- ================================================== -->
<style>
.roles-page-hero { position: relative; isolation: isolate; overflow: hidden; border-radius: 20px; padding: clamp(1.25rem,2vw + .8rem,1.9rem); margin-bottom: 1.1rem; color: #effaf5; background: linear-gradient(120deg, #093f37 0%, #0d6658 62%, #147b6a 100%); box-shadow: 0 18px 40px rgba(9,63,55,.20); display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.roles-page-hero::after { content:''; position:absolute; inset:0; z-index:-1; opacity:.4; background-image: radial-gradient(circle at 92% 18%, rgba(255,255,255,.22) 0 2px, transparent 3px); background-size:18px 18px; }
.roles-page-hero .eyebrow { display:inline-flex; align-items:center; gap:.5rem; color:#c6eadf; font-size:.74rem; font-weight:800; margin-bottom:.55rem; letter-spacing:.02em; }
.roles-page-hero .eyebrow i { color:#f3ca78; }
.roles-page-hero h1 { color:#fff; font-weight:900; font-size:clamp(1.45rem,2vw + .7rem,2.1rem); margin:0 0 .45rem; line-height:1.25; }
.roles-page-hero h1 .accent { color:#f3ca78; }
.roles-page-hero p { color:rgba(255,255,255,.8); margin:0; font-size:.92rem; line-height:1.85; max-width:46rem; }
.roles-page-hero__cta { display:inline-flex; align-items:center; gap:.55rem; background:linear-gradient(90deg,#f3ca78,#c8943f); color:#3a2a06; font-weight:800; border-radius:12px; padding:.72rem 1.1rem; text-decoration:none; border:0; box-shadow:0 12px 28px rgba(200,148,63,.32); font-size:.9rem; }
.roles-page-hero__cta:hover { transform:translateY(-1px); color:#3a2a06; }
.roles-page-hero__stats { display:flex; gap:.65rem; flex-wrap:wrap; margin-top:1rem; }
.rh-stat { min-width:7rem; padding:.8rem .9rem; border-radius:16px; border:1px solid rgba(255,255,255,.18); background:rgba(255,255,255,.10); backdrop-filter:blur(10px); }
.rh-stat i { color:#f3ca78; font-size:.82rem; display:block; margin-bottom:.35rem; }
.rh-stat strong { display:block; color:#fff; font-weight:900; font-size:1.5rem; line-height:1; }
.rh-stat span { font-size:.7rem; color:rgba(255,255,255,.72); display:block; margin-top:.35rem; }
</style>

<?php
$rolesCount = !empty($data['roles']) && is_array($data['roles']) ? count($data['roles']) : 0;
$systemRoles = 0; $customRoles = 0;
foreach (($data['roles'] ?? []) as $r) { if (!empty($r->is_system_role)) $systemRoles++; else $customRoles++; }
?>
<div class="roles-page-hero">
    <div style="flex:1 1 22rem; min-width:17rem;">
        <div class="eyebrow"><i class="fas fa-shield-alt"></i> إدارة الوصول والصلاحيات</div>
        <h1>إدارة <span class="accent">الأدوار والصلاحيات</span></h1>
        <p>تعريف أدوار العمل وضبط الصلاحيات المرتبطة بكل دور، بما يضمن وضوح المسؤوليات والتحكم الآمن في الوصول.</p>
        <div class="roles-page-hero__stats">
            <div class="rh-stat"><i class="fas fa-user-tag"></i><strong><?php echo (int)$rolesCount; ?></strong><span>إجمالي الأدوار</span></div>
            <div class="rh-stat"><i class="fas fa-lock"></i><strong><?php echo (int)$systemRoles; ?></strong><span>أدوار نظامية</span></div>
            <div class="rh-stat"><i class="fas fa-sliders-h"></i><strong><?php echo (int)$customRoles; ?></strong><span>أدوار مخصصة</span></div>
        </div>
    </div>
    <div>
        <a href="<?php echo APP_URL; ?>/admin/roles/create" class="roles-page-hero__cta">
            <i class="fas fa-plus"></i> إضافة دور جديد
        </a>
    </div>
</div>
<!-- ================================================== -->
<div class="roles-grid">
    <?php if (!empty($data['roles'])): ?>
        <?php foreach ($data['roles'] as $role): ?>
            
            <!-- بطاقة لكل دور -->
            <div class="role-card <?php if ($role->is_system_role) echo 'is-system-role'; ?>">
                
                <!-- 2.1. رأس البطاقة -->
                <div class="role-card-header">
                    <!-- عنوان الدور -->
                    <div class="role-title">
                        <i class="fas fa-shield-alt"></i>
                        <h3><?php echo htmlspecialchars($role->name); ?></h3>
                    </div>
                    
                    <!-- شارة "دور نظام" أو أزرار الإجراءات -->
                    <div>
                        <?php if ($role->is_system_role): ?>
                            <!-- إذا كان دور نظام، نعرض شارة للقراءة فقط -->
                            <span class="system-role-badge" title="هذا دور أساسي لا يمكن تعديله أو حذفه.">
                                <i class="fas fa-lock"></i> دور نظام
                            </span>
                        <?php else: ?>
                            <!-- إذا كان دوراً مخصصاً، نعرض أزرار التعديل والحذف -->
                            <div class="action-buttons">
                                <button class="btn-action btn-edit js-edit-role" 
                                        data-id="<?php echo $role->id; ?>"
                                        data-name="<?php echo htmlspecialchars($role->name); ?>"
                                        data-description="<?php echo htmlspecialchars($role->description); ?>"
                                        title="تعديل الدور">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-action btn-delete js-delete-role" 
                                        data-id="<?php echo $role->id; ?>"
                                        data-name="<?php echo htmlspecialchars($role->name); ?>"
                                        title="حذف الدور">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2.2. جسم البطاقة -->
                <div class="role-card-body">
                    <!-- وصف الدور -->
                    <p class="role-description"><?php echo htmlspecialchars($role->description); ?></p>
                    
                    <!-- نموذج الصلاحيات (يستخدم للتحديث عبر AJAX) -->
                    <form class="permission-form" data-role-id="<?php echo $role->id; ?>">
                        <div class="permissions-container">
                            <?php foreach ($data['allPermissions'] as $category => $permissions): ?>
                                <div class="permission-category">
                                    <h5><?php echo htmlspecialchars($category); ?></h5>
                                    <div class="permission-list">
                                        <?php foreach ($permissions as $permission): ?>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input permission-checkbox" 
                                                       type="checkbox" 
                                                       id="perm-<?php echo $role->id; ?>-<?php echo $permission->id; ?>"
                                                       value="<?php echo $permission->id; ?>"
                                                       <?php 
                                                       // التحقق إذا كان الدور يملك هذه الصلاحية
                                                       if (in_array($permission->id, $role->permissions)) {
                                                           echo 'checked';
                                                       }
                                                       // تعطيل المربع إذا كان الدور هو "Admin"
                                                       if ($role->name === 'Admin') {
                                                           echo ' disabled';
                                                       }
                                                       ?>>
                                                <label class="form-check-label" for="perm-<?php echo $role->id; ?>-<?php echo $permission->id; ?>">
                                                    <?php echo htmlspecialchars($permission->description); ?>
                                                    <small>(<?php echo htmlspecialchars($permission->name); ?>)</small>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </form>
                </div>
            </div> <!-- نهاية بطاقة الدور -->

        <?php endforeach; ?>
    <?php else: ?>
        <!-- رسالة في حالة عدم وجود أي أدوار -->
        <div class="no-data-message">
            <i class="fas fa-exclamation-circle"></i>
            <h4>لا توجد أدوار لعرضها</h4>
            <p>لم يتم تعريف أي أدوار في النظام بعد. يمكنك البدء بإضافة دور جديد.</p>
        </div>
    <?php endif; ?>
</div>


<!-- ================================================== -->
<!--        3. النافذة المنبثقة (Modal) لتعديل الدور      -->
<!-- ================================================== -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- النموذج سيتم إرساله إلى مسار التحديث -->
            <form id="editRoleForm" method="POST" action="<?php echo APP_URL; ?>/admin/roles/update">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="editRoleModalLabel">تعديل الدور</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- حقل مخفي لتمرير ID الدور -->
                    <input type="hidden" name="id" id="edit-id">
                    
                    <!-- حقل اسم الدور (للقراءة فقط) -->
                    <div class="mb-3">
                        <label for="edit-name" class="form-label">اسم الدور (الاسم البرمجي)</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required pattern="[A-Za-z_]+" readonly>
                        <small class="text-muted">لا يمكن تغيير الاسم البرمجي للدور بعد إنشائه.</small>
                    </div>
                    
                    <!-- حقل وصف الدور (قابل للتعديل) -->
                    <div class="mb-3">
                        <label for="edit-description" class="form-label">وصف الدور (الاسم الظاهر)</label>
                        <input type="text" class="form-control" id="edit-description" name="description" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</div>


<?php 
// تضمين الفوتر المشترك للتطبيق.
require_once APP_ROOT . '/app/Views/layouts/footer.php'; 
?>
