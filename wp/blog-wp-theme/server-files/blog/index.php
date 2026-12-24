<?php
// /blog/ の表示は WordPress（本体は /wp/）が行う。テーマは「Ryuga Blog」
define('WP_USE_THEMES', true);
require __DIR__ . '/../wp/wp-blog-header.php';
