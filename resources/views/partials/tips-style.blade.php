/* tips */
.tips{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:50px}
.tip{overflow:hidden}
.tip .art{height:210px;background:var(--brand-soft);display:grid;place-items:center;margin:10px 10px 0;border-radius:18px}
.tip .art svg{width:86%;max-width:270px;height:auto}
.tip .t{padding:22px 24px 26px}
.tip h3{font-size:18px;margin-bottom:6px}
.tip p{color:var(--muted);font-size:15.5px}
@media(max-width:900px){.tips{grid-template-columns:1fr}}
