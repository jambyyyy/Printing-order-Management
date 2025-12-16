(function () {
  function normalizeDecor(s) {
    return String(s || "").replace(/d[\u00E9e\uFFFD]cor/gi, "Decor");
  }

  var imgEl   = document.getElementById("productImage");
  var titleEl = document.getElementById("productTitle");

  var pidEl   = document.getElementById("products_id");
  var pnameEl = document.getElementById("product_name");
  var bpriceH = document.getElementById("base_price");
  var rfeeH   = document.getElementById("rush_fee");
  var totalH  = document.getElementById("total_amount");

  var typeEl  = document.getElementById("stickerType");
  var sizeEl  = document.getElementById("size");
  var matEl   = document.getElementById("materials");
  var finEl   = document.getElementById("finishing");
  var sideEl  = document.getElementById("sides");
  var qtyEl   = document.getElementById("quantity");
  var rushEl  = document.getElementById("rush");
  var dateEl  = document.getElementById("requested_date");
  var fileEl  = document.querySelector('input[name="file_path"]');

  var baseEl  = document.getElementById("basePrice");
  var subEl   = document.getElementById("subTotal");
  var rushFE  = document.getElementById("rushFee");
  var grandEl = document.getElementById("grandTotal");
  var lines   = document.getElementById("optionLines");
  var form    = document.getElementById("orderForm");

  function peso(n){ return "₱" + Number(n||0).toFixed(2); }
  function getQuery(name){
    var s = location.search, k = name + "=";
    var p = s.indexOf(k); if (p === -1) return "";
    var v = s.substring(p + k.length);
    var a = v.indexOf("&"); if (a !== -1) v = v.substring(0,a);
    try { v = decodeURIComponent(v.replace(/\+/g," ")); } catch(e){}
    return v;
  }
  function fmtDate(d){ var y=d.getFullYear(),m=('0'+(d.getMonth()+1)).slice(-2),da=('0'+d.getDate()).slice(-2); return y+"-"+m+"-"+da; }
  function addDays(d,n){ var c=new Date(d.getTime()); c.setDate(c.getDate()+n); return c; }

  var productNameRaw = getQuery("product") || "Stickers & Labels";
  var productName    = normalizeDecor(productNameRaw);
  var productImg     = getQuery("img") || "";
  var productPid     = getQuery("pid") || "";

  if (titleEl) titleEl.textContent = productName;
  if (pnameEl) pnameEl.value = productName;
  if (pidEl) pidEl.value = productPid;
  if (imgEl) {
    imgEl.src = productImg || "photos/sticker.png";
    imgEl.alt = productName;
  }

  var OPTIONS = {
    "Stickers & Labels": {
      type: ["Circle Sticker"],
      size: ['2" Circle','3" Circle','4" Circle'],
      material: ["Gloss Polypropylene (waterproof)","Matte Polypropylene (waterproof)","Paper (indoor)"],
      finish: ["Kiss Cut","Die Cut"],
      sides: ["Full Color"]
    },
    "Roll Label": {
      type: ["Roll Label"],
      size: ["1 x 2 in","2 x 3 in","3 x 4 in"],
      material: ["Gloss BOPP","Matte BOPP","Paper"],
      finish: ["Standard","Laminated"],
      sides: ["Full Color"]
    },
    "Business Cards": {
      type: ["Standard","Rounded Corners","Square"],
      size: ["2 x 3.5 in","2.5 x 2.5 in"],
      material: ["14pt Coated","16pt Matte","Kraft"],
      finish: ["None","Matte Laminate","Gloss UV"],
      sides: ["Front Only","Front & Back"]
    },
    "Postcards": {
      type: ["Standard"],
      size: ["4 x 6 in","5 x 7 in","6 x 9 in"],
      material: ["Card 250gsm","Card 300gsm"],
      finish: ["None","Matte","Gloss"],
      sides: ["Front Only","Front & Back"]
    },
    "Flyers": {
      type: ["Flat"],
      size: ["A5","A4","A3"],
      material: ["80gsm","100gsm","Gloss 120gsm"],
      finish: ["None"],
      sides: ["Front Only","Front & Back"]
    },
    "Brochure": {
      type: ["Bi-fold","Tri-fold"],
      size: ["A4","A3"],
      material: ["Matte 120gsm","Gloss 150gsm"],
      finish: ["None"],
      sides: ["Front & Back"]
    },
    "Tarpaulin": {
      type: ["Outdoor","Indoor"],
      size: ["2 x 3 ft","3 x 4 ft","4 x 6 ft"],
      material: ["Tarpaulin 13oz","Tarpaulin 15oz"],
      finish: ["Hem & Grommets","None"],
      sides: ["Front Only"]
    },
    "Invitations": {
      type: ["Flat","Folded"],
      size: ["5 x 7 in","A5"],
      material: ["Premium Card","Linen"],
      finish: ["None","Foil"],
      sides: ["Front & Back"]
    },
    "Calendar": {
      type: ["Desk","Wall"],
      size: ["5 x 7 in","8.5 x 11 in"],
      material: ["Matte","Gloss"],
      finish: ["Wire-O","Staple"],
      sides: ["Front & Back"]
    },
    "Catalogs & Booklets": {
      type: ["Saddle Stitch","Perfect Bind"],
      size: ["A5","A4"],
      material: ["Matte 120gsm","Gloss 150gsm"],
      finish: ["None"],
      sides: ["Front & Back"]
    }
  };

  var PRICING = {
    "Stickers & Labels": {
      baseBySize: { '2" Circle':1200, '3" Circle':1800, '4" Circle':2400 },
      addType: { 'Circle Sticker':0,'Square Sticker':100,'Rectangle Sticker':150,'Die-Cut Sticker':300 },
      addMat: { 'Gloss Polypropylene (waterproof)':0,'Matte Polypropylene (waterproof)':150,'Paper (indoor)':-200 },
      addFin: { 'Kiss Cut':0,'Die Cut':250 },
      addSides: { 'Full Color':0 }
    },
    "Roll Label": {
      baseBySize: { '1 x 2 in':900,'2 x 3 in':1500,'3 x 4 in':2200 },
      addType: { 'Roll Label':0 },
      addMat: { 'Gloss BOPP':0,'Matte BOPP':120,'Paper':-150 },
      addFin: { 'Standard':0,'Laminated':180 },
      addSides: { 'Full Color':0 }
    },
    "Business Cards": {
      baseBySize: { '2 x 3.5 in':800,'2.5 x 2.5 in':900 },
      addType: { 'Standard':0,'Rounded Corners':120,'Square':80 },
      addMat: { '14pt Coated':0,'16pt Matte':120,'Kraft':60 },
      addFin: { 'None':0,'Matte Laminate':180,'Gloss UV':200 },
      addSides: { 'Front Only':0,'Front & Back':200 }
    },
    "Postcards": {
      baseBySize: { '4 x 6 in':700,'5 x 7 in':900,'6 x 9 in':1200 },
      addType: { 'Standard':0 },
      addMat: { 'Card 250gsm':0,'Card 300gsm':150 },
      addFin: { 'None':0,'Matte':80,'Gloss':100 },
      addSides: { 'Front Only':0,'Front & Back':120 }
    },
    "Flyers": {
      baseBySize: { 'A5':600,'A4':900,'A3':1400 },
      addType: { 'Flat':0 },
      addMat: { '80gsm':0,'100gsm':100,'Gloss 120gsm':180 },
      addFin: { 'None':0 },
      addSides: { 'Front Only':0,'Front & Back':120 }
    },
    "Brochure": {
      baseBySize: { 'A4':1300,'A3':2000 },
      addType: { 'Bi-fold':0,'Tri-fold':200 },
      addMat: { 'Matte 120gsm':0,'Gloss 150gsm':150 },
      addFin: { 'None':0 },
      addSides: { 'Front & Back':0 }
    },
    "Tarpaulin": {
      baseBySize: { '2 x 3 ft':900,'3 x 4 ft':1400,'4 x 6 ft':2400 },
      addType: { 'Outdoor':150,'Indoor':0 },
      addMat: { 'Tarpaulin 13oz':0,'Tarpaulin 15oz':200 },
      addFin: { 'Hem & Grommets':200,'None':0 },
      addSides: { 'Front Only':0 }
    },
    "Invitations": {
      baseBySize: { '5 x 7 in':900,'A5':900 },
      addType: { 'Flat':0,'Folded':200 },
      addMat: { 'Premium Card':0,'Linen':150 },
      addFin: { 'None':0,'Foil':300 },
      addSides: { 'Front & Back':0 }
    },
    "Calendar": {
      baseBySize: { '5 x 7 in':1200,'8.5 x 11 in':2000 },
      addType: { 'Desk':0,'Wall':200 },
      addMat: { 'Matte':0,'Gloss':120 },
      addFin: { 'Wire-O':200,'Staple':100 },
      addSides: { 'Front & Back':0 }
    },
    "Catalogs & Booklets": {
      baseBySize: { 'A5':1800,'A4':2600 },
      addType: { 'Saddle Stitch':0,'Perfect Bind':400 },
      addMat: { 'Matte 120gsm':0,'Gloss 150gsm':200 },
      addFin: { 'None':0 },
      addSides: { 'Front & Back':0 }
    }
  };

  function populate(sel, arr){
    sel.innerHTML = "";
    for (var i=0;i<arr.length;i++){
      var o = document.createElement("option");
      o.textContent = arr[i];
      sel.appendChild(o);
    }
  }

  var spec = OPTIONS[productName] || OPTIONS["Stickers & Labels"];
  populate(typeEl, spec.type);
  populate(sizeEl, spec.size);
  populate(matEl,  spec.material);
  populate(finEl,  spec.finish);
  populate(sideEl, spec.sides);

  if (/tarpaulin/i.test(productName)) {
    qtyEl.innerHTML = "";
    var only = document.createElement("option");
    only.textContent = "1";
    qtyEl.appendChild(only);
    qtyEl.value = "1";
    qtyEl.disabled = true;
  } else {
    qtyEl.disabled = false; 
  }

  var DATA = PRICING[productName] || PRICING["Stickers & Labels"];
  var qtyFactor = { 50:0.65, 100:1.0, 250:2.3, 500:4.2, 1000:7.5 };

  function perUnitBase(){
    var base = (DATA.baseBySize[sizeEl.value] || 0);
    base += (DATA.addType[typeEl.value] || 0);
    base += (DATA.addMat[matEl.value] || 0);
    base += (DATA.addFin[finEl.value] || 0);
    base += (DATA.addSides[sideEl.value] || 0);
    return base;
  }
  function qtyMultiplier(q){
    if (q>=1000){ return qtyFactor[1000]; }
    if (q>=500){  return qtyFactor[500]; }
    if (q>=250){  return qtyFactor[250]; }
    if (q>=100){  return qtyFactor[100]; }
    return qtyFactor[50];
  }
  function rushFee(subtotal){ return (rushEl.value==="yes") ? Math.round(subtotal*0.30) : 0; }

  function setDateLimits(){
    var t = new Date();
    if (rushEl.value==="yes"){
      dateEl.min = fmtDate(addDays(t,3));
      dateEl.max = fmtDate(addDays(t,5));
      if (!dateEl.value || dateEl.value<dateEl.min || dateEl.value>dateEl.max) dateEl.value = dateEl.min;
    } else {
      dateEl.min = fmtDate(addDays(t,10));
      dateEl.removeAttribute("max");
      if (!dateEl.value || dateEl.value<dateEl.min) dateEl.value = dateEl.min;
    }
  }

  function recalc(){
    var q = Number(qtyEl.value||100);
    var per100 = perUnitBase();
    var subtotal = per100 * qtyMultiplier(q);
    var rfee = rushFee(subtotal);
    var grand = subtotal + rfee;

    baseEl.innerHTML  = peso(per100);
    subEl.innerHTML   = peso(subtotal);
    rushFE.innerHTML  = peso(rfee);
    grandEl.innerHTML = peso(grand);

    bpriceH.value = String(per100);
    rfeeH.value   = String(rfee);
    totalH.value  = String(grand);

    lines.innerHTML =
      '<div class="row"><span>Type</span><strong>'+typeEl.value+'</strong></div>' +
      '<div class="row"><span>Size</span><strong>'+sizeEl.value+'</strong></div>' +
      '<div class="row"><span>Material</span><strong>'+matEl.value+'</strong></div>' +
      '<div class="row"><span>Finishing</span><strong>'+finEl.value+'</strong></div>' +
      '<div class="row"><span>Color</span><strong>'+sideEl.value+'</strong></div>' +
      '<div class="row"><span>Quantity</span><strong>'+q+'</strong></div>';
  }

  typeEl.onchange = recalc; sizeEl.onchange = recalc; matEl.onchange  = recalc;
  finEl.onchange  = recalc; sideEl.onchange = recalc; qtyEl.onchange  = recalc;
  rushEl.onchange = function(){ setDateLimits(); recalc(); };

  setDateLimits(); recalc();

  function userKey(){ return localStorage.getItem("cart_user_key") || "guest"; }
  function cartKey(){ return "cart_lines:" + userKey(); }

  function updateCartBadgeOnAdd(){
    var raw = localStorage.getItem(cartKey()) || "";
    var count = 0;
    if (raw !== "") {
      var arr = raw.split("\n");
      for (var i=0;i<arr.length;i++){ if (arr[i].trim()!=="") count++; }
    }
    localStorage.setItem("cart_count:" + userKey(), String(count));
  }

  form.addEventListener("submit", function(ev){
    ev.preventDefault();
    if (!fileEl.files || !fileEl.files[0]) {
      alert("Please upload your design file.");
      fileEl.focus();
      return;
    }

    var serverPath = "";
    try {
      var fd = new FormData();
      fd.append("file_path", fileEl.files[0]);
      var xhr = new XMLHttpRequest();
      xhr.open("POST", "save_upload.php", false);
      xhr.send(fd);
      if (xhr.status === 200) { serverPath = (xhr.responseText || "").trim(); }
    } catch (e) {}

    if (!serverPath) {
      alert("Upload failed. The design file was not saved. Please try again.");
      return;
    }

    var qty      = String(qtyEl.value||"100");
    var total    = String(totalH.value||"0");
    var size     = sizeEl.value;
    var material = matEl.value;
    var finish   = finEl.value;
    var sides    = sideEl.value;
    var rfee     = String(rfeeH.value||"0");
    var reqdate  = (dateEl && dateEl.value) ? dateEl.value : "";
    var fname    = serverPath || (fileEl.files[0] ? fileEl.files[0].name : "");
    var typeTxt  = typeEl ? (typeEl.value || "") : "";
    var colorTxt = sides;
    var pid      = pidEl ? (pidEl.value || "") : "";

    var line = productName + "|" + qty + "|" + total + "|" + size + "|" + material + "|" + finish + "|" + sides + "|" + fname + "|" + rfee + "|" + reqdate + "|" + typeTxt + "|" + colorTxt + "|" + pid;

    var current = localStorage.getItem(cartKey()) || "";
    var arr = current ? current.split("\n") : [];
    arr.push(line);
    localStorage.setItem(cartKey(), arr.join("\n"));

    updateCartBadgeOnAdd();
    alert("Added to cart!");
    location.href = "dashboard_julbert.html";
  });

})();

(function(){
  var q = new URLSearchParams(location.search);
  var pid = q.get('pid') || '';
  var h = document.getElementById('products_id');
  if (h) h.value = pid;
})();
