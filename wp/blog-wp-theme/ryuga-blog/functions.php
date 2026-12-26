<?php
/**
 * Ryuga Blog テーマ
 *
 * 前提の構成：
 *   WordPress本体 … /wp/（管理画面は /wp/wp-admin/）
 *   ブログの表示 … /blog/（設定 > 一般 の「サイトアドレス」を https://ryuga325.digick.jp/blog にする）
 *   見た目       … サイト本体の /template/header.php・footer.php と /css・/js をそのまま読み込む
 */
if (!defined('ABSPATH')) {
	exit;
}

/** サイト本体のルート（/template/ がある場所）。WordPressが /wp/ にあれば、その1つ上 */
function ryuga_site_root() {
	$candidates = array(dirname(ABSPATH));
	if (!empty($_SERVER['DOCUMENT_ROOT'])) {
		$candidates[] = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
	}
	foreach ($candidates as $dir) {
		if (is_file($dir . '/template/header.php')) {
			return $dir;
		}
	}
	return $candidates[0];
}

/** サイト本体のファイルのフルパス（例: ryuga_site_file('/template/header.php')） */
function ryuga_site_file($rel) {
	return ryuga_site_root() . '/' . ltrim($rel, '/');
}

/* ---------- テーマの基本設定 ---------- */
add_action('after_setup_theme', function () {
	add_theme_support('post-thumbnails');
	add_theme_support('html5', array('gallery', 'caption', 'style', 'script'));
	add_theme_support('responsive-embeds');
});

// 表示側の管理バーは出さない（記事ページは全画面の固定レイアウトのため、重なってしまう）
add_filter('show_admin_bar', '__return_false');

// <head> に出る不要なタグを減らす。canonical・タイトル・OGPは template/header.php が出す
remove_action('wp_head', 'rel_canonical');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'rest_output_link_wp_head');
remove_action('wp_head', 'wp_oembed_add_discovery_links');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');

// コメントは使わない
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);

/* ---------- 一覧の表示モード ---------- */
// /blog/            … ギャラリー（最新記事が中央。上下左右に移動）。全件を出す
// /blog/?view=list  … リスト（10件ずつ。11件目からはページ送り /blog/page/2/?view=list）
define('RYUGA_LIST_PER_PAGE', 10);

function ryuga_is_list_view() {
	return isset($_GET['view']) && $_GET['view'] === 'list';
}

add_action('pre_get_posts', function ($query) {
	if (is_admin() || !$query->is_main_query()) {
		return;
	}
	if ($query->is_home() || $query->is_archive()) {
		$query->set('posts_per_page', ryuga_is_list_view() ? RYUGA_LIST_PER_PAGE : -1);
	}
});

/* ---------- 検索結果に出るタイトル・説明（SEO） ---------- */
// 空なら、タイトルは記事タイトル、説明は本文（抜粋があれば抜粋）の最初の110文字を使う
define('RYUGA_SEO_TITLE_KEY', '_ryuga_seo_title');
define('RYUGA_SEO_DESC_KEY', '_ryuga_seo_description');
define('RYUGA_TITLE_SUFFIX', '｜BLOG｜原龍我（ハラリュウガ）');

add_action('add_meta_boxes', function () {
	add_meta_box('ryuga_seo', '検索結果に出るタイトル・説明（任意）', function ($post) {
		wp_nonce_field('ryuga_seo', 'ryuga_seo_nonce');
		$title = get_post_meta($post->ID, RYUGA_SEO_TITLE_KEY, true);
		$desc = get_post_meta($post->ID, RYUGA_SEO_DESC_KEY, true);
		echo '<p style="margin-top:0"><label for="ryuga_seo_title"><strong>タイトル</strong></label><br>';
		echo '<input type="text" id="ryuga_seo_title" name="ryuga_seo_title" value="' . esc_attr($title) . '" style="width:100%" placeholder="空なら記事タイトル">';
		echo '<span style="color:#666">後ろに「' . esc_html(RYUGA_TITLE_SUFFIX) . '」が自動で付きます。目安は30文字まで。<span data-ryuga-count="ryuga_seo_title"></span></span></p>';
		echo '<p><label for="ryuga_seo_description"><strong>ディスクリプション（説明文）</strong></label><br>';
		echo '<textarea id="ryuga_seo_description" name="ryuga_seo_description" rows="3" style="width:100%" placeholder="空なら本文の最初の110文字">' . esc_textarea($desc) . '</textarea>';
		echo '<span style="color:#666">検索結果やSNSでシェアされたときに出る説明です。目安は80〜120文字。<span data-ryuga-count="ryuga_seo_description"></span></span></p>';
		echo '<script>document.querySelectorAll("[data-ryuga-count]").forEach(function(o){var f=document.getElementById(o.getAttribute("data-ryuga-count"));function u(){o.textContent="（いま"+Array.from(f.value).length+"文字）";}f.addEventListener("input",u);u();});</script>';
	}, 'post', 'normal', 'high');
});

