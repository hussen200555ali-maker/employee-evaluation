<style>
/* CD-043-EVAL-DOC-RESULT (compact) */
.badge-weak{ background:#fef2f2; color:#991b1b; border-color:#fecaca;}
.ev-result-section{ margin-bottom:8px; break-inside:avoid; }
.ev-result-card{
    background:linear-gradient(135deg,#fffbf3 0%,#fff 70%);
    border:1.5px solid var(--gold); border-radius:8px; overflow:hidden;
}
.ev-result-grid{ display:grid; grid-template-columns:1fr 1fr; align-items:stretch; }
.ev-result-card--single .ev-result-grid{ grid-template-columns:1fr; }
.ev-result-cell{ padding:6px 10px; text-align:center; display:flex; align-items:center; justify-content:center; gap:8px; flex-wrap:wrap; min-height:0; }
.ev-result-cell + .ev-result-cell{ border-right:1px dashed var(--gold-light); }
.ev-result-label{
    display:inline-flex; align-items:center; gap:5px;
    margin:0; font-size:10px; font-weight:800;
    color:var(--muted); white-space:nowrap;
}
.ev-result-label i{ color:var(--gold); font-size:10px; }
.ev-result-value{ font-size:17px; font-weight:800; color:var(--navy); line-height:1.1; display:inline-flex; align-items:baseline; gap:2px; }
.ev-result-unit{ font-size:10px; font-weight:700; color:var(--muted); }
.ev-result-badge{ min-width:70px; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:800; display:inline-block; }
.ev-result-sub{ font-size:9px; font-weight:700; color:var(--muted); margin:0; }
@media print{
    .ev-result-card{ box-shadow:none; }
    .ev-result-section, .ev-result-card{ break-inside:avoid; }
}
</style>
