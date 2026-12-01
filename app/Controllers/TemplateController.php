<?php
// المسار: app/Controllers/TemplateController.php (النسخة النظيفة)

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Template;
use App\Models\Evaluation;
use App\Core\Flash;
use App\Core\Audit;

class TemplateController extends Controller {

    public function __construct() {
        // حماية الوحدة بأكملها
        Auth::enforce('templates.manage');
    }

    /**
     * يعرض صفحة قائمة القوالب.
     */
    public function index() {
        $templateModel = new Template();
        $this->view('templates/index', [
            'pageTitle' => 'إدارة قوالب التقييم',
            'templates' => $templateModel->getAll()
        ]);
    }

    /**
     * يحذف قالبًا.
     */
    
public function destroy() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        Flash::set('طلب غير مصرح به.', 'danger');
        $this->redirect('/templates');
    }

    Auth::enforce('templates.manage');

    $id = $_POST['template_id'] ?? $_POST['id'] ?? null;

    if (!$id) {
        Flash::set('لم يتم تحديد معرّف القالب للحذف.', 'warning');
        $this->redirect('/templates');
    }

    // --- ▼▼▼ بداية المنطق الجديد والذكي ▼▼▼ ---

    // 1. إنشاء كائنات من المودلز التي نحتاجها
    $templateModel = new Template();
    $evaluationModel = new Evaluation(); // <-- المودل الجديد

    // 2. التحقق أولاً: هل القالب مستخدم؟
    if ($evaluationModel->isTemplateInUse($id)) {
        // إذا كان مستخدماً، لا تحاول الحذف! فقط أظهر رسالة خطأ واضحة.
        Flash::set('لا يمكن حذف هذا القالب لأنه مرتبط بتقييمات حالية أو سابقة. يمكنك إلغاء تنشيطه بدلاً من ذلك.', 'warning');
        $this->redirect('/templates');
    }

    // 3. إذا لم يكن مستخدماً، قم بعملية الحذف بأمان
    $templateToDelete = $templateModel->findById($id); 

    if ($templateModel->delete($id)) {
        Audit::log('TEMPLATE_DELETE', $id, 'form_templates', json_encode($templateToDelete));
        Flash::set('تم حذف القالب بنجاح!', 'success');
    } else {
        // هذه الرسالة ستظهر فقط في حالة حدوث خطأ غير متوقع في قاعدة البيانات
        Flash::set('حدث خطأ غير متوقع أثناء محاولة حذف القالب.', 'danger');
    }

    // --- ▲▲▲ نهاية المنطق الجديد ▲▲▲ ---

    $this->redirect('/templates');
}

    /**
     * DIR-TEMPLATE-BUILDER-COMPREHENSIVE-FIX-V1.0/1.5
     * نسخ قالب مع كامل هيكله. النسخة تكون معطلة افتراضيًا.
     */
    public function duplicate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Flash::set('طلب غير مصرح به.', 'danger');
            $this->redirect('/templates');
        }

        Auth::enforce('templates.manage');
        if (!Auth::validateCsrfToken($_POST['_token'] ?? $_POST['csrf_token'] ?? null)) {
            Flash::set('رمز الحماية غير صالح أو منتهي. يرجى تحديث الصفحة والمحاولة مرة أخرى.', 'danger');
            $this->redirect('/templates');
        }

        $id = (int)($_POST['template_id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0) {
            Flash::set('لم يتم تحديد معرّف القالب للنسخ.', 'warning');
            $this->redirect('/templates');
        }

        $templateModel = new Template();
        $source = $templateModel->findById($id);
        if (!$source) {
            Flash::set('القالب المطلوب غير موجود.', 'danger');
            $this->redirect('/templates');
        }

        $newName = trim((string)($source->template_name ?? 'قالب')) . ' - نسخة';
        $newId = $templateModel->duplicateTemplate($id, (int)Auth::id(), $newName, 0);
        if ($newId) {
            Audit::log('TEMPLATE_DUPLICATE', (int)$newId, 'form_templates', ['source_template_id' => $id]);
            Flash::set('تم إنشاء نسخة جديدة من القالب باسم "' . htmlspecialchars($newName, ENT_QUOTES, 'UTF-8') . '". النسخة معطلة افتراضيًا ويمكنك مراجعتها وتعديلها قبل التفعيل.', 'success');
            $this->redirect('/builder/edit/' . (int)$newId);
            return;
        }

        Flash::set('تعذر نسخ القالب. حاول مرة أخرى.', 'danger');
        $this->redirect('/templates');
    }
}

