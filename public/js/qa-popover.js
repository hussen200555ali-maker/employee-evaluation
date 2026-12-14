/*!
 * DIR-UAT-FIXES-ADDITIONAL/C+D — Popover توضيحي محلي (بدون مكتبات خارجية).
 *
 * الاستخدام:
 *   <button type="button" class="qa-help" data-qa-popover aria-expanded="false">?</button>
 *   <template class="qa-popover-template"> ...HTML المحتوى... </template>
 *
 * - يظهر عند النقر، ويُغلق بالنقر خارجه أو Esc أو زر الإغلاق.
 * - position: fixed (لا يسبب قفزات في الجدول).
 * - RTL بالكامل.
 * - على الشاشات الصغيرة (< 640px) يتحول إلى Modal مع خلفية.
 */
(function () {
    'use strict';

    if (window.__qaPopoverLoaded) { return; }
    window.__qaPopoverLoaded = true;

    var STYLE_ID = 'qa-popover-styles';
    if (!document.getElementById(STYLE_ID)) {
        var style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = [
            '.qa-help{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;min-width:18px;',
            'border-radius:50%;border:1px solid #c9a24a;background:#fffaf0;color:#8a6414;font-size:11px;font-weight:900;',
            'line-height:1;padding:0;cursor:pointer;vertical-align:middle;margin-inline-start:4px;transition:background .15s,transform .15s;}',
            '.qa-help:hover,.qa-help:focus-visible{background:#fdf0d2;transform:scale(1.08);outline:none;}',
            '.qa-help[aria-expanded="true"]{background:#f6e3b6;}',
            '.qa-popover{position:fixed;z-index:10050;width:min(370px,92vw);max-height:72vh;overflow:auto;',
            'background:#fff;border:1px solid #dcdcdc;border-radius:12px;box-shadow:0 14px 38px rgba(15,23,42,.20);',
            'padding:16px 18px 14px;direction:rtl;text-align:right;color:#374151;',
            'font-family:"Cairo","Segoe UI",Tahoma,Arial,sans-serif;font-size:13px;line-height:1.9;}',
            '.qa-popover__title{font-weight:900;font-size:14px;color:#1f2937;margin:0 0 10px;padding-inline-start:18px;}',
            '.qa-popover__body{display:block;}',
            '.qa-popover__body p{margin:0 0 8px;}',
            '.qa-popover__body ol,.qa-popover__body ul{margin:0 0 10px;padding-inline-start:20px;}',
            '.qa-popover__body li{margin:0 0 5px;}',
            '.qa-popover__k{font-weight:800;color:#111827;}',
            '.qa-popover__meta{background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:8px 12px;margin:0 0 10px;}',
            '.qa-popover__meta p{margin:0 0 2px;}',
            '.qa-popover__note{color:#6b7280;font-size:12px;border-top:1px dashed #e5e7eb;padding-top:8px;margin-top:10px;}',
            '.qa-popover__link{display:inline-flex;align-items:center;gap:6px;margin-top:4px;padding:6px 12px;',
            'border-radius:7px;background:#0d5e52;color:#fff;text-decoration:none;font-weight:700;font-size:12px;}',
            '.qa-popover__link:hover{background:#0a4a41;color:#fff;}',
            '.qa-popover__close{position:absolute;top:8px;left:10px;border:0;background:transparent;color:#9ca3af;',
            'font-size:18px;line-height:1;cursor:pointer;padding:0 2px;}',
            '.qa-popover__close:hover{color:#4b5563;}',
            '.qa-popover-backdrop{position:fixed;inset:0;z-index:10040;background:rgba(15,23,42,.38);}',
            '@media (max-width:640px){',
            '.qa-popover{left:50%!important;top:50%!important;transform:translate(-50%,-50%);width:calc(100vw - 32px);max-height:80vh;}',
            '}'
        ].join('');
        document.head.appendChild(style);
    }

    var active = null;       // { trigger, pop, backdrop }

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function findTemplate(trigger) {
        var next = trigger.nextElementSibling;
        if (next && next.classList && next.classList.contains('qa-popover-template')) { return next; }
        var parent = trigger.parentElement;
        return parent ? parent.querySelector('.qa-popover-template') : null;
    }

    function close() {
        if (!active) { return; }
        try { active.trigger.setAttribute('aria-expanded', 'false'); } catch (e) {}
        if (active.pop && active.pop.parentNode) { active.pop.parentNode.removeChild(active.pop); }
        if (active.backdrop && active.backdrop.parentNode) { active.backdrop.parentNode.removeChild(active.backdrop); }
        active = null;
    }

    function position(pop, trigger) {
        if (window.innerWidth < 640) { return; } // الوضع Modal عبر CSS
        var rect = trigger.getBoundingClientRect();
        var margin = 10;
        var width = pop.offsetWidth || 370;
        var height = pop.offsetHeight || 220;
        var vw = window.innerWidth;
        var vh = window.innerHeight;

        var left = rect.left + (rect.width / 2) - (width / 2);
        left = Math.max(margin, Math.min(left, vw - width - margin));

        var top = rect.bottom + 8;
        if (top + height > vh - margin) {
            var above = rect.top - height - 8;
            top = above >= margin ? above : Math.max(margin, vh - height - margin);
        }

        pop.style.left = left + 'px';
        pop.style.top = top + 'px';
    }

    function open(trigger) {
        var tpl = findTemplate(trigger);
        if (!tpl) { return; }
        close();

        var pop = document.createElement('div');
        pop.className = 'qa-popover';
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-modal', 'false');
        pop.dir = 'rtl';
        pop.innerHTML = '<button type="button" class="qa-popover__close" aria-label="إغلاق">&times;</button>' + tpl.innerHTML;

        var backdrop = null;
        if (window.innerWidth < 640) {
            backdrop = document.createElement('div');
            backdrop.className = 'qa-popover-backdrop';
            document.body.appendChild(backdrop);
            backdrop.addEventListener('click', close);
        }

        document.body.appendChild(pop);
        active = { trigger: trigger, pop: pop, backdrop: backdrop };
        trigger.setAttribute('aria-expanded', 'true');

        pop.querySelector('.qa-popover__close').addEventListener('click', close);

        // بعد الإدراج نقيس الارتفاع الفعلي ثم نضع الموضع.
        position(pop, trigger);
        var firstLink = pop.querySelector('a,button');
        if (firstLink) { try { firstLink.focus({ preventScroll: true }); } catch (e) {} }
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest ? event.target.closest('[data-qa-popover]') : null;
        if (trigger) {
            event.preventDefault();
            event.stopPropagation();
            if (active && active.trigger === trigger) { close(); } else { open(trigger); }
            return;
        }
        if (active && !event.target.closest('.qa-popover')) { close(); }
    }, true);

    document.addEventListener('keydown', function (event) {
        if ((event.key === 'Escape' || event.key === 'Esc') && active) { close(); }
    });

    window.addEventListener('resize', function () {
        if (!active) { return; }
        if (window.innerWidth < 640) {
            active.pop.style.left = '';
            active.pop.style.top = '';
        } else {
            position(active.pop, active.trigger);
        }
    });

    window.addEventListener('scroll', function () {
        if (active) { position(active.pop, active.trigger); }
    }, true);

    /**
     * محتوى Popover لمشكلة «اسم مكرر في نفس الفرع والقسم» (D).
     * يجب أن تكون القيم نصية وتُهرَّب هنا.
     */
    function duplicateHtml(data) {
        data = data || {};
        var existing = data.existing || {};
        var name = data.name || '';
        var empCode = String(existing.emp_code == null ? '' : existing.emp_code).trim();
        var empLabel = (existing.full_name || '') + ' (' + (empCode !== '' ? empCode : 'بدون') + ')';

        return [
            '<div class="qa-popover__title">⚠️ اسم مكرر في نفس الفرع والقسم</div>',
            '<div class="qa-popover__body">',
            '<div class="qa-popover__meta">',
            '<p><span class="qa-popover__k">الاسم المدخل:</span> ' + esc(name) + '</p>',
            '<p><span class="qa-popover__k">الموظف الموجود:</span> ' + esc(empLabel) + '</p>',
            '<p><span class="qa-popover__k">الفرع:</span> ' + esc(existing.branch_name || 'غير محدد') + '</p>',
            '<p><span class="qa-popover__k">القسم:</span> ' + esc(existing.department_name || 'غير محدد') + '</p>',
            '</div>',
            '<p><span class="qa-popover__k">للتمييز بينهما، اختر أحد الحلول:</span></p>',
            '<ol>',
            '<li><strong>أضف الرقم الوظيفي</strong> إذا كان متوفراً.</li>',
            '<li><strong>أدخل الاسم الكامل</strong> (مثلاً: «أحمد سالم الحربي» بدلاً من «أحمد الحربي») لتمييزه.</li>',
            '<li><strong>استخدم الموظف الموجود</strong> إذا كان هو المقصود.</li>',
            '</ol>',
            '<p class="qa-popover__note">المقارنة تتجاهل الفروق في الهمزات (أ/إ/آ/ا)، والتاء المربوطة (ة/ه)، والألف المقصورة (ى/ي)، والتشكيل، والمسافات الزائدة، وعلامات الترقيم. «أحمد» و«احمد» و«إحمد» تُعد نفس الاسم.</p>',
            '</div>'
        ].join('');
    }

    window.QaPopover = {
        close: close,
        duplicateHtml: duplicateHtml
    };
})();
