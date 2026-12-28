{{-- Look of product cards and sellers, shared by Home, Buy Logs and store pages. Colours come from layouts/app.blade.php. --}}
@once
<style>
.pc-list,.pc-list *,.ts,.ts *,.pc-h{box-sizing:border-box}
.pc-h{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 10px}.pc-h h3{display:flex;align-items:center;gap:8px;margin:0;color:var(--ink);font-size:14px;font-weight:800;letter-spacing:-.02em}.pc-h h3 svg{width:17px;height:17px;color:var(--accent)}.pc-h a{display:inline-flex;align-items:center;gap:3px;padding:5px 0;color:var(--accent);font-size:12px;font-weight:700;text-decoration:none}.pc-h a svg{width:13px;height:13px}
.pc-st{--full:0%;display:inline-block;flex:none;width:65px;height:12px;background:linear-gradient(90deg,#e8a31c var(--full),color-mix(in srgb,var(--muted) 30%,transparent) var(--full));-webkit-mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 13 12'%3E%3Cpath d='M6 .6l1.65 3.5 3.75.5-2.75 2.65.7 3.8L6 9.2l-3.35 1.85.7-3.8L.6 4.6l3.75-.5z'/%3E%3C/svg%3E") 0 0/13px 12px repeat-x;mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 13 12'%3E%3Cpath d='M6 .6l1.65 3.5 3.75.5-2.75 2.65.7 3.8L6 9.2l-3.35 1.85.7-3.8L.6 4.6l3.75-.5z'/%3E%3C/svg%3E") 0 0/13px 12px repeat-x}
.pc-st.is-one{width:13px}

/* Sellers */
.ts{display:flex;gap:6px;margin:0 -14px;padding:2px 10px 2px;overflow-x:auto;scrollbar-width:none;list-style:none}.ts::-webkit-scrollbar{display:none}
.ts a{display:block;width:80px;color:var(--ink);text-align:center;text-decoration:none}.ts b{display:block;margin-top:5px;overflow:hidden;font-size:11.5px;font-weight:700;text-overflow:ellipsis;white-space:nowrap}.ts small{display:flex;align-items:center;justify-content:center;gap:3px;color:var(--muted);font-size:11px;white-space:nowrap}
.ts-pic{display:grid;place-items:center;overflow:hidden;width:54px;height:54px;margin:0 auto;border:2px solid var(--surface);border-radius:50%;background:var(--peach);color:var(--brown);font-size:18px;font-weight:800;box-shadow:0 0 0 2px var(--blue);transition:transform .15s}.ts-pic img{width:100%;height:100%;object-fit:cover}.ts a:active .ts-pic{transform:scale(.94)}
.dark .ts-pic{border-color:var(--page)}
.ts.is-all{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:20px 6px;margin:0;padding:4px 0;overflow:visible}.ts.is-all a{width:auto}
@media(min-width:640px){.ts{margin:0;padding:2px}}

/* Product cards */
.pc-list{display:grid;grid-template-columns:minmax(0,1fr);gap:9px;min-width:0}
.pc{position:relative;display:grid;grid-template-columns:46px minmax(0,1fr) auto;align-items:center;gap:0 11px;min-width:0;padding:11px 12px;border:1px solid var(--line);border-radius:16px;background:var(--surface);color:var(--ink);font-size:11.5px;line-height:1.4}
.pc-pic{display:grid;place-items:center;overflow:hidden;width:46px;height:46px;border-radius:14px;background:var(--peach);color:var(--accent)}.pc-pic>img{width:100%;height:100%;object-fit:cover}.pc-pic svg{width:22px;height:22px}
.pc-in{display:grid;justify-items:start;gap:3px;min-width:0}.pc-in p{margin:0}
.pc .pc-name{display:-webkit-box;overflow:hidden;font-size:12.5px;font-weight:700;line-height:1.35;overflow-wrap:anywhere;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.pc-row{display:flex;flex-wrap:wrap;align-items:center;gap:1px 8px;min-width:0;color:var(--muted)}.pc-row a,.pc-row>b{overflow:hidden;max-width:150px;color:var(--ink);font-weight:600;text-decoration:none;text-overflow:ellipsis;white-space:nowrap}.pc-row a:hover{color:var(--accent)}.pc-row .pc-ok{width:14px;height:14px;margin-left:-4px;color:var(--mint)}.pc-row img{width:15px;height:11px;border-radius:2px;object-fit:cover}
.pc-on{color:var(--mint);font-weight:600}.pc-on::before{content:"";display:inline-block;width:6px;height:6px;margin-right:5px;border-radius:50%;background:currentColor;vertical-align:1px}.pc-off{color:var(--accent);font-weight:600}
.pc-side{display:flex;flex-direction:column;align-items:flex-end;justify-content:space-between;gap:5px;align-self:stretch}.pc-price{font-size:14px;font-weight:800;font-variant-numeric:tabular-nums;letter-spacing:-.02em;white-space:nowrap}
.pc-heart{position:relative;display:grid;place-items:center;width:28px;height:26px;margin:-3px -5px 0 0;padding:0;border:0;border-radius:50%;background:none;color:var(--muted);cursor:pointer}.pc-heart::after{content:"";position:absolute;inset:-8px}.pc-heart svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;transition:transform .15s}.pc-heart:active svg{transform:scale(1.25)}.pc-heart[aria-pressed=true]{color:var(--blue)}.pc-heart[aria-pressed=true] svg{fill:currentColor}
.pc-do{display:flex;align-items:center;gap:6px}
.pc .pc-buy{display:inline-flex;align-items:center;justify-content:center;height:31px;padding:0 13px;border:0;border-radius:10px;background:var(--blue);color:#fff;font-family:inherit;font-size:12px;font-weight:700;text-decoration:none;white-space:nowrap;cursor:pointer}.pc .pc-buy:hover{background:var(--blue-2)}
.pc-add{position:relative;display:grid;place-items:center;width:33px;height:31px;padding:0;border:1px solid var(--line);border-radius:10px;background:var(--surface);color:var(--ink);cursor:pointer}.pc-add svg{width:16px;height:16px}.pc-add:hover,.pc-add.is-in{border-color:var(--accent);color:var(--accent)}.pc-add b{position:absolute;top:-6px;right:-5px}
.pc-list :is(a,button):focus-visible,.ts a:focus-visible,.pc-h a:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
@media(min-width:900px){.pc-list{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(min-width:1500px){.pc-list:not(.is-two){grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:374px){.ts{margin:0 -10px;padding:2px 6px}.ts.is-all{margin:0;padding:4px 0}}
@media(max-width:359px){.pc{grid-template-columns:40px minmax(0,1fr) auto;gap:0 9px;padding:10px}.pc-pic{width:40px;height:40px}.pc .pc-buy{padding:0 10px}}

/* Store page: two cards side by side */
.pc-list.is-grid{grid-template-columns:repeat(2,minmax(0,1fr))}@media(min-width:900px){.pc-list.is-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
.is-grid .pc{display:flex;flex-direction:column;align-items:stretch;gap:9px}.is-grid .pc-in{flex:1;align-content:start}.is-grid .pc-heart{position:absolute;top:14px;right:14px;margin:0}
.is-grid .pc-side{flex-flow:row wrap;align-items:center;gap:7px;padding-top:9px;border-top:1px solid var(--line)}.is-grid .pc-price{flex:1 0 100%}.is-grid .pc-do{flex:1}.is-grid .pc .pc-buy{flex:1;padding:0 8px}
</style>
@if (Route::has('shop.save'))
<script>
document.addEventListener('click', async function (e) {
    var b = e.target.closest('.pc-heart'); if (!b || b.dataset.busy) return;
    var on = b.getAttribute('aria-pressed') !== 'true', all = document.querySelectorAll('.pc-heart[data-slug="' + b.dataset.slug + '"]');
    var set = function (v) { all.forEach(function (x) { x.setAttribute('aria-pressed', v ? 'true' : 'false'); }); };
    set(on); b.dataset.busy = 1;
    try {
        var r = await fetch(b.dataset.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ on: on }) });
        if (!r.ok) throw 0;
        document.dispatchEvent(new CustomEvent('product-saved', { detail: { slug: b.dataset.slug, on: on } }));
    } catch (x) { set(!on); }
    delete b.dataset.busy;
});
</script>
@endif
@endonce