// アクセス解析（Googleアナリティクス4 ＋ Microsoft Clarity）
// ポートフォリオ（template/header.php）と /subscription/ の各HTMLの <head> から読み込む。
// IDを変えるときは、このファイルの GA_ID / CLARITY_ID だけ直せばよい
(function () {
  "use strict";

  // GA4の測定ID（GA4の管理画面「データストリーム」に表示される G- から始まるID）
  var GA_ID = "G-TYWXLYXGS7";
  // Microsoft ClarityのプロジェクトID（ヒートマップ・スクロールの到達率・操作の録画）
  var CLARITY_ID = "zgcw7qt3r8";

  // 測定IDが未設定のとき・ローカルで確認しているときは計測しない（本番のデータを汚さないため）
  if (!/^G-[A-Z0-9]+$/.test(GA_ID) || GA_ID === "G-XXXXXXXXXX") return;
  if (/^(localhost|127\.0\.0\.1|\[::1\])$/.test(location.hostname)) return;

  var s = document.createElement("script");
  s.async = true;
  s.src = "https://www.googletagmanager.com/gtag/js?id=" + GA_ID;
  document.head.appendChild(s);

  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  window.gtag = gtag;
  // ポートフォリオ側と /subscription/ 側を分けて見られるよう、「コンテンツグループ」を付けて送る。
  // GA4のレポートで、ディメンション「コンテンツグループ」を選ぶと「portfolio」「subscription」で分かれる。
  // configに付けておくと、このページで送るすべてのイベント（表示・クリック・問い合わせ）に付く
  var area = location.pathname.indexOf("/subscription/") === 0 ? "subscription" : "portfolio";

  gtag("js", new Date());
  gtag("config", GA_ID, { content_group: area });

  // ---- Microsoft Clarity ----
  // Clarityが配布している設置コードと同じ処理。GA4と同じく「portfolio / subscription」のタグを付け、
  // Clarityの管理画面のフィルター（カスタムタグ: area）で分けて見られるようにする
  if (CLARITY_ID) {
    window.clarity = window.clarity || function () { (window.clarity.q = window.clarity.q || []).push(arguments); };
    var c = document.createElement("script");
    c.async = true;
    c.src = "https://www.clarity.ms/tag/" + CLARITY_ID;
    document.head.appendChild(c);
    window.clarity("set", "area", area);
  }

  // ---- 送信完了ページを開いた ＝ お問い合わせ・お申し込みが1件あった ----
  // GA4の管理画面で「generate_lead」をキーイベント（コンバージョン）に設定すると、成果として数えられる
  var path = location.pathname;
  if (path === "/contact/thanks/" || path === "/subscription/thanks.html") {
    gtag("event", "generate_lead");
  }

  // ---- LINEのボタン・リンクを押した ----
  // （ページの表示・スクロール・外部リンクのクリックなどは、GA4の「拡張計測」が自動で取る）
  document.addEventListener("click", function (e) {
    var a = e.target.closest ? e.target.closest('a[href*="lin.ee"]') : null;
    if (!a) return;
    gtag("event", "line_click", {
      link_text: (a.textContent || "").trim().slice(0, 50)
    });
  }, true);

  // ---- どこまでスクロールしたか（全ページ）----
  // ページの 25% / 50% / 75% / 90% / 100% まで見たときに、それぞれ1回だけ scroll_depth を送る。
  // GA4の「拡張計測」のスクロールは90%の1段階しか取らないため、細かく分けて自前で送る。
  // 送る値（percent_scrolled）は、GA4の管理画面でカスタム ディメンションに登録するとレポートで使える
  var DEPTHS = [25, 50, 75, 90, 100];
  var sentDepth = {};
  var ticking = false;
  function checkScroll() {
    ticking = false;
    var doc = document.documentElement;
    var total = Math.max(doc.scrollHeight, document.body ? document.body.scrollHeight : 0);
    // 1画面に収まるページ（スクロールできない）は、測っても意味がないので送らない
    if (total <= window.innerHeight + 10) return;
    var seen = Math.min(100, (window.scrollY + window.innerHeight) / total * 100);
    for (var i = 0; i < DEPTHS.length; i++) {
      var d = DEPTHS[i];
      // 100%は、最下部の数pxの誤差を許す
      if (!sentDepth[d] && seen >= (d === 100 ? 99 : d)) {
        sentDepth[d] = true;
        gtag("event", "scroll_depth", { percent_scrolled: d });
      }
    }
  }
  window.addEventListener("scroll", function () {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(checkScroll);
  }, { passive: true });

  // ---- /subscription/ のLPで、どのセクションまで見たか ----
  // 各セクションが画面に入ったときに、1回だけ section_view を送る。
  // 名前の頭に順番の番号を付けてあるので、レポートで並べたときにページの上からの順になる
  if (area === "subscription" && "IntersectionObserver" in window) {
    var SECTIONS = [
      [".fv-info", "01_一言と要点"],
      ["#issues", "02_解決できること"],
      ["#services", "03_サービス内容"],
      ["#about", "04_自己紹介"],
      ["#works", "05_実績"],
      ["#price", "06_料金"],
      ["#faq", "07_Q&A"],
      ["#contact", "08_相談フォーム"]
    ];
    var startSections = function () {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          io.unobserve(entry.target);
          gtag("event", "section_view", { section_name: entry.target.getAttribute("data-ga-section") });
        });
      // セクションの上の方が、画面の下から3割くらいまで入ってきたら「見た」とする
      }, { rootMargin: "0px 0px -30% 0px" });
      SECTIONS.forEach(function (s) {
        var el = document.querySelector(s[0]);
        if (!el) return;
        el.setAttribute("data-ga-section", s[1]);
        io.observe(el);
      });
    };
    // このファイルは <head> で読み込むので、ページの中身ができてから始める
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", startSections);
    else startSections();
  }

  // ---- フォームの送信ボタンを押した（SSGformへの送信）----
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form || !form.action || form.action.indexOf("ssgform.com") === -1) return;
    gtag("event", "form_send");
  }, true);
})();
