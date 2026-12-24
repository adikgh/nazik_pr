<?php include "inc.php";
	// Резиденттер каталогы: іздеу, сала бойынша сүзгі, апта резиденті
	$q = trim(pz::in('q', $_GET)); $sec = trim(pz::in('s', $_GET));
	$qe = db::esc($q); $se = db::esc($sec);
	$w = "`right` is null and locked is null and in_catalog = 1";
	if ($q !== '') $w .= " and (name like '%$qe%' or surname like '%$qe%' or business like '%$qe%' or offer like '%$qe%')";
	if ($sec !== '') $w .= " and sector = '$se'";
	$list = pz::rows("select id, name, surname, img, business, sector, featured from user where $w order by featured desc, name");
	$sectors = pz::rows("select sector, count(*) n from user where `right` is null and locked is null and in_catalog = 1 and sector <> '' group by sector order by n desc");
	$feat = ($q === '' && $sec === '') ? pz::row("select id, name, surname, img, business, sector, featured_note from user where featured = 1 and `right` is null and in_catalog = 1 limit 1") : null;
	$site_set['utop_nm'] = 'Резиденттер'; $menu_name = 'pz_res';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><span class="pz_k">Клуб</span><h1 class="pz_h1">Резиденттер</h1></div>

	<?php if ($feat): ?>
		<a class="pz_card pz_feat" href="profile.php?id=<?=(int)$feat['id']?>">
			<?=pz::av($feat, 'pz_av_xl')?>
			<div>
				<span class="pz_tag">Апта резиденті</span>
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
				<?=pz::av($u, 'pz_av_l')?>
				<b><?=pz::name($u)?></b>
				<span><?=e($u['business'])?></span>
				<?php if ($u['sector']): ?><em><?=e($u['sector'])?></em><?php endif ?>
			</a>
		<?php endforeach ?>
		<?php if (!count($list)): ?><div class="pz_card pz_empty">Ешкім табылмады</div><?php endif ?>
	</div>
</div>
<?php include "../block/footer.php"; ?>
