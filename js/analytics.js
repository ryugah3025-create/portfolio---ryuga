// アクセス解析（Googleアナリティクス4）
// ポートフォリオ（template/header.php）と /subscription/ の各HTMLの <head> から読み込む。
// 測定IDを変えるときは、このファイルの GA_ID だけ直せばよい
(function () {
  "use strict";

  // GA4の測定ID（GA4の管理画面「データストリーム」に表示される G- から始まるID）
  var GA_ID = "G-TYWXLYXGS7";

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
  gtag("js", new Date());
  gtag("config", GA_ID);

  // どのページの、どのあたりから来た行動かが分かるよう、ページの場所を一緒に送る
  function pageArea() {
    return location.pathname.indexOf("/subscription/") === 0 ? "subscription" : "portfolio";
  }

  // ---- 送信完了ページを開いた ＝ お問い合わせ・お申し込みが1件あった ----
  // GA4の管理画面で「generate_lead」をキーイベント（コンバージョン）に設定すると、成果として数えられる
  var path = location.pathname;
  if (path === "/contact/thanks/" || path === "/subscription/thanks.html") {
    gtag("event", "generate_lead", { form_area: pageArea() });
  }

  // ---- LINEのボタン・リンクを押した ----
  // （ページの表示・スクロール・外部リンクのクリックなどは、GA4の「拡張計測」が自動で取る）
  document.addEventListener("click", function (e) {
    var a = e.target.closest ? e.target.closest('a[href*="lin.ee"]') : null;
    if (!a) return;
    gtag("event", "line_click", {
      form_area: pageArea(),
      link_text: (a.textContent || "").trim().slice(0, 50)
    });
  }, true);

  // ---- フォームの送信ボタンを押した（SSGformへの送信）----
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form || !form.action || form.action.indexOf("ssgform.com") === -1) return;
    gtag("event", "form_send", { form_area: pageArea() });
  }, true);
})();
