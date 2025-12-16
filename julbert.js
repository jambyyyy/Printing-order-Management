(function(){
  "use strict";
  if (!window.__CATALOG__) { window.__CATALOG__ = (window.CATALOG || {}); }

  function $(id){ return document.getElementById(id); }

  function updateCartCount() {
    var key = localStorage.getItem("cart_user_key") || "guest";
    var items = [];
    try { items = JSON.parse(localStorage.getItem("cart:" + key) || "[]"); } catch(e) {}
    var el = $("cartCount"); if (el) el.textContent = items.length;
  }

  window.removeFromCart = function (i){
    var key = localStorage.getItem("cart_user_key") || "guest";
    var cart = [];
    try { cart = JSON.parse(localStorage.getItem("cart:" + key) || "[]"); } catch(e){}
    cart.splice(i,1);
    localStorage.setItem("cart:" + key, JSON.stringify(cart));
    updateCartCount();
    var list = $("cartItems"); if (list) { location.reload(); }
  };

  window.toggleCart = function(){
    var el = $("cartModal"); if (!el) return;
    if (el.classList && el.classList.contains("active")) el.classList.remove("active");
    else el.classList.add("active");
  };

  window.checkout = function () {
    var key = localStorage.getItem("cart_user_key") || "guest";
    var cart = [];
    try { cart = JSON.parse(localStorage.getItem("cart:" + key) || "[]"); } catch(e){}
    if (!cart.length) { alert("Your cart is empty!"); return; }
    location.href = "checkout.html";
  };

  window.logout = function (){
    try { localStorage.clear(); sessionStorage.clear(); } catch(e){}
    location.href = "auth_logout.php";
  };

  function show(el)  { if (el) el.style.display = "flex"; }   
  function hide(el)  { if (el) el.style.display = "none"; }
  function block(el) { if (el) el.style.display = "block"; }
  function none(el)  { if (el) el.style.display = "none"; }

  window.openAuthModal = function () {
    var modal = document.getElementById("authModal");
    var login = document.getElementById("loginForm");
    var signup = document.getElementById("signupForm");
    if (!modal) return;
    show(modal);
    if (login)  block(login);
    if (signup) none(signup);
  };

  window.closeAuthModal = function (ev) {
    var modal = document.getElementById("authModal");
    if (!modal) return;
    if (ev && ev.target && ev.currentTarget && ev.target !== ev.currentTarget) return;
    hide(modal);
  };

  window.switchToSignup = function (ev) {
    if (ev && ev.preventDefault) ev.preventDefault();
    var login = document.getElementById("loginForm");
    var signup = document.getElementById("signupForm");
    if (login)  none(login);
    if (signup) block(signup);
  };

  window.switchToLogin = function (ev) {
    if (ev && ev.preventDefault) ev.preventDefault();
    var login = document.getElementById("loginForm");
    var signup = document.getElementById("signupForm");
    if (signup) none(signup);
    if (login)  block(login);
  };

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      var modal = document.getElementById("authModal");
      if (modal && modal.style.display !== "none") hide(modal);
    }
  });

  document.addEventListener("DOMContentLoaded", function () {
    updateCartCount();

    var params = (new URLSearchParams(location.search || ""));

    var err = params.get("login_error");
    if (err) {
      window.openAuthModal();
      window.switchToLogin();

      if (err === "missing") {
        alert("Please enter your email/username and password.");
      } else if (err === "invalid") {
        alert("Incorrect email/username or password.");
      } else {
        alert("Login failed. Please try again.");
      }
      try {
        params.delete("login_error");
        var clean = location.pathname + (params.toString() ? ("?" + params.toString()) : "");
        history.replaceState(null, "", clean);
      } catch (e) {}
    }
  });
})();
