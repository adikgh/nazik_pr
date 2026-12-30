<?php // Күнделікті тапсырмалар чек-листі (резидент бүгін өзі белгілейді, балл бірден қосылады)
	$dly = pz::daily_for((int)$user_id);
	if ($dly):
		$dn = count(array_filter($dly, function ($k) { return $k['done']; }));
		$dp = 0; foreach ($dly as $k) $dp += (int)$k['points'];
?>
	<div class="pz_card pz_daily" id="daily">
		<div class="pz_daily_h"><span class="pz_k">Бүгінгі тапсырмалар</span><b class="pz_daily_n"><span data-daily-n><?=$dn?></span>/<?=count($dly)?></b></div>
		<div class="pz_bar"><i data-daily-bar style="width:<?=round($dn / count($dly) * 100)?>%"></i></div>
		<?php foreach ($dly as $k): ?>
			<label class="pz_dly <?=($k['done'] ? 'on' : '')?>">
				<input type="checkbox" data-daily="<?=(int)$k['id']?>" <?=($k['done'] ? 'checked' : '')?>>
				<span class="pz_dly_c"><i class="fal fa-check"></i></span>
				<span class="pz_dly_t"><b><?=e($k['title'])?></b><?php if (trim((string)$k['descr']) !== ''): ?><small><?=nl2br(e($k['descr']))?></small><?php endif ?><?php if ($k['date_to']): ?><em><?=e(pz::d($k['date_to']))?> дейін</em><?php endif ?></span>
				<span class="pz_task_p">+<?=(int)$k['points']?></span>
			</label>
		<?php endforeach ?>
		<p class="pz_sub">Бастысы — тәртіп пен тұрақтылық. Белгі тек бүгінгі күнге қойылады, ертең тізім қайта басталады</p>
	</div>
<?php endif ?>
