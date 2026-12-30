<?php include "inc.php";
	// Резиденттер каталогы резиденттерге жабық (2026-12-24). Куратор тізімі: /admin/persona/residents.php
	go("/education/persona/");
	// Резиденттер каталогы: іздеу, сала бойынша сүзгі, айдың резиденті
	$q = trim(pz::in('q', $_GET)); $sec = trim(pz::in('s', $_GET));
	$qe = db::esc($q); $se = db::esc($sec);
	$w = "`right` is null and locked is null and in_catalog = 1";
	if ($q !== '') $w .= " and (name like '%$qe%' or surname like '%$qe%' or business like '%$qe%' or about like '%$qe%' or offer like '%$qe%')";
	if ($sec !== '') $w .= " and sector = '$se'";
	$list = pz::rows("select id, name, surname, img, business, sector, featured from user where $w order by featured desc, name");
	$sectors = pz::rows("select sector, count(*) n from user where `right` is null and locked is null and in_catalog = 1 and sector <> '' group by sector order by n desc");
	$feat = ($q === '' && $sec === '') ? pz::row("select id, name, surname, img, business, sector, featured_note from user where featured = 1 and `right` is null and in_catalog = 1 limit 1") : null;
	$cnt_r = pz::n("select count(*) from user where `right` is null and locked is null and in_catalog = 1"); $cnt_s = pz::n("select count(distinct sector) from user where `right` is null and locked is null and in_catalog = 1 and sector <> ''");
	$site_set['utop_nm'] = 'Резиденттер'; $menu_name = 'pz_res';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><span class="pz_k"><?=e($S['tagline'])?></span><h1 class="pz_h1">Резиденттер</h1></div>
	<div class="pz_count"><span><b><?=$cnt_r?></b>резидент</span><span><b><?=$cnt_s?></b>сала</span></div>

	<?php if ($feat): ?>
		<a class="pz_card pz_feat" href="profile.php?id=<?=(int)$feat['id']?>">
			<span class="pz_arch_img" <?=(pz::img($feat) ? 'style="background-image:url('.e(pz::img($feat)).')"' : '')?>><?=(pz::img($feat) ? '' : pz::ini($feat))?></span>
			<div>
				<span class="pz_tag">Айдың резиденті</span>
				<h2><?=pz::name($feat)?></h2>
				<div class="pz_sub"><?=e($feat['business'])?></div>
				<?php if ($feat['featured_note']): ?><p class="pz_p"><?=e($feat['featured_note'])?></p><?php endif ?>
			</div>
		</a>
	<?php endif ?>

	<form class="pz_search" method="get">
		<i class="fal fa-search"></i><input name="q" value="<?=e($q)?>" placeholder="Аты, бизнесі немесе ұсынысы бойынша іздеу">
		<?php if ($sec !== ''): ?><input type="hidden" name="s" value="<?=e($sec)?>"><?php endif ?>
	</form>
	<div class="pz_chips">
		<a class="pz_chip <?=($sec === '' ? 'on' : '')?>" href="?q=<?=urlencode($q)?>">Барлығы</a>
		<?php foreach ($sectors as $s): ?>
			<a class="pz_chip <?=($sec === $s['sector'] ? 'on' : '')?>" href="?s=<?=urlencode($s['sector'])?>&q=<?=urlencode($q)?>"><?=e($s['sector'])?> · <?=$s['n']?></a>
		<?php endforeach ?>
	</div>

	<div class="pz_res">
		<?php foreach ($list as $u): ?>
			<a class="pz_resi" href="profile.php?id=<?=(int)$u['id']?>">
				<span class="pz_arch_img" <?=(pz::img($u) ? 'style="background-image:url('.e(pz::img($u)).')"' : '')?>><?=(pz::img($u) ? '' : pz::ini($u))?></span>
				<?php if ($u['sector']): ?><em style="margin-top:8px"><?=e($u['sector'])?></em><?php endif ?>
				<b style="margin-top:0"><?=pz::name($u)?></b>
				<span><?=e($u['business'])?></span>
			</a>
		<?php endforeach ?>
		<?php if (!count($list)): ?><div class="pz_card pz_empty">Ешкім табылмады</div><?php endif ?>
	</div>
</div>
<?php include "../block/footer.php"; ?>
