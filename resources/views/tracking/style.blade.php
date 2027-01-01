<style>
.cple-shipment-tracker{--ink:#1c1a18;--line:#e9e7e4;--hot:#ff7316;--muted:#655f59;color:var(--ink);font-size:13px;line-height:1.45;overflow-wrap:anywhere;background:#fff;padding:16px;border-radius:9px}
.cple-shipment-tracker *{box-sizing:border-box}
.cple-shipment-tracker h1,.cple-shipment-tracker h2,.cple-shipment-tracker b,.cple-shipment-tracker strong,.cple-shipment-tracker dd{color:var(--ink);font-weight:800}
.cple-shipment-tracker h1{font-size:20px;letter-spacing:-.6px;margin:0 12px 0 0}
.cple-shipment-tracker h2{font-size:clamp(22px,2vw,27px);letter-spacing:-.8px;line-height:1.2;margin:7px 0 13px}
.cple-shipment-tracker a{color:#af4200;text-decoration:none;font-weight:700}
.tk-search,.tk-actions,.tk-live,.tk-between,.tk-title,.tk-cards>.tk-panel,.tk-choice{display:flex;gap:10px;align-items:center}
.tk-search{margin-bottom:15px;flex-wrap:wrap}
.cple-shipment-tracker button,.tk-actions a,.cple-shipment-tracker .tk-btn,.tk-search input,.tk-search select{display:inline-flex;align-items:center;justify-content:center;border:1px solid #e4e2df;border-radius:5px;min-height:37px;padding:7px 14px;background:#fff;font:inherit;color:var(--ink);box-shadow:0 1px 3px #27140206}
.tk-search input{flex:1;max-width:570px;min-width:150px}
.tk-search select{width:190px}
.cple-shipment-tracker button,.tk-actions a,.cple-shipment-tracker .tk-btn{cursor:pointer;font-weight:700}
.tk-search .go{background:var(--hot);border-color:var(--hot);padding-inline:24px}
.tk-actions .tk-dark{background:#1b1917;color:white;border-color:#1b1917}
.cple-shipment-tracker button:hover,.tk-actions a:hover,.cple-shipment-tracker .tk-btn:hover{border-color:#ee7300;background:#fff3e6;color:#953300}
.cple-shipment-tracker :focus-visible{outline:2px solid var(--hot);outline-offset:2px}
.tk-panel{border:1px solid var(--line);border-radius:7px;box-shadow:0 2px 7px #41250004;min-width:0;overflow:hidden}
.tk-pad,.tk-choice{padding:15px 18px}
.tk-choice{display:grid;grid-template-columns:1fr 1.5fr 1fr auto;border-top:1px solid var(--line)}
.tk-choice:hover{background:#fffbf6}
.tk-hero,.tk-detail,.cple-shipment-tracker dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
.tk-id,.tk-journey{padding:20px 22px;color:#53504e}
.tk-mode{display:inline-block;border:1px solid var(--line);color:#222;padding:1px 6px;border-radius:4px;font-size:11px;font-weight:800;margin-right:6px}
.tk-live,.tk-actions{flex-wrap:wrap}
.tk-live strong{color:#aa4000;font-size:16px;display:inline-flex;align-items:center;gap:11px}
.tk-live strong:before,.tk-rail:before{content:'';width:11px;height:11px;background:var(--hot);border-radius:50%;box-shadow:0 0 0 5px #ffebda}
.tk-actions{margin-top:16px;gap:8px}
.tk-journey{border-left:1px solid var(--line);background:#faf9f6;display:flex;flex-flow:column;justify-content:center;font-size:12px}
.tk-between,.tk-title{justify-content:space-between}
.tk-between>:last-child{text-align:right}
.tk-journey b{font-size:18px;margin-top:3px}
.tk-rail{margin:28px 17px;background:linear-gradient(to right,var(--hot) var(--progress),transparent var(--progress)),repeating-linear-gradient(to right,#dacfc5 0 3px,transparent 3px 6px);height:2px;position:relative}
.tk-rail:before,.tk-rail:after,.tk-rail i{position:absolute;top:50%;transform:translate(-50%,-50%)}
.tk-rail:before{box-shadow:none}
.tk-rail:after{content:'';left:100%;border:2px solid #c9c4bd;border-radius:50%;background:#fff;width:12px;height:12px}
.tk-rail i{left:var(--progress);width:36px;height:36px;background:#1d1917;border-radius:50%;color:white;display:grid;place-items:center;z-index:1;font-size:16px}
.tk-rail .bi-airplane-fill:before{transform:rotate(90deg)}
.tk-steps{border-top:1px solid var(--line);display:flex;padding:17px 16px 20px;overflow:auto;text-align:center}
.tk-steps>div{flex:1;min-width:98px;position:relative;color:#918c85;font-size:12px}
.tk-steps>div:not(:first-child):before{content:'';position:absolute;right:50%;top:19px;height:3px;width:100%;background:#e4e1de}
.tk-steps i{position:relative;z-index:1;display:grid;place-items:center;width:39px;height:39px;border-radius:50%;margin:0 auto 7px;border:1px solid #ddd9d2;background:#f9f8f6;font-size:16px}
.tk-steps b,.tk-steps small{display:block;font-size:inherit;color:inherit}
.tk-steps .past,.tk-steps .now{color:var(--ink)}
.tk-steps .past i,.tk-steps .past:not(:first-child):before,.tk-steps .now:not(:first-child):before{background:var(--hot);border-color:var(--hot)}
.tk-steps .now i{border-color:var(--hot);color:#c74e00;background:#fff;box-shadow:0 0 0 5px #ffeddf}
.tk-cards{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin:15px 0}
.tk-cards>.tk-panel{padding:14px;gap:12px;font-size:12px;color:var(--muted)}
.tk-cards i{flex:none;width:41px;height:41px;border-radius:9px;display:grid;place-items:center;background:#f5f4f2;font-size:16px}
.tk-cards strong{display:block;font-size:clamp(15px,1.2vw,19px);line-height:1.25;margin-top:2px}
.tk-cards .orange{background:#fff0e4;color:#c14d00}
.tk-cards .blue{background:#ecf5fc;color:#216696}
.tk-cards .green{background:#e5f7ef;color:#13673e}
.tk-cards>.tk-panel:last-child strong,.cple-shipment-tracker .emphasis{color:#ab4000}
.tk-cards>.tk-panel:last-child .green+div strong,.cple-shipment-tracker .bi-whatsapp{color:#11784c}
.tk-detail{gap:15px;margin-bottom:15px}
.tk-title{border-bottom:1px solid #f1efed;min-height:44px;padding:9px 17px}
.tk-title b{font-size:14px}
.tk-title .tk-btn{padding:5px 10px;min-height:30px}
.cple-shipment-tracker dl{margin:0;padding:15px 18px 19px;gap:14px 24px}
.cple-shipment-tracker dt{color:var(--muted);font-size:12px;font-weight:500}
.cple-shipment-tracker dd{margin:3px 0 0}
.cple-shipment-tracker .missing{color:#88837e}
.tk-history{padding:15px 18px;max-height:350px;overflow:auto}
.tk-event{position:relative;padding:0 0 19px 23px}
.tk-event:not(:last-child):before{content:'';position:absolute;top:8px;bottom:-5px;left:5px;border-left:2px solid var(--line)}
.tk-event:after{content:'';position:absolute;left:0;top:4px;background:#fff;border:2px solid #d5cfc9;border-radius:50%;width:12px;height:12px}
.tk-event.latest:after{border-color:var(--hot);background:var(--hot)}
.tk-event .tk-between{margin-bottom:5px}
.tk-event small,.tk-event span{font-size:12px;color:var(--muted)}
.tk-event small{display:block;margin-top:7px}
.tk-event.waiting,.tk-event.waiting b{color:#847e76}
@media(max-width:1190px){.tk-cards{grid-template-columns:repeat(3,minmax(0,1fr))}.tk-actions a,.tk-actions button{padding:6px 9px}}
@media(max-width:860px){.tk-hero,.tk-detail{grid-template-columns:1fr}.tk-journey{border-top:1px solid var(--line);border-left:0}.tk-search .tk-heading{width:100%}.tk-choice{grid-template-columns:1fr 1fr}.tk-search input{max-width:none}}
@media(max-width:600px){.cple-shipment-tracker{padding:8px;font-size:12px}.tk-search{display:grid;grid-template-columns:1fr auto}.tk-search .tk-heading,.tk-search select{grid-column:1/-1}.tk-search select,.tk-search input{min-width:0;width:100%;font-size:16px}.tk-id,.tk-journey,.tk-cards>.tk-panel{padding:12px}.tk-cards{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}.tk-cards i{height:29px;width:29px}.tk-cards>.tk-panel{gap:6px;padding:9px}.tk-cards strong{font-size:14px}.cple-shipment-tracker dl{gap:12px;padding:12px}.tk-steps{padding-inline:2px}.tk-steps>div{min-width:91px}.tk-between{gap:5px}}
</style>
