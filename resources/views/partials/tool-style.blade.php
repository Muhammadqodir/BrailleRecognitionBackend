{{-- Shared look of the two translator pages: the tool card with its two panes, the app card and the text below. --}}
<style>
/* One gap between all sections: each ends with it and starts with nothing. The landing page's section padding. */
:root{--gap:110px}
@media(max-width:600px){:root{--gap:76px}}
.page-body,.info .block,.tips-sec{padding-bottom:var(--gap)}
/* Every block is as wide as the landing page's: the whole .wrap. */
.page-body .card.tool,.page-body .card.scan{max-width:none}
.tool{padding:22px}
.bar{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:18px}
.bar select{appearance:none;-webkit-appearance:none;height:46px;padding:0 44px 0 16px;border-radius:14px;border:1px solid var(--line);background:var(--field) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2355687A' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 14px center/18px;color:var(--ink);font:inherit;font-size:15px;font-weight:500;cursor:pointer;max-width:100%}
.seg{display:inline-flex;padding:4px;border-radius:14px;background:var(--alt);gap:4px}
.seg button{height:38px;padding:0 16px;border:0;border-radius:10px;background:transparent;color:var(--muted);font:inherit;font-size:15px;font-weight:600;cursor:pointer}
.seg button[aria-pressed="true"]{background:var(--surface);color:var(--ink);box-shadow:0 1px 4px rgba(0,0,0,.12)}
.panes{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.pane{position:relative;border-radius:18px;background:var(--field);box-shadow:inset 0 0 0 1px var(--line);display:flex;flex-direction:column;min-height:260px}
.pane.out{background:var(--alt);box-shadow:none}
.pane>label,.pane .lab{display:block;padding:14px 18px 0;font-size:13px;font-weight:600;color:var(--muted);letter-spacing:.02em;text-transform:uppercase}
.pane:focus-within{box-shadow:inset 0 0 0 2px var(--brand)}
.pane.out:focus-within{box-shadow:none}
.braille-font{font-family:"Apple Braille","Segoe UI Symbol","Noto Sans Symbols 2","DejaVu Sans",sans-serif;font-size:30px!important;line-height:1.45!important;letter-spacing:.06em}
.dots-view .w{display:inline-flex;flex-wrap:wrap;align-items:flex-start;margin:0 18px 14px 0}
.dots-view .c{width:18px;height:27px;margin-right:5px;flex:none}
.dots-view .c circle{fill:var(--ink)}
.dots-view .c circle.o{fill:var(--ink);opacity:.12}
.dots-view .t{font-size:19px;line-height:27px}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.pane .acts{position:absolute;right:12px;bottom:12px;display:flex;gap:8px}
.chipbtn{height:34px;padding:0 14px;border-radius:999px;border:0;background:var(--surface);color:var(--ink);font:inherit;font-size:14px;font-weight:600;cursor:pointer;box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line)}
/* The status line sits in the card's bottom padding, so an empty one leaves no hole. */
.status{min-height:22px;margin:6px 0 -28px;font-size:14px;color:var(--muted)}
.page-body .card.scan{margin-top:32px}
.scan{margin-top:28px;padding:28px 30px;display:flex;gap:24px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.scan h2{font-size:24px;margin-bottom:6px}
.scan p{color:var(--muted);max-width:560px}
.scan .photo-link{display:inline-flex;align-items:center;min-height:44px;font-weight:600;color:var(--brand-ink)}
.faq2 .a a{color:var(--brand-ink);text-decoration:underline}
.info{padding:0}
.tips-sec{padding-top:0}
.tips-sec .tips{margin-top:0}
.faq2 details:last-child,.info .doc p:last-child{margin-bottom:0!important}
.info h2,.tips-sec h2{font-size:clamp(26px,3.4vw,36px);margin-bottom:22px}
.info .doc p{margin-bottom:14px}
.steps3{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;counter-reset:s}
.steps3 .card{padding:76px 26px 26px;position:relative}
.steps3 .card:before{counter-increment:s;content:counter(s);position:absolute;left:26px;top:26px;width:32px;height:32px;border-radius:50%;background:var(--grad);color:#fff;display:grid;place-items:center;font-family:Poppins,system-ui,sans-serif;font-weight:700;font-size:15px}
.steps3 h3{font-size:18px;margin-bottom:6px}
.steps3 p{color:var(--muted);font-size:16px}
.faq2 details{background:var(--surface);border-radius:var(--r-md);box-shadow:var(--card-shadow),inset 0 0 0 1px var(--card-line);margin-bottom:12px}
.faq2 summary{list-style:none;cursor:pointer;padding:20px 24px;font-weight:600;font-size:17px;display:flex;justify-content:space-between;gap:16px;align-items:center}
.faq2 summary::-webkit-details-marker{display:none}
.faq2 summary:after{content:"+";flex:none;width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:var(--brand-soft);color:var(--brand-ink);font-size:19px}
.faq2 details[open] summary:after{content:"–"}
.faq2 .a{padding:0 24px 20px;color:var(--muted)}
.stores{display:flex;gap:10px;flex-wrap:wrap}
.store{display:inline-flex;align-items:center;gap:9px;height:50px;padding:0 18px 0 14px;border-radius:13px;background:#000;color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.14)}
@media(prefers-color-scheme:dark){.store{background:#fff;color:#000;box-shadow:none}}
.store svg{width:23px;height:23px;fill:currentColor;flex:none}
.store small{display:block;font-size:10px;opacity:.8;line-height:1.1}
.store b{display:block;font-size:17px;font-weight:600;line-height:1.15}
.status:has(+.pad.on){margin-bottom:0}
@media(max-width:900px){.steps3{grid-template-columns:1fr;gap:14px}.steps3 .card{padding:22px 24px 22px 70px}.steps3 .card:before{left:22px;top:22px}}
@media(max-width:760px){
  .tool{padding:14px}
  .panes{grid-template-columns:1fr}
  .pane{min-height:180px}
  .bar select{flex:1 1 100%}
  .scan{padding:24px 22px}
}
</style>
