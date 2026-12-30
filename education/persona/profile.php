<?php include "inc.php";
	// Резиденттер каталогы резиденттерге жабық (2026-12-24). Куратор тізімі: /admin/persona/residents.php
	go("/education/persona/");
	$id = (int)@$_GET['id'];
	$u = pz::row("select id, name, surname, img, business, sector, offer, seeking, perk, instagram, whatsapp from user where id = '$id' and `right` is null and locked is null");
	if (!$u) go('/education/persona/residents.php');
	$uid = (int)$user_id;
	// Клубтағы ізі: ол спикер болған кездесулер (жеке қатысу % басқаларға көрсетілмейді, ТЗ 5.9)
	$full = trim($u['name'].' '.$u['surname']); $nm = db::esc($u['surname'] ? $full : $u['name']);
	$trace = $nm !== '' ? pz::rows("select id, date, title, title_ru from pz_meeting where speaker like '%$nm%' and date <= '".pz::today()."' order by date desc") : [];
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
		<span class="pz_arch_img" <?=(pz::img($u) ? 'style="background-image:url('.e(pz::img($u)).')"' : '')?>><?=(pz::img($u) ? '' : e(pz::ini($u)))?></span>
		<h1 class="pz_h1"><?=pz::name($u)?></h1>
		<div class="pz_sub"><?=e($u['sector'])?><?php if ($u['sector'] && $u['business']): ?> · <?php endif ?><?=e($u['business'])?></div>
		<div class="pz_btns pz_btns_c">
			<?php if ($wa): ?><a class="pz_btn" target="_blank" rel="noopener" href="https://wa.me/<?=e($wa)?>"><i class="fab fa-whatsapp"></i> WhatsApp</a><?php endif ?>
			<?php if ($ig && preg_match('~^[A-Za-z0-9._]{1,30}$~', $ig)): ?><a class="pz_btn pz_btn_l" target="_blank" rel="noopener" href="https://instagram.com/<?=e($ig)?>"><i class="fab fa-instagram"></i> Instagram</a><?php endif ?>
		</div>
		<div class="pz_stats">
			<div><b><?=$st?></b><span>мөр</span></div>
			<div><b><?=count($trace)?></b><span>клубта сабақ өткізді</span></div>
			<div><b><?=count($media)?></b><span>ол туралы контент</span></div>
		</div>
		<?php if ($id != $uid && !$user_right): ?>
			<button class="pz_btn <?=($met ? 'pz_btn_done' : 'pz_btn_l')?>" data-met="<?=$id?>" data-v="<?=($met ? 0 : 1)?>"><?=($met ? 'Таныстым ✓' : 'Кездесуде таныстым')?></button>
		<?php endif ?>
	</div>
	<?php if (count($trace)): ?>
		<div class="pz_card"><span class="pz_k">Клубтағы ізі</span>
			<?php foreach ($trace as $m): ?><a class="pz_mrow" href="album.php?id=<?=(int)$m['id']?>"><em><?=e(pz::d($m['date']))?> · спикер</em><span><?=e($m['title'])?></span></a><?php endforeach ?>
		</div>
	<?php endif ?>
	<?php foreach (['offer' => 'Ұсына алады', 'seeking' => 'Іздейді', 'perk' => 'Резиденттерге арнайы ұсыныс'] as $k => $h): ?>
		<div class="pz_card"><span class="pz_k"><?=$h?></span><p class="pz_p pz_pre <?=(trim((string)$u[$k]) ? '' : 'pz_mut')?>"><?=(trim((string)$u[$k]) ? e($u[$k]) : 'Команда жақында толтырады')?></p></div>
	<?php endforeach ?>
	<div class="pz_card"><span class="pz_k">Ол туралы медиа</span>
		<?php foreach ($media as $m): $url = pz::safe_url($m['url']); ?>
			<a class="pz_mrow" <?=($url ? 'href="'.e($url).'" target="_blank" rel="noopener"' : '')?>><em><?=e(pz::MEDIA[$m['kind']] ?? $m['kind'])?></em><span><?=e($m['title'])?></span></a>
		<?php endforeach ?>
		<?php if (!count($media)): ?><p class="pz_p pz_mut">Команда жақында толтырады</p><?php endif ?>
	</div>
</div>
<?php include "../block/footer.php"; ?>
