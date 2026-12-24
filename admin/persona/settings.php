<?php include "inc.php";
	if ($is_post) {
		$rw = [];
		foreach ((array)@$_POST['rw_at'] as $i => $at) {
			$at = (int)$at; $t = trim(pz::in($i, (array)@$_POST['rw_title']));
			if ($at > 0 && $t !== '') $rw[] = ['at' => $at, 'title' => mb_substr($t, 0, 200)];
		}
		usort($rw, function ($a, $b) { return $a['at'] - $b['at']; });
		pz::save('rewards', json_encode($rw, JSON_UNESCAPED_UNICODE));
		pz::save('checkin_points', max(0, min(1000, (int)@$_POST['checkin_points'])));
		pz::save('goal_percent', max(1, min(100, (int)@$_POST['goal_percent'])));
		pz::save('goal_prize', mb_substr(trim(pz_in('goal_prize')), 0, 255));
		pz::save('tagline', mb_substr(trim(pz_in('tagline')), 0, 120));
		pz_flash('Сақталды'); go('settings.php');
	}
	$rw = $S['rewards']; while (count($rw) < 5) $rw[] = ['at' => '', 'title' => ''];
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Баптаулар</h1>
	<?=pz_tabs('settings')?>
	<?=pz_flash()?>
	<form method="post" class="pa_card pa_form">
		<label>Кездесуге келгені үшін балл<input type="number" name="checkin_points" min="0" max="1000" value="<?=pz::pts_meet()?>"></label>
		<label>Клуб мақсаты, айдағы орташа қатысу %<input type="number" name="goal_percent" min="1" max="100" value="<?=$S['goal_percent']?>"></label>
		<label class="w">Мақсатқа жетсе берілетін сыйлық<input name="goal_prize" value="<?=e($S['goal_prize'])?>"></label>
		<label class="w">Беттердің үстіндегі шағын жазу<input name="tagline" value="<?=e($S['tagline'])?>"></label>
		<div class="w"><h3>Бонустар</h3><p class="pa_mut">Резидент қанша балл жинағанда не алады. Балл кездесуге келгенде және тапсырма орындағанда қосылады. Бос жолдар есептелмейді.</p>
			<?php foreach ($rw as $i => $r): ?>
				<div class="pa_rw"><input type="number" name="rw_at[<?=$i?>]" min="1" placeholder="балл" value="<?=e($r['at'])?>"><input name="rw_title[<?=$i?>]" placeholder="Бонус, мысалы келесі маусымның бірінші кездесуіне тегін билет" value="<?=e($r['title'])?>"></div>
			<?php endforeach ?>
		</div>
		<button class="pa_btn">Сақтау</button>
	</form>
</div>
<?php include "../block/footer.php"; ?>
