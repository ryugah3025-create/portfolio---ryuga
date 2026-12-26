/**
 * ブログ一覧：ギャラリー表示
 * - 最新の記事が中央。2件目から「上・下・右・左」、その外側へ…と新しい順に置く
 * - 端はない。記事の並びを1つの模様として上下左右にくり返し敷きつめ、どこまでも進める
 *   （同じ記事どうしは、できるだけ離れた位置に来るようにしている）
 * - 上下左右のスクロール／スワイプ／矢印キーで、その方向の記事へ瞬時に移動する
 * - 中央の記事をクリックで記事ページへ。まわりの記事をクリックするとその記事へ移動
 */
(function () {
	'use strict';

	var stage = document.getElementById('js-bg-stage');
	var plane = document.getElementById('js-bg-plane');
	if (!stage || !plane) return;

	// サーバーが出力した記事カードは「型」として使い、画面に見えるマスの分だけ複製して並べる
	var templates = Array.prototype.slice.call(plane.querySelectorAll('.bg-card'));
	var N = templates.length;
	if (!N) return;
	templates.forEach(function (t) {
		t.classList.remove('is-active');
		plane.removeChild(t);
	});

	var nowEl = document.getElementById('js-bg-now');
	var hint = document.getElementById('js-bg-hint');
	var SMALL = 0.623; // まわりの記事の縮尺（デザイン：515px → 321px）
	var DURATION = 620; // CSSの transition と同じ

	// 記事同士の余白（写真の幅に対する割合）。どの画面でも、上下左右とも同じ比率の余白になる
	var GAP = 0.45;

	function mod(a, n) { return ((a % n) + n) % n; }

	/* ---------- 置き場所（どのマスにどの記事を置くか） ---------- */
	// 中央から距離 r のマス（ひし形の輪）。上下右左の軸を先に、残りは上から時計回り
	function ring(r) {
		if (r === 0) return [[0, 0]];
		var cells = [];
		for (var x = -r; x <= r; x++) {
			var rest = r - Math.abs(x);
			cells.push([x, -rest]);
			if (rest !== 0) cells.push([x, rest]);
		}
		var axisOrder = function (c) {
			if (c[0] === 0 && c[1] < 0) return 0; // 上
			if (c[0] === 0 && c[1] > 0) return 1; // 下
			if (c[1] === 0 && c[0] > 0) return 2; // 右
			if (c[1] === 0 && c[0] < 0) return 3; // 左
			return 4;
		};
		var angle = function (c) {
			var a = Math.atan2(c[0], -c[1]); // 上を0として時計回り
			return a < 0 ? a + Math.PI * 2 : a;
		};
		cells.sort(function (a, b) {
			var d = axisOrder(a) - axisOrder(b);
			return d !== 0 ? d : angle(a) - angle(b);
		});
		return cells;
	}

	// マス (x, y) の「番号」= (x + B*y) を記事数で割った余り。
	// 同じ番号のマスには同じ記事が入るので、記事の並びが上下左右にすき間なくくり返される。
	// B は「同じ記事どうしがいちばん離れる」→「新しい記事ほど中央の近くに来る」の順で選ぶ
	function repeatDistance(b) {
		var best = Infinity;
		for (var y = 0; y <= N; y++) {
			var x = mod(-b * y, N);
			[x, x - N].forEach(function (xx) {
				if (xx === 0 && y === 0) return;
				best = Math.min(best, Math.abs(xx) + y);
			});
		}
		return best;
	}
	function fill(b) {
		var art = new Array(N); // 番号 → 記事
		var used = 0;
		var cost = 0;
		for (var r = 0; used < N && r <= N; r++) {
			ring(r).forEach(function (c) {
				if (used >= N) return;
				var k = mod(c[0] + b * c[1], N);
				if (art[k] === undefined) {
					art[k] = used++;
					cost += r;
				}
			});
		}
		return { b: b, art: art, cost: cost };
	}
	var plan = (function () {
		if (N < 3) return fill(N === 1 ? 0 : 1);
		var cand = [];
		for (var b = 1; b < N; b++) cand.push({ b: b, d: repeatDistance(b) });
		var maxD = Math.max.apply(null, cand.map(function (c) { return c.d; }));
		var best = null;
		cand.forEach(function (c) {
			if (c.d !== maxD) return;
			var f = fill(c.b);
			if (!best || f.cost < best.cost) best = f;
		});
		return best;
	})();
	function articleAt(x, y) {
		return plan.art[mod(x + plan.b * y, N)];
	}

	var active = { x: 0, y: 0 }; // 中央にいるマス
	var live = {}; // 画面に出しているカード（"x,y" → 要素）
	var locked = false;
	var size = { w: 0, h: 0, gap: 0 };

	function makeCard(x, y) {
		var i = articleAt(x, y);
		var el = templates[i].cloneNode(true);
		el._x = x;
		el._y = y;
		el._i = i;
		el.style.transition = 'none';
		plane.appendChild(el);
		live[x + ',' + y] = el;
		return el;
	}

	function layout() {
		// カードはすべて同じ幅（タイトルは1行）。scale:1 のときの幅と高さを測る
		var key = active.x + ',' + active.y;
		var probe = live[key] || makeCard(active.x, active.y);
		// 横長の記事（.is-wide）は背が低いので、縦長の大きさで測る（並びの間隔は縦長を基準にする）
		var wide = probe.classList.contains('is-wide');
		if (wide) probe.classList.remove('is-wide');
		size.w = probe.offsetWidth;
		size.h = probe.offsetHeight;
		if (wide) probe.classList.add('is-wide');
		size.gap = Math.max(20, size.w * GAP);
		// 隣の記事までの距離（移動の判定に使う）
		stage._sx = (size.w / 2) * (1 + SMALL) + size.gap;
		stage._sy = (size.h / 2) * (1 + SMALL) + size.gap;
		// 操作ガイドの矢印は、中央の記事と上下左右の記事のあいだ（余白のまん中）に置く
		stage.style.setProperty('--gx', (size.w / 2 + size.gap / 2) + 'px');
		stage.style.setProperty('--gy', (size.h / 2 + size.gap / 2) + 'px');
		render();
	}

	// 中央の記事から n マス離れた記事の中心までの距離。
	// 中央（大）→ 余白 → 小 → 余白 → 小 … と詰めて並べるので、どの記事同士のあいだも同じ余白になる
	function offset(n, len) {
		if (n === 0) return 0;
		var k = Math.abs(n);
		var small = len * SMALL;
		var d = len / 2 + size.gap + (k - 1) * (small + size.gap) + small / 2;
		return n < 0 ? -d : d;
	}

	function render() {
		plane.style.transform = 'translate3d(0,0,0)';
		var ax = active.x;
		var ay = active.y;
		// 画面の外まで少し余裕をもって並べる（移動中に端が見えないように）
		var nx = Math.ceil((window.innerWidth * 0.65) / (size.w * SMALL + size.gap)) + 1;
		var ny = Math.ceil((window.innerHeight * 0.65) / (size.h * SMALL + size.gap)) + 1;
		var fresh = [];
		for (var y = ay - ny; y <= ay + ny; y++) {
			for (var x = ax - nx; x <= ax + nx; x++) {
				if (!live[x + ',' + y]) fresh.push(makeCard(x, y));
			}
		}
		Object.keys(live).forEach(function (key) {
			var el = live[key];
			var n = el._x - ax;
			var m = el._y - ay;
			var x, y;
			if (n === 0 || m === 0) {
				// 中央の行・列：大きい中央の記事から外へ詰めて並べる
				x = offset(n, size.w);
				y = offset(m, size.h);
			} else {
				// 斜めの記事：小さい記事どうしの間隔で詰める（上下左右の隣の記事とも、同じ余白になる）
				x = n * (size.w * SMALL + size.gap);
				y = m * (size.h * SMALL + size.gap);
			}
			el.style.setProperty('--x', x + 'px');
			el.style.setProperty('--y', y + 'px');
			var on = n === 0 && m === 0;
			el.classList.toggle('is-active', on);
			var link = el.querySelector('a');
			if (on) {
				link.removeAttribute('tabindex');
				el.removeAttribute('aria-hidden');
			} else {
				link.setAttribute('tabindex', '-1');
				el.setAttribute('aria-hidden', 'true');
			}
			// 範囲の外に出たカードは、動き終わってから片づける
			var inRange = Math.abs(n) <= nx && Math.abs(m) <= ny;
			if (!inRange && !el._drop) {
				el._drop = window.setTimeout(function () {
					if (live[key] === el) delete live[key];
					if (el.parentNode) el.parentNode.removeChild(el);
				}, DURATION + 80);
			} else if (inRange && el._drop) {
				window.clearTimeout(el._drop);
				el._drop = 0;
			}
		});
		if (fresh.length) {
			void plane.offsetWidth; // 新しいカードは、その場に置いてから動きを有効にする
			fresh.forEach(function (el) { el.style.transition = ''; });
		}
		var now = articleAt(ax, ay) + 1;
		if (nowEl) nowEl.textContent = (now < 10 ? '0' : '') + now;
		try { sessionStorage.setItem('ryugaBlogCell', ax + ',' + ay); } catch (e) {}
	}

	function goTo(x, y) {
		if (x === active.x && y === active.y) return;
		active = { x: x, y: y };
		locked = true;
		render();
		if (hint) hint.classList.add('is-hidden');
		// 動いている途中でも、すぐ次の操作を受け付ける（連続で気持ちよく移動できるように）
		window.setTimeout(function () { locked = false; }, 160);
	}

	var DIRS = { up: [0, -1], down: [0, 1], left: [-1, 0], right: [1, 0] };
	var endless = true; // 記事が1件だけのときも、同じ記事が並んだ面の上を動ける

	function move(dir) {
		if (locked) return false;
		if (!endless) {
			bump(dir);
			return false;
		}
		var d = DIRS[dir];
		goTo(active.x + d[0], active.y + d[1]);
		return true;
	}

	function bump(dir) {
		plane.classList.remove('is-bump-up', 'is-bump-down', 'is-bump-left', 'is-bump-right');
		void plane.offsetWidth;
		plane.classList.add('is-bump-' + dir);
	}

	// 画面のどこで操作しても動かす。ただしメニューが開いているとき・ボタンやリンク（記事カード以外）の上は除く
	function menuOpen() {
		return !!document.querySelector('header .hamburger[aria-expanded="true"]');
	}
	function isUiTarget(el) {
		if (!el || !el.closest) return false;
		if (plane.contains(el)) return false;
		return !!el.closest('a, button, input, textarea, select, label, .site-loader');
	}

	/* ---------- ホイール・トラックパッド ---------- */
	// 1回の「払い」で1枚。慣性スクロールの続きは無視し、新しく払ったら（勢いが急に増えたら）すぐ次へ
	var acc = [0, 0];
	var spent = false;
	var lastWheelT = 0;
	var lastMag = 0;
	var lastMoveT = 0;
	window.addEventListener('wheel', function (ev) {
		if (menuOpen()) return;
		ev.preventDefault();
		var now = performance.now();
		var unit = ev.deltaMode === 1 ? 30 : (ev.deltaMode === 2 ? window.innerHeight : 1);
		var dx = ev.deltaX * unit;
		var dy = ev.deltaY * unit;
		if (ev.shiftKey && !dx) { dx = dy; dy = 0; }
		var mag = Math.max(Math.abs(dx), Math.abs(dy));
		var gap = now - lastWheelT;
		var fresh = gap > 110 || (mag > lastMag * 1.5 && mag > 10 && now - lastMoveT > 200);
		lastWheelT = now;
		lastMag = mag;
		if (fresh) {
			spent = false;
			acc = [0, 0];
		}
		if (spent) return;
		acc[0] += dx;
		acc[1] += dy;
		var TH = 14;
		if (Math.abs(acc[0]) < TH && Math.abs(acc[1]) < TH) return;
		var dir = Math.abs(acc[0]) > Math.abs(acc[1]) ? (acc[0] > 0 ? 'right' : 'left') : (acc[1] > 0 ? 'down' : 'up');
		acc = [0, 0];
		spent = true;
		lastMoveT = now;
		locked = false; // ホイールは「払い」の判定だけで区切る
		move(dir);
	}, { passive: false });

	/* ---------- ドラッグ・スワイプ（指やマウスに吸いついて動き、離すとその方向へ） ---------- */
	var drag = null;
	var dragged = false;

	function currentOffset() {
		var m = new DOMMatrixReadOnly(getComputedStyle(plane).transform);
		return [m.m41, m.m42];
	}
	function setPlane(x, y, animate) {
		plane.style.transition = animate ? '' : 'none';
		plane.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
	}

	document.addEventListener('pointerdown', function (ev) {
		if (ev.button !== 0 || menuOpen() || isUiTarget(ev.target)) return;
		var base = currentOffset(); // 動いている途中でも、その場からつかめる
		setPlane(base[0], base[1], false);
		drag = { id: ev.pointerId, x: ev.clientX, y: ev.clientY, base: base, axis: null, t0: performance.now(), samples: [[ev.clientX, ev.clientY, performance.now()]] };
		dragged = false;
	});

	document.addEventListener('pointermove', function (ev) {
		if (!drag || ev.pointerId !== drag.id) return;
		var dx = ev.clientX - drag.x;
		var dy = ev.clientY - drag.y;
		if (!drag.axis) {
			if (Math.max(Math.abs(dx), Math.abs(dy)) < 6) return;
			drag.axis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y'; // 縦か横、最初に動いた向きに固定
			dragged = true;
			if (hint) hint.classList.add('is-hidden');
			document.documentElement.classList.add('is-bg-dragging');
		}
		drag.samples.push([ev.clientX, ev.clientY, performance.now()]);
		if (drag.samples.length > 6) drag.samples.shift();
		var d = drag.axis === 'x' ? dx : dy;
		if (!endless) d = d * 0.25; // 動けないときは、ゴムのように重く
		setPlane(drag.base[0] + (drag.axis === 'x' ? d : 0), drag.base[1] + (drag.axis === 'y' ? d : 0), false);
	});

	function endDrag(ev) {
		if (!drag || ev.pointerId !== drag.id) return;
		var g = drag;
		drag = null;
		document.documentElement.classList.remove('is-bg-dragging');
		if (!g.axis) { render(); return; }
		var dx = ev.clientX - g.x;
		var dy = ev.clientY - g.y;
		var d = g.axis === 'x' ? dx : dy;
		// 離す直前の速さ（px/ms）
		var s0 = g.samples[0];
		var s1 = g.samples[g.samples.length - 1];
		var dt = Math.max(1, s1[2] - s0[2]);
		var v = g.axis === 'x' ? (s1[0] - s0[0]) / dt : (s1[1] - s0[1]) / dt;
		var span = g.axis === 'x' ? stage._sx : stage._sy;
		var quick = performance.now() - g.samples[0][2] < 260 || (g.t0 && performance.now() - g.t0 < 300);
		// 短くても、素早く払えば移動（速さ、または「短時間でそこそこ動いた」で判定）
		var flick = Math.sign(v) === Math.sign(d) && (Math.abs(v) > 0.18 || (quick && Math.abs(d) > 24));
		var far = Math.abs(d) > span * 0.1;
		plane.style.transition = '';
		if (flick || far) {
			var dir = g.axis === 'x' ? (d < 0 ? 'right' : 'left') : (d < 0 ? 'down' : 'up');
			locked = false;
			if (move(dir)) return;
		}
		render(); // 元の位置にすっと戻す
	}
	document.addEventListener('pointerup', endDrag);
	document.addEventListener('pointercancel', endDrag);

	/* ---------- クリック ---------- */
	plane.addEventListener('click', function (ev) {
		var card = ev.target.closest('.bg-card');
		if (!card) return;
		if (dragged) { ev.preventDefault(); dragged = false; return; } // ドラッグしたあとは記事を開かない
		if (card._x !== active.x || card._y !== active.y) {
			ev.preventDefault();
			locked = false;
			goTo(card._x, card._y);
		}
	});
	plane.addEventListener('dragstart', function (ev) { ev.preventDefault(); });

	/* ---------- キーボード ---------- */
	var KEYS = { ArrowUp: 'up', ArrowDown: 'down', ArrowLeft: 'left', ArrowRight: 'right' };
	document.addEventListener('keydown', function (ev) {
		if (ev.altKey || ev.ctrlKey || ev.metaKey) return;
		var t = ev.target;
		if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
		if (menuOpen()) return;
		var dir = KEYS[ev.key];
		if (!dir) return;
		ev.preventDefault();
		if (ev.repeat && locked) return;
		locked = false;
		move(dir);
	});

	/* ---------- はじめの表示 ---------- */
	// 記事から「戻る」で帰ってきたときは、見ていたマスから
	var returning = false;
	try {
		var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
		var saved = (sessionStorage.getItem('ryugaBlogCell') || '').split(',');
		if (nav && nav.type === 'back_forward' && saved.length === 2) {
			var sx = parseInt(saved[0], 10);
			var sy = parseInt(saved[1], 10);
			if (isFinite(sx) && isFinite(sy) && (sx || sy)) {
				active = { x: sx, y: sy };
				returning = true;
				if (hint) hint.classList.add('is-hidden');
			}
		}
	} catch (e) {}

	function relayout() {
		plane.style.transition = 'none';
		Object.keys(live).forEach(function (k) { live[k].style.transition = 'none'; });
		layout();
		void plane.offsetWidth;
		plane.style.transition = '';
		Object.keys(live).forEach(function (k) { live[k].style.transition = ''; });
	}
	relayout();
	stage.classList.add('is-ready');

	var resizeTimer = 0;
	window.addEventListener('resize', function () {
		window.clearTimeout(resizeTimer);
		resizeTimer = window.setTimeout(relayout, 120);
	});

	/* ---------- しばらく操作がないとき：上下左右に動かせることを知らせる ---------- */
	// 1分さわらずにいると、中央の記事のまわりに矢印を出す（矢印を押してもその方向へ移動できる）
	var IDLE = 60000;
	var guide = document.createElement('div');
	guide.className = 'bg-guide';
	guide.innerHTML =
		'<button type="button" class="bg-guide-up" data-dir="up" aria-label="上の記事へ"></button>' +
		'<button type="button" class="bg-guide-down" data-dir="down" aria-label="下の記事へ"></button>' +
		'<button type="button" class="bg-guide-left" data-dir="left" aria-label="左の記事へ"></button>' +
		'<button type="button" class="bg-guide-right" data-dir="right" aria-label="右の記事へ"></button>' +
		// 画面中央：操作のしかた（点が上→右→下→左となぞる）
		'<p class="bg-guide-center"><span class="bg-guide-pad" aria-hidden="true"><i></i></span><span class="bg-guide-text"></span></p>';
	var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	guide.querySelector('.bg-guide-text').innerHTML = finePointer ? 'ドラッグ・スクロール<br>で移動' : 'スワイプで移動';
	guide.setAttribute('aria-hidden', 'true');
	stage.appendChild(guide);
	var guideButtons = Array.prototype.slice.call(guide.querySelectorAll('button'));
	guideButtons.forEach(function (b) { b.tabIndex = -1; });

	var idleTimer = 0;
	function showGuide() {
		if (!endless || menuOpen() || document.hidden) { idleTimer = window.setTimeout(showGuide, IDLE); return; }
		guide.classList.add('is-on');
		guide.removeAttribute('aria-hidden');
		guideButtons.forEach(function (b) { b.tabIndex = 0; });
	}
	function hideGuide() {
		if (!guide.classList.contains('is-on')) return;
		guide.classList.remove('is-on');
		guide.setAttribute('aria-hidden', 'true');
		guideButtons.forEach(function (b) { b.tabIndex = -1; });
	}
	var touched = false;
	var introTimer = 0;
	function wake(ev) {
		if (ev && ev.target && ev.target.closest && ev.target.closest('.bg-guide button')) return; // 矢印を押したときは下で処理
		if (ev) touched = true;
		window.clearTimeout(introTimer);
		hideGuide();
		window.clearTimeout(idleTimer);
		idleTimer = window.setTimeout(showGuide, IDLE);
	}
	// ページを開いたとき：ローディング画面が消えたら一度だけ案内を出し、少ししたら（または操作したら）消す
	var INTRO = 4500;
	function intro() {
		if (touched || !endless) return;
		showGuide();
		introTimer = window.setTimeout(wake, INTRO);
	}
	function afterLoading(fn) {
		var root = document.documentElement;
		if (!root.classList.contains('is-loading')) { window.setTimeout(fn, 500); return; }
		var mo = new MutationObserver(function () {
			if (root.classList.contains('is-loading')) return;
			mo.disconnect();
			window.setTimeout(fn, 500);
		});
		mo.observe(root, { attributes: true, attributeFilter: ['class'] });
	}
	['wheel', 'pointerdown', 'keydown', 'touchstart'].forEach(function (type) {
		window.addEventListener(type, wake, { passive: true, capture: true });
	});
	guide.addEventListener('click', function (ev) {
		var b = ev.target.closest('button');
		if (!b) return;
		locked = false;
		move(b.getAttribute('data-dir'));
		wake();
	});
	wake();
	// 記事から「戻る」で帰ってきたときは、もう知っているので最初の案内は出さない
	if (!returning) afterLoading(intro);

	/* ---------- ホバー：画像が波打つ ---------- */
	// SVGフィルター（ゆらぎ模様で画像をずらす）を、マウスを乗せた記事の画像にだけかける
	// 乗せた瞬間に大きく波打ち、乗せている間はゆっくり揺れ続け、離すと静かに収まる
	var canWave = window.matchMedia &&
		window.matchMedia('(hover: hover) and (pointer: fine)').matches &&
		!window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (canWave) {
		var NS = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS(NS, 'svg');
		svg.setAttribute('aria-hidden', 'true');
		svg.setAttribute('width', '0');
		svg.setAttribute('height', '0');
		svg.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden';
		svg.innerHTML =
			'<filter id="bg-wave" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">' +
				'<feTurbulence type="fractalNoise" baseFrequency="0.003 0.01" numOctaves="2" seed="7" result="noise"/>' +
				'<feDisplacementMap in="SourceGraphic" in2="noise" scale="0" xChannelSelector="R" yChannelSelector="G"/>' +
			'</filter>';
		document.body.appendChild(svg);
		var turb = svg.querySelector('feTurbulence');
		var disp = svg.querySelector('feDisplacementMap');

		var WAVE_PEAK = 0.09;   // 乗せた瞬間の波の強さ（画像の幅に対する割合）
		var WAVE_KEEP = 0.045;  // 乗せている間の波の強さ
		var wave = { el: null, card: null, w: 0, amp: 0, goal: 0, start: 0, raf: 0 };

		var waveTick = function (now) {
			var e = now - wave.start;
			if (wave.goal > 0 && e > 380) wave.goal = WAVE_KEEP; // 最初のひと波のあとは、弱く揺れ続ける
			wave.amp += (wave.goal - wave.amp) * (wave.goal > wave.amp ? 0.18 : 0.08);
			var w = wave.w || 1;
			// 模様の細かさを少しずつ変えて、波が流れているように見せる
			var fx = (1.6 / w) * (1 + 0.18 * Math.sin(e * 0.0016));
			var fy = (4.2 / w) * (1 + 0.22 * Math.cos(e * 0.0011));
			turb.setAttribute('baseFrequency', fx.toFixed(5) + ' ' + fy.toFixed(5));
			disp.setAttribute('scale', (wave.amp * w * (0.85 + 0.15 * Math.sin(e * 0.005))).toFixed(2));
			if (wave.goal === 0 && wave.amp < 0.002) {
				waveClear();
				return;
			}
			wave.raf = window.requestAnimationFrame(waveTick);
		};
		var waveClear = function () {
			window.cancelAnimationFrame(wave.raf);
			wave.raf = 0;
			if (wave.el) wave.el.style.filter = '';
			if (wave.card) wave.card.classList.remove('is-waving');
			wave.el = wave.card = null;
			wave.amp = 0;
		};
		var waveStart = function (card) {
			var media = card.querySelector('.bg-card-img img'); // 写真だけ波打たせる（写真がない記事の文字は波打たせない）
			if (!media) return;
			if (wave.card !== card) {
				waveClear();
				wave.el = media;
				wave.card = card;
				wave.w = card.querySelector('.bg-card-img').offsetWidth;
				media.style.filter = 'url(#bg-wave)';
				card.classList.add('is-waving');
			}
			wave.start = performance.now();
			wave.goal = WAVE_PEAK;
			if (!wave.raf) wave.raf = window.requestAnimationFrame(waveTick);
		};

		// カードは移動のたびに作り直されるので、まとめて plane で受ける
		plane.addEventListener('pointerover', function (ev) {
			if (ev.pointerType !== 'mouse' || document.documentElement.classList.contains('is-bg-dragging')) return;
			var img = ev.target.closest('.bg-card-img');
			if (!img || img.contains(ev.relatedTarget)) return;
			waveStart(img.closest('.bg-card'));
		});
		plane.addEventListener('pointerout', function (ev) {
			var img = ev.target.closest('.bg-card-img');
			if (!img || img.contains(ev.relatedTarget)) return;
			if (wave.card === img.closest('.bg-card')) wave.goal = 0;
		});
		// ドラッグを始めたら止める
		document.addEventListener('pointerdown', function () { if (wave.card) wave.goal = 0; });
	}

	// 戻るボタンでページが復元されたときに、位置を合わせ直す
	window.addEventListener('pageshow', function (ev) {
		if (ev.persisted) layout();
	});
})();
