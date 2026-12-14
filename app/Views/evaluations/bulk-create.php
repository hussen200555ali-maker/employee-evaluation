<?php
use App\Core\Auth;
use App\Models\Template;
// CD-041: التقييم الجماعي — تصميم مصفوفة (Matrix) بديل كامل للإصدار السابق
// عقد الإرسال: results مسطح حسب section_id — {score|text|grade_label, notes}
require_once APP_ROOT . '/app/Views/layouts/header.php';

// CD-043-PHASE3: الكنترولر محظور، لذا تُجلب بيانات المكوّن قراءةً فقط من هنا.
// نفس مصدر المرحلتين 1 و2: الأنواع الأربعة النشطة فقط.
$cd041_picker_templates = (new Template())->getActiveEmployeeTemplatesForPicker();

$cd041_templates_json = json_encode($templates ?? [], JSON_UNESCAPED_UNICODE);
$cd041_branches_json  = json_encode($branches ?? [], JSON_UNESCAPED_UNICODE);
$cd041_scales_json    = json_encode($gradingScales ?? [], JSON_UNESCAPED_UNICODE);
?>
<style>
:root{
    --cd041-brand:#0c2823; --cd041-brand2:#143b32; --cd041-gold:#c8943f;
    --cd041-bg:#f5f8f6; --cd041-border:#d8e2dc; --cd041-text:#1c2b27;
    --cd041-muted:#6b7c75; --cd041-ok:#1f6f4d; --cd041-warn:#a86b1f; --cd041-err:#a8443a;
}
.cd041-wrap{font-family:'Cairo',sans-serif;color:var(--cd041-text);padding-bottom:40px;}
.cd041-card{background:#fff;border:1px solid var(--cd041-border);border-radius:12px;box-shadow:0 1px 4px rgba(12,40,35,.05);}
.cd041-header{background:linear-gradient(135deg,#0c2823 0%,#143b32 55%,#0c2823 100%);color:#fff;padding:20px 26px;border-radius:12px;border-bottom:3px solid var(--cd041-gold);display:flex;align-items:center;gap:14px;margin-bottom:16px;}
.cd041-header .cd041-h-icon{width:42px;height:42px;border-radius:10px;background:rgba(200,148,63,.18);border:1px solid rgba(200,148,63,.45);display:flex;align-items:center;justify-content:center;color:var(--cd041-gold);font-size:18px;}
.cd041-header h1{margin:0;font-size:21px;font-weight:700;}
.cd041-header .cd041-sub{font-size:12px;color:#b9d4c8;margin-top:3px;}
.cd041-header .cd041-tag{margin-inline-start:auto;background:rgba(200,148,63,.18);color:var(--cd041-gold);padding:6px 14px;border-radius:20px;font-size:11px;font-weight:700;border:1px solid rgba(200,148,63,.4);}

.cd041-setup{display:grid;grid-template-columns:1.6fr 1fr 1.4fr 1fr;gap:14px;align-items:end;padding:16px 18px;margin-bottom:14px;}
.cd041-fld label{display:block;font-size:11px;color:var(--cd041-muted);margin-bottom:5px;font-weight:700;}
.cd041-sel,.cd041-inp{width:100%;padding:9px 12px;border:1px solid var(--cd041-border);border-radius:8px;font-size:13px;font-family:'Cairo',sans-serif;background:#fff;color:var(--cd041-text);}
.cd041-sel:focus,.cd041-inp:focus{outline:none;border-color:var(--cd041-gold);box-shadow:0 0 0 3px rgba(200,148,63,.15);}
.cd041-sec-title{font-size:13px;font-weight:700;color:var(--cd041-brand);margin:6px 4px 10px;display:flex;align-items:center;gap:8px;}
.cd041-sec-title .cd041-dot{width:8px;height:8px;border-radius:50%;background:var(--cd041-gold);}

.cd041-prog{padding:14px 18px;margin-bottom:14px;display:none;}
.cd041-prog.open{display:block;}
.cd041-prog-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1.4fr;gap:12px;align-items:end;}
.cd041-prog-info{margin-top:12px;padding:0;background:#fff;border:2px solid var(--cd041-gold);border-radius:12px;font-size:12px;display:none;overflow:hidden;box-shadow:0 8px 22px rgba(200,148,63,.18);}
.cd041-prog-info.open{display:block;animation:cd041-fadeIn .3s ease;}
@keyframes cd041-fadeIn{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:none;}}
.cd041-prog-info .cd041-pi-head{background:linear-gradient(135deg,#0c2823 0%,#0d5e52 100%);color:#fff;padding:10px 14px;display:flex;align-items:center;gap:10px;font-weight:800;font-size:13px;}
.cd041-prog-info .cd041-pi-head i{color:var(--cd041-gold);font-size:14px;background:rgba(255,255,255,.12);width:28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;}
.cd041-prog-info .cd041-pi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:0;}
.cd041-prog-info .cd041-pi-cell{padding:10px 12px;display:flex;flex-direction:column;gap:3px;border-bottom:1px solid #f1f3f5;border-left:1px solid #f1f3f5;text-align:center;transition:background .2s;}
.cd041-prog-info .cd041-pi-cell:hover{background:#fffbf3;}
.cd041-prog-info .cd041-pi-cell:nth-child(3n){border-left:none;}
.cd041-prog-info .cd041-pi-cell:nth-last-child(-n+3){border-bottom:none;}
.cd041-prog-info .cd041-pi-cell b{color:var(--cd041-muted);font-weight:700;font-size:10px;margin-bottom:2px;display:flex;align-items:center;justify-content:center;gap:4px;}
.cd041-prog-info .cd041-pi-cell b i{color:var(--cd041-gold);font-size:10px;}
.cd041-prog-info .cd041-pi-cell span{color:var(--cd041-text);font-weight:700;font-size:12.5px;}
.cd041-prog-info .cd041-pi-cell span.empty{color:#94a3b8;font-weight:400;font-style:italic;}
@media(max-width:700px){.cd041-prog-info .cd041-pi-grid{grid-template-columns:repeat(2,1fr);}.cd041-prog-info .cd041-pi-cell:nth-child(2n){border-left:none;}.cd041-prog-info .cd041-pi-cell:nth-last-child(-n+2){border-bottom:none;}}
@media(max-width:460px){.cd041-prog-info .cd041-pi-grid{grid-template-columns:1fr;}.cd041-prog-info .cd041-pi-cell{border-left:none;}}

.cd041-empbar{padding:14px 18px;margin-bottom:14px;display:flex;gap:12px;align-items:end;flex-wrap:wrap;}
.cd041-empbar .cd041-search{flex:1;min-width:240px;position:relative;}
.cd041-count{font-size:12px;color:var(--cd041-muted);font-weight:700;padding:9px 12px;background:#f5f8f6;border-radius:8px;border:1px solid var(--cd041-border);white-space:nowrap;}
.cd041-count b{color:var(--cd041-brand);font-size:14px;}

.cd041-dd{position:absolute;inset-inline-start:0;inset-block-start:100%;background:#fff;border:1px solid var(--cd041-border);border-radius:8px;box-shadow:0 6px 20px rgba(12,40,35,.12);max-height:280px;overflow-y:auto;z-index:60;min-width:100%;display:none;margin-top:4px;}
.cd041-dd-item{padding:9px 12px;cursor:pointer;border-bottom:1px solid #eef3f0;font-size:12px;}
.cd041-dd-item:hover{background:#f5f0e8;}
.cd041-dd-item b{color:var(--cd041-brand);}
.cd041-dd-item small{color:var(--cd041-muted);font-size:10px;}

.cd041-qa{padding:14px 18px;margin-bottom:14px;background:#fbfdfc;border:1px dashed var(--cd041-gold);border-radius:10px;display:none;}
.cd041-qa.open{display:block;}
.cd041-qa-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr auto;gap:10px;align-items:end;}
.cd041-qa legend{font-size:12px;font-weight:700;color:var(--cd041-brand);margin-bottom:8px;}
.cd041-pos-manage{display:inline-block;margin-top:4px;font-size:10px;font-weight:700;color:var(--cd041-brand);text-decoration:none;}
.cd041-pos-manage:hover{color:var(--cd041-gold);text-decoration:underline;}

.cd041-toolbar{padding:12px 18px;margin-bottom:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.cd041-btn{padding:8px 14px;border:1px solid var(--cd041-border);background:#fff;color:var(--cd041-text);border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;font-family:'Cairo',sans-serif;transition:all .15s;}
.cd041-btn:hover{background:#f5f8f6;border-color:var(--cd041-gold);}
.cd041-btn-primary{background:var(--cd041-brand);color:#fff;border-color:var(--cd041-brand);}
.cd041-btn-primary:hover{background:var(--cd041-brand2);}
.cd041-btn-gold{background:var(--cd041-gold);color:#fff;border-color:var(--cd041-gold);}
.cd041-btn-gold:hover{background:#b8842f;}
.cd041-btn-danger{color:var(--cd041-err);border-color:#e6c9c4;}
.cd041-btn-danger:hover{background:#fbeeed;}
.cd041-btn-ghost{background:transparent;}
.cd041-grade-tool{display:inline-flex;gap:6px;align-items:center;}

.cd041-matrix-wrap{background:#fff;border:1px solid var(--cd041-border);border-radius:12px;overflow:hidden;margin-bottom:14px;}
.cd041-matrix-scroll{overflow-x:auto;max-height:62vh;overflow-y:auto;}
.cd041-matrix{width:100%;border-collapse:separate;border-spacing:0;font-size:12px;}
.cd041-matrix thead tr:first-child th{position:sticky;top:0;z-index:3;}
.cd041-matrix thead tr:last-child th{position:sticky;top:34px;z-index:2;}
.cd041-matrix thead th{background:var(--cd041-brand);color:#fff;padding:9px 8px;font-weight:700;text-align:center;white-space:nowrap;border-inline-start:1px solid rgba(255,255,255,.08);}
.cd041-matrix thead th:first-child{border-inline-start:none;}
.cd041-matrix thead .cd041-c-crit{background:#0a4a42;font-size:11.5px;font-weight:800;letter-spacing:.2px;border-bottom:2px solid var(--cd041-gold);}
.cd041-matrix thead .cd041-c-sec{font-size:11px;max-width:130px;}
.cd041-matrix thead .cd041-w{display:block;font-size:9px;color:var(--cd041-gold);font-weight:600;margin-top:2px;}
.cd041-matrix tbody td{padding:6px 8px;border-bottom:1px solid #eef3f0;text-align:center;vertical-align:middle;border-inline-start:1px solid #f3f7f5;}
.cd041-matrix tbody td:first-child{border-inline-start:none;}
.cd041-matrix tbody tr:hover{background:#f7fbf9;}
.cd041-matrix tbody tr:nth-child(even){background:#fafdfb;}
.cd041-matrix tbody tr:nth-child(even):hover{background:#f3f9f6;}
.cd041-c-idx{width:34px;color:var(--cd041-muted);font-weight:700;}
.cd041-c-emp{text-align:start !important;min-width:160px;max-width:220px;}
.cd041-c-note{text-align:center !important;min-width:120px;max-width:180px;}
.cd041-gen-note-btn{font-size:11px;padding:3px 7px;border:1px solid var(--cd041-border);border-radius:6px;background:#fff;cursor:pointer;color:var(--cd041-brand);}
.cd041-gen-note-btn.has{background:#ecfdf5;border-color:#10b981;color:#065f46;}
.cd041-gen-note-preview{display:block;font-size:9px;color:var(--cd041-muted);max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-top:2px;}
.cd041-c-emp .cd041-emp-name{font-weight:700;color:var(--cd041-brand);font-size:12px;}
.cd041-c-emp .cd041-emp-meta{font-size:10px;color:var(--cd041-muted);margin-top:1px;}
.cd041-c-score{width:62px;}
.cd041-c-grade{width:108px;}
.cd041-c-status{width:78px;}
.cd041-c-act{width:36px;}

.cd041-input-mini{width:52px;text-align:center;border:1px solid var(--cd041-border);border-radius:6px;padding:4px 5px;font-size:12px;font-family:'Cairo',sans-serif;background:#fff;}
.cd041-input-mini:focus{outline:none;border-color:var(--cd041-gold);box-shadow:0 0 0 2px rgba(200,148,63,.18);}
.cd041-progress{width:52px;height:5px;background:#e3ebe7;border-radius:4px;overflow:hidden;margin:4px auto 0;}
.cd041-progress span{display:block;height:100%;background:linear-gradient(90deg,var(--cd041-gold),#e0b35a);transition:width .2s;}
.cd041-bool{display:inline-flex;gap:3px;}
.cd041-bool button{border:1px solid var(--cd041-border);background:#fff;padding:3px 8px;border-radius:6px;font-size:10px;cursor:pointer;font-family:'Cairo',sans-serif;font-weight:700;color:var(--cd041-muted);}
.cd041-bool button.on-yes{background:var(--cd041-ok);color:#fff;border-color:var(--cd041-ok);}
.cd041-bool button.on-no{background:var(--cd041-err);color:#fff;border-color:var(--cd041-err);}
.cd041-text-btn{border:1px solid var(--cd041-border);background:#fff;padding:4px 9px;border-radius:6px;cursor:pointer;font-size:13px;line-height:1;}
.cd041-text-btn:hover{border-color:var(--cd041-gold);}
.cd041-text-btn.has{background:#fdf3e2;border-color:var(--cd041-gold);color:var(--cd041-brand);}
.cd041-notes-btn{border:1px solid var(--cd041-border);background:#fff;padding:2px 6px;border-radius:4px;cursor:pointer;font-size:11px;line-height:1;margin-right:2px;vertical-align:middle;}
.cd041-notes-btn:hover{border-color:var(--cd041-gold);}
.cd041-notes-btn.has{background:#fdf3e2;border-color:var(--cd041-gold);color:var(--cd041-brand);}
.cd041-grade-sel{border:1px solid var(--cd041-border);border-radius:6px;padding:4px 6px;font-size:11px;font-family:'Cairo',sans-serif;background:#fff;max-width:100px;}
/* CD-043 v44: قائمة تقدير داخل خلية القسم (مختلفة عن عمود «التقدير» النهائي) */
.cd041-grade-mini{width:100%;max-width:92px;padding:3px 4px;}
.cd041-grade-readonly{font-weight:700;color:var(--cd041-brand);font-size:12px;padding:4px 6px;display:inline-block;min-width:48px;}
.cd041-score{font-weight:800;color:var(--cd041-brand);font-size:13px;}
.cd041-score.low{color:var(--cd041-err);}
.cd041-status{font-size:10px;padding:3px 9px;border-radius:12px;font-weight:700;display:inline-block;white-space:nowrap;}
.cd041-status.done{background:#e2f3ea;color:var(--cd041-ok);}
.cd041-status.pending{background:#fdf3e2;color:var(--cd041-warn);}
.cd041-status.empty{background:#eef2f0;color:#9aa8a2;}
.cd041-exists-badge{display:inline-block;margin-right:6px;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:800;background:#fef3c7;color:#92400e;border:1px solid #fde68a;vertical-align:middle;}
.cd041-row-exists td{background:#fffbeb !important;}
.cd041-remove{background:none;border:none;color:#c0584f;cursor:pointer;font-size:14px;padding:2px 6px;border-radius:6px;}
.cd041-remove:hover{background:#fbeeed;}
.cd041-empty{padding:40px 20px;text-align:center;color:var(--cd041-muted);font-size:13px;}

.cd041-modal-bg{position:fixed;inset:0;background:rgba(12,40,35,.45);display:none;align-items:center;justify-content:center;z-index:200;padding:20px;}
.cd041-modal-bg.open{display:flex;}
.cd041-modal{background:#fff;border-radius:14px;width:560px;max-width:100%;max-height:88vh;overflow:auto;box-shadow:0 20px 60px rgba(12,40,35,.3);border-top:3px solid var(--cd041-gold);}
.cd041-modal-head{background:var(--cd041-brand);color:#fff;padding:14px 18px;display:flex;align-items:center;gap:10px;border-radius:11px 11px 0 0;}
.cd041-modal-head h3{margin:0;font-size:15px;font-weight:700;}
.cd041-modal-head .cd041-close{margin-inline-start:auto;background:none;border:none;color:#fff;font-size:20px;cursor:pointer;line-height:1;}
.cd041-modal-body{padding:18px;}
.cd041-modal-body textarea{width:100%;min-height:140px;border:1px solid var(--cd041-border);border-radius:8px;padding:10px 12px;font-size:13px;font-family:'Cairo',sans-serif;resize:vertical;}
.cd041-modal-body textarea:focus{outline:none;border-color:var(--cd041-gold);box-shadow:0 0 0 3px rgba(200,148,63,.15);}
/* CD-043 v45: معاينة بصرية للتقييم الجماعي */
.cd041-pv-modal{width:880px;}
.cd041-pv-top{padding:12px 16px;background:#f5f8f6;border-bottom:1px solid var(--cd041-border);font-size:12px;color:var(--cd041-brand);}
.cd041-pv-empty{padding:26px;text-align:center;color:var(--cd041-muted);font-size:13px;}
.cd041-pv-emp{border:1px solid var(--cd041-border);border-radius:10px;padding:12px 14px;margin-bottom:12px;background:#fff;}
.cd041-pv-emp-h{display:flex;justify-content:space-between;gap:10px;align-items:center;border-bottom:1px dashed var(--cd041-border);padding-bottom:8px;margin-bottom:8px;}
.cd041-pv-emp-n{font-weight:800;color:var(--cd041-brand);font-size:14px;}
.cd041-pv-emp-m{font-size:11px;color:var(--cd041-muted);}
.cd041-pv-crit{font-weight:700;color:var(--cd041-brand);font-size:12px;margin:10px 0 5px;border-inline-start:3px solid var(--cd041-gold);padding-inline-start:7px;}
.cd041-pv-row{display:flex;justify-content:space-between;gap:12px;font-size:12px;padding:4px 0;border-bottom:1px solid #f0f3f1;}
.cd041-pv-row span:last-child{font-weight:700;color:var(--cd041-brand);}
.cd041-pv-note{font-size:11px;color:var(--cd041-muted);padding:3px 0 3px 8px;}
.cd041-pv-total{margin-top:10px;padding:8px 10px;background:#f5f8f6;border-radius:7px;font-size:12px;font-weight:700;color:var(--cd041-brand);}
.cd041-charcount{text-align:end;font-size:11px;color:var(--cd041-muted);margin-top:4px;}
.cd041-modal-foot{padding:12px 18px;border-top:1px solid var(--cd041-border);display:flex;gap:10px;align-items:center;}
.cd041-chk{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--cd041-muted);cursor:pointer;}

.cd041-summary{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:14px;}
.cd041-sum-item{background:#fff;border:1px solid var(--cd041-border);border-radius:10px;padding:14px 16px;text-align:center;}
.cd041-sum-item .cd041-sum-n{display:block;font-size:22px;font-weight:800;color:var(--cd041-brand);}
.cd041-sum-item .cd041-sum-l{display:block;font-size:11px;color:var(--cd041-muted);margin-top:4px;font-weight:700;}

.cd041-savebar{padding:14px 18px;display:flex;gap:10px;align-items:center;justify-content:flex-end;}

.cd041-toast{position:fixed;bottom:24px;inset-inline-start:24px;background:var(--cd041-brand);color:#fff;padding:12px 18px;border-radius:8px;font-size:13px;font-weight:600;z-index:300;box-shadow:0 8px 24px rgba(12,40,35,.25);opacity:0;transform:translateY(10px);transition:all .2s;}
.cd041-toast.show{opacity:1;transform:translateY(0);}
.cd041-toast.err{background:var(--cd041-err);}
.cd041-toast.ok{background:var(--cd041-ok);}
/* CD-041.4: sticky validation banner (stays until dismissed or fixed) */
.cd041-result{margin:14px 0 0;padding:14px 16px;border-radius:12px;border:1.5px solid #d1d5db;background:#f8fafc;animation:cd041-fadeIn .2s ease;}
.cd041-result.ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46;}
.cd041-result.warn{background:#fffbeb;border-color:#fcd34d;color:#92400e;}
.cd041-result.err{background:#fef2f2;border-color:#fecaca;color:#991b1b;}
.cd041-result-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-weight:800;font-size:14px;}
.cd041-result-chips{display:flex;gap:6px;flex-wrap:wrap;margin-inline-start:auto;}
.cd041-chip{font-size:11px;padding:3px 9px;border-radius:999px;font-weight:700;}
.cd041-chip.ok{background:#d1fae5;color:#065f46;}
.cd041-chip.warn{background:#fef3c7;color:#92400e;}
.cd041-chip.err{background:#fee2e2;color:#991b1b;}
.cd041-result-body{margin-top:10px;font-size:12.5px;line-height:1.7;}
.cd041-result-body ul{margin:6px 0 0;padding-inline-start:18px;}
.cd041-result-actions{margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;}
.cd041-save-status{font-size:12px;color:var(--cd041-muted);margin-inline-start:8px;}
.cd041-row-saved{background:#f0fdf4;}
.cd041-row-saved .cd041-c-emp{position:relative;}
.cd041-row-err{background:#fef2f2;}
.cd041-undo{position:fixed;bottom:18px;left:50%;transform:translateX(-50%);background:#1f2937;color:#fff;padding:10px 16px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.25);display:none;align-items:center;gap:10px;z-index:90;font-size:13px;}
.cd041-undo.show{display:flex;}
.cd041-sticky{position:sticky;top:0;z-index:50;margin:0 0 12px;padding:12px 16px;border-radius:10px;font-size:13px;font-weight:700;display:none;align-items:center;gap:10px;box-shadow:0 4px 14px rgba(0,0,0,.12);animation:cd041-fadeIn .2s ease;}
.cd041-sticky.show{display:flex;}
.cd041-sticky.err{background:#fef2f2;color:#991b1b;border:1.5px solid #fecaca;}
.cd041-sticky.ok{background:#ecfdf5;color:#065f46;border:1.5px solid #a7f3d0;}
.cd041-sticky.info{background:#eff6ff;color:#1e40af;border:1.5px solid #bfdbfe;}
.cd041-sticky .cd041-sticky-ico{font-size:16px;flex:0 0 auto;}
.cd041-sticky .cd041-sticky-msg{flex:1;}
.cd041-sticky .cd041-sticky-btn{background:transparent;border:1px solid currentColor;border-radius:6px;padding:4px 10px;font-size:11.5px;font-weight:700;cursor:pointer;font-family:inherit;}
.cd041-sticky .cd041-sticky-btn:hover{background:currentColor;color:#fff;}
.cd041-sticky .cd041-sticky-x{background:transparent;border:none;font-size:18px;line-height:1;cursor:pointer;color:inherit;opacity:.7;padding:0 4px;}
.cd041-sticky .cd041-sticky-x:hover{opacity:1;}

@media(max-width:980px){
    .cd041-setup,.cd041-prog-grid,.cd041-qa-grid{grid-template-columns:1fr 1fr;}
    .cd041-summary{grid-template-columns:1fr 1fr;}
}
/* CD-043 v41: تلميح خفيف عند تقصّ القيمة إلى حد النطاق */
.cd-range-hint{position:absolute;left:4px;top:100%;transform:translateY(3px);background:#fff8e1;color:#8a6100;border:1px solid #f0d68a;border-radius:5px;padding:2px 8px;font-size:11px;font-weight:700;white-space:nowrap;z-index:30;opacity:0;pointer-events:none;transition:opacity .25s;box-shadow:0 2px 8px rgba(0,0,0,.12)}
.cd-range-hint.show{opacity:1}
.cd-clamped{outline:2px solid #c8943f!important;outline-offset:1px}
</style>

<div class="cd041-wrap">

    <!-- ============ Header ============ -->
    <div class="cd041-header">
        <div class="cd041-h-icon"><i class="fas fa-table"></i></div>
        <div>
            <h1>التقييم الجماعي</h1>
            <div class="cd041-sub">إدخال نتائج تقييم عدّة موظفين في مصفوفة واحدة</div>
        </div>
        <span class="cd041-tag">CD-041 · Matrix</span>
    </div>

    <!-- ============ Setup bar ============ -->
    <div class="cd041-card cd041-setup">
        <div class="cd041-fld ts-field">
            <label>قالب التقييم</label>
            <!-- CD-043-PHASE3: القائمة القديمة تبقى مخفية كحامل بيانات (Adapter) لمستمع cd041 دون تعديله. -->
            <select id="cd041-template" class="cd041-sel" style="display:none">
                <option value="">— اختر القالب —</option>
                <?php foreach ($cd041_picker_templates as $tpl): ?>
                    <option value="<?= (int)$tpl->id ?>" data-mode="<?= htmlspecialchars((in_array(($tpl->evaluation_mode ?? 'general'),['numeric','mixed'],true)?'general':($tpl->evaluation_mode ?? 'general')), ENT_QUOTES) ?>" data-target="<?= htmlspecialchars($tpl->target_type ?? 'employee', ENT_QUOTES) ?>"><?= htmlspecialchars($tpl->template_name ?? '', ENT_QUOTES) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" id="cd041-template-hidden">
            <div id="template-picker-container" class="ts-picker" data-ready="1">
                <button type="button" id="template-picker-trigger" class="ts-trigger" aria-haspopup="listbox" aria-expanded="false">
                    <span id="template-picker-value">-- اختر قالب التقييم --</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div id="template-picker-panel" class="ts-panel" hidden>
                    <div class="ts-search-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" id="template-picker-search" class="ts-search" placeholder="ابحث باسم القالب..." autocomplete="off" aria-label="ابحث باسم القالب">
                    </div>
                    <div class="ts-sort" role="group" aria-label="ترتيب القوالب">
                        <button type="button" class="ts-sort-btn is-active" data-sort="alpha">أبجدي</button>
                        <button type="button" class="ts-sort-btn" data-sort="newest">الأحدث</button>
                        <button type="button" class="ts-sort-btn" data-sort="popular">الأكثر استخداماً</button>
                    </div>
                    <div id="template-picker-list" class="ts-list" role="listbox" aria-label="قوالب التقييم"></div>
                    <div id="template-picker-empty" class="ts-empty" hidden>لا توجد قوالب مطابقة.</div>
                </div>
                <div id="template-picker-error" class="ts-error" hidden>يرجى اختيار قالب التقييم.</div>
            </div>

            <!-- CD-043-PHASE3: أصول المكوّن محمّلة محلياً في هذه الشاشة فقط. -->
            <link rel="stylesheet" href="<?= APP_URL ?>/public/css/template-picker.css?v=1.1">
            <script type="application/json" id="template-picker-data"><?= json_encode($cd041_picker_templates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
            <script src="<?= APP_URL ?>/public/js/template-picker.js?v=1.1"></script>
            <script>
            (function(){
              var dataNode=document.getElementById('template-picker-data');
              var pickerData=[];
              try{ pickerData=JSON.parse(dataNode&&dataNode.textContent?dataNode.textContent:'[]'); }catch(error){ pickerData=[]; }

              function findTemplate(id){
                for(var i=0;i<pickerData.length;i++){ if(String(pickerData[i].id)===String(id)) return pickerData[i]; }
                return null;
              }

              // الجسر: المكوّن يكتب في hidden خاص بالربط، ونحن نملأ القائمة المخفية ونطلق change
              // ليُشغَّل مستمع cd041-template الحالي كما هو — بدون لمس الحفظ أو الكنترولر.
              var hidden=document.getElementById('cd041-template-hidden');
              var carrier=document.getElementById('cd041-template');
              if(hidden&&carrier){
                hidden.addEventListener('change',function(){
                  var id=String(this.value||'');
                  if(!id){ carrier.value=''; carrier.dispatchEvent(new Event('change',{bubbles:true})); return; }
                  var tpl=findTemplate(id);
                  if(!tpl) return;
                  var opt=null;
                  for(var i=0;i<carrier.options.length;i++){
                    if(String(carrier.options[i].value)===String(tpl.id)){ opt=carrier.options[i]; break; }
                  }
                  if(!opt){ opt=document.createElement('option'); opt.value=String(tpl.id); carrier.appendChild(opt); }
                  opt.setAttribute('data-mode',(tpl.evaluation_mode==='numeric'||tpl.evaluation_mode==='mixed')?'general':(tpl.evaluation_mode||'general'));
                  opt.setAttribute('data-target',tpl.target_type||'employee');
                  opt.textContent=tpl.template_name;
                  carrier.value=String(tpl.id);
                  carrier.dispatchEvent(new Event('change',{bubbles:true}));
                });
              }

              function boot(){
                var root=document.getElementById('template-picker-container');
                if(!root||!window.TemplatePicker) return;
                window.TemplatePicker.init({
                  root:root,
                  hiddenInput:hidden,
                  data:pickerData,
                  requirePosition:false,
                  locked:false
                });
              }
              if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',boot); else boot();
            })();
            </script>
        </div>
        <div class="cd041-fld">
            <label>تاريخ التقييم</label>
            <input type="date" id="cd041-date" class="cd041-inp" value="<?= date('Y-m-d') ?>" onchange="cd041_checkAllExisting()">
        </div>
        <div class="cd041-fld">
            <label>المقيم <button type="button" class="cd041-btn cd041-btn-ghost" style="padding:0 6px;font-size:10px;" onclick="cd041_toggleQa('cd041-qa-eval')">+ مقيم جديد</button></label>
            <input type="text" id="cd041-evaluator" class="cd041-inp" value="<?= htmlspecialchars($evaluatorName ?? '', ENT_QUOTES) ?>" placeholder="ابحث بالاسم أو الكود..." autocomplete="off">
        </div>
        <div class="cd041-fld">
            <label>المسمى الوظيفي للمقيم</label>
            <input type="text" id="cd041-evaluator-title" class="cd041-inp" value="<?= htmlspecialchars($evaluatorTitle ?? '', ENT_QUOTES) ?>" placeholder="مثال: مدير الموارد البشرية">
        </div>
    </div>

    <!-- ============ Quick-add: evaluator ============ -->
    <div class="cd041-qa" id="cd041-qa-eval">
        <legend>إضافة مقيم جديد سريعًا</legend>
        <div class="cd041-qa-grid">
            <div class="cd041-fld"><label>الكود</label><input type="text" id="cd041-qa-eval-code" class="cd041-inp" placeholder="EMP-000"></div>
            <div class="cd041-fld"><label>الاسم</label><input type="text" id="cd041-qa-eval-name" class="cd041-inp" placeholder="الاسم الكامل"></div>
            <div class="cd041-fld"><label>الفرع</label>
                <select id="cd041-qa-eval-branch" class="cd041-sel" onchange="cd041_loadDepts(this.value,'cd041-qa-eval-dept')">
                    <option value="">— اختر الفرع —</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name ?? '', ENT_QUOTES) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="cd041-fld"><label>القسم</label><select id="cd041-qa-eval-dept" class="cd041-sel" disabled><option value="">— اختر الفرع أولًا —</option></select></div>
            <div class="cd041-fld">
                <label>المسمى الوظيفي</label>
                <select id="cd041-qa-eval-pos" class="cd041-sel" disabled><option value="">— بدون منصب —</option></select>
                <?php if (Auth::userHasPermission('positions.manage')): ?>
                    <a class="cd041-pos-manage" href="<?= APP_URL ?>/employees/positions" target="_blank" rel="noopener noreferrer">إدارة المناصب ↗</a>
                <?php endif; ?>
            </div>
            <div class="cd041-fld" style="align-self:end;"><button type="button" class="cd041-btn cd041-btn-primary" onclick="cd041_quickAddEvaluator()">حفظ المقيم</button></div>
        </div>
    </div>

    <!-- ============ Program picker (conditional) ============ -->
    <div class="cd041-card cd041-prog" id="cd041-prog-wrap">
        <div class="cd041-sec-title"><span class="cd041-dot"></span>اختيار البرنامج / الدورة</div>
        <div class="cd041-prog-grid">
            <div class="cd041-fld"><label>الفرع</label>
                <select id="cd041-prog-branch" class="cd041-sel" onchange="cd041_loadDepts(this.value,'cd041-prog-dept');cd041_renderProgramOptions();">
                    <option value="">كل الفروع</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name ?? '', ENT_QUOTES) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="cd041-fld"><label>القسم</label><select id="cd041-prog-dept" class="cd041-sel" disabled onchange="cd041_renderProgramOptions()"><option value="">كل الأقسام</option></select></div>
            <div class="cd041-fld"><label>من تاريخ</label><input type="date" id="cd041-prog-from" class="cd041-inp" onchange="cd041_renderProgramOptions()"></div>
            <div class="cd041-fld"><label>إلى تاريخ</label><input type="date" id="cd041-prog-to" class="cd041-inp" onchange="cd041_renderProgramOptions()"></div>
            <div class="cd041-fld"><label>البرنامج</label><select id="cd041-program" class="cd041-sel" onchange="cd041_onProgramChange()"><option value="">— اختر البرنامج —</option></select></div>
        </div>
        <div class="cd041-prog-info" id="cd041-prog-info"></div>
    </div>

    <!-- ============ Employee add bar ============ -->
    <div class="cd041-card cd041-empbar">
        <div class="cd041-search">
            <label style="display:block;font-size:11px;color:var(--cd041-muted);margin-bottom:5px;font-weight:700;">بحث وإضافة موظف <button type="button" class="cd041-btn cd041-btn-ghost" style="padding:0 6px;font-size:10px;" onclick="cd041_toggleQa('cd041-qa-emp')">+ موظف جديد</button></label>
            <input type="text" id="cd041-emp-search" class="cd041-inp" placeholder="ابحث بالاسم أو الكود أو اختر من القائمة..." autocomplete="off">
            <div class="cd041-dd" id="cd041-emp-dd"></div>
        </div>
        <div class="cd041-fld" style="min-width:170px;">
            <label>تصفية بالفرع</label>
            <select id="cd041-emp-branch" class="cd041-sel" onchange="cd041_loadDepts(this.value,'cd041-emp-dept')">
                <option value="">كل الفروع</option>
                <?php foreach ($branches as $b): ?>
                    <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name ?? '', ENT_QUOTES) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="cd041-fld" style="min-width:170px;">
            <label>تصفية بالقسم</label>
            <select id="cd041-emp-dept" class="cd041-sel" disabled><option value="">اختر الفرع أولًا</option></select>
        </div>
        <div class="cd041-count" id="cd041-count">عدد الموظفين: <b>0</b></div>
    </div>

    <!-- ============ Quick-add: employee ============ -->
    <div class="cd041-qa" id="cd041-qa-emp">
        <legend>إضافة موظف جديد سريعًا</legend>
        <div class="cd041-qa-grid">
            <div class="cd041-fld"><label>الكود</label><input type="text" id="cd041-qa-emp-code" class="cd041-inp" placeholder="EMP-000"></div>
            <div class="cd041-fld"><label>الاسم</label><input type="text" id="cd041-qa-emp-name" class="cd041-inp" placeholder="الاسم الكامل"></div>
            <div class="cd041-fld"><label>الفرع</label>
                <select id="cd041-qa-emp-branch" class="cd041-sel" onchange="cd041_loadDepts(this.value,'cd041-qa-emp-dept')">
                    <option value="">— اختر الفرع —</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b->id ?>"><?= htmlspecialchars($b->name ?? '', ENT_QUOTES) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="cd041-fld"><label>القسم</label><select id="cd041-qa-emp-dept" class="cd041-sel" disabled><option value="">— اختر الفرع أولًا —</option></select></div>
            <div class="cd041-fld">
                <label>المسمى الوظيفي</label>
                <select id="cd041-qa-emp-pos" class="cd041-sel" disabled><option value="">— بدون منصب —</option></select>
                <?php if (Auth::userHasPermission('positions.manage')): ?>
                    <a class="cd041-pos-manage" href="<?= APP_URL ?>/employees/positions" target="_blank" rel="noopener noreferrer">إدارة المناصب ↗</a>
                <?php endif; ?>
            </div>
            <div class="cd041-fld" style="align-self:end;"><button type="button" class="cd041-btn cd041-btn-primary" onclick="cd041_quickAddEmployee()">حفظ الموظف</button></div>
        </div>
    </div>

    <!-- ============ Bulk toolbar ============ -->
    <div class="cd041-card cd041-toolbar">
        <button type="button" class="cd041-btn" onclick="cd041_applyTopToAll()"><i class="fas fa-copy"></i> تطبيق الأعلى على الكل</button>
        <button type="button" class="cd041-btn" onclick="cd041_fillDefault()"><i class="fas fa-magic"></i> ملء افتراضي</button>
        <span id="cd041-grade-tool" class="cd041-grade-tool" style="display:none;">
            <select id="cd041-grade-all-sel" class="cd041-grade-sel"><option value="">— اختر التقدير —</option></select>
            <button type="button" class="cd041-btn cd041-btn-gold" onclick="cd041_applyGradeToAll()">تطبيق التقدير على الكل</button>
        </span>
        <button type="button" class="cd041-btn cd041-btn-danger" onclick="cd041_clearAll()"><i class="fas fa-eraser"></i> تفريغ الكل</button>
    </div>

    <!-- ============ Sticky validation banner ============ -->
    <div class="cd041-sticky" id="cd041-sticky" role="alert" aria-live="assertive">
        <span class="cd041-sticky-ico" id="cd041-sticky-ico">⚠️</span>
        <span class="cd041-sticky-msg" id="cd041-sticky-msg"></span>
        <button type="button" class="cd041-sticky-btn" id="cd041-sticky-fix" style="display:none;">تصحيح</button>
        <button type="button" class="cd041-sticky-x" id="cd041-sticky-x" aria-label="إغلاق">×</button>
    </div>

    <!-- ============ Matrix table ============ -->
    <div class="cd041-matrix-wrap">
        <div class="cd041-matrix-scroll">
            <table class="cd041-matrix">
                <thead><tr id="cd041-matrix-head"><th class="cd041-c-idx">#</th><th class="cd041-c-emp">الموظف</th><th class="cd041-empty" colspan="4" style="color:#b9d4c8;font-weight:400;">اختر قالبًا لبناء أعمدة المعايير</th></tr></thead>
                <tbody id="cd041-matrix-body"></tbody>
            </table>
        </div>
        <div class="cd041-empty" id="cd041-empty-msg">أضف موظفين واختر قالبًا لبدء التقييم الجماعي.</div>
    </div>

    <!-- ============ Summary ============ -->
    <div class="cd041-summary">
        <div class="cd041-sum-item"><span class="cd041-sum-n" id="cd041-sum-total">0</span><span class="cd041-sum-l">الإجمالي</span></div>
        <div class="cd041-sum-item"><span class="cd041-sum-n" id="cd041-sum-done">0</span><span class="cd041-sum-l">مكتمل</span></div>
        <div class="cd041-sum-item"><span class="cd041-sum-n" id="cd041-sum-avg">-</span><span class="cd041-sum-l">متوسط النتيجة</span></div>
        <div class="cd041-sum-item"><span class="cd041-sum-n" id="cd041-sum-grade">-</span><span class="cd041-sum-l">التقدير العام</span></div>
    </div>

    <!-- ============ Save bar ============ -->
    <div class="cd041-card cd041-savebar">
        <button type="button" class="cd041-btn cd041-btn-danger" onclick="cd041_reset()">تصفير الكل</button>
        <button type="button" class="cd041-btn cd041-btn-ghost" onclick="cd041_preview()"><i class="fas fa-eye"></i> معاينة</button>
        <button type="button" class="cd041-btn cd041-btn-primary" id="cd041-savebtn" onclick="cd041_saveAll()"><i class="fas fa-save"></i> حفظ الكل</button>
        <span class="cd041-save-status" id="cd041-save-status"></span>
    </div>

    <!-- ============ Result panel (CD-042) ============ -->
    <div class="cd041-result" id="cd041-result" role="status" aria-live="polite" style="display:none;">
        <div class="cd041-result-head">
            <span id="cd041-result-ico"></span>
            <span id="cd041-result-title"></span>
            <div class="cd041-result-chips" id="cd041-result-chips"></div>
            <button type="button" class="cd041-sticky-x" onclick="cd041_dismissResult()" aria-label="إغلاق">×</button>
        </div>
        <div class="cd041-result-body" id="cd041-result-body"></div>
        <div class="cd041-result-actions" id="cd041-result-actions"></div>
    </div>

    <!-- ============ Undo bar (CD-042) ============ -->
    <div class="cd041-undo" id="cd041-undo">
        <span id="cd041-undo-msg">تم تصفير المصفوفة.</span>
        <button type="button" class="cd041-btn cd041-btn-ghost" style="color:#fff;border-color:#fff;" onclick="cd041_undoReset()">تراجع</button>
    </div>

</div>

<!-- ============ Text modal ============ -->
<div class="cd041-modal-bg" id="cd041-modal">
    <div class="cd041-modal">
        <div class="cd041-modal-head">
            <i class="fas fa-keyboard" style="color:var(--cd041-gold);"></i>
            <h3 id="cd041-modal-title">إدخال نصي</h3>
            <button type="button" class="cd041-close" onclick="cd041_closeModal()">&times;</button>
        </div>
        <div class="cd041-modal-body">
            <div id="cd041-modal-meta" style="font-size:11px;color:var(--cd041-muted);margin-bottom:8px;"></div>
            <textarea id="cd041-modal-text" maxlength="2000" oninput="document.getElementById('cd041-modal-cc').textContent=this.value.length+'/2000'"></textarea>
            <div class="cd041-charcount" id="cd041-modal-cc">0/2000</div>
        </div>
        <div class="cd041-modal-foot">
            <label class="cd041-chk" id="cd041-modal-all-wrap"><input type="checkbox" id="cd041-modal-all"> تطبيق على كل الموظفين</label>
            <span style="margin-inline-start:auto;"></span>
            <button type="button" class="cd041-btn cd041-btn-ghost" onclick="cd041_closeModal()">إلغاء</button>
            <button type="button" class="cd041-btn cd041-btn-primary" id="cd041-modal-save" onclick="cd041_saveModal()">حفظ</button>
        </div>
    </div>
</div>

<!-- ============ Visual preview modal (CD-043 v45) ============ -->
<div class="cd041-modal-bg" id="cd041-preview-modal">
    <div class="cd041-modal cd041-pv-modal">
        <div class="cd041-modal-head">
            <i class="fas fa-eye" style="color:var(--cd041-gold);"></i>
            <h3>معاينة التقييمات</h3>
            <button type="button" class="cd041-close" onclick="cd041_closePreview()">&times;</button>
        </div>
        <div class="cd041-modal-body" id="cd041-preview-body"></div>
        <div class="cd041-modal-foot">
            <button type="button" class="cd041-btn cd041-btn-primary" onclick="cd041_closePreview()">إغلاق</button>
        </div>
    </div>
</div>

<div class="cd041-toast" id="cd041-toast"></div>

<script>
const CD041_APP_URL = "<?= defined('APP_URL') ? htmlspecialchars(APP_URL, ENT_QUOTES) : '' ?>";
const CD041_CSRF    = "<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES) ?>";
const CD041_SCALES  = <?= $cd041_scales_json ?>;
const CD041_BRANCHES = <?= $cd041_branches_json ?>;
const CD041_TEMPLATES = <?= $cd041_templates_json ?>;

/* ===== state ===== */
var cd041_template = null;        // full schema
var cd041_columns  = [];          // flattened sections (excluding overall_grade)
var cd041_employees = [];         // [{id, emp_code, full_name, branch_name, department_name, position_title}]
var cd041_results  = {};          // {empId: {sectionId: {score, text, notes}}}
var cd041_general_notes = {};     // v39: {empId: 'ملاحظة ورأي المقيم'} — مستقلة لكل موظف
var cd041_final_grades = {};      // {empId: gradeId}
var cd041_existing = {};          // {empId: evaluationId} for duplicate detection
var cd041_state = {};             // {empId: {status, id, msg}}  (CD-042)
var cd041_program  = null;
var cd041_programs = [];
var cd041_evaluator_emp = null;
var cd041_modal_ctx = null;       // {empId, secId, mode}

/* ===== helpers ===== */
function cd041_esc(s){var d=document.createElement('div');d.textContent=(s==null?'':String(s));return d.innerHTML;}
function cd041_short(s,n){s=s==null?'':String(s);n=n||14;return s.length>n?cd041_esc(s.slice(0,n))+'...':cd041_esc(s);}
function cd041_type(t){return t||'numeric';}
function cd041_toast(msg,kind){var el=document.getElementById('cd041-toast');el.textContent=msg;el.className='cd041-toast show '+(kind||'');clearTimeout(window._cd041_t);window._cd041_t=setTimeout(function(){el.className='cd041-toast';},2600);}
/* ===== sticky validation banner (CD-041.4) ===== */
var cd041_stickyTimer=null;
function cd041_sticky(msg, kind, fixFn){
    var el=document.getElementById('cd041-sticky'); if(!el) return;
    var ico=document.getElementById('cd041-sticky-ico');
    var txt=document.getElementById('cd041-sticky-msg');
    var fix=document.getElementById('cd041-sticky-fix');
    el.className='cd041-sticky show '+(kind||'err');
    if(ico) ico.textContent = (kind==='ok'?'✅':(kind==='info'?'ℹ️':'⚠️'));
    if(txt) txt.textContent = msg||'';
    if(fix){ if(typeof fixFn==='function'){ fix.style.display='inline-block'; fix.onclick=fixFn; } else { fix.style.display='none'; fix.onclick=null; } }
    clearTimeout(cd041_stickyTimer);
    if(kind==='ok'){ cd041_stickyTimer=setTimeout(cd041_dismissSticky, 4000); }
}
function cd041_dismissSticky(){ var el=document.getElementById('cd041-sticky'); if(el) el.className='cd041-sticky'; }
function cd041_highlightField(el){ if(!el) return; el.style.borderColor='#dc2626'; el.style.boxShadow='0 0 0 3px rgba(220,38,38,.18)'; el.focus && el.focus(); }
function cd041_clearHighlight(){ document.querySelectorAll('.cd041-sel,.cd041-inp,.ts-trigger').forEach(function(e){ e.style.borderColor=''; e.style.boxShadow=''; }); }

/* ===== template loading ===== */
function cd041_targetToContext(tt){
    if(tt==='employee_in_course'||tt==='course') return 'course';
    if(tt==='employee_in_workshop'||tt==='workshop') return 'workshop';
    return '';
}
document.getElementById('cd041-template').addEventListener('change', function(){
    var id = parseInt(this.value,10);
    var opt = this.options[this.selectedIndex];
    if(!id){ cd041_template=null; cd041_columns=[]; document.getElementById('cd041-prog-wrap').classList.remove('open'); cd041_renderMatrix(); return; }
    fetch(CD041_APP_URL+'/api/templates/'+id+'/schema').then(function(r){return r.json();}).then(function(s){
        cd041_template = s;
        cd041_template.target_type = opt.getAttribute('data-target') || 'employee';
        cd041_template.evaluation_mode = s.evaluation_mode || opt.getAttribute('data-mode') || 'general'; if(cd041_template.evaluation_mode==='general') cd041_template.evaluation_mode='general';
        cd041_columns = [];
        (s.criteria||[]).forEach(function(c){
            (c.sections||[]).forEach(function(sec){
                if(cd041_type(sec.type||sec.evaluation_type)==='overall_grade') return;
                sec._crit_weight = parseFloat(c.weight)||0;
                cd041_columns.push(sec);
            });
        });
        cd041_results = {}; cd041_general_notes = {}; cd041_final_grades = {}; cd041_existing = {};
        var ctx = cd041_targetToContext(cd041_template.target_type);
        var pw = document.getElementById('cd041-prog-wrap');
        if(ctx){ pw.classList.add('open'); cd041_loadPrograms(ctx); }
        else { pw.classList.remove('open'); cd041_program=null; }
        var desc = ((cd041_template.evaluation_mode==='descriptive'));
        document.getElementById('cd041-grade-tool').style.display = desc?'':'none';
        cd041_buildGradeAllSel();
        cd041_renderMatrix();
        cd041_checkAllExisting();
        cd041_toast('تم تحميل القالب: '+cd041_short(s.template_name,30),'ok');
    }).catch(function(){ cd041_toast('تعذر تحميل القالب','err'); });
});

/* ===== departments cascade ===== */
function cd041_loadDepts(branchId, selId){
    var sel = document.getElementById(selId);
    sel.innerHTML = '<option value="">— جارٍ التحميل —</option>';
    if(!branchId){ sel.innerHTML='<option value="">'+(selId.indexOf('prog')>-1?'كل الأقسام':'اختر الفرع أولًا')+'</option>'; sel.disabled=true; return; }
    sel.disabled=false;
    fetch(CD041_APP_URL+'/api/departments/by-branch/'+branchId).then(function(r){return r.json();}).then(function(list){
        var html='<option value="">'+(selId.indexOf('prog')>-1?'كل الأقسام':'— اختر القسم —')+'</option>';
        (list||[]).forEach(function(d){ html+='<option value="'+d.id+'">'+cd041_esc(d.name)+'</option>'; });
        sel.innerHTML=html;
    }).catch(function(){ sel.innerHTML='<option value="">— تعذر التحميل —</option>'; });
}

/* ===== positions ===== */
function cd041_loadPositions(selId){
    var sel=document.getElementById(selId);
    if(!sel) return;
    sel.innerHTML='<option value="">— جارٍ التحميل —</option>';
    fetch(CD041_APP_URL+'/api/positions').then(function(r){return r.json();}).then(function(list){
        var html='<option value="">— بدون منصب —</option>';
        (list||[]).forEach(function(p){ html+='<option value="'+p.id+'">'+cd041_esc(p.title)+'</option>'; });
        sel.innerHTML=html; sel.disabled=false;
    }).catch(function(){ sel.innerHTML='<option value="">— تعذر التحميل —</option>'; });
}

/* ===== program picker ===== */
function cd041_loadPrograms(type){
    fetch(CD041_APP_URL+'/api/training-programs/list/'+type).then(function(r){return r.json();}).then(function(list){
        cd041_programs = list||[]; cd041_renderProgramOptions();
    }).catch(function(){ cd041_programs=[]; cd041_renderProgramOptions(); });
}
function cd041_renderProgramOptions(){
    var sel=document.getElementById('cd041-program');
    var bId=document.getElementById('cd041-prog-branch').value;
    var dSel=document.getElementById('cd041-prog-dept');
    var dName = dSel.value ? (dSel.options[dSel.selectedIndex]||{}).text : '';
    var dFrom=document.getElementById('cd041-prog-from').value;
    var dTo=document.getElementById('cd041-prog-to').value;
    var bName = bId ? ((CD041_BRANCHES.filter(function(b){return String(b.id)===String(bId);})[0])||{}).name : '';
    var list = cd041_programs.filter(function(p){
        if(bName && p.branch_name!==bName) return false;
        if(dName && dName.indexOf('اختر')===-1 && dName.indexOf('كل')===-1 && p.department_name!==dName) return false;
        if(dFrom && p.start_date && p.start_date < dFrom) return false;
        if(dTo && p.end_date && p.end_date > dTo) return false;
        return true;
    });
    var html='<option value="">— اختر البرنامج ('+list.length+') —</option>';
    list.forEach(function(p){
        var label = (p.title||'برنامج')+' - '+(p.branch_name||'كل الفروع')+'/'+(p.department_name||'')+' - '+(p.start_date||'')+' > '+(p.end_date||'');
        html+='<option value="'+p.id+'" data-title="'+cd041_esc(p.title)+'">'+cd041_esc(label)+'</option>';
    });
    sel.innerHTML=html;
}
function cd041_onProgramChange(){
    var sel=document.getElementById('cd041-program');
    var id=parseInt(sel.value,10);
    var info=document.getElementById('cd041-prog-info');
    if(!id){ cd041_program=null; info.classList.remove('open'); return; }
    cd041_program = cd041_programs.filter(function(p){return parseInt(p.id,10)===id;})[0]||null;
    if(!cd041_program){ info.classList.remove('open'); return; }
    var p=cd041_program;
    // عدد الأيام
    var days = '';
    if (p.start_date && p.end_date) {
        var s = new Date(p.start_date), e = new Date(p.end_date);
        if (!isNaN(s) && !isNaN(e)) {
            var diff = Math.round((e - s) / 86400000) + 1;
            if (diff > 0) days = ' (' + diff + ' ' + (diff === 1 ? 'يوم' : 'أيام') + ')';
        }
    }
    var typeLabel = (p.type === 'workshop') ? 'ورشة' : 'دورة';
    var typeIcon = (p.type === 'workshop') ? 'fa-chalkboard-teacher' : 'fa-graduation-cap';
    info.innerHTML =
        '<div class="cd041-pi-head"><i class="fas '+typeIcon+'"></i> ' + cd041_esc(p.title) + ' <span style="margin-right:auto;font-size:10px;opacity:.85;font-weight:600;">' + typeLabel + '</span></div>' +
        '<div class="cd041-pi-grid">' +
            '<div class="cd041-pi-cell"><b><i class="fas fa-book-open"></i> عنوان البرنامج</b><span>' + cd041_esc(p.title) + '</span></div>' +
            '<div class="cd041-pi-cell"><b><i class="fas fa-calendar-alt"></i> تواريخ البرنامج</b><span>' + cd041_esc(p.start_date||'-') + ' → ' + cd041_esc(p.end_date||'-') + days + '</span></div>' +
            '<div class="cd041-pi-cell"><b><i class="fas fa-building"></i> الفرع المنفّذ</b><span>' + cd041_esc(p.branch_name||'-') + '</span></div>' +
            '<div class="cd041-pi-cell"><b><i class="fas fa-users"></i> القسم المنفّذ</b><span>' + cd041_esc(p.department_name||'-') + '</span></div>' +
            '<div class="cd041-pi-cell"><b><i class="fas fa-user-tie"></i> المسؤول</b><span>' + cd041_esc(p.responsible_person||'-') + '</span></div>' +
            '<div class="cd041-pi-cell"><b><i class="fas fa-tag"></i> نوع البرنامج</b><span>' + typeLabel + '</span></div>' +
        '</div>';
    info.classList.add('open');
    cd041_checkAllExisting();
}

/* ===== employee search ===== */
function cd041_bindSearch(inputId, ddId, onSelect){
    var input=document.getElementById(inputId), box=document.getElementById(ddId);
    var timer=null;
    input.addEventListener('input', function(){
        var q=input.value.trim();
        clearTimeout(timer);
        if(q.length<2){ box.style.display='none'; return; }
        timer=setTimeout(function(){
            fetch(CD041_APP_URL+'/api/employees/search?q='+encodeURIComponent(q)).then(function(r){return r.json();}).then(function(list){
                if(!list||!list.length){ box.style.display='none'; return; }
                box.innerHTML = list.map(function(e){
                    return '<div class="cd041-dd-item" data-id="'+e.id+'"><b>'+cd041_esc(e.full_name)+'</b> <small>'+cd041_esc(e.emp_code)+' - '+(e.branch_name||'')+(e.department_name?' / '+e.department_name:'')+'</small></div>';
                }).join('');
                box.style.display='block';
                [].forEach.call(box.querySelectorAll('.cd041-dd-item'), function(it){
                    it.addEventListener('click', function(){
                        var id=it.getAttribute('data-id');
                        var emp=list.filter(function(x){return String(x.id)===id;})[0];
                        input.value=''; box.style.display='none';
                        onSelect(emp);
                    });
                });
            }).catch(function(){ box.style.display='none'; });
        },250);
    });
    document.addEventListener('click', function(e){ if(!input.parentNode.contains(e.target)) box.style.display='none'; });
}
cd041_bindSearch('cd041-emp-search','cd041-emp-dd', function(emp){ cd041_addEmployee(emp); });
cd041_bindSearch('cd041-evaluator','cd041-emp-dd', function(emp){
    cd041_evaluator_emp=emp;
    document.getElementById('cd041-evaluator').value=emp.full_name;
    var t=document.getElementById('cd041-evaluator-title');
    if(!t.value.trim() && emp.position_title) t.value=emp.position_title;
    cd041_toast('تم اختيار المقيم: '+emp.full_name,'ok');
});

/* ===== employee management ===== */
function cd041_addEmployee(emp){
    if(!emp||!emp.id){ return; }
    if(cd041_employees.some(function(e){return e.id===emp.id;})){ cd041_toast('الموظف مضاف بالفعل','err'); return; }
    cd041_employees.push(emp);
    cd041_results[emp.id]={}; cd041_final_grades[emp.id]=null; cd041_state[emp.id]={status:'pending'};
    cd041_renderMatrix();
    cd041_checkExisting(emp.id);
    cd041_markDirty();
    cd041_toast('تمت إضافة '+emp.full_name,'ok');
}
function cd041_checkExisting(empId){
    if(!cd041_template || !empId) return;
    var date=document.getElementById('cd041-date').value;
    if(!date) return;
    var ctxId = (cd041_program && cd041_program.id) ? cd041_program.id : 0;
    var ctxType = ctxId>0 ? (cd041_targetToContext(cd041_template.target_type)||'') : '';
    var url = CD041_APP_URL+'/api/evaluations/exists?employee_id='+empId+'&template_id='+cd041_template.id+'&date='+encodeURIComponent(date);
    if(ctxId>0){ url += '&context_id='+ctxId+'&context_type='+encodeURIComponent(ctxType); }
    fetch(url).then(function(r){return r.json();}).then(function(res){
        var st=(cd041_state[empId]||{}).status;
        if(res && res.exists){
            cd041_existing[empId]=res.evaluation_id;
            if(st!=='saved'){ cd041_state[empId]={status:'exists', id:res.evaluation_id}; }
        }
        else {
            delete cd041_existing[empId];
            // لا تُلغِ حالة صف فشل/محفوظ عند الفحص الخلفي (CD-042)
            if(st!=='saved' && st!=='error'){ cd041_state[empId]={status:'pending'}; }
        }
        cd041_renderMatrix();
    }).catch(function(){});
}
function cd041_checkAllExisting(){
    if(!cd041_template) return;
    cd041_employees.forEach(function(emp){ cd041_checkExisting(emp.id); });
}
function cd041_removeEmployee(id){
    cd041_employees = cd041_employees.filter(function(e){return e.id!==id;});
    delete cd041_results[id]; delete cd041_general_notes[id]; delete cd041_final_grades[id]; delete cd041_state[id]; delete cd041_existing[id];
    cd041_renderMatrix();
    cd041_markDirty();
}
function cd041_updateCount(){
    document.getElementById('cd041-count').innerHTML='عدد الموظفين: <b>'+cd041_employees.length+'</b>';
}

/* ===== quick-add forms ===== */
/* DIR-UAT-FIXES-PHASE2/2.3: رسالة inline ثابتة بجانب الحقل + زر «استخدام الموظف الموجود». */
function cd041_qaInlineError(anchor, msg, onUseExisting, popoverHtml){
    if(!anchor) return;
    var host = anchor.closest('.cd041-fld') || anchor.parentElement;
    if(!host) return;
    var box = host.querySelector('.cd041-qa-inline-err');
    if(!box){ box=document.createElement('div'); box.className='cd041-qa-inline-err'; host.appendChild(box); }
    box.style.cssText='margin-top:6px;padding:6px 10px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#991b1b;font-size:12px;font-weight:600;display:flex;align-items:center;gap:8px;flex-wrap:wrap;';
    box.innerHTML='';
    var span=document.createElement('span'); span.textContent=msg||''; box.appendChild(span);
    if(popoverHtml){
        var help=document.createElement('button'); help.type='button'; help.className='qa-help';
        help.setAttribute('data-qa-popover',''); help.setAttribute('aria-expanded','false');
        help.setAttribute('aria-label','شرح كامل'); help.textContent='?'; box.appendChild(help);
        var tpl=document.createElement('template'); tpl.className='qa-popover-template'; tpl.innerHTML=popoverHtml;
        box.appendChild(tpl);
    }
    if(typeof onUseExisting==='function'){
        var btn=document.createElement('button'); btn.type='button'; btn.className='cd041-btn cd041-btn-ghost';
        btn.style.cssText='padding:3px 8px;font-size:11px;'; btn.textContent='استخدام الموظف الموجود';
        btn.onclick=onUseExisting; box.appendChild(btn);
    }
}
function cd041_qaClearInline(anchor){
    if(!anchor) return;
    var host = anchor.closest('.cd041-fld') || anchor.parentElement;
    var box = host && host.querySelector('.cd041-qa-inline-err');
    if(box){ box.innerHTML=''; box.style.display='none'; }
}
function cd041_postQuickAdd(fd){
    return fetch(CD041_APP_URL+'/api/employees/quick-add',{method:'POST',body:fd}).then(function(r){
        return r.json().catch(function(){ return {}; }).then(function(res){ return {ok:r.ok, status:r.status, res:res||{}}; });
    });
}
function cd041_toggleQa(id){
    var el=document.getElementById(id);
    el.classList.toggle('open');
    if(el.classList.contains('open')){
        if(id==='cd041-qa-emp'){ cd041_loadPositions('cd041-qa-emp-pos'); }
        if(id==='cd041-qa-eval'){ cd041_loadPositions('cd041-qa-eval-pos'); }
    }
}
function cd041_quickAddEmployee(){
    var fd=new FormData();
    fd.append('full_name', document.getElementById('cd041-qa-emp-name').value.trim());
    fd.append('emp_code', document.getElementById('cd041-qa-emp-code').value.trim());
    fd.append('branch_id', document.getElementById('cd041-qa-emp-branch').value);
    fd.append('department_id', document.getElementById('cd041-qa-emp-dept').value);
    fd.append('position_id', document.getElementById('cd041-qa-emp-pos').value);
    fd.append('_token', CD041_CSRF);
    var codeEl=document.getElementById('cd041-qa-emp-code');
    if(!fd.get('full_name') && !fd.get('emp_code')){ cd041_toast('أدخل الاسم أو الرقم الوظيفي','err'); return; }
    cd041_qaClearInline(codeEl);
    cd041_postQuickAdd(fd).then(function(x){
        var res=x.res||{};
        if(x.ok && res.success && res.employee){
            cd041_addEmployee(res.employee);
            document.getElementById('cd041-qa-emp').classList.remove('open');
            ['cd041-qa-emp-code','cd041-qa-emp-name'].forEach(function(i){document.getElementById(i).value='';});
            cd041_qaClearInline(codeEl);
            cd041_toast('تمت إضافة الموظف بنجاح','ok');
            return;
        }
        var msg = res.error||res.message||(x.status===409?'الرقم الوظيفي موجود مسبقاً':'فشل الإضافة');
        var inlineMsg = msg.indexOf('⚠️') === 0 ? msg : ('⚠️ ' + msg);
        var popoverHtml = '';
        if(res.code === 'NAME_DUPLICATE' && res.existing && window.QaPopover){
            popoverHtml = window.QaPopover.duplicateHtml({name: fd.get('full_name'), existing: res.existing});
        }
        if(res.existing && res.existing.id){
            cd041_qaInlineError(codeEl, inlineMsg, function(){
                cd041_addEmployee(res.existing);
                document.getElementById('cd041-qa-emp').classList.remove('open');
                cd041_qaClearInline(codeEl);
            }, popoverHtml);
        } else {
            cd041_qaInlineError(codeEl, inlineMsg, null, popoverHtml);
        }
        cd041_toast(msg,'err');
    }).catch(function(){ cd041_qaInlineError(codeEl,'⚠️ خطأ في الاتصال بالخادم'); cd041_toast('خطأ في الاتصال','err'); });
}
function cd041_quickAddEvaluator(){
    var fd=new FormData();
    fd.append('full_name', document.getElementById('cd041-qa-eval-name').value.trim());
    fd.append('emp_code', document.getElementById('cd041-qa-eval-code').value.trim());
    fd.append('branch_id', document.getElementById('cd041-qa-eval-branch').value);
    fd.append('department_id', document.getElementById('cd041-qa-eval-dept').value);
    fd.append('position_id', document.getElementById('cd041-qa-eval-pos').value);
    fd.append('_token', CD041_CSRF);
    var codeEl=document.getElementById('cd041-qa-eval-code');
    if(!fd.get('full_name') && !fd.get('emp_code')){ cd041_toast('أدخل الاسم أو الرقم الوظيفي','err'); return; }
    cd041_qaClearInline(codeEl);
    cd041_postQuickAdd(fd).then(function(x){
        var res=x.res||{};
        if(x.ok && res.success && res.employee){
            cd041_evaluator_emp=res.employee;
            document.getElementById('cd041-evaluator').value=res.employee.full_name;
            document.getElementById('cd041-qa-eval').classList.remove('open');
            cd041_qaClearInline(codeEl);
            cd041_toast('تمت إضافة المقيم','ok');
            return;
        }
        var msg = res.error||res.message||(x.status===409?'الرقم الوظيفي موجود مسبقاً':'فشل الإضافة');
        if(res.existing && res.existing.id){
            cd041_qaInlineError(codeEl, '⚠️ '+msg, function(){
                cd041_evaluator_emp=res.existing;
                document.getElementById('cd041-evaluator').value=res.existing.full_name;
                document.getElementById('cd041-qa-eval').classList.remove('open');
                cd041_qaClearInline(codeEl);
            });
        } else {
            cd041_qaInlineError(codeEl, '⚠️ '+msg);
        }
        cd041_toast(msg,'err');
    }).catch(function(){ cd041_qaInlineError(codeEl,'⚠️ خطأ في الاتصال بالخادم'); cd041_toast('خطأ في الاتصال','err'); });
}

/* ===== matrix rendering ===== */
function cd041_renderHead(){
    var head=document.getElementById('cd041-matrix-head');
    // إزالة صف المعايير (إن وُجد) لإعادة بنائه
    var critRow=document.getElementById('cd041-criteria-head');
    if(critRow && critRow.parentNode) critRow.parentNode.removeChild(critRow);

    if(!cd041_template || !cd041_columns.length){
        head.innerHTML='<th class="cd041-c-idx">#</th><th class="cd041-c-emp">الموظف</th><th colspan="4" style="color:#b9d4c8;font-weight:400;">اختر قالبًا لبناء أعمدة المعايير</th><th class="cd041-c-score">النتيجة</th><th class="cd041-c-grade">التقدير</th><th class="cd041-c-status">الحالة</th><th class="cd041-c-act"></th>';
        return;
    }

    // === صف المعايير (علوي) — colspan = عدد أقسام كل معيار ===
    var critHtml='';
    (cd041_template.criteria||[]).forEach(function(crit){
        var n=(crit.sections||[]).filter(function(sec){ return cd041_type(sec.type||sec.evaluation_type)!=='overall_grade'; }).length;
        if(n>0){
            critHtml+='<th colspan="'+n+'" class="cd041-c-crit" title="'+cd041_esc(crit.name||crit.criterion_name)+'">'+cd041_short(crit.name||crit.criterion_name,22)+'<span class="cd041-w">'+(crit.weight||crit.criterion_weight||0)+'%</span></th>';
        }
    });

    var critTr=document.createElement('tr');
    critTr.id='cd041-criteria-head';
    critTr.innerHTML=
        '<th rowspan="2" class="cd041-c-idx">#</th>'+
        '<th rowspan="2" class="cd041-c-emp">الموظف</th>'+
        critHtml+
        '<th rowspan="2" class="cd041-c-score">النتيجة</th>'+
        '<th rowspan="2" class="cd041-c-grade">التقدير</th>'+
        '<th rowspan="2" class="cd041-c-note">ملاحظة ورأي المقيم</th>'+
        '<th rowspan="2" class="cd041-c-status">الحالة</th>'+
        '<th rowspan="2" class="cd041-c-act"></th>';
    head.parentNode.insertBefore(critTr, head);

    // === صف الأقسام (سفلي) — كما كان ===
    var h='';
    cd041_columns.forEach(function(col){
        var t=cd041_type(col.type||col.evaluation_type);
        h+='<th title="'+cd041_esc(col.name)+'" class="cd041-c-sec">'+cd041_short(col.name,18)+'<span class="cd041-w">'+(col.weight||0)+'%</span></th>';
    });
    head.innerHTML=h;
}
function cd041_cellHtml(col, empId){
    var isExisting = !!cd041_existing[empId];
    var dis = isExisting ? ' disabled title="يوجد تقييم مسبق — لا يمكن التعديل"' : '';
    var t=cd041_type(col.type||col.evaluation_type);
    var r=(cd041_results[empId]||{})[col.id]||{};
    // CD-041.2: notes 📝 icon — only when allow_notes is enabled in the template
    var allowNotes = (col.allow_notes===undefined||col.allow_notes===null)?true:(parseInt(col.allow_notes)===1||col.allow_notes===true);
    var notesBtn = function(){
        if(!allowNotes) return '';
        var has = r.notes && r.notes.trim();
        return ' <button type="button" class="cd041-notes-btn '+(has?'has':'')+'" onclick="cd041_openNotesModal('+empId+','+col.id+')" title="'+(isExisting?'محفوظ — عرض فقط':'ملاحظات')+'">📝</button>';
    };
    if(t==='percentage'){
        // CD-043 v40: احترام نطاق القسم المئوي (الافتراضي 0..100)
        var mn=(col.min_value===null||col.min_value===undefined||col.min_value==='')?0:parseFloat(col.min_value);
        var mx=(col.max_value===null||col.max_value===undefined||col.max_value==='')?100:parseFloat(col.max_value);
        if(isNaN(mn)) mn=0; if(isNaN(mx)) mx=100;
        var v=r.score||''; var raw=v!==''?parseFloat(v):NaN;
        var pct=(!isNaN(raw)&&mx>mn)?Math.max(0,Math.min(100,((raw-mn)/(mx-mn))*100)):0;
        return '<input type="number" class="cd041-input-mini" min="'+mn+'" max="'+mx+'" step="1" value="'+cd041_esc(v)+'" oninput="cd041_onNum(this,'+empId+','+col.id+',\'pct\','+mn+','+mx+')"'+dis+'><div class="cd041-progress" id="cd041-bar-'+empId+'-'+col.id+'"><span style="width:'+pct+'%"></span></div>'+notesBtn();
    }
    if(t==='numeric'){
        // CD-043 v41: النumeric يحترم أيضاً min/max المضبوطين في المنشئ (كان min=0 ثابتاً)
        var mn=(col.min_value===null||col.min_value===undefined||col.min_value==='')?0:parseFloat(col.min_value);
        var mx=(col.max_value===null||col.max_value===undefined||col.max_value==='')?100:parseFloat(col.max_value);
        if(isNaN(mn)) mn=0; if(isNaN(mx)) mx=100;
        return '<input type="number" class="cd041-input-mini" min="'+mn+'" max="'+mx+'" step="0.5" value="'+cd041_esc(r.score||'')+'" oninput="cd041_onNum(this,'+empId+','+col.id+',\'num\','+mn+','+mx+')"'+dis+'>'+notesBtn();
    }
    if(t==='boolean'){
        var on = r.score==='1', off = r.score==='0';
        return '<div class="cd041-bool"><button type="button" class="'+(on?'on-yes':'')+'" onclick="cd041_onBool('+empId+','+col.id+',1,this)"'+dis+'>نعم</button><button type="button" class="'+(off?'on-no':'')+'" onclick="cd041_onBool('+empId+','+col.id+',0,this)"'+dis+'>لا</button></div>'+notesBtn();
    }
    if(t==='grade'){
        // CD-043 v44: كانت خلية التقدير تُعرض فارغة → الصف لا يكتمل أبداً ولا تظهر النتيجة.
        var opts='<option value="">— اختر —</option>';
        (col.options||[]).forEach(function(o){
            var ov=(o&&typeof o==='object')?o.value:o;
            var lbl=(o&&typeof o==='object')?o.label:o;
            var sel=(r.score!==undefined&&String(ov)===String(r.score))?' selected':'';
            opts+='<option value="'+cd041_esc(ov)+'"'+sel+'>'+cd041_esc(lbl)+'</option>';
        });
        return '<select class="cd041-grade-sel cd041-grade-mini" onchange="cd041_onGrade('+empId+','+col.id+',this.value)"'+dis+'>'+opts+'</select>'+notesBtn();
    }
    if(t==='textarea'){
        var has = r.text && r.text.trim();
        return '<button type="button" class="cd041-text-btn '+(has?'has':'')+'" onclick="cd041_openTextModal('+empId+','+col.id+')"'+dis+'>📝</button>';
    }
    return '';
}
function cd041_gradeCellHtml(empId){
    var mode = cd041_template ? cd041_template.evaluation_mode : 'general';
    if(mode==='descriptive'){
        var opts='<option value="">—</option>';
        CD041_SCALES.forEach(function(s){ opts+='<option value="'+s.id+'"'+(cd041_final_grades[empId]==s.id?' selected':'')+'>'+cd041_esc(s.grade_label)+'</option>'; });
        var isEx = !!cd041_existing[empId];
        return '<select class="cd041-grade-sel" onchange="cd041_onFinalGrade('+empId+',this.value)"'+(isEx?' disabled':'')+'>'+opts+'</select>';
    }
    return '<span class="cd041-grade-readonly" id="cd041-grade-'+empId+'">-</span>';
}
function cd041_generalNoteHtml(empId){
    var note=cd041_general_notes[empId]||'';
    var has=note.trim()?true:false;
    var locked=!!cd041_existing[empId];
    return '<button type="button" class="cd041-gen-note-btn '+(has?'has':'')+'" onclick="cd041_openGeneralNoteModal('+empId+')" title="'+(locked?'عرض فقط':'ملاحظة ورأي المقيم')+'">📝 '+(has?'معدّلة':'إضافة')+'</button>'+(has?'<span class="cd041-gen-note-preview" title="'+cd041_esc(note)+'">'+cd041_esc(note.slice(0,24))+'</span>':'');
}
function cd041_renderMatrix(){
    cd041_renderHead();
    var body=document.getElementById('cd041-matrix-body');
    var empty=document.getElementById('cd041-empty-msg');
    if(!cd041_employees.length){
        body.innerHTML=''; empty.style.display='block'; cd041_updateCount(); cd041_updateSummary(); return;
    }
    empty.style.display='none';
    var rows='';
    cd041_employees.forEach(function(emp,idx){
        var st=(cd041_state[emp.id]||{}).status;
        // CD-042: المحفوظ الآن أخضر (لا يتحول إلى «موجود» الأصفر بعد الحفظ)
        var rowCls = (st==='saved') ? 'cd041-row-saved'
                   : (st==='error') ? 'cd041-row-err'
                   : (cd041_existing[emp.id] ? 'cd041-row-exists' : '');
        rows+='<tr'+(rowCls?' class="'+rowCls+'"':'')+'>';
        rows+='<td class="cd041-c-idx">'+(idx+1)+'</td>';
        var existsId = cd041_existing[emp.id];
        var st2 = (cd041_state[emp.id]||{}).status;
        var pill = '';
        if(st2==='saved'){ pill = ' <span class="cd041-exists-badge" style="background:#d1fae5;color:#065f46;" title="تم الحفظ (#'+(cd041_state[emp.id].id||'')+')">تم الحفظ #'+(cd041_state[emp.id].id||'')+'</span>'; }
        else if(st2==='error'){ pill = ' <span class="cd041-exists-badge" style="background:#fee2e2;color:#991b1b;" title="'+cd041_esc(cd041_state[emp.id].msg||'')+'">فشل</span>'; }
        else if(existsId){ pill = ' <span class="cd041-exists-badge" title="يوجد تقييم مسبق (#'+existsId+')">موجود #'+existsId+'</span>'; }
        rows+='<td class="cd041-c-emp"><div class="cd041-emp-name">'+cd041_esc(emp.full_name)+pill+'</div><div class="cd041-emp-meta">'+cd041_esc(emp.emp_code||'')+(emp.branch_name?' - '+emp.branch_name:'')+(st2==='saved'?' · <a href="'+CD041_APP_URL+'/evaluations/show/'+(cd041_state[emp.id].id||'')+'" target="_blank" style="color:var(--cd041-gold);">عرض</a>':'')+'</div></td>';
        if(!cd041_template || !cd041_columns.length){
            rows+='<td colspan="4" style="color:var(--cd041-muted);font-size:11px;">اختر قالبًا لعرض المعايير</td>';
        } else {
            cd041_columns.forEach(function(col){ rows+='<td>'+cd041_cellHtml(col,emp.id)+'</td>'; });
            rows+='<td class="cd041-c-score"><span class="cd041-score" id="cd041-score-'+emp.id+'">-</span></td>';
            rows+='<td class="cd041-c-grade">'+cd041_gradeCellHtml(emp.id)+'</td>';
            rows+='<td class="cd041-c-note">'+cd041_generalNoteHtml(emp.id)+'</td>';
            rows+='<td class="cd041-c-status"><span class="cd041-status empty" id="cd041-status-'+emp.id+'">فارغ</span></td>';
        }
        rows+='<td class="cd041-c-act"><button type="button" class="cd041-remove" title="حذف" onclick="cd041_removeEmployee('+emp.id+')"><i class="fas fa-times"></i></button></td>';
        rows+='</tr>';
    });
    body.innerHTML=rows;
    cd041_updateCount();
    cd041_employees.forEach(function(emp){ cd041_updateRow(emp.id); });
}

/* ===== result setters ===== */
function cd041_setResult(empId, secId, key, val){
    if(!cd041_results[empId]) cd041_results[empId]={};
    if(!cd041_results[empId][secId]) cd041_results[empId][secId]={};
    cd041_results[empId][secId][key]=val;
}
function cd041_delResult(empId, secId, key){
    if(cd041_results[empId] && cd041_results[empId][secId]){ delete cd041_results[empId][secId][key]; if(!cd041_results[empId][secId].score && !cd041_results[empId][secId].text && !cd041_results[empId][secId].notes) delete cd041_results[empId][secId]; }
}
/* CD-043 v41: تلميح خفيف داخل خلية الجدول (لا يغيّر ارتفاع الصف) */
function cd041_rangeHint(input,lo,hi,value){
    var host=input.parentElement; if(!host) return;
    host.style.position='relative';
    var hint=host.querySelector('.cd-range-hint');
    if(!hint){ hint=document.createElement('span'); hint.className='cd-range-hint'; host.appendChild(hint); }
    var isMin=parseFloat(value)<=parseFloat(lo), edge=isMin?lo:hi;
    hint.textContent='ⓘ الحد '+(isMin?'الأدنى ':'الأقصى ')+String(edge);
    hint.classList.add('show'); input.classList.add('cd-clamped');
    clearTimeout(input._cdRangeTimer);
    input._cdRangeTimer=setTimeout(function(){hint.classList.remove('show');input.classList.remove('cd-clamped');},2200);
}
function cd041_onNum(el, empId, secId, kind, mn, mx){
    var v=el.value;
    if(v===''){ cd041_delResult(empId,secId,'score'); }
    else {
        var n=parseFloat(v); if(isNaN(n)) return;
        mn=(mn===undefined||mn===null||isNaN(parseFloat(mn)))?0:parseFloat(mn);
        mx=(mx===undefined||mx===null||isNaN(parseFloat(mx)))?100:parseFloat(mx);
        // CD-043 v41: تقصّ فوري مع إعادة الكتابة داخل الخلية — العرض = المخزن
        if(mx>mn){
            var c=Math.max(mn,Math.min(mx,n));
            if(c!==n){ n=c; el.value=String(n); cd041_rangeHint(el,mn,mx,n); }
        }
        cd041_setResult(empId,secId,'score',String(n));
        if(kind==='pct'){
            var bar=document.getElementById('cd041-bar-'+empId+'-'+secId);
            if(bar){ bar.querySelector('span').style.width=((mx>mn)?Math.max(0,Math.min(100,((n-mn)/(mx-mn))*100)):0)+'%'; }
        }
    }
    cd041_updateRow(empId);
}
function cd041_onBool(empId, secId, val, btn){
    cd041_setResult(empId,secId,'score',val?'1':'0');
    var wrap=btn.parentNode; [].forEach.call(wrap.querySelectorAll('button'),function(b){b.className='';});
    btn.className = val?'on-yes':'on-no';
    cd041_updateRow(empId);
}
/* CD-043 v44: اختيار تقدير داخل خلية القسم يُخزَّن كقيمة الخيار الرقمية (مطابق لـ Evaluation.php) */
function cd041_onGrade(empId, secId, val){
    if(val==='') cd041_delResult(empId,secId,'score');
    else cd041_setResult(empId,secId,'score',String(val));
    cd041_updateRow(empId);
}
function cd041_onFinalGrade(empId, val){
    if(val==='') cd041_final_grades[empId]=null;
    else cd041_final_grades[empId]=parseInt(val,10);
    cd041_updateRow(empId);
}

/* ===== scoring & grades ===== */
function cd041_norm(sec, r){
    if(!r) return null;
    var t=cd041_type(sec.type||sec.evaluation_type);
    if(t==='textarea'||t==='text'||t==='overall_grade') return null;
    if(t==='boolean'){ return r.score==='1'?100:(r.score==='0'?0:null); }
    if(t==='grade'){
        // قيمة الخيار هي الدرجة مباشرة (لا تُمرَّر عبر min/max مثل النumeric/النسبة).
        var raw=r.score, opts=sec.options||[];
        for(var i=0;i<opts.length;i++){
            var o=opts[i]; var ov=(o&&typeof o==='object')?o.value:o;
            if(String(ov)===String(raw)){ var gv=parseFloat(ov); return isNaN(gv)?null:gv; }
        }
        var direct=parseFloat(raw); return isNaN(direct)?null:direct;
    }
    var v=parseFloat(r.score); if(isNaN(v)) return null;
    // CD-043 v40: النسبة المئوية تستخدم نطاقها المخصص (الافتراضي 0..100) مثل النumeric تماماً
    var min=sec.min_value, max=sec.max_value;
    min=(min===null||min===undefined||min==='')?0:parseFloat(min);
    max=(max===null||max===undefined||max==='')?100:parseFloat(max);
    if(isNaN(min)) min=0; if(isNaN(max)) max=100;
    if(max<=min) return 0; // مطابق لـ Evaluation.php: لا تحويل عند نطاق غير صالح
    return Math.max(0,Math.min(100,((v-min)/(max-min))*100));
}
function cd041_calcScore(empId){
    if(!cd041_template) return null;
    // لا تُعرض/تُحتسب نتيجة until اكتمال جميع الأقسام (تجنب 100% لصف جزئي
    // عندما يُملأ قسم واحد بـ 100 وتُترك البقية فارغة).
    if(!cd041_isRowDone(empId)) return null;
    var mode=(cd041_template.evaluation_mode==='general')?'general':cd041_template.evaluation_mode;
    if(mode==='descriptive'){
        var gid=cd041_final_grades[empId];
        if(!gid) return null;
        var sc=CD041_SCALES.filter(function(s){return String(s.id)===String(gid);})[0];
        if(!sc) return null;
        var mv=parseFloat(sc.max_value); return isNaN(mv)?(parseFloat(sc.numeric_value)||0):mv;
    }
    var total=0, cwUsed=0;
    (cd041_template.criteria||[]).forEach(function(crit){
        var cw=parseFloat(crit.weight)||0; var sum=0, wsum=0;
        (crit.sections||[]).forEach(function(sec){
            var t=cd041_type(sec.type||sec.evaluation_type);
            if(t==='overall_grade'||t==='textarea'||t==='text') return;
            var sw=parseFloat(sec.weight)||0;
            var r=(cd041_results[empId]||{})[sec.id];
            var n=cd041_norm(sec,r);
            // CD-043 v40: الإجابة الغائبة تُحفظ 0 في الخادم — لا تُستبعد من المقام،
            // وإلا تضخّم المعاينة عند غياب أقسام غير مرسومة (مثل grade في الوضع الرقمي).
            if(n===null) n=0;
            sum+=n*sw; wsum+=sw;
        });
        if(wsum>0){ total += (sum/wsum)*cw; cwUsed+=cw; }
    });
    if(cwUsed<=0) return null;
    // DIR-UAT-FIXES-PHASE2/2.1: توحيد العرض إلى منزلتين عشريتين.
    return Math.round((total/cwUsed)*100)/100;
}
function cd041_deriveGrade(score){
    if(score===null||score===undefined||isNaN(score)) return null;
    // CD-041.3: range matching (min_value/max_value) — NOT numeric_value (1..5) vs score (0..100)
    var best=null;
    CD041_SCALES.forEach(function(s){
        var mn=parseFloat(s.min_value), mx=parseFloat(s.max_value);
        if(!isNaN(mn)&&!isNaN(mx) && score>=mn && score<=mx){ best=s; }
    });
    if(best) return {id: best.id, label: best.grade_label};
    // fallback: threshold labels (consistent with السلم الخماسي)
    var label;
    if(score>=90) label='ممتاز'; else if(score>=80) label='جيد جدًا'; else if(score>=70) label='جيد'; else if(score>=60) label='مقبول'; else label='ضعيف';
    return {id: null, label: label};
}
function cd041_isRowDone(empId){
    if(!cd041_columns.length) return false;
    for(var i=0;i<cd041_columns.length;i++){
        var col=cd041_columns[i]; var r=(cd041_results[empId]||{})[col.id]; var t=cd041_type(col.type||col.evaluation_type);
        if(t==='textarea'){ if(!(r&&r.text&&r.text.trim())) return false; }
        else { if(!r||r.score===undefined||r.score===null||r.score==='') return false; }
    }
    if(cd041_template && (cd041_template.evaluation_mode==='descriptive') && !cd041_final_grades[empId]) return false;
    return true;
}
function cd041_hasAny(empId){
    var r=cd041_results[empId]||{}; return Object.keys(r).length>0;
}
function cd041_updateRow(empId){
    if(!cd041_template) return;
    var mode=(cd041_template.evaluation_mode==='general')?'general':cd041_template.evaluation_mode;
    var score=cd041_calcScore(empId);
    var scoreEl=document.getElementById('cd041-score-'+empId);
    if(scoreEl){ scoreEl.textContent = score===null?'-':score.toFixed(2); scoreEl.className='cd041-score'+(score!==null&&score<60?' low':''); }
    if(mode!=='descriptive'){
        var gradeEl=document.getElementById('cd041-grade-'+empId);
        if(gradeEl){ var g=cd041_deriveGrade(score); gradeEl.textContent = g?g.label:'-'; }
    }
    var statusEl=document.getElementById('cd041-status-'+empId);
    if(statusEl){
        var done=cd041_isRowDone(empId), any=cd041_hasAny(empId);
        statusEl.className='cd041-status '+(done?'done':(any?'pending':'empty'));
        statusEl.textContent = done?'مكتمل':(any?'جزئي':'فارغ');
    }
    cd041_updateSummary();
}
function cd041_updateSummary(){
    var total=cd041_employees.length, done=0, sum=0, cnt=0;
    cd041_employees.forEach(function(emp){
        if(cd041_isRowDone(emp.id)) done++;
        var s=cd041_calcScore(emp.id);
        if(s!==null){ sum+=s; cnt++; }
    });
    document.getElementById('cd041-sum-total').textContent=total;
    document.getElementById('cd041-sum-done').textContent=done;
    document.getElementById('cd041-sum-avg').textContent = cnt>0 ? (Math.round((sum/cnt)*100)/100).toFixed(2) : '-';
    var avg = cnt>0 ? (sum/cnt) : null;
    var g = cd041_deriveGrade(avg);
    document.getElementById('cd041-sum-grade').textContent = g ? g.label : '-';
}

/* ===== text modal ===== */
function cd041_openNotesModal(empId, secId){
    var col = cd041_columns.filter(function(c){return c.id===secId;})[0];
    var emp = cd041_employees.filter(function(e){return e.id===empId;})[0];
    if(!col||!emp) return;
    cd041_modal_ctx = {empId:empId, secId:secId, mode:'notes'};
    document.getElementById('cd041-modal-title').textContent = '📝 ملاحظات: '+cd041_short(col.name,30);
    document.getElementById('cd041-modal-meta').textContent = 'الموظف: '+emp.full_name+' ('+emp.emp_code+')';
    var r=(cd041_results[empId]||{})[secId]||{};
    var ph = col.notes_placeholder || 'اكتب ملاحظاتك هنا...';
    var ta=document.getElementById('cd041-modal-text'); ta.value=r.notes||''; ta.maxLength=2000;
    var locked = !!cd041_existing[empId]; // CD-042: صف محفوظ/موجود → عرض فقط
    ta.readOnly = locked;
    var sbtn = document.getElementById('cd041-modal-save');
    if(sbtn) sbtn.style.display = locked ? 'none' : '';
    ta.placeholder=ph;
    document.getElementById('cd041-modal-cc').textContent=ta.value.length+'/2000';
    document.getElementById('cd041-modal-all-wrap').style.display = locked ? 'none' : '';
    document.getElementById('cd041-modal-all').checked=false;
    document.getElementById('cd041-modal').classList.add('open'); ta.focus();
}
function cd041_openTextModal(empId, secId){
    var col = cd041_columns.filter(function(c){return c.id===secId;})[0];
    var emp = cd041_employees.filter(function(e){return e.id===empId;})[0];
    if(!col||!emp) return;
    cd041_modal_ctx = {empId:empId, secId:secId, mode:'text'};
    document.getElementById('cd041-modal-title').textContent = 'إدخال نصي: '+cd041_short(col.name,30);
    document.getElementById('cd041-modal-meta').textContent = 'الموظف: '+emp.full_name+' ('+emp.emp_code+')';
    var r=(cd041_results[empId]||{})[secId]||{};
    var ta=document.getElementById('cd041-modal-text'); ta.value=r.text||''; ta.readOnly=false; ta.maxLength=2000;
    var sbtn = document.getElementById('cd041-modal-save'); if(sbtn) sbtn.style.display='';
    document.getElementById('cd041-modal-cc').textContent=ta.value.length+'/2000';
    document.getElementById('cd041-modal-all-wrap').style.display='';
    document.getElementById('cd041-modal-all').checked=false;
    document.getElementById('cd041-modal').classList.add('open'); ta.focus();
}
function cd041_openGeneralNoteModal(empId){
    var emp=cd041_employees.filter(function(e){return e.id===empId;})[0];
    if(!emp) return;
    cd041_modal_ctx={empId:empId, mode:'general_note'};
    document.getElementById('cd041-modal-title').textContent='ملاحظة ورأي المقيم';
    document.getElementById('cd041-modal-meta').textContent='الموظف: '+emp.full_name+' ('+emp.emp_code+')';
    var ta=document.getElementById('cd041-modal-text');
    ta.value=cd041_general_notes[empId]||'';
    ta.maxLength=4000;
    ta.placeholder='اكتب ملاحظتك العامة ورأيك في تقييم هذا الموظف...';
    var locked=!!cd041_existing[empId];
    ta.readOnly=locked;
    var sbtn=document.getElementById('cd041-modal-save'); if(sbtn) sbtn.style.display=locked?'none':'';
    document.getElementById('cd041-modal-cc').textContent=ta.value.length+'/4000';
    document.getElementById('cd041-modal-all-wrap').style.display='none'; // ملاحظة كل موظف مستقلة
    document.getElementById('cd041-modal').classList.add('open'); ta.focus();
}
function cd041_closeModal(){ document.getElementById('cd041-modal').classList.remove('open'); cd041_modal_ctx=null; }
function cd041_saveModal(){
    if(!cd041_modal_ctx){ cd041_closeModal(); return; }
    var ctx=cd041_modal_ctx;
    if(ctx.mode==='text'){
        var txt=document.getElementById('cd041-modal-text').value;
        var all=document.getElementById('cd041-modal-all').checked;
        if(all){
            cd041_employees.forEach(function(emp){ cd041_setResult(emp.id, ctx.secId, 'text', txt); cd041_updateRow(emp.id); });
            cd041_toast('تم تطبيق النص على الكل','ok');
        } else {
            cd041_setResult(ctx.empId, ctx.secId, 'text', txt);
            cd041_updateRow(ctx.empId);
        }
        cd041_renderMatrix();
    } else if(ctx.mode==='notes'){
        var nts=document.getElementById('cd041-modal-text').value;
        var allN=document.getElementById('cd041-modal-all').checked;
        if(allN){
            cd041_employees.forEach(function(emp){ cd041_setResult(emp.id, ctx.secId, 'notes', nts); cd041_updateRow(emp.id); });
            cd041_toast('تم تطبيق الملاحظات على الكل','ok');
        } else {
            cd041_setResult(ctx.empId, ctx.secId, 'notes', nts);
            cd041_updateRow(ctx.empId);
        }
        cd041_renderMatrix();
    } else if(ctx.mode==='general_note'){
        var gn=document.getElementById('cd041-modal-text').value.trim().slice(0,4000);
        if(gn===''){ delete cd041_general_notes[ctx.empId]; }
        else { cd041_general_notes[ctx.empId]=gn; }
        cd041_renderMatrix();
    } else if(ctx.mode==='preview'){
        cd041_closeModal();
        return; // معاينة فقط — لا تغيير ولا مسودة
    }
    cd041_closeModal();
    cd041_markDirty(); // CD-042: إدخال عبر النافذة لا يُطلق حدث input
}

/* ===== bulk toolbar actions ===== */
function cd041_applyTopToAll(){
    if(!cd041_employees.length){ cd041_toast('لا يوجد موظفون','err'); return; }
    var src=cd041_employees[0]; var sr=cd041_results[src.id]||{};
    if(!Object.keys(sr).length){ cd041_toast('لا توجد قيم في الصف الأول','err'); return; }
    cd041_employees.forEach(function(emp){
        if(emp.id===src.id) return;
        var copy={};
        cd041_columns.forEach(function(col){ var v=sr[col.id]; if(v){ var c={}; if(v.score!==undefined) c.score=v.score; if(v.text!==undefined) c.text=v.text; if(v.notes!==undefined) c.notes=v.notes; copy[col.id]=c; } });
        cd041_results[emp.id]=copy;
        if(cd041_template && (cd041_template.evaluation_mode==='descriptive')){ cd041_final_grades[emp.id]=cd041_final_grades[src.id]; }
    });
    cd041_renderMatrix();
    cd041_toast('تم تطبيق قيم الصف الأول على الكل','ok');
}
function cd041_fillDefault(){
    if(!cd041_columns.length){ cd041_toast('اختر قالبًا','err'); return; }
    cd041_employees.forEach(function(emp){
        cd041_columns.forEach(function(col){
            var t=cd041_type(col.type||col.evaluation_type);
            if(t==='percentage'){ cd041_setResult(emp.id,col.id,'score','100'); }
            else if(t==='numeric'){ cd041_setResult(emp.id,col.id,'score',String(col.max_value||100)); }
            else if(t==='boolean'){ cd041_setResult(emp.id,col.id,'score','1'); }
            else if(t==='grade'){
                // أعلى قيمة خيار = الدرجة الكاملة (مثلاً «جيد» = 100).
                var best=null,bv=-Infinity;
                (col.options||[]).forEach(function(o){
                    var ov=(o&&typeof o==='object')?o.value:o; var nv=parseFloat(ov);
                    if(!isNaN(nv)&&nv>bv){ bv=nv; best=ov; }
                });
                if(best!==null) cd041_setResult(emp.id,col.id,'score',String(best));
            }
        });
    });
    cd041_renderMatrix();
    cd041_toast('تم الملء الافتراضي','ok');
}
function cd041_buildGradeAllSel(){
    var sel=document.getElementById('cd041-grade-all-sel');
    var html='<option value="">— اختر التقدير —</option>';
    CD041_SCALES.forEach(function(s){ html+='<option value="'+s.id+'">'+cd041_esc(s.grade_label)+'</option>'; });
    sel.innerHTML=html;
}
function cd041_applyGradeToAll(){
    var v=document.getElementById('cd041-grade-all-sel').value;
    if(!v){ cd041_toast('اختر التقدير أولًا','err'); return; }
    cd041_employees.forEach(function(emp){ cd041_final_grades[emp.id]=parseInt(v,10); cd041_updateRow(emp.id); });
    cd041_renderMatrix();
    cd041_markDirty();
    cd041_toast('تم تطبيق التقدير على الكل','ok');
}
function cd041_clearAll(){
    if(!cd041_employees.length){ return; }
    if(!confirm('تفريغ كل النتائج؟')) return;
    cd041_employees.forEach(function(emp){ cd041_results[emp.id]={}; delete cd041_general_notes[emp.id]; cd041_final_grades[emp.id]=null; });
    cd041_renderMatrix();
    cd041_markDirty();
    cd041_toast('تم التفريغ','ok');
}
function cd041_reset(){
    if(!confirm('تصفير الكل سيحذف الموظفين والنتائج. متابعة؟')) return;
    cd041_employees=[]; cd041_results={}; cd041_general_notes={}; cd041_final_grades={}; cd041_program=null;
    document.getElementById('cd041-prog-info').classList.remove('open');
    document.getElementById('cd041-program').value='';
    cd041_renderMatrix();
    cd041_toast('تم التصفير','ok');
}

/* ===== build payload ===== */
function cd041_buildPayload(){
    var date=document.getElementById('cd041-date').value;
    var evalName=document.getElementById('cd041-evaluator').value.trim();
    var evalTitle=document.getElementById('cd041-evaluator-title').value.trim();
    var contextId=0, contextType='general';
    if(cd041_program && cd041_template){ contextType = cd041_targetToContext(cd041_template.target_type) || 'general'; contextId = cd041_program.id; }
    var evaluations = cd041_employees.map(function(emp){
        var res={};
        cd041_columns.forEach(function(col){
            var r=(cd041_results[emp.id]||{})[col.id]||{};
            var entry={}; var t=cd041_type(col.type||col.evaluation_type);
            if(t==='textarea'){ entry.text = r.text||''; }
            else { entry.score = (r.score!==undefined&&r.score!==null)?String(r.score):''; }
            entry.notes = r.notes||'';
            res[col.id]=entry;
        });
        var finalGradeId = cd041_final_grades[emp.id]||null;
        if(cd041_template && (cd041_template.evaluation_mode==='general')){
            var g=cd041_deriveGrade(cd041_calcScore(emp.id)); finalGradeId = g?g.id:null;
        }
        return {employee_id: emp.id, results: res, final_grade_id: finalGradeId, evaluator_notes: cd041_general_notes[emp.id]||''};
    });
    return {
        _token: CD041_CSRF,
        template_id: cd041_template?cd041_template.id:null,
        evaluation_date: date,
        evaluator_name: evalName,
        evaluator_title: evalTitle,
        context_id: contextId,
        context_type: contextType,
        evaluations: evaluations
    };
}

/* ===== preview & save ===== */
/* CD-043 v45/v46: معاينة بصرية فقط — لا عرض لحمولة JSON */
function cd041_previewValue(sec, r){
    r=r||{}; var t=cd041_type(sec.type||sec.evaluation_type);
    if(r.score===undefined||r.score===null||r.score==='') return '—';
    if(t==='textarea') return r.text||'—';
    if(t==='boolean') return r.score==='1'?'نعم':(r.score==='0'?'لا':'—');
    if(t==='grade'){
        var opts=sec.options||[];
        for(var i=0;i<opts.length;i++){ var o=opts[i]; var ov=(o&&typeof o==='object')?o.value:o; if(String(ov)===String(r.score)) return (o&&typeof o==='object'&&o.label)?o.label:String(ov); }
        return String(r.score);
    }
    return String(r.score)+(t==='percentage'?'٪':'');
}
function cd041_closePreview(){ document.getElementById('cd041-preview-modal').classList.remove('open'); }
function cd041_preview(){
    if(!cd041_template){ cd041_toast('اختر القالب','err'); return; }
    var p=cd041_buildPayload();
    var html='<div class="cd041-pv-top">القالب: '+cd041_esc(cd041_template.template_name||cd041_template.id)+
             ' · التاريخ: '+cd041_esc(p.evaluation_date||'—')+
             ' · المقيّم: '+cd041_esc(p.evaluator_name||'—')+(p.evaluator_title?' — '+cd041_esc(p.evaluator_title):'')+
             ' · عدد التقييمات: '+p.evaluations.length+'</div>';
    if(!p.evaluations.length){
        html+='<div class="cd041-pv-empty">لا توجد تقييمات بعد. أضف موظفين من مربع «بحث وإضافة موظف» ثم افتح المعاينة مرة أخرى.</div>';
    } else {
        p.evaluations.forEach(function(ev){
            var emp=cd041_employees.filter(function(e){return String(e.id)===String(ev.employee_id);})[0]||{};
            html+='<div class="cd041-pv-emp"><div class="cd041-pv-emp-h"><span class="cd041-pv-emp-n">'+cd041_esc(emp.full_name||('موظف #'+ev.employee_id))+'</span>'+
                  '<span class="cd041-pv-emp-m">'+cd041_esc(emp.emp_code||'')+(emp.branch_name?' · '+cd041_esc(emp.branch_name):'')+'</span></div>';
            (cd041_template.criteria||[]).forEach(function(crit){
                var secs=(crit.sections||[]).filter(function(sec){return cd041_type(sec.type||sec.evaluation_type)!=='overall_grade';});
                if(!secs.length) return;
                html+='<div class="cd041-pv-crit">'+cd041_esc(crit.name||crit.criterion_name||'')+' ('+cd041_esc(crit.weight||crit.criterion_weight||0)+'%)</div>';
                secs.forEach(function(sec){
                    var r=ev.results[sec.id]||{};
                    html+='<div class="cd041-pv-row"><span>'+cd041_esc(sec.name||'')+'</span><span>'+cd041_esc(cd041_previewValue(sec,r))+'</span></div>';
                    if(r.notes) html+='<div class="cd041-pv-note">📝 '+cd041_esc(r.notes)+'</div>';
                });
            });
            var sc=cd041_calcScore(emp.id), g=cd041_deriveGrade(sc);
            html+='<div class="cd041-pv-total">النتيجة: '+(sc===null?'—':cd041_esc(sc.toFixed(2)))+' · التقدير: '+cd041_esc(g?g.label:'—')+'</div>';
            if(ev.evaluator_notes) html+='<div class="cd041-pv-note">ملاحظة ورأي المقيم: '+cd041_esc(ev.evaluator_notes)+'</div>';
            html+='</div>';
        });
    }
    document.getElementById('cd041-preview-body').innerHTML=html;
    document.getElementById('cd041-preview-modal').classList.add('open');
}
var cd041_saving = false;
function cd041_saveAll(){
    if(cd041_saving){ return; }
    cd041_clearHighlight();
    cd041_dismissSticky();
    var firstMissing=null, msg='';
    if(!cd041_template){ msg='اختر القالب أولًا'; firstMissing=document.getElementById('template-picker-trigger'); }
    else if(!cd041_employees.length){ msg='أضف موظفين أولًا (ابحث أو ＋ إضافة)'; firstMissing=document.getElementById('cd041-emp-search'); }
    else if(!document.getElementById('cd041-date').value){ msg='اختر تاريخ التقييم'; firstMissing=document.getElementById('cd041-date'); }
    else if(!document.getElementById('cd041-evaluator').value.trim()){ msg='أدخل اسم المقيّم'; firstMissing=document.getElementById('cd041-evaluator'); }
    if(msg){
        cd041_sticky('⚠️ ' + msg + ' — لا يمكن الحفظ قبل إكمال الشروط.', 'err', function(){ if(firstMissing){ cd041_highlightField(firstMissing); firstMissing.scrollIntoView({behavior:'smooth',block:'center'}); } });
        if(firstMissing){ cd041_highlightField(firstMissing); }
        cd041_toast(msg,'err');
        return;
    }
    // only save rows that are not already saved/exists
    var toSave = cd041_employees.filter(function(emp){
        var st = (cd041_state[emp.id]||{}).status;
        return !st || st==='pending' || st==='error';
    });
    if(!toSave.length){ cd041_toast('لا توجد صفوف للحفظ (جميعها محفوظة/موجودة)','info'); return; }

    cd041_saving = true;
    var btn=document.getElementById('cd041-savebtn');
    var old=btn ? btn.innerHTML : '';
    if(btn){ btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> جارٍ الحفظ...'; btn.disabled=true; }

    var date=document.getElementById('cd041-date').value;
    var evalName=document.getElementById('cd041-evaluator').value.trim();
    var evalTitle=document.getElementById('cd041-evaluator-title').value.trim();
    var contextId=0, contextType='general';
    if(cd041_program && cd041_template){ contextType = cd041_targetToContext(cd041_template.target_type) || 'general'; contextId = cd041_program.id; }

    var chunkSize=25;
    var chunks=[];
    for(var i=0;i<toSave.length;i+=chunkSize){ chunks.push(toSave.slice(i,i+chunkSize)); }
    var total=toSave.length, done=0;
    var allSaved=[], allSkipped=[], allErrors=[];
    var statusEl=document.getElementById('cd041-save-status');

    function runChunk(idx){
        if(idx>=chunks.length){ finish(); return; }
        var chunk=chunks[idx];
        var evaluations = chunk.map(function(emp){
            var res={};
            cd041_columns.forEach(function(col){
                var r=(cd041_results[emp.id]||{})[col.id]||{};
                var entry={}; var t=cd041_type(col.type||col.evaluation_type);
                if(t==='textarea'){ entry.text = r.text||''; } else { entry.score = (r.score!==undefined&&r.score!==null)?String(r.score):''; }
                entry.notes = r.notes||'';
                res[col.id]=entry;
            });
            var finalGradeId = cd041_final_grades[emp.id]||null;
            if(cd041_template && (cd041_template.evaluation_mode==='general')){
                var g=cd041_deriveGrade(cd041_calcScore(emp.id)); finalGradeId = g?g.id:null;
            }
            return {employee_id: emp.id, results: res, final_grade_id: finalGradeId, evaluator_notes: cd041_general_notes[emp.id]||''};
        });
        var payload={
            _token: CD041_CSRF,
            template_id: cd041_template?cd041_template.id:null,
            evaluation_date: date,
            evaluator_name: evalName,
            evaluator_title: evalTitle,
            context_id: contextId,
            context_type: contextType,
            evaluations: evaluations
        };
        if(statusEl){ statusEl.textContent = 'جارٍ الحفظ ' + done + '/' + total + '...'; }
        fetch(CD041_APP_URL+'/evaluations/bulk-save',{
            method:'POST',
            headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
            body: JSON.stringify(payload)
        }).then(function(r){return r.json();}).then(function(res){
            if(res && res.success){
                (res.saved_items||[]).forEach(function(it){
                    allSaved.push(it);
                    cd041_state[it.employee_id] = {status:'saved', id: it.evaluation_id};
                    cd041_existing[it.employee_id] = it.evaluation_id;
                });
                (res.skipped||[]).forEach(function(sk){
                    allSkipped.push(sk);
                    cd041_state[sk.employee_id] = {status:'exists', id: sk.evaluation_id};
                    cd041_existing[sk.employee_id] = sk.evaluation_id;
                });
                var errList = Array.isArray(res.error_items)
                    ? res.error_items
                    : (res.errors||[]).map(function(x){ return (typeof x==='string') ? {name:'', message:x} : x; });
                errList.forEach(function(er){
                    allErrors.push(er);
                    var eid = er.employee_id;
                    if(!eid) return;
                    var st = (cd041_state[eid]||{}).status;
                    if(st==='saved' || st==='exists') return; // المكرر/المحفوظ حالة مستقلة لا خطأ
                    cd041_state[eid] = {status:'error', msg: er.message||''};
                });
                done += chunk.length;
                cd041_renderMatrix();
                cd041_updateSummary();
                cd041_renderResultPanel(allSaved, allSkipped, allErrors, done, total);
                runChunk(idx+1);
            } else {
                // server-level error: stop
                cd041_saving = false;
                if(btn){ btn.innerHTML=old; btn.disabled=false; }
                if(statusEl){ statusEl.textContent=''; }
                var m = (res&&res.error)?res.error:'فشل الحفظ';
                cd041_sticky('❌ ' + m, 'err');
                cd041_toast(m,'err');
            }
        }).catch(function(){
            cd041_saving = false;
            if(btn){ btn.innerHTML=old; btn.disabled=false; }
            if(statusEl){ statusEl.textContent=''; }
            cd041_sticky('❌ خطأ في الاتصال بالخادم — يمكن إعادة المحاولة', 'err');
            cd041_toast('خطأ في الاتصال بالخادم','err');
        });
    }
    function finish(){
        cd041_saving = false;
        if(btn){ btn.innerHTML=old; btn.disabled=false; }
        if(statusEl){ statusEl.textContent=''; }
        cd041_renderMatrix();
        cd041_updateSummary();
        cd041_renderResultPanel(allSaved, allSkipped, allErrors, total, total);
        cd041_dirty=false;
        cd041_clearDraft();
        // if nothing left to save, soft-disable save
        var remaining = cd041_employees.filter(function(emp){ var st=(cd041_state[emp.id]||{}).status; return !st||st==='pending'||st==='error'; }).length;
        if(btn && remaining===0){ btn.disabled=true; btn.title='جميع الصفوف محفوظة أو موجودة'; }
        // refresh badges in background
        cd041_checkAllExisting();
    }
    runChunk(0);
}

/* ===== CD-042: result panel / new batch / undo / draft ===== */
function cd041_renderResultPanel(saved, skipped, errors, done, total){
    var panel=document.getElementById('cd041-result'); if(!panel) return;
    var title=document.getElementById('cd041-result-title');
    var ico=document.getElementById('cd041-result-ico');
    var chips=document.getElementById('cd041-result-chips');
    var body=document.getElementById('cd041-result-body');
    var actions=document.getElementById('cd041-result-actions');
    var cls='ok';
    if((errors||[]).length && !(saved||[]).length) cls='err';
    else if((skipped||[]).length) cls='warn';
    panel.className='cd041-result show '+cls;
    panel.style.display='block';
    var s=(saved||[]).length, sk=(skipped||[]).length, er=(errors||[]).length;
    ico.textContent = er && !s ? '❌' : (sk ? '⚠️' : '✅');
    title.textContent = 'نتيجة الحفظ: ' + done + '/' + total + ' موظف';
    chips.innerHTML = '<span class="cd041-chip ok">محفوظ '+s+'</span>' +
        (sk?'<span class="cd041-chip warn">متخطّى '+sk+'</span>':'') +
        (er?'<span class="cd041-chip err">أخطاء '+er+'</span>':'');
    var html='';
    if(s){ html += '<div><b>تم حفظ:</b> ' + saved.map(function(x){return cd041_esc(x.name)+' <small style="color:#6b7280;">(#'+x.evaluation_id+')</small>';}).join('، ') + '</div>'; }
    if(sk){
        html += '<div style="margin-top:6px;"><b>لم يُحفظ (يوجد تقييم مسبق بنفس القالب والتاريخ'+(cd041_program?' والبرنامج':'')+':</b></div><ul>';
        skipped.forEach(function(x){ html += '<li>'+cd041_esc(x.name)+' — تقييم <a href="'+CD041_APP_URL+'/evaluations/show/'+x.evaluation_id+'" target="_blank">#'+x.evaluation_id+'</a> ('+cd041_esc(x.date)+')</li>'; });
        html += '</ul>';
    }
    if(er){
        html += '<div style="margin-top:6px;"><b>أخطاء:</b></div><ul>';
        errors.forEach(function(x){
            if(typeof x==='string'){ html += '<li>'+cd041_esc(x)+'</li>'; return; }
            var who = x.name ? cd041_esc(x.name) : ('موظف #'+(x.employee_id||'?'));
            html += '<li>'+who+' — '+cd041_esc(x.message||x.error||'')+'</li>';
        });
        html += '</ul>';
    }
    body.innerHTML = html || '—';
    actions.innerHTML = '';
    var btnNew = document.createElement('button'); btnNew.type='button'; btnNew.className='cd041-btn cd041-btn-ghost'; btnNew.textContent='بدء دفعة جديدة'; btnNew.onclick=cd041_newBatch; actions.appendChild(btnNew);
    if(s){ var btnP = document.createElement('button'); btnP.type='button'; btnP.className='cd041-btn cd041-btn-ghost'; btnP.textContent='طباعة/تصدير النتيجة'; btnP.onclick=function(){ cd041_exportResult(saved,skipped,errors); }; actions.appendChild(btnP); }
    panel.scrollIntoView({behavior:'smooth',block:'nearest'});
}
function cd041_dismissResult(){ var p=document.getElementById('cd041-result'); if(p){ p.style.display='none'; p.classList.remove('show'); } }
function cd041_exportResult(saved,skipped,errors){
    var lines=['# CD-042 نتيجة الحفظ', 'محفوظ:'];
    (saved||[]).forEach(function(x){ lines.push('  - '+x.name+' #'+x.evaluation_id); });
    lines.push('متخطّى:');
    (skipped||[]).forEach(function(x){ lines.push('  - '+x.name+' #'+x.evaluation_id+' ('+x.date+')'); });
    lines.push('أخطاء:');
    (errors||[]).forEach(function(x){
        if(typeof x==='string'){ lines.push('  - '+x); return; }
        lines.push('  - '+((x.name)||('#'+x.employee_id))+': '+(x.message||x.error||''));
    });
    var blob=new Blob([lines.join('\\n')],{type:'text/plain;charset=utf-8'});
    var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='cd042_result.txt'; a.click();
}
function cd041_newBatch(){
    // keep only pending/error rows
    var keep = cd041_employees.filter(function(emp){ var st=(cd041_state[emp.id]||{}).status; return st!=='saved' && st!=='exists'; });
    // if any saved remain, confirm
    var savedCount = cd041_employees.length - keep.length;
    if(savedCount>0 && !confirm('سيتم إزالة '+savedCount+' صف محفوظ/موجود من المصفوفة. متابعة؟')) return;
    cd041_employees = keep;
    keep.forEach(function(e){}); 
    // reset state for kept
    cd041_employees.forEach(function(e){ cd041_state[e.id]={status:'pending'}; });
    cd041_renderMatrix(); cd041_updateSummary(); cd041_dismissResult();
    var btn=document.getElementById('cd041-savebtn'); if(btn){ btn.disabled=false; btn.title=''; }
    cd041_dirty=false;
    cd041_clearDraft();
}
/* undo reset */
var cd041_resetSnapshot=null, cd041_undoTimer=null;
function cd041_reset(){
    cd041_resetSnapshot = { employees: cd041_employees.slice(), results: JSON.parse(JSON.stringify(cd041_results)), generalNotes: JSON.parse(JSON.stringify(cd041_general_notes)), grades: JSON.parse(JSON.stringify(cd041_final_grades)), state: JSON.parse(JSON.stringify(cd041_state)), existing: JSON.parse(JSON.stringify(cd041_existing)) };
    cd041_employees=[]; cd041_results={}; cd041_general_notes={}; cd041_final_grades={}; cd041_state={}; cd041_existing={};
    cd041_renderMatrix(); cd041_updateSummary();
    cd041_dirty=false; cd041_clearDraft();
    var u=document.getElementById('cd041-undo'); if(u){ u.classList.add('show'); }
    clearTimeout(cd041_undoTimer);
    cd041_undoTimer=setTimeout(function(){ var u=document.getElementById('cd041-undo'); if(u) u.classList.remove('show'); cd041_resetSnapshot=null; }, 10000);
}
function cd041_undoReset(){
    if(!cd041_resetSnapshot) return;
    cd041_employees=cd041_resetSnapshot.employees;
    cd041_results=cd041_resetSnapshot.results;
    cd041_general_notes=cd041_resetSnapshot.generalNotes||{};
    cd041_final_grades=cd041_resetSnapshot.grades;
    cd041_state=cd041_resetSnapshot.state;
    cd041_existing=cd041_resetSnapshot.existing;
    cd041_resetSnapshot=null;
    clearTimeout(cd041_undoTimer);
    var u=document.getElementById('cd041-undo'); if(u) u.classList.remove('show');
    cd041_renderMatrix(); cd041_updateSummary();
    cd041_markDirty();
}
/* draft */
function cd041_draftKey(){ return 'cd041_draft_'+(cd041_template?cd041_template.id:'0')+'_'+(document.getElementById('cd041-date').value||'')+'_'+((cd041_program&&cd041_program.id)||0); }
function cd041_saveDraft(){
    try {
        // لا مسودة لدفعة محفوظة بالكامل (تمنع مطالبة استعادة بلا فائدة)
        var pending = cd041_employees.some(function(emp){ var st=(cd041_state[emp.id]||{}).status; return !st||st==='pending'||st==='error'; });
        if(!cd041_employees.length || !pending){ cd041_clearDraft(); return; }
        var key = cd041_draftKey();
        var data = { employees: cd041_employees, results: cd041_results, generalNotes: cd041_general_notes, grades: cd041_final_grades, state: cd041_state, existing: cd041_existing, evaluator: document.getElementById('cd041-evaluator').value, title: document.getElementById('cd041-evaluator-title').value, date: document.getElementById('cd041-date').value, template: cd041_template?cd041_template.id:null };
        localStorage.setItem(key, JSON.stringify(data));
        // إزالة المسودات القديمة (تاريخ/قالب سابق) — best-effort
        Object.keys(localStorage).forEach(function(k){ if(k.indexOf('cd041_draft_')===0 && k!==key) localStorage.removeItem(k); });
    } catch(e){}
}
function cd041_restoreDraft(){
    try {
        var raw = localStorage.getItem(cd041_draftKey()); if(!raw) return;
        var d = JSON.parse(raw);
        if(!d || !d.employees || !d.employees.length) return;
        if(!confirm('تم العثور على مسودة غير محفوظة. استعادتها؟')) { cd041_clearDraft(); return; }
        cd041_employees = d.employees; cd041_results = d.results||{}; cd041_general_notes = d.generalNotes||{}; cd041_final_grades = d.grades||{}; cd041_state = d.state||{}; cd041_existing = d.existing||{};
        if(d.evaluator) document.getElementById('cd041-evaluator').value = d.evaluator;
        if(d.title) document.getElementById('cd041-evaluator-title').value = d.title;
        cd041_renderMatrix(); cd041_updateSummary();
    } catch(e){}
}
function cd041_clearDraft(){ try { localStorage.removeItem(cd041_draftKey()); } catch(e){} }
var cd041_dirty=false, cd041_draftTimer=null;
function cd041_markDirty(){
    cd041_dirty=true;
    clearTimeout(cd041_draftTimer);
    cd041_draftTimer=setTimeout(cd041_saveDraft, 800); // debounce — لا كتابة عند كل حرف
}
// أي تغيير فعلي (خلية/حقل/قائمة) يعلّم المسودة كغير محفوظة
function cd041_onAnyChange(e){
    var t=e.target; if(!t) return;
    var id=t.id||'';
    if(id==='cd041-emp-search' || id==='cd041-rep-search') return; // حقول بحث فقط
    cd041_markDirty();
}
document.addEventListener('input', cd041_onAnyChange, true);
document.addEventListener('change', cd041_onAnyChange, true);

/* ===== init ===== */
var sx=document.getElementById('cd041-sticky-x'); if(sx) sx.addEventListener('click', cd041_dismissSticky);
cd041_buildGradeAllSel();
cd041_updateSummary();
// restore draft on load (after template? employee list restored regardless)
cd041_restoreDraft();
// beforeunload guard
window.addEventListener('beforeunload', function(e){
    var hasPending = cd041_employees.some(function(emp){ var st=(cd041_state[emp.id]||{}).status; return !st||st==='pending'||st==='error'; });
    if(cd041_employees.length && (hasPending || cd041_dirty)){ e.preventDefault(); e.returnValue=''; }
});
// Enter key guard
document.addEventListener('keydown', function(e){ if(e.key==='Enter' && cd041_saving){ e.preventDefault(); } });
console.log('[CD-042] bulk-create ready');
</script>

<script src="<?= APP_URL ?>/public/js/qa-popover.js"></script>

<?php require_once APP_ROOT . '/app/Views/layouts/footer.php'; ?>
