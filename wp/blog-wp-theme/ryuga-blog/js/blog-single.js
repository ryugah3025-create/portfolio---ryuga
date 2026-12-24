/**
 * 記事ページ：選択式の画像
 * 小さな画像を押す（PCはマウスを乗せる）と、大きな画像がその画像に切り替わる
 */
(function () {
	'use strict';

	var galleries = document.querySelectorAll('[data-bs-gallery]');
	var canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

	Array.prototype.forEach.call(galleries, function (g) {
		var mains = g.querySelectorAll('.bs-gallery-main img');
		var thumbs = g.querySelectorAll('.bs-gallery-thumb');

		function show(i) {
			Array.prototype.forEach.call(mains, function (img, k) {
				img.classList.toggle('is-on', k === i);
				if (k === i) img.removeAttribute('aria-hidden'); else img.setAttribute('aria-hidden', 'true');
				if (k === i && img.loading === 'lazy') img.loading = 'eager';
			});
			Array.prototype.forEach.call(thumbs, function (t, k) {
				t.classList.toggle('is-on', k === i);
				t.setAttribute('aria-pressed', k === i ? 'true' : 'false');
			});
		}

		Array.prototype.forEach.call(thumbs, function (t, i) {
			t.addEventListener('click', function () { show(i); });
			if (canHover) t.addEventListener('mouseenter', function () { show(i); });
		});

		// 大きな画像はあらかじめ読み込んでおく（切り替えたときにすぐ出るように）
		window.addEventListener('load', function () {
			Array.prototype.forEach.call(mains, function (img) { img.loading = 'eager'; });
		});
	});
})();
