<?php
/**
 * 記事ページ（/blog/記事のスラッグ/）
 *
 * 見た目は、記事の編集画面の「記事のデザイン」で選ぶ（functions.php の ryuga_layouts()）
 *   image    … 画像あり（左に画像1枚。本文は右から始まり、画像の下は全幅に回り込む）
 *   gallery  … 画像あり複数・選択式（大きな画像＋小さな画像。押すと切り替わる。本文は右の列）
 *   sections … 画像あり複数・記事も複数（「区切り」ブロックごとに、画像と本文を左右交互に）
 *   text     … 画像なし
 * 画像は「アイキャッチ画像」＋「本文に入れた画像」を使う
 */
if (!defined('ABSPATH')) {
	exit;
}
the_post();
$article = ryuga_post_data();
$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

$bodyHtml = apply_filters('the_content', get_the_content());
$plainBody = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(has_excerpt() ? get_the_excerpt() : $bodyHtml)));

/* ---------- 画像と、デザインの決定 ---------- */
$featured = has_post_thumbnail() ? ryuga_image_item(get_post_thumbnail_id()) : null;
$taken = ryuga_take_images($bodyHtml);
$allImages = array_merge($featured ? array($featured) : array(), $taken['images']);
$hasBreak = (bool) preg_match('#<hr\b#i', $bodyHtml);

$layout = get_post_meta(get_the_ID(), RYUGA_LAYOUT_KEY, true);
if (!isset(ryuga_layouts()[$layout]) || $layout === 'auto') {
	$n = count($allImages);
	if ($n === 0) {
		$layout = 'text';
	} elseif ($n === 1) {
		$layout = 'image';
	} else {
		$layout = $hasBreak ? 'sections' : 'gallery';
	}
}

// デザインごとに「画像」と「本文」を組み立てる
$blocks = array(); // array(array('images' => [...], 'html' => '...'), ...)
if ($layout === 'text') {
	// 画像なし：アイキャッチは出さず、本文の画像は本文の中にそのまま
	$blocks[] = array('images' => array(), 'html' => $bodyHtml);
} elseif ($layout === 'image') {
	// 画像あり：アイキャッチ（なければ本文の最初の画像）を左に。ほかの本文の画像は本文の中にそのまま
	if ($featured) {
		$blocks[] = array('images' => array($featured), 'html' => $bodyHtml);
	} else {
		$one = ryuga_take_images($bodyHtml);
		$first = $one['images'] ? $one['images'][0] : null;
		// 最初の画像だけを本文から抜く
		$html = $bodyHtml;
		if ($first) {
			$count = 0;
			$html = preg_replace_callback('#<figure\b[^>]*>(?:(?!</figure>).)*?<img\b[^>]*>(?:(?!</figure>).)*?</figure>|<p>\s*(?:<a\b[^>]*>)?\s*<img\b[^>]*>\s*(?:</a>)?\s*</p>#is', function ($m) use (&$count) {
				return $count++ === 0 ? '' : $m[0];
			}, $bodyHtml);
		}
		$blocks[] = array('images' => $first ? array($first) : array(), 'html' => $html);
	}
} elseif ($layout === 'gallery') {
	// 選択式：アイキャッチ＋本文の画像をすべて左に集める
	$blocks[] = array('images' => $allImages, 'html' => $taken['html']);
} else {
	// 記事も複数：「区切り」ごとに、その区切りの中の画像を横に出す。最初の区切りにはアイキャッチも
	foreach (ryuga_split_sections($bodyHtml) as $i => $part) {
		$t = ryuga_take_images($part);
		$imgs = $t['images'];
		if ($i === 0 && $featured) {
			array_unshift($imgs, $featured);
		}
		$blocks[] = array('images' => $imgs, 'html' => $t['html']);
	}
	if (!$blocks) {
		$blocks[] = array('images' => $featured ? array($featured) : array(), 'html' => '');
	}
}

// 検索結果に出るタイトル・説明。編集画面の「検索結果に出るタイトル・説明」が空なら自動で作る
$seoTitle = get_post_meta(get_the_ID(), RYUGA_SEO_TITLE_KEY, true);
$seoDesc = get_post_meta(get_the_ID(), RYUGA_SEO_DESC_KEY, true);
$pageTitle = ($seoTitle !== '' ? $seoTitle : $article['plain']) . RYUGA_TITLE_SUFFIX;
$pageDescription = $seoDesc !== '' ? $seoDesc : (mb_strlen($plainBody) > 110 ? mb_substr($plainBody, 0, 110) . '…' : $plainBody);
$pagePath = wp_make_link_relative($article['url']);
$pageCrumb = $article['plain'];
$pageType = 'article';
$pageNoindex = is_preview() || get_post_status() !== 'publish';
$bodyClass = 'blog-page blog-single';
$useWpHead = true;
$endingHide = true; // 記事ページは下の「終わり」フッターを出さない

