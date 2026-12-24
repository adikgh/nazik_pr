<?php include "inc.php";
	$id = (int)@$_GET['id'];
	$u = pz::row("select id, name, surname, img, business, sector, offer, seeking, perk, instagram, whatsapp from user where id = '$id' and `right` is null and locked is null");
	if (!$u) go('/education/persona/residents.php');
	$uid = (int)$user_id;
	$att = pz::attendance($id);
	$st = count(pz::stamps($id));
	$met = (bool)pz::n("select count(*) from pz_contact where user_id = '$uid' and other_id = '$id'");
	$media = pz::rows("select id, kind, title, url from pz_media where user_id = '$id' order by id desc");
	$ig = trim(preg_replace('~^@|https?://(www\.)?instagram\.com/~i', '', (string)$u['instagram']), '/ ');
	$wa = pz::wa($u['whatsapp']);
	$site_set['utop_nm'] = 'Резидент'; $menu_name = 'pz_res';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<a class="pz_back" href="residents.php"><i class="fal fa-arrow-left"></i> Резиденттер</a>
	<div class="pz_card pz_prof">
		<?=pz::av($u, 'pz_av_xl')?>
		<h1 class="pz_h1"><?=pz::name($u)?></h1>
		<div class="pz_sub"><?=e($u['business'])?><?php if ($u['sector']): ?> · <?=e($u['sector'])?><?php endif ?></div>
		<div class="pz_btns pz_btns_c">
			<?php if ($wa): ?><a class="pz_btn" target="_blank" rel="noopener" href="https://wa.me/<?=e($wa)?>"><i class="fab fa-whatsapp"></i> WhatsApp</a><?php endif ?>
			<?php if ($ig && preg_match('~^[A-Za-z0-9._]{1,30}$~', $ig)): ?><a class="pz_btn pz_btn_l" target="_blank" rel="noopener" href="https://instagram.com/<?=e($ig)?>"><i class="fab fa-instagram"></i> Instagram</a><?php endif ?>
		</div>
		<div class="pz_stats">
			<div><b><?=$st?></b><span>мөр</span></div>
			<div><b><?=$att['percent']?>%</b><span>қатысу</span></div>
			<div><b><?=count($media)?></b><span>медиа</span></div>
		</div>
		<?php if ($id != $uid && !$user_right): ?>
			<button class="pz_btn <?=($met ? 'pz_btn_done' : 'pz_btn_l')?>" data-met="<?=$id?>" data-v="<?=($met ? 0 : 1)?>"><?=($met ? 'Таныспыз ✓' : 'Кездесуде таныстым')?></button>
		<?php endif ?>
	</div>
	<?php foreach (['offer' => 'Не ұсына алады', 'seeking' => 'Нені іздейді', 'perk' => 'Резиденттерге арнайы ұсыныс'] as $k => $h): if (!trim((string)$u[$k])) continue; ?>
		<div class="pz_card"><span class="pz_k"><?=$h?></span><p class="pz_p pz_pre"><?=e($u[$k])?></p></div>
	<?php endforeach ?>
	<?php if (count($media)): ?>
		<div class="pz_card"><span class="pz_k">Медиа</span>
			<?php foreach ($media as $m): $url = pz::safe_url($m['url']); ?>
				<a class="pz_mrow" <?=($url ? 'href="'.e($url).'" target="_blank" rel="noopener"' : '')?>><em><?=e(pz::MEDIA[$m['kind']] ?? $m['kind'])?></em><span><?=e($m['title'])?></span></a>
			<?php endforeach ?>
		</div>
	<?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
