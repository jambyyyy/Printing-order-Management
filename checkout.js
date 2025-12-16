(function () {
  "use strict";

  var formEl  = document.getElementById("checkoutForm");
  var listEl  = document.getElementById("orderList");
  var prodEl  = document.getElementById("productCostCell");
  var rushEl  = document.getElementById("rushFeeCell");
  var totalEl = document.getElementById("totalCell");

  function userKey(){ return localStorage.getItem("cart_user_key") || "guest"; }
  function cartKey(){ return "cart_lines:" + userKey(); }

  function getLines() {
    var s = localStorage.getItem(cartKey()) || "";
    if (!s) return [];
    var arr = s.split("\n");
    var out = [];
    for (var i = 0; i < arr.length; i++) {
      var line = (arr[i] || "").trim();
      if (line) out.push(line);
    }
    return out;
  }

  function money(n){ n = Number(n || 0); return "₱" + n.toFixed(2); }
  function esc(s){ return String(s||"").replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[m]); }

  function render(){
    var lines = getLines();
    if (!lines.length) {
      if (listEl) listEl.innerHTML = "<p>Your cart is empty.</p>";
      if (prodEl) prodEl.textContent = money(0);
      if (rushEl) rushEl.textContent = money(0);
      if (totalEl) totalEl.textContent = money(0);
      return;
    }

    var html = "";
    var grand = 0;
    var rushTotal = 0;

    for (var i = 0; i < lines.length; i++) {
      var p = lines[i].split("|");
      var product  = p[0] || "Product";
      var qty      = Number(p[1] || 1);
      var total    = Number(p[2] || 0);
      var size     = p[3] || "";
      var material = p[4] || "";
      var finish   = p[5] || "";
      var sides    = p[6] || "";
      var fname    = p[7] || "";
      var rfee     = Number(p[8] || 0);
      var rdate    = p[9] || "";

      grand += total;
      rushTotal += rfee;

      var details = [];
      if (size) details.push("Size: "+size);
      if (material) details.push("Material: "+material);
      if (finish) details.push("Finishing: "+finish);
      if (sides) details.push("Sides: "+sides);
      if (fname) details.push("File: "+fname);
      if (rdate) details.push("Requested: "+rdate);

      html += ''
        + '<div class="checkout-item">'
        +   '<div><strong>'+esc(product)+'</strong> × '+qty+'</div>'
        +   (details.length ? '<div>'+esc(details.join(" • "))+'</div>' : '')
        + '</div>';
    }

    if (listEl) listEl.innerHTML = html;
    if (prodEl) prodEl.textContent = money(grand);
    if (rushEl) rushEl.textContent = money(rushTotal);
    if (totalEl) totalEl.textContent = money(grand + rushTotal);
  }

  function clearCart(){
    localStorage.removeItem(cartKey());
    var c = document.getElementById("cartCount");
    if (c) c.textContent = "0";
  }

  function addHidden(name, value){
    var el = document.createElement("input");
    el.type = "hidden";
    el.name = name;
    el.value = value;
    formEl.appendChild(el);
  }

  function submitOrder(e){
    e.preventDefault();

    if (!formEl) return;
    var lines = getLines();
    if (!lines.length) { alert("Your cart is empty."); return; }

    var olds = formEl.querySelectorAll('input[type="hidden"][name^="item_"], input[type="hidden"][name="cart_count"], input[type="hidden"][name="total_amount"], input[type="hidden"][name="rush_fee"], input[type="hidden"][name="requested_delivery_date"]');
    olds.forEach(function(n){ n.parentNode.removeChild(n); });

    var uid = localStorage.getItem("cart_user_key") || "guest";
    if (uid === "guest") { alert("Please log in first."); return; }

    var grand = 0;
    var rushTotal = 0;
    var requestedLatest = "";

    function latestDate(a,b){ if (!a) return b; if (!b) return a; return (a>b)?a:b; }

    for (var i = 0; i < lines.length; i++) {
      var p = lines[i].split("|");
      var product  = p[0] || "Product";
      var qty      = p[1] || "1";
      var total    = p[2] || "0";
      var size     = p[3] || "";
      var material = p[4] || "";
      var finish   = p[5] || "";
      var sides    = p[6] || "";
      var fname    = p[7] || "";
      var rfee     = p[8] || "0";
      var rdate    = p[9] || "";

      grand += Number(total||0);
      rushTotal += Number(rfee||0);
      if (rdate) requestedLatest = latestDate(requestedLatest, rdate);

      addHidden("item_"+i+"_product", product);
      addHidden("item_"+i+"_qty", qty);
      addHidden("item_"+i+"_size", size);
      addHidden("item_"+i+"_material", material);
      addHidden("item_"+i+"_finishing", finish);
      addHidden("item_"+i+"_sides", sides);
      addHidden("item_"+i+"_file_path", fname);
      addHidden("item_"+i+"_rush_fee", rfee);
      addHidden("item_"+i+"_total", total);
    }

    addHidden("cart_count", String(lines.length));
    addHidden("total_amount", String(grand));
    addHidden("rush_fee", String(rushTotal));
    addHidden("requested_delivery_date", requestedLatest);

    clearCart();

    formEl.action = "checkout_submit.php";
    formEl.method = "post";
    formEl.submit();
  }

  if (formEl) formEl.addEventListener("submit", submitOrder);
  render();
})();