$next = get_previous_post(); // 次の記事 = 1つ古い記事
$prev = get_next_post();     // 前の記事 = 1つ新しい記事
$cats = array_filter(get_the_category(), function ($c) { return $c->slug !== 'uncategorized'; });

/** 画像（1枚なら写真だけ、2枚以上なら「選択式」） */
$renderMedia = function ($images, $eager) use ($e) {
	if (!$images) {
		return;
	}
	$loading = $eager ? 'eager' : 'lazy';
	if (count($images) === 1) {
		$img = $images[0];
		echo '<figure class="bs-media"><img src="' . esc_url($img['src']) . '" alt="' . $e($img['alt']) . '"' . ($img['w'] ? ' width="' . $img['w'] . '" height="' . $img['h'] . '"' : '') . ' loading="' . $loading . '" decoding="async"></figure>';
		return;
	}
	echo '<div class="bs-media bs-gallery" data-bs-gallery>';
	echo '<div class="bs-gallery-main">';
	foreach ($images as $i => $img) {
		echo '<img class="' . ($i === 0 ? 'is-on' : '') . '" src="' . esc_url($img['src']) . '" alt="' . $e($img['alt']) . '"' . ($i === 0 ? '' : ' aria-hidden="true"') . ' loading="' . ($i === 0 ? $loading : 'lazy') . '" decoding="async">';
	}
	echo '</div>';
	echo '<ul class="bs-gallery-thumbs">';
	foreach ($images as $i => $img) {
		echo '<li><button type="button" class="bs-gallery-thumb' . ($i === 0 ? ' is-on' : '') . '" aria-label="' . ($i + 1) . '枚目の画像を表示"' . ' aria-pressed="' . ($i === 0 ? 'true' : 'false') . '"><img src="' . esc_url($img['src']) . '" alt="" loading="lazy" decoding="async"></button></li>';
	}
	echo '</ul>';
	echo '</div>';
};
?>
<?php include ryuga_site_file('/template/header.php'); ?>

	<?php
	$blogPosting = array(
		'@context' => 'https://schema.org',
		'@type' => 'BlogPosting',
		'headline' => $article['plain'],
		'description' => $pageDescription,
		'datePublished' => get_the_date('c'),
		'dateModified' => get_the_modified_date('c'),
		'author' => array('@type' => 'Person', 'name' => '原龍我', 'url' => $siteUrl . '/'),
		'publisher' => array('@type' => 'Person', 'name' => '原龍我'),
		'mainEntityOfPage' => $siteUrl . $pagePath,
		'image' => $allImages ? $allImages[0]['full'] : $siteUrl . '/images/blog/card.webp',
		'inLanguage' => 'ja',
	);
	?>
	<script type="application/ld+json"><?php echo wp_json_encode($blogPosting, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>

	<main class="bs bs--<?php echo $e($layout); ?>">
		<article class="bs-article">
<?php foreach ($blocks as $i => $block) : ?>
			<section class="bs-sec<?php echo $block['images'] ? ' has-media' : ''; ?><?php echo $i % 2 ? ' is-flip' : ''; ?>">
				<?php $renderMedia($block['images'], $i === 0); ?>

				<div class="bs-text">
<?php if ($i === 0) : ?>
					<div class="bs-head">
						<time class="bs-date" datetime="<?php echo $e($article['iso']); ?>"><?php echo $e($article['year'] . '/' . $article['month'] . '/' . $article['day']); ?></time>
						<h1 class="bs-title"><?php echo $e($article['plain']); ?></h1>
<?php if ($cats) : ?>
						<p class="bs-cats"><?php foreach ($cats as $c) : ?><a href="<?php echo esc_url(get_category_link($c)); ?>"><?php echo $e($c->name); ?></a><?php endforeach; ?></p>
<?php endif; ?>
					</div>
<?php endif; ?>
					<div class="bs-body">
						<?php echo $block['html']; ?>
					</div>
				</div>
			</section>
<?php endforeach; ?>
		</article>

		<nav class="bs-nav" aria-label="記事の移動">
<?php if ($prev) : ?>
			<a class="bs-nav-prev" href="<?php echo esc_url(get_permalink($prev)); ?>"><span>前の記事</span><?php echo $e(wp_strip_all_tags(get_the_title($prev))); ?></a>
<?php else : ?>
			<span class="bs-nav-prev is-empty" aria-hidden="true"></span>
<?php endif; ?>
			<a class="bs-nav-back" href="<?php echo esc_url(home_url('/')); ?>">一覧に戻る</a>
<?php if ($next) : ?>
			<a class="bs-nav-next" href="<?php echo esc_url(get_permalink($next)); ?>"><span>次の記事</span><?php echo $e(wp_strip_all_tags(get_the_title($next))); ?></a>
<?php else : ?>
			<span class="bs-nav-next is-empty" aria-hidden="true"></span>
<?php endif; ?>
		</nav>
	</main>

<?php include ryuga_site_file('/template/footer.php'); ?>
