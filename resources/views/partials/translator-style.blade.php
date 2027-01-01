{{-- Look of the typed translator tool (partials/translator-tool). --}}
<style>
.icon-btn{width:40px;height:40px;border-radius:12px;border:0;background:var(--alt);color:var(--ink);display:grid;place-items:center;cursor:pointer}
.icon-btn svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.pane textarea,.pane output{flex:1;width:100%;border:0;background:transparent;color:var(--ink);font:inherit;font-size:19px;line-height:1.55;padding:10px 18px 56px;resize:none;outline:none;white-space:pre-wrap;overflow-wrap:anywhere;min-height:200px}
#out.dots-view{display:block}
.pad{display:none;margin-top:16px;padding:16px;border-radius:18px;background:var(--alt);align-items:center;gap:20px;flex-wrap:wrap}
.pad.on{display:flex}
.dots{display:grid;grid-template-columns:repeat(2,52px);grid-template-rows:repeat(3,52px);grid-auto-flow:column;gap:8px}
.dots button{border-radius:50%;border:2px solid var(--line);background:var(--surface);color:var(--muted);font:inherit;font-weight:700;font-size:15px;cursor:pointer}
.dots button[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:#fff}
.pad .keys{display:flex;flex-wrap:wrap;gap:8px}
.pad .keys .btn{height:44px}
.pad p{flex-basis:100%;font-size:14px;color:var(--muted)}
@media(max-width:760px){.seg{flex:1 1 auto}.seg button{flex:1;padding:0 8px;font-size:14px;white-space:nowrap}.pane textarea,.pane output{min-height:140px}}
</style>
