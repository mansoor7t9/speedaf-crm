<style>
.hr{--accent:#ff790e;color:#142c41;font-size:14px;max-width:1480px;margin:auto;padding-bottom:48px}
.hr h1,.hr h2,.hr strong{font-weight:800;color:#122b41}
.hr h1{font-size:clamp(23px,2vw,32px);letter-spacing:-.04em;margin:5px 0}
.hr h2{font-size:17px;letter-spacing:-.025em;margin-bottom:14px}
.hr small,.hr .muted{font-size:12px;color:#63768a;display:block;line-height:1.6}
.hr .eyebrow{font-size:10px;color:#ae4700;font-weight:800;text-transform:uppercase;letter-spacing:.15em}
.hr .line,.hr .tools{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.hr .line{justify-content:space-between;margin-bottom:12px}
.hr .tools{margin:12px 0}
.hr .box,.hr .stat{background:white;border:1px solid #dee6ed;border-radius:15px;padding:20px;box-shadow:0 4px 13px #0f304306;min-width:0}
.hr .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:18px 0}
.hr .stat strong{display:block;font-size:clamp(17px,1.6vw,26px);margin:7px 0;letter-spacing:-.04em;overflow-wrap:anywhere}
.hr .dark{background:#102e44;color:white;border-color:#102e44}
.hr .dark strong,.hr .dark h2{color:white}
.hr .dark small{color:#cadbe6}
.hr .stat.dark strong,.hr .net strong{color:#ff9c48}
.hr .act,.hr .plain{font-size:13px;display:inline-flex;gap:7px;align-items:center;padding:10px 14px;border-radius:9px;background:white;color:#153348;border:1px solid #d6e0e8;cursor:pointer;text-decoration:none;font-weight:700}
.hr .act{background:var(--accent);border-color:var(--accent);color:#201709}
.hr .plain:hover,.hr .act:hover{border-color:#e56c00;box-shadow:0 2px 8px #f5740029}
.hr input:not([type=checkbox]),.hr select,.hr textarea{border:1px solid #d4dfea;border-radius:8px;padding:10px 12px;color:#142f45;max-width:100%;background:#f8fafc;min-width:0;font-size:14px}
.hr :focus-visible{outline:2px solid #fb8728}
.hr .scroll{overflow-x:auto}
.hr table{width:100%;font-size:13px;white-space:nowrap}
.hr td,.hr th{padding:14px 12px;border-bottom:1px solid #edf1f6;text-align:right}
.hr tr:hover td{background:#fffaf6}
.hr td:first-child,.hr th:first-child{text-align:left}
.hr th{font-size:11px;background:#f3f7fa;letter-spacing:.03em;color:#50637a}
.hr .tag{background:#eef2f7;padding:5px 9px;font-size:11px;border-radius:7px;color:#465871;font-weight:800;text-transform:capitalize;white-space:nowrap}
.hr .draft,.hr .pending{background:#fff0dc;color:#9c5000}
.hr .approved{background:#e4efff;color:#175699}
.hr .paid{background:#dcf8ef;color:#096449}
.hr .split{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(285px,1fr);gap:18px;align-items:start}
.hr .fields{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin:14px 0}
.hr .fields label{font-size:12px;font-weight:700}
.hr .fields input,.hr textarea,.hr .payform input:not([type=checkbox]){display:block;margin-top:6px;width:100%}
.hr .box+.box{margin-top:16px}
.hr .net{border-top:1px solid #ffffff44;padding-top:15px;font-size:18px}
.hr .net strong{font-size:24px}
.hr .payform label{margin-bottom:12px;display:block;font-size:13px}
.hr .notes{white-space:pre-wrap;overflow-wrap:anywhere}
.hr details{padding:10px 0;border-top:1px solid #eee}
.hr summary{cursor:pointer}
@media(max-width:950px){.hr .stats{grid-template-columns:1fr 1fr}.hr .split{grid-template-columns:1fr}}
@media(max-width:575px){.hr .box,.hr .stat{padding:13px}.hr .stats{gap:8px}.hr .tools>*{max-width:100%}.hr .fields{grid-template-columns:1fr}.hr .tools input,.hr .tools select{width:100%}}
</style>
@if($errors->any())
<div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
