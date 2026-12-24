<?php include "inc.php";
	// Куратор құрастырған бет (ТЗ 4.4)
	pz::ensure();
	$id = (int)@$_GET['id'];
	$p = pz::row("select * from pz_page where id = '$id'");
	if (!$p) go('/education/persona/');
	$blocks = json_decode($p['blocks'], true) ?: [];
	$site_set['utop_nm'] = $p['title']; $menu_name = 'pz_p'.$id;
	foreach (pz::menu() as $m) if ($m['k'] == 'p'.$id) $p['title'] = $m['label'];
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><span class="pz_k"><?=e($S['tagline'])?></span><h1 class="pz_h1"><?=e($p['title'])?></h1></div>
	<?php foreach ($blocks as $b): $ty = @$b['type']; ?>
		<?php if ($ty == 'title' && trim(@$b['text']) !== ''): ?><h2 class="pz_blk_t"><?=e($b['text'])?></h2>
		<?php elseif ($ty == 'text' && trim(@$b['text']) !== ''): ?><p class="pz_blk_p"><?=e($b['text'])?></p>
		<?php elseif ($ty == 'quote' && trim(@$b['text']) !== ''): ?><blockquote class="pz_q"><?=e($b['text'])?><?php if (!empty($b['author'])): ?><span><?=e($b['author'])?></span><?php endif ?></blockquote>
		<?php elseif ($ty == 'image' && !empty($b['img'])): ?><figure class="pz_blk_img"><img src="/education/persona/photo.php?f=pages/<?=rawurlencode($b['img'])?>" alt="<?=e(@$b['caption'])?>" loading="lazy"><?php if (!empty($b['caption'])): ?><figcaption><?=e($b['caption'])?></figcaption><?php endif ?></figure>
		<?php elseif ($ty == 'button' && pz::link_url(@$b['url'])): ?><div class="pz_btns"><a class="pz_btn" href="go.php?p=<?=$id?>&amp;b=<?=e($b['key'])?>" <?=(strpos($b['url'], 'https://') === 0 ? 'target="_blank" rel="noopener"' : '')?>><?=e($b['label'] ?: 'Ашу')?></a></div>
		<?php elseif ($ty == 'lesson' && pz::link_url(@$b['url'])): ?><a class="pz_card pz_lesson" href="go.php?p=<?=$id?>&amp;b=<?=e($b['key'])?>" target="_blank" rel="noopener"><i class="fas fa-play"></i><span><b><?=e($b['label'] ?: 'Сабақ')?></b><?php if (!empty($b['note'])): ?><small><?=e($b['note'])?></small><?php endif ?></span></a>
		<?php endif ?>
	<?php endforeach ?>
	<?php if (!count($blocks)): ?><div class="pz_card pz_empty">Бет толтырылып жатыр</div><?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
