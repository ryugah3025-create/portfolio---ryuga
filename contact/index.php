<?php
$pageTitle = 'CONTACT｜お問い合わせ | 原龍我（ハラリュウガ）';
$pageDescription = 'ホームページ制作・Web制作・Web運用のご相談、お見積りは、原龍我（ハラリュウガ）までお気軽にお問い合わせください。';
$pagePath = '/contact/';
$pageCrumb = 'CONTACT';

// SSGformのフォームID（管理画面で発行される https://ssgform.com/s/○○○ の ○○○ の部分）。
// 送信先メールアドレス・自動返信・送信後に移動するページ（/contact/thanks/）は、SSGformの管理画面で設定する
$ssgformId = 'bxPYf5iRvUho';

// このページでは、最後の「終わり」フッター（顔）は出さない（送信完了ページで「ありがとう。」として出す）
$endingHide = true;
?>
<?php include ( dirname(__FILE__) . '/../template/header.php' ); ?>
<link rel="stylesheet" href="/css/contact.css?v=<?php echo @filemtime(dirname(__FILE__) . '/../css/contact.css'); ?>">

	<main class="contact">
		<article class="content">
			<div class="contact-head">
				<h1 class="contact-title">CONTACT</h1>
				<p class="contact-lead">ホームページ制作・Web運用のご相談、お見積りなど、<br class="pc">お気軽にお問い合わせください。<br>2営業日以内にご返信いたします。</p>
			</div>

			<div class="contact-line">
				<p class="contact-line-text">LINEでも気軽にご相談いただけます</p>
				<!-- TOPのABOUT「VIEW MORE」と同じ、手描きの線で囲むボタン（線は js/contact.js が、画面に入ったら描いていく） -->
				<a class="contact-line-btn" id="js-contact-line-btn" href="https://lin.ee/VNnLIPN" target="_blank" rel="noopener"><span class="contact-line-btn-text">LINEで相談する<svg class="contact-line-btn-line" viewBox="0 0 971 325" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path id="js-contact-line-path" d="M459.95 287.848C459.726 287.848 459.502 287.848 411.111 287.848C362.721 287.848 266.172 287.848 204.4 284.604C83.4313 278.251 42.7927 238.245 16.4957 209.002C-3.02692 187.293 0.494349 143.288 2.91964 109.43C7.61795 43.8398 163.205 35.539 219.381 22.8881C251.839 15.5785 292.815 8.76357 379.065 4.55246C465.316 0.341358 595.726 -0.471205 679.125 3.99771C762.524 8.46662 794.96 18.2416 829.43 32.4823C900.813 61.972 939.127 88.3334 944.155 101.726C952.332 123.503 945.117 146.674 938.724 162.219C924.804 196.07 871.904 232.526 790.159 281.238C690.947 340.359 638.969 321.99 564.614 314.252C516.481 309.243 448.691 291.04 389.839 280.151C283.99 260.567 216.863 252.064 179.789 238.997C100.484 211.045 66.4573 176.291 41.8821 155.616C31.9194 147.235 29.8815 135.566 28.5309 124.035C26.8599 109.769 31.2007 98.0893 38.2792 91.3204C55.6814 74.6794 80.4354 71.2148 123.115 60.1458C159.473 50.716 226.59 37.2522 337.549 27.7292C448.507 18.2062 601.505 13.9796 698.187 14.0914C830.68 14.2447 879.584 26.585 903.251 33.7933C925.993 40.7196 939.508 51.7425 946.157 59.2124C961.969 76.9772 968.603 133.225 969.692 205.969C970.287 245.769 905.551 262.098 768.864 299.856C729.735 310.665 696.503 312.85 646.969 314.843C597.434 316.836 532.072 316.424 491.505 315.023C437.051 313.143 377.554 304.103 305.394 295.963C278.622 292.518 271.843 290.462 249.592 285.234C227.341 280.006 189.823 271.668 139.409 261.461"></path></svg></span></a>
			</div>

			<form class="contact-form" id="js-contact-form" action="https://ssgform.com/s/<?php echo htmlspecialchars($ssgformId, ENT_QUOTES, 'UTF-8'); ?>" method="post">
				<p class="contact-way">メールで相談する</p>

				<div class="contact-field">
					<label for="f-name">お名前<span class="contact-req">必須</span></label>
					<input id="f-name" type="text" name="お名前" autocomplete="name" required>
				</div>

				<div class="contact-field">
					<label for="f-company">会社名・屋号</label>
					<input id="f-company" type="text" name="会社名・屋号" autocomplete="organization">
				</div>

				<div class="contact-field">
					<label for="f-email">メールアドレス<span class="contact-req">必須</span></label>
					<input id="f-email" type="email" name="メールアドレス" autocomplete="email" inputmode="email" required>
				</div>

				<fieldset class="contact-field">
					<legend>ご相談内容<span class="contact-req">必須</span></legend>
					<div class="contact-choices">
						<label class="contact-choice"><input type="radio" name="ご相談内容" value="ホームページ制作" required><span>ホームページ制作</span></label>
						<label class="contact-choice"><input type="radio" name="ご相談内容" value="リニューアル"><span>リニューアル</span></label>
						<label class="contact-choice"><input type="radio" name="ご相談内容" value="Web運用・保守"><span>Web運用・保守</span></label>
						<label class="contact-choice"><input type="radio" name="ご相談内容" value="その他"><span>その他</span></label>
					</div>
				</fieldset>

				<div class="contact-field">
					<label for="f-budget">ご予算</label>
					<select id="f-budget" name="ご予算">
						<option value="">選択してください</option>
						<option value="〜10万円">〜10万円</option>
						<option value="10〜30万円">10〜30万円</option>
						<option value="30〜50万円">30〜50万円</option>
						<option value="50万円以上">50万円以上</option>
						<option value="未定・相談したい">未定・相談したい</option>
					</select>
				</div>

				<div class="contact-field">
					<label for="f-message">お問い合わせ内容<span class="contact-req">必須</span></label>
					<textarea id="f-message" name="お問い合わせ内容" rows="8" placeholder="ご希望の時期や、参考にしたいサイトなどがあればご記入ください" required></textarea>
				</div>

				<label class="contact-agree"><input type="checkbox" name="プライバシーポリシーへの同意" value="同意する" required><span><a href="/subscription/policy.html" target="_blank" rel="noopener">プライバシーポリシー</a>に同意する</span></label>

				<button class="contact-submit" type="submit">送信する</button>
			</form>
		</article>
	</main>

<script src="/js/contact.js?v=<?php echo @filemtime(dirname(__FILE__) . '/../js/contact.js'); ?>"></script>
<?php include ( dirname(__FILE__) . '/../template/footer.php' ); ?>
