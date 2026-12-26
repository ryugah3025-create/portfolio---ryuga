<?php
/**
 * ブログ一覧（/blog/）と、カテゴリーなどの一覧ページ
 *
 * 表示は2種類（左下の「リスト」ボタンで切り替え）
 *   ギャラリー … /blog/            最新の記事が中央。上・下・右・左…の順に新しい記事を置き、上下左右に移動して見る
 *   リスト     … /blog/?view=list  10件ずつ縦に並べる。11件目からはページ送り
 */
if (!defined('ABSPATH')) {
	exit;
}

$isList = ryuga_is_list_view();
$isArchive = is_archive();
$archiveName = '';
if ($isArchive) {
	$archiveName = (is_category() || is_tag()) ? single_term_title('', false) : wp_strip_all_tags(get_the_archive_title());
}
$paged = max(1, (int) get_query_var('paged'));

$pageTitle = ($isArchive ? $archiveName . '｜' : '') . 'BLOG' . ($isList && $paged > 1 ? '（' . $paged . 'ページ目）' : '') . '｜原龍我（ハラリュウガ）';
$pageDescription = '原龍我（ハラリュウガ）が、Web制作・Web運用にまつわる話などを綴るブログです。';
if ($isArchive) {
	$termDesc = wp_strip_all_tags(term_description());
	$pageDescription = $termDesc !== '' ? $termDesc : '「' . $archiveName . '」の記事一覧｜' . $pageDescription;
}
$baseUrl = $isArchive ? get_pagenum_link(1) : home_url('/');
$pagePath = wp_make_link_relative($baseUrl);
$pageNoindex = $isList; // リスト表示はギャラリーと同じ記事の並べ替えなので、検索結果にはギャラリーだけ出す
$pageCrumb = $isArchive ? $archiveName : 'BLOG';
$bodyClass = 'blog-page blog-index ' . ($isList ? 'is-blog-list' : 'is-blog-gallery');
$useWpHead = true;
$endingHide = true; // ギャラリーもリストも「終わり」フッターは出さない

$articles = array();
while (have_posts()) {
	the_post();
	$d = ryuga_post_data();
	$d['thumb'] = ryuga_post_thumb();
	// 横長のアイキャッチ（幅が高さより1割以上大きい）は、一覧で横長の枠にする
	$thumbMeta = has_post_thumbnail() ? wp_get_attachment_metadata(get_post_thumbnail_id()) : null;
	$d['wide'] = $d['thumb'] && !empty($thumbMeta['width']) && !empty($thumbMeta['height']) && $thumbMeta['width'] > $thumbMeta['height'] * 1.1;
	if ($isList) {
		$d['excerpt'] = ryuga_post_excerpt();
	}
	$articles[] = $d;
}
wp_reset_postdata();

$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$galleryUrl = $baseUrl;
$listUrl = add_query_arg('view', 'list', $baseUrl);
?>
<?php include ryuga_site_file('/template/header.php'); ?>

	<main class="bi" id="js-bi">
		<h1 class="bi-sr"><?php echo $e($isArchive ? '「' . $archiveName . '」の記事' : 'BLOG'); ?></h1>
<?php if ($isArchive) : ?>
		<p class="bi-archive">「<?php echo $e($archiveName); ?>」の記事<a href="<?php echo esc_url($isList ? add_query_arg('view', 'list', home_url('/')) : home_url('/')); ?>">すべての記事</a></p>
<?php endif; ?>

<?php if (!$articles) : ?>
		<p class="bi-empty">記事はまだありません。</p>

<?php elseif (!$isList) : /* ---------- ギャラリー ---------- */ ?>
		<div class="bg-stage" id="js-bg-stage" tabindex="0" aria-label="ブログ記事。上下左右のスクロール・矢印キー・スワイプで移動できます">
			<ul class="bg-plane" id="js-bg-plane">
<?php foreach ($articles as $i => $a) : ?>
				<li class="bg-card<?php echo $i === 0 ? ' is-active' : ''; ?><?php echo $a['wide'] ? ' is-wide' : ''; ?>" data-index="<?php echo $i; ?>">
					<a class="bg-card-link" href="<?php echo esc_url($a['url']); ?>"<?php echo $i === 0 ? '' : ' tabindex="-1"'; ?>>
						<time class="bg-card-date" datetime="<?php echo $e($a['iso']); ?>"><?php echo $e($a['year'] . '/' . $a['month'] . '/' . $a['day']); ?></time>
						<span class="bg-card-img<?php echo $a['thumb'] ? '' : ' is-noimg'; ?>">
<?php if ($a['thumb']) : ?>
							<img src="<?php echo esc_url($a['thumb']); ?>" alt="" <?php echo $i < 5 ? '' : 'loading="lazy" '; ?>decoding="async" draggable="false">
<?php else : ?>
							<span class="bg-card-noimg" aria-hidden="true"><?php echo nl2br($e($a['title'])); ?></span>
<?php endif; ?>
						</span>
						<span class="bg-card-title"><?php echo $e($a['plain']); ?></span>
					</a>
				</li>
<?php endforeach; ?>
			</ul>
		</div>

<?php else : /* ---------- リスト ---------- */ ?>
		<ol class="bl-list">
<?php foreach ($articles as $i => $a) : ?>
			<li class="bl-item" style="--i:<?php echo $i; ?>">
				<a class="bl-link" href="<?php echo esc_url($a['url']); ?>">
					<time class="bl-date" datetime="<?php echo $e($a['iso']); ?>"><?php echo $e($a['year'] . '/' . $a['month'] . '/' . $a['day']); ?></time>
					<span class="bl-title"><?php echo $e($a['plain']); ?></span>
					<span class="bl-excerpt"><?php echo $e($a['excerpt']); ?></span>
				</a>
			</li>
<?php endforeach; ?>
		</ol>
<?php
		$links = paginate_links(array(
			'type'      => 'array',
			'current'   => $paged,
			'total'     => (int) $GLOBALS['wp_query']->max_num_pages,
			'mid_size'  => 1,
			'prev_text' => '<span aria-hidden="true">←</span><span class="bi-sr">前のページ</span>',
			'next_text' => '<span aria-hidden="true">→</span><span class="bi-sr">次のページ</span>',
			'add_args'  => array('view' => 'list'),
		));
		if ($links) :
?>
		<nav class="bl-pager" aria-label="ページ送り">
			<ul>
<?php foreach ($links as $link) : ?>
				<li><?php echo $link; ?></li>
<?php endforeach; ?>
			</ul>
		</nav>
<?php endif; ?>
<?php endif; ?>

		<div class="bi-corner"><!-- 右上：記事数と、その下に中央そろえでリストボタン -->
<?php if ($articles && !$isList) : ?>
			<p class="bg-count" aria-hidden="true"><span id="js-bg-now">01</span><i></i><?php echo str_pad((string) count($articles), 2, '0', STR_PAD_LEFT); ?></p>
<?php endif; ?>
			<a class="bi-toggle<?php echo $isList ? ' is-on' : ''; ?>" href="<?php echo esc_url($isList ? $galleryUrl : $listUrl); ?>" aria-label="<?php echo $isList ? 'ギャラリー表示にもどす' : 'リスト表示にする'; ?>">
				<span class="bi-toggle-label"><?php echo $isList ? 'もどる' : 'リスト'; ?></span>
				<span class="bi-toggle-icon" aria-hidden="true"><i></i><i></i><i></i></span>
			</a>
		</div>
	</main>

<?php include ryuga_site_file('/template/footer.php'); ?>
