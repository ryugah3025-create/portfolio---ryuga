<?php
/**
 * 見つからないページ（記事ページと同じ「紙」のデザイン）
 */
if (!defined('ABSPATH')) {
	exit;
}
$pageTitle = 'ページが見つかりません｜BLOG｜原龍我（ハラリュウガ）';
$pagePath = wp_make_link_relative(home_url('/'));
$pageNoindex = true;
$bodyClass = 'blog-page blog-article';
$useWpHead = true;
?>
<?php include ryuga_site_file('/template/header.php'); ?>
<link rel="stylesheet" href="/css/blog-article.css?v=<?php echo @filemtime(ryuga_site_file('/css/blog-article.css')); ?>">

	<main class="blog-article-main">
		<article class="blog-paper">
			<div class="blog-paper-scroll">
				<div class="blog-paper-inner">
					<h1 class="blog-paper-title">ページが<br class="sp">見つかりませんでした</h1>
					<div class="blog-paper-body">
						<p>お探しの記事は、移動したか、削除された可能性があります。</p>
					</div>
					<nav class="blog-paper-nav" aria-label="記事の移動">
						<a href="<?php echo esc_url(home_url('/#list')); ?>">一覧に戻る</a>
						<a href="/">TOPへ</a>
					</nav>
				</div>
			</div>
		</article>
	</main>

<?php include ryuga_site_file('/template/footer.php'); ?>
