<style>
.page-content:has(#at){background:#fff;padding:20px clamp(14px,2vw,36px)}
#at{color:#232323;font-size:14px;line-height:1.45;--line:#dededb;--brown:#904008;--green:#146544;--orange:#ff7415;font-variant-numeric:tabular-nums;min-width:0;flex:1 0 auto}
#at .at-head,#at .at-actions,#at .at-calendar,#at .at-filter,#at .at-tabs,#at .at-identity,#at .at-scans,#at summary{display:flex;align-items:center;gap:10px}
#at .at-head,#at .at-filter{justify-content:space-between;flex-wrap:wrap}
#at .at-head{margin-bottom:16px}
#at h1,#at h2{font-size:23px;line-height:1.25;font-weight:700;margin:0 0 5px;letter-spacing:-.5px}
#at .at-sub,#at footer,#at small,#at .at-scans{color:#66645f;font-size:13px}
#at .at-actions,#at .at-scans{flex-wrap:wrap}
#at .at-btn{display:inline-flex;align-items:center;justify-content:center;min-height:39px;padding:8px 15px;border:1px solid #d6d5d1;background:white;color:#262522;border-radius:5px;white-space:nowrap;font:inherit;font-weight:600;text-decoration:none;box-shadow:0 1px 2px #00000006}
#at .at-btn:hover{border-color:#d67630;background:#fff8f1}
#at .at-orange{background:var(--orange);border-color:var(--orange);padding-inline:22px;color:#291301}
#at .at-orange:hover{background:#ff873b}
#at .at-calendar .at-btn{padding:7px 11px}
#at .at-calendar input{min-width:167px}
#at .at-stats{display:flex;border:1px solid var(--line);border-radius:8px;background:white;margin-bottom:13px}
#at .at-stats>div{flex:1 1 0;padding:12px 20px;color:#57554f;font-size:13px}
#at .at-stats>div+div{border-left:1px solid var(--line)}
#at strong{display:block;color:#222;font-size:24px;line-height:1.2;margin-top:5px}
#at .at-stats>div:nth-child(2) strong{color:var(--green)}
#at .at-stats>div:nth-child(3) strong,#at .at-missing{color:var(--brown)}
#at .at-stats>div:nth-child(5) strong{color:#686868}
#at .at-note{background:#fff9e8;color:#70500d;border:1px solid #efdfab;border-radius:7px;padding:11px 16px;margin-bottom:10px}
#at summary{cursor:pointer;list-style:none}
#at summary::-webkit-details-marker{display:none}
#at .at-note>div{margin:9px 0}
#at .at-view{margin-left:auto}
#at .at-filter{margin:9px 0}
#at .at-tabs{overflow:auto;gap:clamp(12px,2vw,30px)}
#at .at-tabs button,#at .at-link{border:0;background:none;padding:0;color:var(--brown);font:inherit;white-space:nowrap;text-decoration:none;font-weight:700}
#at .at-tabs button{color:#54534f;font-weight:500;padding:10px 0;border-bottom:3px solid transparent}
#at .at-tabs [aria-pressed=true]{color:var(--brown);border-color:#e07825;font-weight:700}
#at .at-link:hover{text-decoration:underline}
#at #at-search{width:min(285px,100%);font-weight:400;text-align:left}
#at .at-scroll{overflow:auto;border:1px solid var(--line);border-radius:8px;max-height:68vh}
#at table{width:100%;border-spacing:0;border-collapse:separate;white-space:nowrap;text-align:left;font:inherit}
#at th,#at td{padding:10px 14px;border:0;border-right:1px solid #eae9e6;border-bottom:1px solid var(--line);vertical-align:middle}
#at th{background:#f7f6f4;font-weight:600;color:#44423f;position:sticky;top:0;z-index:2;font-size:13px;padding-block:12px}
#at th:last-child,#at td:last-child{border-right:0}
#at td{background:white;height:58px}
#at tr:hover td{background:#fffbf6}
#at th:first-child{width:17%;left:0;z-index:3}
#at td:first-child{position:sticky;left:0;z-index:1}
#at th:nth-child(6){width:37%}
#at .at-avatar{display:grid;place-items:center;width:35px;height:35px;border-radius:50%;background:#f3f2ef;color:#534e46;font-size:12px;font-weight:700;flex:none}
#at small{display:block;font-size:12px;margin-top:2px}
#at .at-badge,#at .at-scans span{border-radius:4px;background:#f5f4f1;padding:4px 8px;font-size:12px;color:#373633}
#at .at-badge{font-weight:700}
#at [data-status="On time"] .at-badge{color:var(--green);background:#e6f5ec}
#at [data-status="Late"] .at-badge{color:var(--brown);background:#fff0e3}
#at [data-status="Not counted"] .at-badge{background:none;color:#73716c}
#at .at-scans{gap:5px;min-width:160px}
#at td .at-btn{font-size:12px;min-height:33px;padding:6px 10px}
#at footer{padding:12px 0}
#at dialog{border:none;border-radius:12px;width:min(920px,96vw);max-height:88vh;padding:22px;color:inherit}
#at dialog::backdrop{background:#17120c60}
#at dialog>.at-head{position:sticky;top:-22px;background:white;z-index:2;padding-block:10px}
#at dialog input{scroll-margin:90px}
#at [hidden]{display:none!important}
@media(max-width:800px){
#at .at-stats>div{padding:9px 6px;font-size:11px}
#at strong{font-size:19px}
#at .at-stats span{display:block;min-height:32px}
#at .at-actions,#at .at-filter,#at .at-tabs,#at #at-search{width:100%}
#at .at-calendar{width:100%}
#at .at-calendar input{flex:1}
#at .at-actions{gap:6px}
#at .at-actions>.at-btn{flex:auto;padding-inline:7px;font-size:12px}
#at td,#at th{padding:8px;font-size:12px}
#at .at-identity{white-space:normal;width:116px}
#at .at-avatar{display:none}
#at small{font-size:10px}
#at .at-tabs{font-size:12px}
#at .at-filter{gap:6px}
#at .at-scroll{max-height:64vh}
}
</style>