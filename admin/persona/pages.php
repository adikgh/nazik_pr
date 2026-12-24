<?php include "inc.php";
	// Беттер (ТЗ 4.4): тізім және жаңа бет қосу
	pz::ensure();
	if ($is_post && @$_POST['a'] == 'add') {
		$t = mb_substr(trim(pz_in('title')), 0, 60);
		$ic = in_array(pz_in('icon'), pz::ICONS) ? pz_in('icon') : 'fa-file-alt';
		if ($t === '') { pz_flash('Бет атауын жазыңыз'); go('pages.php'); }
		db::query("insert into pz_page (title, icon, blocks) values ('".db::esc($t)."', '$ic', '[]')");
		$nid = db::id();
		// Жаңа бет мәзірде бірден көрінеді (ТЗ 13). Мәзір толы болса, «Оқу» батырмасы орын босатады
		$menu = pz::menu(true); $shown = count(array_filter($menu, function ($m) { return $m['show']; }));
		$save = []; foreach ($menu as $m) $save[] = ['k' => $m['k'], 'label' => $m['label'], 'show' => $m['show'] ? 1 : 0];
		$freed = false;
		if ($shown >= 5) foreach ($save as &$m) if ($m['k'] == 'my' && $m['show']) { $m['show'] = 0; $shown--; $freed = true; } unset($m);
		foreach ($save as &$m) if ($m['k'] == 'p'.$nid) $m['show'] = $shown < 5 ? 1 : 0; unset($m);
		pz::save('menu', json_encode($save, JSON_UNESCAPED_UNICODE));
		pz_flash($shown >= 5 ? 'Бет қосылды. Мәзір толы (5 бет), сондықтан ол жасырын тұр' : ($freed ? 'Бет қосылды және мәзірде көрінеді. Орын болуы үшін «Оқу» мәзірден жасырылды, оны «Мәзір» бөлімінде қайтара аласыз' : 'Бет қосылды және мәзірде көрінеді. Енді блоктарын қосыңыз'));
		go('page.php?id='.$nid);
	}
	$pages = pz::rows("select p.id, p.title, p.icon, p.blocks, (select count(distinct o.user_id) from pz_page_open o where o.page_id = p.id) opened from pz_page p order by p.id");
	$shownk = []; foreach (pz::menu() as $m) $shownk[$m['k']] = 1;
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Баптаулар</h1>
	<?=pz_tabs('pages')?>
	<?=pz_flash()?>
	<p class="pa_mut">Беттер резиденттің мәзірінде жеке бөлім болып шығады: онлайн сабақтар, клуб ережелері, бонустар, серіктестердің жеңілдіктері</p>
	<div class="pa_card pa_list" style="padding:0">
		<?php foreach ($pages as $p): $n = count(json_decode($p['blocks'], true) ?: []); ?>
			<a class="pa_row_a" href="page.php?id=<?=(int)$p['id']?>">
				<div class="pa_u"><span class="pz_av" style="border-radius:12px"><i class="fal <?=e($p['icon'])?>"></i></span><span><b><?=e($p['title'])?></b><small><?=$n?> блок</small></span></div>
				<div class="pa_row_m"><span>Ашқан <b><?=(int)$p['opened']?></b></span><span class="pa_badge <?=(isset($shownk['p'.$p['id']]) ? 'g' : '')?>"><?=(isset($shownk['p'.$p['id']]) ? 'мәзірде' : 'жасырын')?></span></div>
			</a>
		<?php endforeach ?>
		<?php if (!count($pages)): ?><p class="pa_mut" style="padding:16px">Әзірге бет жоқ</p><?php endif ?>
	</div>
	<form method="post" class="pa_card pa_form">
		<h3 class="w" style="margin:0">Жаңа бет</h3>
		<input type="hidden" name="a" value="add">
		<label>Атауы<input name="title" required maxlength="60" placeholder="Мысалы, Ережелер"></label>
		<div class="w pa_fl">Белгішесі
			<div class="pa_icons"><?php foreach (pz::ICONS as $i => $ic): ?><label><input type="radio" name="icon" value="<?=$ic?>" <?=($i ? '' : 'checked')?>><i class="fal <?=$ic?>"></i></label><?php endforeach ?></div>
		</div>
		<button class="pa_btn">Бетті қосу</button>
	</form>
</div>
<?php include "../block/footer.php"; ?>