add_action('save_post_post', function ($post_id) {
	if (!isset($_POST['ryuga_seo_nonce']) || !wp_verify_nonce($_POST['ryuga_seo_nonce'], 'ryuga_seo')) {
		return;
	}
	if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
		return;
	}
	$fields = array(
		RYUGA_SEO_TITLE_KEY => isset($_POST['ryuga_seo_title']) ? sanitize_text_field(wp_unslash($_POST['ryuga_seo_title'])) : '',
		RYUGA_SEO_DESC_KEY => isset($_POST['ryuga_seo_description']) ? sanitize_textarea_field(wp_unslash($_POST['ryuga_seo_description'])) : '',
	);
	foreach ($fields as $key => $value) {
		$value = trim(preg_replace('/\s+/u', ' ', $value));
		if ($value === '') {
			delete_post_meta($post_id, $key);
		} else {
			update_post_meta($post_id, $key, $value);
		}
	}
});

/* ---------- 一覧カード用のタイトル（改行あり） ---------- */
// 記事タイトルは1行で入力し、カードで改行したいときだけ、この欄に改行を入れて書く
define('RYUGA_CARD_TITLE_KEY', '_ryuga_card_title');

add_action('add_meta_boxes', function () {
	add_meta_box('ryuga_card_title', 'カード用タイトル（改行あり・任意）', function ($post) {
		wp_nonce_field('ryuga_card_title', 'ryuga_card_title_nonce');
		$value = get_post_meta($post->ID, RYUGA_CARD_TITLE_KEY, true);
		echo '<p style="margin-top:0">一覧のカードで改行したい位置で改行して入力します。空なら記事タイトルをそのまま使います。スマホの記事ページでは、最初の改行の位置で改行します。</p>';
		echo '<textarea name="ryuga_card_title" rows="4" style="width:100%">' . esc_textarea($value) . '</textarea>';
	}, 'post', 'side', 'high');
});

add_action('save_post_post', function ($post_id) {
	if (!isset($_POST['ryuga_card_title_nonce']) || !wp_verify_nonce($_POST['ryuga_card_title_nonce'], 'ryuga_card_title')) {
		return;
	}
	if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
		return;
	}
	$value = isset($_POST['ryuga_card_title']) ? sanitize_textarea_field(wp_unslash($_POST['ryuga_card_title'])) : '';
	$value = trim(str_replace("\r", '', $value));
	if ($value === '') {
		delete_post_meta($post_id, RYUGA_CARD_TITLE_KEY);
	} else {
		update_post_meta($post_id, RYUGA_CARD_TITLE_KEY, $value);
	}
	ryuga_write_latest_json();
});

/**
 * 記事1件分の表示用データ（今までの blog/data/articles.php と同じ形）
 */
function ryuga_post_data($post = null) {
	$post = get_post($post);
	$card = trim((string) get_post_meta($post->ID, RYUGA_CARD_TITLE_KEY, true));
	$plain = get_the_title($post);
	$ts = get_post_timestamp($post);
	return array(
		'id'    => $post->ID,
		'slug'  => $post->post_name,
		'url'   => get_permalink($post),
		'year'  => (int) wp_date('Y', $ts),
		'month' => (int) wp_date('n', $ts),
		'day'   => (int) wp_date('j', $ts),
		'iso'   => wp_date('Y-m-d', $ts),
		'title' => $card !== '' ? $card : wp_strip_all_tags($plain), // \n は改行として表示する
		'plain' => wp_strip_all_tags($plain),
	);
}

/** 一覧用：アイキャッチ画像のURL（なければ空） */
function ryuga_post_thumb($post = null, $size = 'large') {
	$url = get_the_post_thumbnail_url($post, $size);
	return $url ? $url : '';
}

