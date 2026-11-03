/*
 * CD-014 / OOS-5: محرّك العمليات الجماعية (Bulk Operations)
 * يعمل مع أي جدول يحتوي: #bulkSelectAll، .bulk-check، #bulkToolbar، #bulkForm.
 * لا يعتمد على مكتبات خارجية (SweetAlert اختيارية).
 */
(function () {
    'use strict';

    var selectAll = document.getElementById('bulkSelectAll');
    var toolbar = document.getElementById('bulkToolbar');
    var countEl = document.getElementById('bulkCount');

    function checks() {
        return Array.prototype.slice.call(document.querySelectorAll('.bulk-check'));
    }

    function selectedIds() {
        return checks()
            .filter(function (c) { return c.checked; })
            .map(function (c) { return c.value; })
            .filter(function (v) { return v !== ''; });
    }

    function refresh() {
        var total = checks().length;
        var n = selectedIds().length;
        if (countEl) { countEl.textContent = String(n); }
        if (toolbar) { toolbar.classList.toggle('is-active', n > 0); }
        if (selectAll) {
            selectAll.checked = n > 0 && n === total;
            selectAll.indeterminate = n > 0 && n < total;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checks().forEach(function (c) { c.checked = selectAll.checked; });
            refresh();
        });
    }

    checks().forEach(function (c) { c.addEventListener('change', refresh); });

    var form = document.getElementById('bulkForm');
    if (!form) { return; }

    var actionInput = document.getElementById('bulkFormAction');
    var idsInput = document.getElementById('bulkFormIds');
    var labels = { activate: 'تفعيل', suspend: 'تعليق', deactivate: 'تعطيل', delete: 'حذف' };

    document.querySelectorAll('[data-bulk-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var action = btn.getAttribute('data-bulk-action');
            var ids = selectedIds();
            if (!ids.length) { return; }

            var label = labels[action] || action;
            var isDelete = action === 'delete';

            function proceed() {
                if (actionInput) { actionInput.value = action; }
                if (idsInput) { idsInput.value = ids.join(','); }
                form.submit();
            }

            if (window.Swal) {
                window.Swal.fire({
                    title: isDelete ? 'تأكيد الحذف الجماعي' : 'تأكيد الإجراء الجماعي',
                    text: 'سيتم ' + label + ' ' + ids.length + ' عنصرًا. هل تريد المتابعة؟',
                    icon: isDelete ? 'warning' : 'question',
                    showCancelButton: true,
                    confirmButtonColor: isDelete ? '#d33' : '#0d5e52',
                    confirmButtonText: 'نعم، متابعة',
                    cancelButtonText: 'إلغاء'
                }).then(function (result) {
                    if (result.isConfirmed) { proceed(); }
                });
            } else if (window.confirm('تأكيد ' + label + ' ' + ids.length + ' عنصرًا؟')) {
                proceed();
            }
        });
    });

    refresh();
})();
