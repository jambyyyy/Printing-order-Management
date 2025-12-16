(function () {
  "use strict";

  function $(id){ return document.getElementById(id); }

  function httpGet(url, onOk, onErr){
    var xhr = new XMLHttpRequest();
    xhr.open("GET", url, true);
    xhr.withCredentials = true;
    xhr.onreadystatechange = function(){
      if (xhr.readyState === 4) {
        if (xhr.status >=200 && xhr.status < 300) onOk && onOk(xhr.responseText || "");
        else onErr && onErr("Request failed");
      }
    };
    xhr.send(null);
  }

  function ensureLoggedIn() {
    httpGet("me.php", function (txt) {
      if (!txt || String(txt).indexOf("OK:") !== 0) {
        location.replace("index.html");
      } else {
        populateProfileFromMe(txt);
      }
    }, function(){ location.replace("index.html"); });
  }

  function populateProfileFromMe(txt){
    var m = String(txt).replace(/^OK:/,'').split('|');
    var name = (m[0] || 'Guest').trim();
    var email = (m[1] || '').trim();

    var nameEls = document.querySelectorAll(".user-name");
    var mailEls = document.querySelectorAll(".user-email");
    for (var i=0;i<nameEls.length;i++) nameEls[i].textContent = name || "Guest";
    for (var j=0;j<mailEls.length;j++) mailEls[j].textContent = email;

    var newKey = (email || name || "guest").toLowerCase().replace(/\s+/g, "_");
    var oldKey = localStorage.getItem("cart_user_key") || "guest";
    if (oldKey !== newKey) {
      var guestLines = localStorage.getItem("cart_lines:" + oldKey) || "";
      if (guestLines && !localStorage.getItem("cart_lines:" + newKey)) {
        localStorage.setItem("cart_lines:" + newKey, guestLines);
      }
      localStorage.setItem("cart_user_key", newKey);
    }
  }

  function userKey(){ return localStorage.getItem("cart_user_key") || "guest"; }
  function cartKey(){ return "cart_lines:" + userKey(); }

  function getLines(){
    var s = localStorage.getItem(cartKey()) || "";
    var a = s ? s.split("\n") : [];
    var b = [];
    for (var i=0;i<a.length;i++){
      var line = a[i].trim();
      if (line) b.push(line);
    }
    return b;
  }
  function setLines(arr){
    localStorage.setItem(cartKey(), arr.join("\n"));
    $("cartCount") && ($("cartCount").textContent = String(arr.length));
  }

  function updateCartCount(){
    var n = getLines().length;
    var el = $("cartCount"); if (el) el.textContent = n;
  }

  function renderCartItems(){
    var el = $("cartItems"); if (!el) return;
    var lines = getLines();
    if (!lines.length) {
      el.innerHTML = '<div class="empty-cart"><p>Your cart is empty</p><p class="empty-cart-subtitle">Add some products to get started</p></div>';
      return;
    }
    var html = "";
    for (var i=0;i<lines.length;i++){
      var p = lines[i].split("|");
      var product  = p[0] || "Product";
      var qty      = p[1] || "1";
      var total    = p[2] || "0";
      var size     = p[3] || "";
      var material = p[4] || "";
      var finish   = p[5] || "";
      var sides    = p[6] || "";
      var file     = p[7] || "";
      var rush     = p[8] || "";
      var reqdate  = p[9] || "";
      var typeTxt  = p[10] || "";
      var colorTxt = p[11] || "";
      var pid      = p[12] || "";

      var details = [];
      if (size) details.push("Size: "+size);
      if (material) details.push("Material: "+material);
      if (finish) details.push("Finishing: "+finish);
      if (sides) details.push("Sides: "+sides);
      if (colorTxt) details.push("Color: "+colorTxt);
      if (rush && rush !== "0") details.push("Rush ₱"+rush);
      if (reqdate) details.push("Date: "+reqdate);

      html += ''
        + '<div class="cart-item">'
        +   '<div class="cart-item-info">'
        +     '<h4>'+product+'</h4>'
        +     '<p>Qty: '+qty+'</p>'
        +     (details.length ? '<p class="cart-item-details">'+details.join(" • ")+'</p>' : '')
        +   '</div>'
        +   '<div class="cart-item-price">'
        +     '<span>₱'+Number(total||0).toFixed(2)+'</span>'
        +     '<button onclick="removeFromCart('+i+')" class="remove-btn">×</button>'
        +   '</div>'
        + '</div>';
    }
    el.innerHTML = html;
  }

  window.removeFromCart = function (i){
    var lines = getLines();
    lines.splice(i,1);
    setLines(lines);
    renderCartItems();
  };

  window.toggleCart = function(){
    var el = $("cartModal"); if (!el) return;
    if (el.classList.contains("active")) {
      el.classList.remove("active");
    } else {
      renderCartItems();
      el.classList.add("active");
    }
  };

  window.checkout = function () {
    var count = getLines().length;
    if (!count) { alert("Your cart is empty!"); return; }
    location.href = "checkout.html";
  };

  window.logout = function () {
    try { localStorage.clear(); sessionStorage.clear(); } catch(e){}
    httpGet("auth_logout.php", function(){ location.replace("index.html"); }, function(){ location.replace("index.html"); });
  };

  function loadApprovedOrders(){
    httpGet("get_orders.php", function (rowsHtml) {
      var tbody = document.getElementById("ordersTableBody");
      if (tbody) {
        tbody.innerHTML = rowsHtml || '<tr><td colspan="6">No orders.</td></tr>';
        addReceiptColumn();
      }
    }, function(){
      var tbody = document.getElementById("ordersTableBody");
      if (tbody) tbody.innerHTML = '<tr><td colspan="6">Could not load orders.</td></tr>';
    });
  }

  function addReceiptColumn(){
    var tbody = $("ordersTableBody");
    if (!tbody) return;
    var trs = tbody.querySelectorAll("tr");
    for (var i=0;i<trs.length;i++){
      var tr = trs[i];
      var first = tr.querySelector("td");
      if (!first) continue;
      var aOld = first.querySelector("a");
      if (aOld) first.textContent = aOld.textContent || first.textContent;
      var text = String(first.textContent||"").trim();
      var m = text.match(/#?(\d+)/);
      var td = document.createElement("td");
      if (m) {
        var a = document.createElement("a");
        a.href = "#";
        a.textContent = "Receipt";
        a.addEventListener("click", function(ev){
          ev.preventDefault();
          var row = this.closest("tr");
          var cell = row ? row.querySelector("td") : null;
          var txt = cell ? String(cell.textContent||"").trim() : "";
          var mm = txt.match(/#?(\d+)/);
          var id = mm ? parseInt(mm[1],10) : 0;
          if (id) openReceipt(id);
        });
        td.appendChild(a);
      }
      tr.appendChild(td);
    }
  }

  function openReceipt(orderId){
    var m = $("receiptModal"), body = $("receiptBody");
    if (!m || !body) return;
    body.innerHTML = '<div style="padding:10px;opacity:.7">Loading…</div>';
    m.style.display = "flex";
    httpGet("order_receipt.php?order_id=" + encodeURIComponent(orderId), function(html){
      body.innerHTML = html || '<div style="padding:10px">No data.</div>';
    }, function(){
      body.innerHTML = '<div style="padding:10px;color:#b00">Failed to load.</div>';
    });
  }
  window.openReceipt = openReceipt;
  window.closeReceipt = function(){
    var m = $("receiptModal");
    if (m) m.style.display = "none";
  };

  var currentCategory = "all-products";

  function setActiveCategoryLink(cat){
    var links = document.querySelectorAll(".category-link");
    for (var i=0;i<links.length;i++){
      var h = links[i].getAttribute("href") || "";
      var id = h.indexOf("#") === 0 ? h.slice(1) : h;
      if (id === cat) links[i].classList.add("active");
      else links[i].classList.remove("active");
    }
  }

  function filterByCategory(cat){
    currentCategory = cat || "all-products";
    setActiveCategoryLink(currentCategory);

    var term = ($("productSearch") ? String($("productSearch").value||"").toLowerCase() : "");
    var cards = document.querySelectorAll(".product-card");
    for (var i=0;i<cards.length;i++){
      var card = cards[i];
      var ccat = card.getAttribute("data-category") || "";
      var titleEl = card.querySelector(".product-title");
      var title = titleEl ? String(titleEl.textContent||"") : "";
      var catMatch = (currentCategory === "all-products") || (ccat === currentCategory);
      var searchMatch = !term || title.toLowerCase().indexOf(term) !== -1;
      card.style.display = (catMatch && searchMatch) ? "" : "none";
    }
  }

  function doSearch(){
    filterByCategory(currentCategory);
  }
  window.searchProducts = doSearch;

  window.openDashboard = function(){
    var m = $("dashboardModal");
    if (!m) return;
    httpGet("me.php", function (txt) {
      if (!txt || String(txt).indexOf("OK:") !== 0) { location.replace("index.html"); return; }
      populateProfileFromMe(txt);
      m.style.display = "flex";
    }, function(){ location.replace("index.html"); });
  };

  window.closeDashboard = function(){
    var m = $("dashboardModal");
    if (m) m.style.display = "none";
  };

  document.addEventListener("click", function(e){
    var modal = $("dashboardModal");
    if (!modal || modal.style.display === "none") return;
    var content = modal.querySelector(".dashboard-content");
    if (content && !content.contains(e.target)) { modal.style.display = "none"; }
  });

 
  function norm(s){
    s = (s||'').trim().toLowerCase();
    s = s.replace(/\s+/g,' ');
    s = s.replace(/[&]/g,' and ');
    return s.replace(/[^a-z0-9]+/g,'');
  }

  var BAN = {};
  [
    'postcards','flyers','brochure','stickerslabels','rolllabel',
    'businesscards','tarpaulin','invitations','calendar','catalogsandbooklets',
    'catalogsbooklets','stickers','labels','banners','signs',
    'giftsdecor','customgiftsdecor','invitationsstationery','stationery'
  ].forEach(function(x){ BAN[x]=true; });

  function fetchAddedProducts(cb){
    var xhr = new XMLHttpRequest();
    xhr.open('GET', 'products_feed.php', true);
    xhr.onreadystatechange = function(){
      if (xhr.readyState === 4){
        if (xhr.status === 200){
          try { cb(JSON.parse(xhr.responseText)); } catch(e){ cb([]); }
        } else { cb([]); }
      }
    };
    xhr.send();
  }

  function cardHTML(p){
    var pid = p.products_id;
    var name = p.service_name || 'Product';
    var img  = p.image_path || 'photos/placeholder.png';
    var href = 'order_form.html?pid='+encodeURIComponent(pid)+'&product='+encodeURIComponent(name)+'&img='+encodeURIComponent(img);

    return [
      '<div class="product-card" data-category="added" onclick="location.href=\''+href+'\'">',
        '<div class="product-image"><img src="'+img+'" alt="'+name.replace(/"/g,'&quot;')+'"></div>',
        '<div class="product-info"><h3 class="product-title">'+name+'</h3></div>',
      '</div>'
    ].join('');
  }

  function renderAdded(){
    var mount = $("dynamicProducts");
    if (!mount) return;

    fetchAddedProducts(function(rows){
      if (!rows || !rows.length){ mount.innerHTML=''; return; }
      var out = [];
      for (var i=0;i<rows.length;i++){
        var r = rows[i] || {};
        var n = norm(r.service_name||'');
        if (BAN[n]) continue; 
        out.push(cardHTML(r));
      }
      mount.innerHTML = out.join('');
      filterByCategory(currentCategory);
    });
  }


  document.addEventListener("DOMContentLoaded", function(){
    ensureLoggedIn();
    updateCartCount();
    loadApprovedOrders();
    renderCartItems();

    var s = $("productSearch");
    if (s){
      s.addEventListener("keyup", function(ev){
        doSearch();
        if (ev.key === "Enter") { ev.preventDefault(); doSearch(); }
      });
    }

    var links = document.querySelectorAll(".category-link");
    for (var i=0;i<links.length;i++){
      links[i].addEventListener("click", function(ev){
        ev.preventDefault();
        var h = this.getAttribute("href") || "#all-products";
        var cat = h.indexOf("#") === 0 ? h.slice(1) : h;
        filterByCategory(cat);
        if (history && history.replaceState) history.replaceState(null, "", "#" + cat);
      });
    }

    var hash = (location.hash || "#all-products").slice(1);
    filterByCategory(hash);

    renderAdded();

    document.addEventListener("click", function (e) {
      var m = $("cartModal"), b = $("cartBtn");
      if (!m || !b) return;
      if (m.classList.contains("active") && !m.contains(e.target) && !b.contains(e.target)) {
        m.classList.remove("active");
      }
    });
  });

  addEventListener('pageshow', function(e){ if (e.persisted) location.reload(); });
})();