/** 一覧用：本文の書き出し（抜粋があれば抜粋） */
function ryuga_post_excerpt($post = null, $len = 120) {
	$post = get_post($post);
	$src = has_excerpt($post) ? $post->post_excerpt : strip_shortcodes($post->post_content);
	$text = trim(preg_replace('/\s+/u', '', wp_strip_all_tags($src)));
	return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '・・・' : $text;
}

/* ---------- TOPページ用：最新3件を JSON に書き出す ---------- */
// サイトTOP（/index.php）は WordPress を読み込まないので、公開・更新・削除のたびに
// /blog/data/latest-posts.json を作り直し、TOPはそれを読む
function ryuga_write_latest_json() {
	$posts = get_posts(array(
		'post_type'        => 'post',
		'post_status'      => 'publish',
		'numberposts'      => 3,
		'suppress_filters' => false,
	));
	$out = array();
	foreach ($posts as $p) {
		$d = ryuga_post_data($p);
		$out[] = array(
			'slug'  => $d['slug'],
			'url'   => wp_make_link_relative($d['url']),
			'year'  => $d['year'],
			'month' => $d['month'],
			'day'   => $d['day'],
			'title' => $d['title'],
		);
	}
	$dir = ryuga_site_root() . '/blog/data';
	if (!is_dir($dir)) {
		wp_mkdir_p($dir);
	}
	@file_put_contents($dir . '/latest-posts.json', wp_json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
}
add_action('wp_after_insert_post', function ($post_id, $post) {
	if ($post->post_type === 'post' && !wp_is_post_revision($post_id) && !wp_is_post_autosave($post_id)) {
		ryuga_write_latest_json();
	}
}, 10, 2);
add_action('trashed_post', 'ryuga_write_latest_json');
add_action('deleted_post', 'ryuga_write_latest_json');
add_action('after_switch_theme', 'ryuga_write_latest_json');

/* ---------- 記事ページのデザイン（カスタムフィールド「記事のデザイン」） ---------- */
// 記事の編集画面の右側で選ぶ。画像は「アイキャッチ画像」と、本文に入れた画像を使う
//   自動        … 画像の数で決める（0枚 → 画像なし / 1枚 → 画像あり / 2枚以上 → 選択式。「区切り」があれば記事も複数）
//   画像あり    … 左に大きな画像1枚。本文は右から始まり、画像の下からは全幅に回り込む
//   選択式      … 左に大きな画像＋その下に小さな画像。小さな画像を押すと大きな画像が切り替わる。本文は右の列
//   記事も複数  … 本文を「区切り」ブロックで分け、区切りごとに画像と本文を左右交互に並べる
//   画像なし    … タイトル・日付・本文だけ
define('RYUGA_LAYOUT_KEY', '_ryuga_layout');

function ryuga_layouts() {
	return array(
		'auto'     => array('自動', '画像の数で自動で決めます'),
		'image'    => array('画像あり', '左に画像1枚。本文は右から始まり、画像の下は全幅'),
		'gallery'  => array('画像あり複数（選択式）', '大きな画像の下に小さな画像。押すと切り替わります'),
		'sections' => array('画像あり複数・記事も複数', '本文を「区切り」ブロックで分けると、区切りごとに画像と本文を左右交互に並べます'),
		'text'     => array('画像なし', 'タイトル・日付・本文だけ'),
	);
}

add_action('add_meta_boxes', function () {
	add_meta_box('ryuga_layout', '記事のデザイン', function ($post) {
		wp_nonce_field('ryuga_layout', 'ryuga_layout_nonce');
		$value = get_post_meta($post->ID, RYUGA_LAYOUT_KEY, true);
		if (!isset(ryuga_layouts()[$value])) {
			$value = 'auto';
		}
		echo '<p style="margin-top:0">画像は「アイキャッチ画像」と、本文に入れた画像を使います。</p>';
		foreach (ryuga_layouts() as $key => $label) {
			printf(
				'<label style="display:block;margin:0 0 10px"><input type="radio" name="ryuga_layout" value="%1$s"%2$s> <strong>%3$s</strong><br><span style="display:block;margin-left:24px;color:#646970;font-size:12px">%4$s</span></label>',
				esc_attr($key),
				checked($value, $key, false),
				esc_html($label[0]),
				esc_html($label[1])
			);
		}
	}, 'post', 'side', 'high');
});

add_action('save_post_post', function ($post_id) {
	if (!isset($_POST['ryuga_layout_nonce']) || !wp_verify_nonce($_POST['ryuga_layout_nonce'], 'ryuga_layout')) {
		return;
	}
	if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
		return;
	}
	$value = isset($_POST['ryuga_layout']) ? sanitize_key(wp_unslash($_POST['ryuga_layout'])) : 'auto';
	if ($value === 'auto' || !isset(ryuga_layouts()[$value])) {
		delete_post_meta($post_id, RYUGA_LAYOUT_KEY);
	} else {
		update_post_meta($post_id, RYUGA_LAYOUT_KEY, $value);
	}
});

