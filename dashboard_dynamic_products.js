(function(){
  var box = document.getElementById('dynamicProducts');
  if (!box) return;
  var xhr = new XMLHttpRequest();
  xhr.open('GET','products_feed.php', true);
  xhr.onreadystatechange = function(){
    if (xhr.readyState === 4 && xhr.status >= 200 && xhr.status < 300) {
      box.insertAdjacentHTML('beforebegin', xhr.responseText || '');
      if (typeof searchProducts === 'function') searchProducts();
    }
  };
  xhr.send(null);
})();
