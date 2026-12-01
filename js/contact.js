// お問い合わせフォーム（contact/index.php）
// 送信ボタンの連打で二重送信にならないよう、送信したらボタンを押せなくする
// 「LINEで相談する」を囲む手描きの線を、画面に入ったら描いていく（TOPのABOUT「VIEW MORE」と同じ演出）。
// JSが動かない・動きを減らす設定のときは、線は最初から描かれたまま表示する
(function () {
  var btn = document.getElementById("js-contact-line-btn");
  var path = document.getElementById("js-contact-line-path");
  if (!btn || !path || !path.getTotalLength || !("IntersectionObserver" in window)) return;
  if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  var len = path.getTotalLength();
  path.style.strokeDasharray = len;
  path.style.strokeDashoffset = len;
  // 線を隠した状態を先に描画させてから transition を有効にする（いきなり消えるアニメが出ないように）
  path.getBoundingClientRect();
  btn.classList.add("is-ready");

  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      // ローディング画面が出ている間は待ち、画面が見えてから描く
      var draw = function () {
        window.setTimeout(function () { path.style.strokeDashoffset = 0; }, 300);
      };
      if (typeof window.onSiteReady === "function") window.onSiteReady(draw);
      else draw();
      io.disconnect();
    });
  }, { threshold: 0.6 });
  io.observe(btn);
})();

(function () {
  var form = document.getElementById("js-contact-form");
  if (!form) return;

  form.addEventListener("submit", function () {
    var btn = form.querySelector('button[type="submit"]');
    if (!btn) return;
    btn.disabled = true;
    btn.textContent = "送信中…";
  });

  // ブラウザの「戻る」でこのページに戻ってきたとき、ボタンが押せないままにならないようにする
  window.addEventListener("pageshow", function () {
    var btn = form.querySelector('button[type="submit"]');
    if (!btn) return;
    btn.disabled = false;
    btn.textContent = "送信する";
  });
})();