/** 画像1枚分の表示用データ（添付ファイルIDから） */
function ryuga_image_item($id, $alt = '') {
	$src = wp_get_attachment_image_src($id, 'large');
	if (!$src) {
		return null;
	}
	$full = wp_get_attachment_image_url($id, 'full');
	$alt = $alt !== '' ? $alt : (string) get_post_meta($id, '_wp_attachment_image_alt', true);
	return array('src' => $src[0], 'full' => $full ? $full : $src[0], 'w' => (int) $src[1], 'h' => (int) $src[2], 'alt' => $alt);
}

/**
 * 本文のHTMLから画像を取り出す
 * 戻り値：array('images' => 画像の一覧, 'html' => 画像を除いた本文)
 */
function ryuga_take_images($html) {
	$images = array();
	$pattern = '#<figure\b[^>]*>(?:(?!</figure>).)*?<img\b[^>]*>(?:(?!</figure>).)*?</figure>|<p>\s*(?:<a\b[^>]*>)?\s*<img\b[^>]*>\s*(?:</a>)?\s*</p>#is';
	$rest = preg_replace_callback($pattern, function ($m) use (&$images) {
		if (!preg_match('#<img\b[^>]*>#i', $m[0], $img)) {
			return $m[0];
		}
		$tag = $img[0];
		$alt = preg_match('#\balt="([^"]*)"#i', $tag, $a) ? html_entity_decode($a[1], ENT_QUOTES, 'UTF-8') : '';
		$item = null;
		if (preg_match('#\bwp-image-(\d+)#', $tag, $id)) {
			$item = ryuga_image_item((int) $id[1], $alt);
		}
		if (!$item && preg_match('#\bsrc="([^"]+)"#i', $tag, $src)) {
			$w = preg_match('#\bwidth="(\d+)"#i', $tag, $mw) ? (int) $mw[1] : 0;
			$h = preg_match('#\bheight="(\d+)"#i', $tag, $mh) ? (int) $mh[1] : 0;
			$item = array('src' => $src[1], 'full' => $src[1], 'w' => $w, 'h' => $h, 'alt' => $alt);
		}
		if (!$item) {
			return $m[0];
		}
		$images[] = $item;
		return '';
	}, $html);
	return array('images' => $images, 'html' => $rest);
}

/** 本文を「区切り」ブロック（<hr>）で分ける */
function ryuga_split_sections($html) {
	$parts = preg_split('#<hr\b[^>]*>#i', $html);
	return array_values(array_filter($parts, function ($p) {
		return trim(wp_strip_all_tags($p, true)) !== '' || stripos($p, '<img') !== false;
	}));
}

/* ---------- 記事本文用のCSS ---------- */
add_action('wp_enqueue_scripts', function () {
	if (is_home() || is_archive()) {
		$dir = get_stylesheet_directory();
		$uri = get_stylesheet_directory_uri();
		wp_enqueue_style('ryuga-blog-index', $uri . '/css/blog-index.css', array(), filemtime($dir . '/css/blog-index.css'));
		wp_enqueue_script('ryuga-blog-index', $uri . '/js/blog-index.js', array(), filemtime($dir . '/js/blog-index.js'), true);
	}
	if (is_404()) {
		$file = get_stylesheet_directory() . '/css/blog-content.css';
		wp_enqueue_style('ryuga-blog-content', get_stylesheet_directory_uri() . '/css/blog-content.css', array(), file_exists($file) ? filemtime($file) : null);
	}
	if (is_singular('post')) {
		$dir = get_stylesheet_directory();
		$uri = get_stylesheet_directory_uri();
		wp_enqueue_style('ryuga-blog-single', $uri . '/css/blog-single.css', array(), filemtime($dir . '/css/blog-single.css'));
		wp_enqueue_script('ryuga-blog-single', $uri . '/js/blog-single.js', array(), filemtime($dir . '/js/blog-single.js'), true);
	}
});
