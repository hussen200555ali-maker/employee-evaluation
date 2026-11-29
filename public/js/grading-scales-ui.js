/* ==========================================================================
   grading-scales-ui.js — DIR-GRADING-SCALES-UI-REDESIGN-V1.0
   بحث / فلترة / ترتيب + معاينة نطاق + شارات اشتقاقية + modal حذف.
   Vanilla JS فقط، بلا مكتبات. لا يغيّر أسماء الحقول ولا المسارات:
   الإضافة/التعديل → POST /grading-scales
   الحذف         → POST /grading-scales/delete  (id + _token من الفورم الأصلي)
   ========================================================================== */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    ready(function () {
        var page = document.getElementById('gsPage');
        if (!page) { return; }

        // DIR-GRADING-SCALES-ALIAS-V1.0 — الاسم المعروض ثابت، والمخزَّن يبقى كما هو للـ POST/التقارير.
        var gsCanonicalName = 'السلم الخماسي';
        var gsDisplayName = 'سلم التقديرات';

        var rows = Array.prototype.slice.call(page.querySelectorAll('.gs-row'));
        var groups = Array.prototype.slice.call(page.querySelectorAll('.gs-group'));
        var originalOrder = rows.slice();
        var searchInput = document.getElementById('gsSearch');
        var statusFilter = document.getElementById('gsStatusFilter');
        var sortSelect = document.getElementById('gsSort');
        var countLabel = document.getElementById('gsResultCount');
        var noResults = document.getElementById('gsNoResults');
        var dirtyFields = ['grade_label', 'min_value', 'max_value', 'numeric_value', 'sort_order', 'is_active'];

        function norm(value) {
            return String(value == null ? '' : value).toLowerCase().trim();
        }

        function rowValue(row, name) {
            var input = row.querySelector('input[name="' + name + '"]');
            return input ? input.value : (row.getAttribute('data-' + name) || '');
        }

        /* ---------- Filters ---------- */
        function applyFilters() {
            var term = norm(searchInput ? searchInput.value : '');
            var status = statusFilter ? statusFilter.value : '';
            var shown = 0;

            rows.forEach(function (row) {
                var haystack = norm(row.getAttribute('data-search') + ' ' + row.textContent);
                var ok = (!term || haystack.indexOf(term) !== -1)
                    && (!status || row.getAttribute('data-status') === status);
                row.classList.toggle('gs-hide', !ok);
                if (ok) { shown += 1; }
            });

            groups.forEach(function (group) {
                var visible = group.querySelectorAll('.gs-row:not(.gs-hide)').length;
                group.classList.toggle('gs-hide', visible === 0);
            });

            if (countLabel) {
                countLabel.textContent = shown + ' من ' + rows.length + ' درجة';
            }
            if (noResults) {
                noResults.classList.toggle('gs-hide', !(rows.length > 0 && shown === 0));
            }
        }

        /* ---------- Sort (داخل كل مجموعة على حدة) ---------- */
        function applySort() {
            var mode = sortSelect ? sortSelect.value : 'default';
            var bodies = Array.prototype.slice.call(page.querySelectorAll('.gs-tbody'));

            bodies.forEach(function (tbody) {
                var list = originalOrder.filter(function (row) { return row.parentNode === tbody; });
                if (mode === 'label') {
                    list.sort(function (a, b) {
                        return norm(a.getAttribute('data-label')).localeCompare(norm(b.getAttribute('data-label')), 'ar');
                    });
                } else if (mode === 'numeric') {
                    list.sort(function (a, b) {
                        return (parseFloat(b.getAttribute('data-numeric')) || 0) - (parseFloat(a.getAttribute('data-numeric')) || 0);
                    });
                } else if (mode === 'range') {
                    list.sort(function (a, b) {
                        return (parseFloat(a.getAttribute('data-min')) || 0) - (parseFloat(b.getAttribute('data-min')) || 0);
                    });
                }
                list.forEach(function (row) { tbody.appendChild(row); });
            });
            applyFilters();
        }

        [searchInput, statusFilter].forEach(function (el) {
            if (el) {
                el.addEventListener('input', applyFilters);
                el.addEventListener('change', applyFilters);
            }
        });
        if (sortSelect) { sortSelect.addEventListener('change', applySort); }

        /* ---------- Derived range preview + badges (عرض فقط) ---------- */
        function fmt(value) {
            if (value === '' || value == null) { return '—'; }
            var n = parseFloat(value);
            return isNaN(n) ? '—' : n.toFixed(2);
        }

        function toneOf(numeric, order) {
            var n = parseFloat(numeric);
            if (isNaN(n)) {
                var o = parseFloat(order);
                n = isNaN(o) ? 0 : Math.max(0, 5 - o);
            }
            if (n >= 4.5) { return 'gold'; }
            if (n >= 3.5) { return 'green'; }
            if (n >= 2.5) { return 'teal'; }
            if (n >= 1.5) { return 'amber'; }
            return 'rose';
        }

        function paintBadge(el, label, numeric, order) {
            if (!el) { return; }
            el.className = 'gs-badge gs-badge--' + toneOf(numeric, order);
            el.textContent = label || '—';
        }

        function syncRowData(row) {
            var min = rowValue(row, 'min_value');
            var max = rowValue(row, 'max_value');
            var numeric = rowValue(row, 'numeric_value');
            var label = rowValue(row, 'grade_label');
            var scale = rowValue(row, 'scale_name');
            row.setAttribute('data-min', min);
            row.setAttribute('data-max', max);
            row.setAttribute('data-numeric', numeric);
            row.setAttribute('data-label', label);
            row.setAttribute('data-scale', scale);
            row.setAttribute('data-search', [gsCanonicalName, gsDisplayName, label, min, max, numeric].join(' '));
        }

        function updatePreviews() {
            var addMin = document.getElementById('min_value');
            var addMax = document.getElementById('max_value');
            var addRange = document.getElementById('gsRangePreview');
            if (addRange) {
                var min = addMin ? addMin.value : '';
                var max = addMax ? addMax.value : '';
                addRange.textContent = (min !== '' || max !== '') ? (fmt(min) + ' – ' + fmt(max)) : '—';
                var bad = (min !== '' && max !== '' && parseFloat(min) > parseFloat(max));
                addRange.classList.toggle('gs-preview--warn', bad);
                addRange.title = bad ? 'الدرجة من أكبر من الدرجة إلى' : '';
            }

            var gradeInput = document.getElementById('grade_label');
            var numericInput = document.getElementById('numeric_value');
            var orderInput = document.getElementById('sort_order');
            paintBadge(
                document.getElementById('gsGradePreview'),
                gradeInput && gradeInput.value.trim() ? gradeInput.value.trim() : 'التقدير',
                numericInput ? numericInput.value : '',
                orderInput ? orderInput.value : ''
            );

            rows.forEach(function (row) {
                var min = rowValue(row, 'min_value');
                var max = rowValue(row, 'max_value');
                var rangeEl = row.querySelector('[data-role="range"]');
                if (rangeEl) {
                    rangeEl.textContent = fmt(min) + ' – ' + fmt(max);
                    var bad = (min !== '' && max !== '' && parseFloat(min) > parseFloat(max));
                    rangeEl.classList.toggle('gs-range--warn', bad);
                }
                paintBadge(
                    row.querySelector('[data-role="badge"]'),
                    rowValue(row, 'grade_label'),
                    rowValue(row, 'numeric_value'),
                    row.getAttribute('data-order') || ''
                );
            });
        }

        var watched = ['min_value', 'max_value', 'numeric_value', 'grade_label', 'scale_name', 'sort_order', 'is_active'];
        function onFieldChange(event) {
            var target = event.target;
            if (!target || !target.getAttribute) { return; }
            var name = target.getAttribute('name');
            if (watched.indexOf(name) === -1) { return; }

            var row = target.closest ? target.closest('.gs-row') : null;
            if (row) {
                syncRowData(row);
                refreshDirty(row);
                if (name === 'is_active') {
                    row.setAttribute('data-status', target.checked ? 'active' : 'inactive');
                    var text = row.querySelector('.gs-switch__text');
                    if (text) { text.textContent = target.checked ? 'مفعّل' : 'غير مفعّل'; }
                    applyFilters();
                }
            }
            updatePreviews();
            updateConflictPreview();
        }
        page.addEventListener('input', onFieldChange);
        page.addEventListener('change', onFieldChange);
        initDirtyTracking();
        updatePreviews();
        applyFilters();
        updateConflictPreview();

        /* ---------- UX helpers: dirty tracking + conflict preview + save all ---------- */
        function fieldValue(row, name) {
            var input = row.querySelector('input[name="' + name + '"]');
            if (!input) { return ''; }
            return name === 'is_active' ? (input.checked ? '1' : '0') : input.value;
        }

        function snapshotRow(row) {
            var snap = {};
            dirtyFields.forEach(function (name) { snap[name] = fieldValue(row, name); });
            return snap;
        }

        function snapshotsEqual(a, b) {
            return dirtyFields.every(function (name) { return String(a[name]) === String(b[name]); });
        }

        function initDirtyTracking() {
            rows.forEach(function (row) { row.__gsOriginal = snapshotRow(row); });
        }

        function refreshDirty(row) {
            if (!row || !row.__gsOriginal) { return; }
            var dirty = !snapshotsEqual(snapshotRow(row), row.__gsOriginal);
            row.classList.toggle('gs-row--dirty', dirty);
            var badge = row.querySelector('[data-role="dirty"]');
            if (badge) { badge.classList.toggle('gs-hidden', !dirty); }
            var label = row.querySelector('[data-role="saveLabel"]');
            if (label) { label.textContent = dirty ? 'حفظ التعديلات' : 'حفظ'; }
            var notice = document.getElementById('gsDirtyNotice');
            var text = document.getElementById('gsDirtyText');
            var count = rows.filter(function (r) { return r.classList.contains('gs-row--dirty'); }).length;
            if (notice) { notice.classList.toggle('gs-hidden', count === 0); }
            if (text && count > 0) {
                var phrase = count === 1 ? 'تعديل واحد غير محفوظ. احفظه أولاً'
                    : count === 2 ? 'تعديلان غير محفوظان. احفظهما أولاً'
                    : count + ' تعديلات غير محفوظة. احفظها أولاً';
                text.textContent = 'لديك ' + phrase + ' قبل إضافة تقدير جديد.';
            }
            if (count === 0) {
                var blocked = document.getElementById('gsAddBlocked');
                if (blocked) { blocked.classList.add('gs-hidden'); }
            }
        }

        function savedMin(row) { return parseFloat(row.getAttribute('data-saved-min')); }
        function savedMax(row) { return parseFloat(row.getAttribute('data-saved-max')); }

        function conflictingRows(minVal, maxVal) {
            if (isNaN(minVal) || isNaN(maxVal) || minVal > maxVal) { return []; }
            return rows.filter(function (row) {
                return savedMin(row) <= maxVal && savedMax(row) >= minVal;
            });
        }

        function updateConflictPreview() {
            var hint = document.getElementById('gsAddHint');
            if (!hint) { return; }
            var minEl = document.getElementById('min_value');
            var maxEl = document.getElementById('max_value');
            var a = minEl ? minEl.value : '';
            var b = maxEl ? maxEl.value : '';
            var hits = (a !== '' && b !== '') ? conflictingRows(parseFloat(a), parseFloat(b)) : [];
            if (!hits.length) { hint.classList.add('gs-hidden'); hint.textContent = ''; return; }
            var names = hits.map(function (row) {
                return (row.getAttribute('data-label') || '') + ' (' + fmt(savedMin(row)) + ' – ' + fmt(savedMax(row)) + ')';
            }).join('، ');
            var dirtyHit = hits.some(function (row) { return row.classList.contains('gs-row--dirty'); });
            hint.textContent = 'يتعارض مع: ' + names + ' — ' +
                (dirtyHit ? 'احفظ تعديلاته أولاً ثم أعد الإضافة.' : 'غيّر النطاق أو عدّل التقدير المتعارض قبل الإضافة.');
            hint.classList.remove('gs-hidden');
        }

        var addForm = document.getElementById('gsAddForm');
        if (addForm) {
            addForm.addEventListener('submit', function (event) {
                var blocked = document.getElementById('gsAddBlocked');
                if (blocked) { blocked.classList.add('gs-hidden'); }
                var dirtyCount = rows.filter(function (row) { return row.classList.contains('gs-row--dirty'); }).length;
                if (dirtyCount > 0) {
                    event.preventDefault();
                    if (blocked) {
                        blocked.textContent = 'لا يمكن الإضافة الآن: لديك تعديلات غير محفوظة. احفظها أولاً (زر «حفظ» في الصف أو «حفظ كل التعديلات»).';
                        blocked.classList.remove('gs-hidden');
                    }
                    var notice = document.getElementById('gsDirtyNotice');
                    if (notice && typeof notice.scrollIntoView === 'function') { notice.scrollIntoView({ block: 'center' }); }
                    return;
                }
                var minEl = document.getElementById('min_value');
                var maxEl = document.getElementById('max_value');
                var a = minEl ? minEl.value : '';
                var b = maxEl ? maxEl.value : '';
                if (a !== '' && b !== '' && conflictingRows(parseFloat(a), parseFloat(b)).length) {
                    event.preventDefault();
                    updateConflictPreview();
                    var hint = document.getElementById('gsAddHint');
                    if (hint && typeof hint.scrollIntoView === 'function') { hint.scrollIntoView({ block: 'center' }); }
                }
            });
        }

        var saveAllBtn = document.getElementById('gsSaveAll');
        if (saveAllBtn) {
            saveAllBtn.addEventListener('click', function () {
                var dirtyRows = rows.filter(function (row) { return row.classList.contains('gs-row--dirty'); });
                if (!dirtyRows.length) { return; }
                var original = saveAllBtn.innerHTML;
                saveAllBtn.disabled = true;
                saveAllBtn.textContent = 'جارٍ الحفظ...';
                var tasks = dirtyRows.map(function (row) {
                    var field = row.querySelector('form[id^="update-"] input[name="scale_name"]');
                    var formId = field ? field.getAttribute('form') : null;
                    var form = formId ? document.getElementById(formId) : null;
                    if (!form) { return Promise.resolve(false); }
                    return fetch(form.getAttribute('action'), {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin'
                    }).then(function (response) {
                        return response.text().then(function (html) {
                            return response.ok && html.indexOf('تم تحديث درجة التقدير.') !== -1;
                        });
                    }).catch(function () { return false; });
                });
                Promise.all(tasks).then(function (results) {
                    if (results.every(Boolean)) { window.location.reload(); return; }
                    saveAllBtn.disabled = false;
                    saveAllBtn.innerHTML = original;
                    var notice = document.getElementById('gsDirtyNotice');
                    var text = document.getElementById('gsDirtyText');
                    if (notice) { notice.classList.add('is-error'); notice.classList.remove('gs-hidden'); }
                    if (text) { text.textContent = 'تعذر حفظ بعض التعديلات. راجع الرسائل وحاول مرة أخرى.'; }
                });
            });
        }

        /* ---------- Delete modal: نفس الفورم المخفي، بلا confirm() ---------- */
        var modal = document.getElementById('gsDeleteModal');
        var dialog = modal ? modal.querySelector('.gs-modal__dialog') : null;
        var nameLabel = document.getElementById('gsDeleteName');
        var scaleLabel = document.getElementById('gsDeleteScale');
        var lastWarning = document.getElementById('gsDeleteLastWarning');
        var cancelBtn = document.getElementById('gsDeleteCancel');
        var confirmBtn = document.getElementById('gsDeleteConfirm');
        var lastFocused = null;
        var activeFormId = null;

        function closeModal() {
            if (!modal) { return; }
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            activeFormId = null;
            if (lastFocused && typeof lastFocused.focus === 'function') { lastFocused.focus(); }
        }

        function openModal(button) {
            if (!modal || !dialog) { return; }
            lastFocused = button;
            activeFormId = button.getAttribute('form') || ('delete-' + (button.getAttribute('data-id') || ''));
            if (nameLabel) { nameLabel.textContent = button.getAttribute('data-name') || ''; }
            if (scaleLabel) { scaleLabel.textContent = 'السلم: ' + gsDisplayName; }
            if (lastWarning) { lastWarning.classList.toggle('gs-hidden', rows.length > 1); }
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            if (cancelBtn && typeof cancelBtn.focus === 'function') { cancelBtn.focus(); }
        }

        document.addEventListener('click', function (event) {
            var trigger = event.target && event.target.closest ? event.target.closest('.gs-delete') : null;
            if (trigger) {
                event.preventDefault();
                openModal(trigger);
                return;
            }
            if (event.target === modal) { closeModal(); }
        });

        if (cancelBtn) { cancelBtn.addEventListener('click', closeModal); }
        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                if (!activeFormId) { return; }
                var form = document.getElementById(activeFormId);
                if (form) { form.submit(); }
            });
        }

        document.addEventListener('keydown', function (event) {
            if (!modal || !modal.classList.contains('is-open')) { return; }
            if (event.key === 'Escape') { closeModal(); return; }
            if (event.key === 'Tab' && dialog) {
                var focusables = Array.prototype.slice.call(dialog.querySelectorAll('button:not([disabled]), [href], input:not([disabled])'));
                if (!focusables.length) { return; }
                var first = focusables[0];
                var last = focusables[focusables.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        });
    });
})();
