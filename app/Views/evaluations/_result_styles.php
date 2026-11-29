<style>
/* CD-043-EVAL-DOC-RESULT-V1.0 — بطاقة نتيجة التقييم بنفس هوية الوثيقة الرسمية */
.badge-weak{ background:#fef2f2; color:#991b1b; border-color:#fecaca;}
.ev-result-section{ margin-bottom:16px; break-inside:avoid; }
.ev-result-card{
    background:linear-gradient(135deg,#fffbf3 0%,#fff 70%);
    border:2px solid var(--gold); border-radius:10px; overflow:hidden;
    box-shadow:0 8px 24px rgba(197,168,128,.16);
}
.ev-result-grid{ display:grid; grid-template-columns:1fr 1fr; }
.ev-result-card--single .ev-result-grid{ grid-template-columns:1fr; }
.ev-result-cell{ padding:14px 16px; text-align:center; }
.ev-result-cell + .ev-result-cell{ border-right:1px dashed var(--gold-light); }
.ev-result-label{
    display:flex; align-items:center; justify-content:center; gap:6px;
    margin-bottom:7px; font-size:10.5px; font-weight:800;
    color:var(--muted); letter-spacing:.4px;
}
.ev-result-label i{ color:var(--gold); }
.ev-result-value{ font-size:24px; font-weight:800; color:var(--navy); line-height:1.25; }
.ev-result-unit{ margin-right:3px; font-size:12px; font-weight:700; color:var(--muted); }
.ev-result-badge{ min-width:118px; padding:8px 18px; border-radius:999px; font-size:15px; font-weight:800; }
.ev-result-sub{ margin-top:7px; font-size:10px; font-weight:700; color:var(--muted); }
@media print{
    .ev-result-card{ box-shadow:none; }
    .ev-result-section, .ev-result-card{ break-inside:avoid; }
}
</style>
