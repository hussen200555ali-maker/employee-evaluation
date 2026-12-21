<style>
@import url('https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700;800&display=swap');
:root{ --navy:#0f2a44; --navy-light:#1e3a5f; --gold:#c5a880; --gold-light:#e8d5b5; --bg:#f4f5f7; --card:#ffffff; --border:#d6d9e0; --border-light:#e8eaed; --text:#1a2332; --muted:#6b7280; --accent:#0f766e; }
*{font-family:'Tajawal','Amiri',serif;}
.a4-container{ background:var(--bg); padding:24px 0 36px;}
.a4-page{ display: flex; flex-direction: column; background:var(--card); width:210mm; min-height:285mm; margin:0 auto; box-shadow:0 12px 48px rgba(15,42,68,.12), 0 2px 12px rgba(0,0,0,.06); border-radius:3px; overflow:hidden; position:relative; }
.doc-body{ flex: 1 1 auto; }
.doc-footer{ margin-top: auto; }
.a4-page::before{ content:''; position:absolute; top:0; left:0; right:0; height:4px; background: linear-gradient(90deg, var(--navy) 0%, var(--gold) 50%, var(--navy) 100%);}
.doc-header{ background: linear-gradient(180deg, #fafbfc 0%, #ffffff 100%); border-bottom:1px solid var(--border); padding:18px 22px 16px; display:flex; justify-content:space-between; align-items:flex-start; gap:16px;}
.header-emblem{ width:52px; height:52px; border:1.5px solid var(--gold); border-radius:50%; display:flex; align-items:center; justify-content:center; background:#fff; flex-shrink:0;}
.header-emblem i{ font-size:22px; color:var(--navy);}
.header-titles{ flex:1; text-align:center; padding:0 12px;}
.header-titles .company{ font-size:11px; color:var(--muted); margin:1px 0 6px;}
.header-titles .basmala{ font-family:'Amiri',serif; font-size:13px; color:#2d3a4f; margin:0; font-style:italic;}
.header-titles .doc-title{ font-size:17px; font-weight:800; color:var(--navy); margin:6px 0 0; letter-spacing:.3px; position:relative; display:inline-block; padding-bottom:6px;}
.header-titles .doc-title::after{ content:''; position:absolute; bottom:0; left:15%; right:15%; height:2.5px; background: linear-gradient(90deg, transparent, var(--gold), transparent); border-radius:2px;}
.header-meta{ min-width:155px; text-align:right; font-size:10.5px; line-height:1.65; color:#334155; background:#f8fafc; border:1px solid var(--border-light); border-radius:8px; padding:8px 10px;}
.header-meta p{ margin:1px 0;}
.header-meta strong{ color:var(--navy); font-weight:700;}
.doc-body{ padding:18px 22px 10px;}
.section{ margin-bottom:10px;}
.section-head{ display:flex; align-items:center; gap:10px; margin-bottom:6px; padding-bottom:4px; border-bottom:2px solid var(--navy);}
.section-num{ width:28px; height:28px; background:var(--navy); color:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:800; flex-shrink:0;}
.section-head h2{ margin:0; font-size:13.5px; font-weight:800; color:var(--navy); letter-spacing:.2px;}
.section-head .line{ flex:1; height:1px; background:var(--border-light); margin-right:8px;}
.info-card{ background:linear-gradient(135deg,#fffbf3 0%,#fff 65%); border:2px solid #c5a880; border-radius:10px; overflow:hidden; box-shadow:0 8px 24px rgba(197,168,128,.18); position:relative; }
.info-grid{ display:grid; grid-template-columns:repeat(3,1fr); }
.info-cell{ padding:10px 14px; display:flex; flex-direction:column; gap:3px; border-bottom:1px solid #f1f3f5; border-left:1px solid #f1f3f5; }
.info-cell:nth-child(3n){ border-left:none;}
.info-cell:nth-last-child(-n+3){ border-bottom:none;}
.info-cell label{ font-size:10px; font-weight:700; color:var(--muted); letter-spacing:.3px; text-transform:uppercase; display:flex; align-items:center; gap:5px; justify-content:center;}
.info-cell label i{ color:var(--gold); font-size:10px;}
.info-cell span{ font-size:13px; font-weight:600; color:var(--text); text-align:center; display:block; width:100%;}
.info-cell span.empty{ color:#9ca3b8; font-weight:400; font-style:italic;}
.criterion-card{ background:#fff; border:1px solid var(--border); border-radius:10px; overflow:hidden; margin-bottom:12px; box-shadow:0 1px 3px rgba(15,42,68,.04);}
.criterion-head{ background:var(--navy); color:#fff; padding:7px 10px; display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid var(--gold);}
.criterion-head h3{ margin:0; font-size:12px; font-weight:800; color:#ffffff !important; display:flex; align-items:center; gap:7px; letter-spacing:.2px; text-shadow:0 1px 2px rgba(0,0,0,.25);}
.criterion-head h3 i{ color:var(--gold); font-size:12px; background:rgba(255,255,255,.12); width:24px; height:24px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center;}
.criterion-head .count{ background:#fff; color:var(--navy); border:none; border-radius:20px; padding:3px 10px; font-size:11px; font-weight:800; box-shadow:0 1px 3px rgba(0,0,0,.15);}
.eval-table{ width:100%; border-collapse:collapse; font-size:11px; border:1px solid var(--border); border-radius:8px; overflow:hidden;}
.eval-table thead th{ background:#f8f9fb; color:var(--navy); font-weight:700; font-size:10px; padding:5px 8px; text-align:center; border:1px solid var(--border); letter-spacing:.3px;}
.eval-table thead th:first-child{ text-align:right; padding-right:14px;}
.eval-table tbody td{ padding:5px 8px; border:1px solid #e8eaed; vertical-align:middle;}
.eval-table tbody tr:last-child td{ border-bottom:1px solid #e8eaed;}
.eval-table tbody td:first-child{ color:#1e293b; font-weight:500; font-size:11px;}
.eval-table tbody td:nth-child(2){ text-align:center; width:22%;}
.eval-table tbody td.text-plain{ text-align:right; white-space:normal; line-height:1.55; font-size:11px; color:#1a2332; font-weight:500; width:68%;}
.eval-table thead th.desc-th{ text-align:right; padding-left:14px;}
.cell-plain{ display:block; padding:2px 0; }
.eval-table tbody td:last-child{ color:#64748b; font-size:10.5px; text-align:center;}
.badge{ display:inline-block; min-width:58px; padding:3px 8px; border-radius:20px; font-size:10.5px; font-weight:700; text-align:center; border:1px solid;}
.badge-excellent{ background:#ecfdf5; color:#065f46; border-color:#a7f3d0;}
.badge-good{ background:#eff6ff; color:#1e40af; border-color:#bfdbfe;}
.badge-average{ background:#fef3c7; color:#92400e; border-color:#fde68a;}
.badge-na{ background:#f8fafc; color:#94a3b8; border-color:#e2e8f0;}
.eval-type-badge{ display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; font-size:11.5px; font-weight:800; border:1px solid; vertical-align:middle; }
.eval-type-annual{ background:#ecfdf5; color:#065f46; border-color:#a7f3d0; }
.eval-type-course{ background:#eff6ff; color:#1e40af; border-color:#bfdbfe; }
.eval-type-workshop{ background:#f5f3ff; color:#5b21b6; border-color:#ddd6fe; }
.eval-type-skill{ background:#fff7ed; color:#9a3412; border-color:#fed7aa; }
.eval-type-periodic{ background:#fefce8; color:#854d0e; border-color:#fef08a; }
.program-card{ background:linear-gradient(135deg,#fffbf3 0%,#fff 70%); border:2px solid #c5a880; border-radius:10px; overflow:hidden; }
.program-card-head{ background:linear-gradient(135deg,#0f2a44 0%,#1e3a5f 100%); color:#fff; padding:7px 12px; display:flex; justify-content:space-between; align-items:center; }
.program-card-head h3{ margin:0; font-size:12px; font-weight:800; color:#fff !important; display:flex; align-items:center; gap:8px; }
.program-card-head h3 i{ color:#c5a880; }
.program-status{ background:#c5a880; color:#0f2a44; border-radius:20px; padding:3px 10px; font-size:10.5px; font-weight:800; }
.program-grid{ display:grid; grid-template-columns:repeat(3,1fr); gap:0; }
.program-cell{ padding:6px 10px; display:flex; flex-direction:column; gap:3px; border-bottom:1px solid #f1f3f5; border-left:1px solid #f1f3f5; }
.program-cell:nth-child(3n){ border-left:none; }
.program-cell label{ font-size:9.5px; font-weight:700; color:#6b7280; letter-spacing:.4px; text-transform:uppercase; display:flex; align-items:center; gap:5px; justify-content:center; }
.program-cell label i{ color:#c5a880; font-size:10px; }
.program-cell span{ font-size:11.5px; font-weight:600; color:#1a2332; text-align:center; display:block; width:100%; }
.program-cell span.empty{ color:#9ca3b8; font-weight:400; font-style:italic; }
.program-foot{ padding:10px 14px; background:#fef9ec; border-top:1px solid #f1e5cc; text-align:center; }
.program-foot a{ color:#0f2a44; font-weight:800; font-size:12px; text-decoration:none; }
.program-foot a:hover{ color:#92400e; text-decoration:underline; }
.evaluator-card{ background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); border:1px solid var(--border); border-radius:8px; padding:5px 6px; display:grid; grid-template-columns:repeat(3,1fr); gap:4px; position:relative; overflow:hidden; break-inside:auto; page-break-inside:auto;}
.evaluator-card::before{ content:''; position:absolute; top:0; left:0; right:0; height:3px; background: linear-gradient(90deg, var(--navy), var(--gold), var(--navy));}
.eval-person{ text-align:center; padding:3px 4px; background:#fff; border:1px solid var(--border-light); border-radius:6px;}
.eval-person .lbl{ font-size:8.5px; font-weight:700; color:var(--muted); letter-spacing:.2px; margin-bottom:1px; display:flex; align-items:center; justify-content:center; gap:3px;}
.eval-person .lbl i{ color:var(--gold); font-size:10px;}
.eval-person .val{ font-size:11px; font-weight:700; color:var(--navy);}
.signature-area{ display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-top:8px; padding-top:8px; border-top:1px dashed #d6d9e0; break-inside:auto; page-break-inside:auto;}
.sig-box{ text-align:center; padding:4px 6px 4px; border:1px dashed #d6d9e0; border-radius:8px; background:#fafbfc; min-height:54px; display:flex; flex-direction:column; justify-content:flex-end;}
.sig-line{ width:100%; height:1px; background:var(--navy); margin:8px auto 4px; position:relative;}
.sig-line::after{ content:'✦'; position:absolute; left:50%; top:50%; transform:translate(-50%,-50%); background:#fafbfc; padding:0 6px; color:var(--gold); font-size:8px;}
.sig-label{ font-size:10.5px; font-weight:700; color:var(--navy);}
.sig-sub{ font-size:10px; color:var(--muted); min-height:1.2em;}
.doc-footer{ background:#f8f9fb; border-top:1px solid var(--border); padding:8px 18px; display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:10px; font-size:10px; color:var(--muted);}
.doc-footer .foot-center{text-align:center;font-weight:700;color:#475569;}
.doc-footer .foot-right{text-align:left;direction:ltr;unicode-bidi:embed;}
.doc-footer .left{ display:flex; align-items:center; gap:6px;}
.doc-footer .dot{ width:4px; height:4px; background:var(--gold); border-radius:50%;}
@media print{ .page-actions{display:none;} .a4-container{padding:0; background:#fff;} .a4-page{box-shadow:none; border:none; width:auto;}}
@media (max-width:700px){ .a4-page{width:96%;} .info-grid{grid-template-columns:1fr;} .evaluator-card{grid-template-columns:1fr;} .header-emblem{display:none;}}

/* Compact program info */
.program-flat{width:100%;border-collapse:collapse;table-layout:fixed;font-size:10.5px;border:1px solid #c5a880;background:#fffaf2;}
.program-flat th,.program-flat td{padding:6px 8px;border:1px solid #eadfcb;vertical-align:middle;}
.program-flat th{background:#fbf3e7;color:#6b5a3a;font-weight:700;width:11%;white-space:nowrap;text-align:right;}
.program-flat td{color:#1f2937;font-weight:600;width:22%;text-align:right;background:#fffdf9;}
</style>
