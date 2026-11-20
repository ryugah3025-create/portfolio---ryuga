<?php
// 送信完了ページ。SSGformの管理画面で「送信後のページ」にこのURL（/contact/thanks/）を設定する
// 中身は、最後の「終わり」フッター（顔）を「ありがとう。」にしたものだけ（template/footer.php）
$pageTitle = '送信完了｜お問い合わせ | 原龍我（ハラリュウガ）';
$pagePath = '/contact/thanks/';
$pageNoindex = true;
$pageCrumb = 'CONTACT';
$bodyClass = 'contact-thanks';

$endingTitle = 'ありがとう。';
$endingTag = 'h1';
$endingMod = 'ending--thanks';
$endingNote = 'お問い合わせありがとうございます。<br>内容を確認のうえ、2営業日以内にご返信いたします。<br>しばらく経っても返信がない場合は、<br class="sp">お手数ですが<a href="https://lin.ee/VNnLIPN" target="_blank" rel="noopener">LINE</a>からご連絡ください。';
?>
<?php include ( dirname(__FILE__) . '/../../template/header.php' ); ?>
<link rel="stylesheet" href="/css/contact.css?v=<?php echo @filemtime(dirname(__FILE__) . '/../../css/contact.css'); ?>">

<?php include ( dirname(__FILE__) . '/../../template/footer.php' ); ?>
