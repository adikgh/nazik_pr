<?php include "inc.php";
	// Резидент мәзірі (ТЗ 4.4): реті, атауы, көрінуі. Ең көбі 5, кемінде 1 бет көрінеді.
	$menu = pz::menu(true);
	if ($is_post) {
		$keys = array_column($menu, 'k');
		$order = array_values(array_intersect((array)@$_POST['k'], $keys));
		foreach ($keys as $k) if (!in_array($k, $order)) $order[] = $k;
		$op = (string)@$_POST['op'];
		if (preg_match('~^(up|down):(\d+)$~', $op, $m)) {
			$i = (int)$m[2]; $j = $m[1] == 'up' ? $i - 1 : $i + 1;
			if (isset($order[$i], $order[$j])) { $x = $order[$i]; $order[$i] = $order[$j]; $order[$j] = $x; }
		}
		$lab = (array)@$_POST['label']; $show = (array)@$_POST['show'];
		$save = []; $n = 0;
		foreach ($order as $k) { $s = !empty($show[$k]) ? 1 : 0; $n += $s; $save[] = ['k' => $k, 'label' => mb_substr(trim(pz::in($k, $lab)), 0, 24), 'show' => $s]; }
		if ($n > 5) pz_flash('Мәзірге ең көбі 5 бет сыяды. Алдымен басқа бетті жасырыңыз');
		elseif ($n < 1) pz_flash('Мәзірде кемінде 1 бет көрініп тұруы керек');
		else {
			pz::save('menu', json_encode($save, JSON_UNESCAPED_UNICODE));
			if ($op === '') pz_flash('Мәзір сақталды');
		}
		go('menu.php');
	}
	$shown = count(array_filter($menu, function ($m) { return $m['show']; }));
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Баптаулар</h1>
	<?=pz_tabs('menu')?>
	<?=pz_flash()?>
	<p class="pa_mut">Резиденттің төменгі мәзірі. Ретін ↑ ↓ батырмаларымен ауыстырыңыз, атауын өзгертіңіз, керек емесін жасырыңыз. Көрініп тұрғаны: <b><?=$shown?> / 5</b></p>
	<form method="post" class="pa_card" id="menuForm">
		<?php foreach ($menu as $i => $m): ?>
			<div class="pa_menu_r">
				<i class="fal <?=e($m['icon'])?>"></i>
				<input type="hidden" name="k[]" value="<?=e($m['k'])?>">
				<input name="label[<?=e($m['k'])?>]" value="<?=e($m['label'])?>" maxlength="24" aria-label="Атауы">
				<label class="pa_ck" title="Мәзірде көрсету"><input type="checkbox" name="show[<?=e($m['k'])?>]" value="1" <?=($m['show'] ? 'checked' : '')?>> <span class="pa_mut" style="margin:0">көрсету</span></label>
				<span style="display:flex;gap:4px">
					<button class="pa_btn pa_btn_l pa_btn_s" name="op" value="up:<?=$i?>" aria-label="Жоғары" <?=($i ? '' : 'disabled')?>><i class="fal fa-arrow-up"></i></button>
					<button class="pa_btn pa_btn_l pa_btn_s" name="op" value="down:<?=$i?>" aria-label="Төмен" <?=($i < count($menu) - 1 ? '' : 'disabled')?>><i class="fal fa-arrow-down"></i></button>
				</span>
			</div>
		<?php endforeach ?>
		<div style="margin-top:16px"><button class="pa_btn">Сақтау</button></div>
	</form>
	<p class="pa_mut">Беттердің үстіндегі шағын жазу «Клуб» қойындысында өзгертіледі</p>
</div>
<script>
// 5-тен артық белгілеуге болмайды
document.getElementById('menuForm').addEventListener('change', function (e) {
	if (e.target.type !== 'checkbox') return;
	var n = this.querySelectorAll('input[type=checkbox]:checked').length;
	if (n > 5 || n < 1) { e.target.checked = !e.target.checked; var p = document.createElement('div'); p.className = 'pa_flash'; p.textContent = n > 5 ? 'Мәзірге ең көбі 5 бет сыяды' : 'Кемінде 1 бет көрініп тұруы керек'; this.prepend(p); setTimeout(function () { p.remove(); }, 2500); }
});
</script>
<?php include "../block/footer.php"; ?>
