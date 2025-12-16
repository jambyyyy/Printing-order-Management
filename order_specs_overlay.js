(function(){
  function $(id){ return document.getElementById(id); }
  function qv(k){ var m=location.search.match(new RegExp('[?&]'+k+'=([^&]+)')); return m?decodeURIComponent(m[1].replace(/\+/g,' ')):''; }
  function toNum(x){ var n=parseFloat(x); return isNaN(n)?0:n; }
  function clear(sel){ if(!sel) return; while(sel.options.length) sel.remove(0); }
  function fill(sel, arr){ if(!sel||!arr) return; arr.forEach(function(x){ var o=document.createElement('option'); o.textContent=x.label; o.value=x.label; o.setAttribute('data-price',x.price); sel.add(o); }); }
  function parseSpecs(txt){
    var out={name:'',image:'',base:0,size:[],type:[],material:[],finish:[],sides:[]}, sec='';
    String(txt||'').split(/\r?\n/).forEach(function(ln){
      ln=ln.trim(); if(!ln) return;
      if(/^NAME:/i.test(ln)){ out.name = ln.replace(/^NAME:\s*/i,''); return; }
      if(/^BASE:/i.test(ln)){ out.base = toNum(ln.replace(/^BASE:\s*/i,'')); return; }
      if(/^IMAGE:/i.test(ln)){ out.image = ln.replace(/^IMAGE:\s*/i,''); return; }
      if(/^SIZE:/i.test(ln)){ sec='size'; return; }
      if(/^TYPE:/i.test(ln)){ sec='type'; return; }
      if(/^MATERIAL:/i.test(ln)){ sec='material'; return; }
      if(/^FINISH:/i.test(ln)){ sec='finish'; return; }
      if(/^SIDES:/i.test(ln)){ sec='sides'; return; }
      var parts = ln.split('|'); var label=(parts[0]||'').trim(); var price=toNum((parts[1]||'0').trim());
      if(label && out[sec]) out[sec].push({label:label,price:price});
    });
    return out;
  }
  function optPrice(sel){ if(!sel || sel.selectedIndex<0) return 0; return toNum(sel.options[sel.selectedIndex].getAttribute('data-price')||'0'); }
  function recalc(){
    var baseH = $('base_price'), totalH=$('total_amount'), rushH=$('rush_fee');
    var typeEl=$('stickerType'), sizeEl=$('size'), matEl=$('materials'), finEl=$('finishing'), sideEl=$('sides'), qtyEl=$('quantity'), rushEl=$('rush');
    var sz = optPrice(sizeEl), type=optPrice(typeEl), mat=optPrice(matEl), fin=optPrice(finEl), side=optPrice(sideEl);
    var base = sz>0? sz : toNum(baseH && baseH.value);
    var each = base+type+mat+fin+side;
    var qty = toNum(qtyEl && qtyEl.value || 1);
    var sub = each * qty;
    var rush = (rushEl && /yes/i.test(rushEl.value)) ? Math.round(sub*0.2) : 0;
    var tot = sub + rush;
    if (baseH && base>0 && sz>0) baseH.value = base.toFixed(2);
    if (rushH) rushH.value = rush.toFixed(2);
    if (totalH) totalH.value = tot.toFixed(2);
    var baseLbl=$('basePrice'), subLbl=$('subTotal'), rushLbl=$('rushFee'), totLbl=$('grandTotal');
    if (baseLbl) baseLbl.textContent = '₱'+(each - type - mat - fin - side).toFixed(2); // show size/base as base
    if (subLbl)  subLbl.textContent  = '₱'+sub.toFixed(2);
    if (rushLbl) rushLbl.textContent = '₱'+rush.toFixed(2);
    if (totLbl)  totLbl.textContent  = '₱'+tot.toFixed(2);
  }
  function apply(spec){
    var title=$('productTitle'), img=$('productImage'), pname=$('product_name');
    var typeEl=$('stickerType'), sizeEl=$('size'), matEl=$('materials'), finEl=$('finishing'), sideEl=$('sides'), qtyEl=$('quantity'), rushEl=$('rush');
    var baseH=$('base_price');
    if (spec.name){ if (title) title.textContent=spec.name; if (pname) pname.value=spec.name; }
    if (spec.image && img){ img.src=spec.image; img.alt=spec.name||img.alt; }
    if (baseH) baseH.value = (spec.base||0).toFixed(2);

    if (spec.size && spec.size.length){ clear(sizeEl); fill(sizeEl, spec.size); }
    if (spec.type && spec.type.length){ clear(typeEl); fill(typeEl, spec.type); }
    if (spec.material && spec.material.length){ clear(matEl); fill(matEl, spec.material); }
    if (spec.finish && spec.finish.length){ clear(finEl); fill(finEl, spec.finish); }
    if (spec.sides && spec.sides.length){ clear(sideEl); fill(sideEl, spec.sides); }

    [sizeEl,typeEl,matEl,finEl,sideEl,qtyEl,rushEl].forEach(function(s){
      if (!s) return;
      s.addEventListener('change', recalc);
      s.addEventListener('input', recalc);
    });
    recalc();
  }
  function init(){
    var pid = qv('pid'); if(!pid) return;
    fetch('product_specs.php?pid='+encodeURIComponent(pid))
      .then(function(r){ return r.text(); })
      .then(function(txt){ apply(parseSpecs(txt)); })
      .catch(function(){});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
