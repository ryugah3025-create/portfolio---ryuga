<?php
// 最後の「終わり」フッター。読み込む前に次の変数を設定すると、ページごとに変えられる（すべて省略可）
//   $endingHide  : true にすると、このフッター（顔と「終わり」）を出さない
//   $endingTitle : 「終わり」の代わりに出す言葉（例: 'ありがとう。'）。1文字ずつ降ってくる
//   $endingNote  : 見出しの下に小さく出す文（HTML可）
//   $endingTag   : 見出しのタグ（既定 'h2'。そのページの主役の見出しにするときは 'h1'）
//   $endingMod   : footerに付ける追加のclass（例: 'ending--thanks'。位置・大きさの調整用）
if (empty($endingHide)) :
  $endingTitleText = isset($endingTitle) && $endingTitle !== '' ? $endingTitle : '終わり';
  $endingTagName = isset($endingTag) && in_array($endingTag, ['h1', 'h2'], true) ? $endingTag : 'h2';
  $endingChars = preg_split('//u', $endingTitleText, -1, PREG_SPLIT_NO_EMPTY);
  $endingEsc = function ($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); };
?>
<footer class="ending<?php echo !empty($endingMod) ? ' ' . $endingEsc($endingMod) : ''; ?>" id="js-service-next">
    <div class="ending-stage">
        <div class="ending-canvas" id="js-ending-canvas">
            <div class="ending-face" id="js-ending-face">
                <img src="/images/about-face.png" alt="原龍我の似顔絵">
            </div>
            <<?php echo $endingTagName; ?> class="ending-title" id="js-ending-title" aria-label="<?php echo $endingEsc($endingTitleText); ?>"><?php foreach ($endingChars as $ch) : ?><span class="ending-char" aria-hidden="true"><?php echo $endingEsc($ch); ?></span><?php endforeach; ?></<?php echo $endingTagName; ?>>
<?php if (!empty($endingNote)) : ?>
            <p class="ending-note js-ending-fade"><?php echo $endingNote; ?></p>
<?php endif; ?>
        </div>
        <div class="ending-bar">
            <nav class="ending-menu-wide js-ending-fade">
                <ul>
                    <li><a href="/blog/index.php">BLOG</a></li>
                    <li><a href="/works/index.php">WORKS</a></li>
                    <li><a href="/about/index.php">ABOUT</a></li>
                    <li><a href="/subscription/">サブスク</a></li>
                    <li><a href="/contact/">CONTACT</a></li>
                </ul>
            </nav>
            <p class="ending-copyright-wide js-ending-fade"><small>&copy;2026 原龍我</small></p>
        </div>
    </div>
</footer>
<?php endif; ?>
<?php if (empty($gsapLoaded)) : ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<?php endif; ?>
<script src="/js/ending-footer.js?v=<?php echo @filemtime(dirname(__FILE__) . '/../js/ending-footer.js'); ?>"></script>
<script src="/js/header-menu.js?v=<?php echo @filemtime(dirname(__FILE__) . '/../js/header-menu.js'); ?>"></script>
<script src="/js/new.js?v=<?php echo @filemtime(dirname(__FILE__) . '/../js/new.js'); ?>"></script>
<?php if (!empty($useWpHead) && function_exists('wp_footer')) { wp_footer(); } ?>
</body>
</html>
