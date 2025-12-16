(function(){
  function $(id){ return document.getElementById(id); }
  function getQS(k){
    var s = location.search;
    var m = s.match(new RegExp("[?&]"+k+"=([^&]+)"));
    return m ? decodeURIComponent(m[1].replace(/\+/g," ")) : "";
  }

  var imgEl = $("productImage");
  if (!imgEl) return;

  var qsImg = getQS("img");
  var pid   = getQS("pid");

  if (qsImg) {
    imgEl.src = qsImg;
    return;
  }

  if (pid) {
    fetch("product_specs.php?pid=" + encodeURIComponent(pid))
      .then(function(r){ return r.text(); })
      .then(function(txt){
        var m = txt.match(/^IMAGE:\s*(.+)$/m);
        var dbImg = m ? m[1].trim() : "";
        if (dbImg) imgEl.src = dbImg;
      })
      .catch(function(){});
  }
})();

