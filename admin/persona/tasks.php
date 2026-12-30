<?php include "inc.php";
	// Тапсырмалар: куратор береді, резидент «Орындадым» басады, куратор растағанда балл қосылады
	$id = (int)@$_GET['id']; $new = isset($_GET['new']);
	if ($id || $new) pz::$loc = false; // өңдеу формасы екі тілді бөлек көрсетеді
	$t = $id ? pz::row("select * from pz_task where id = '$id'") : null;
	if ($id && !$t) go('tasks.php');
	$res = pz::rows("select id, name, surname, img, business from user where `right` is null and locked is null order by name, surname");

	if ($is_post) {
		$a = @$_POST['a'];
		if ($a == 'save') {
			$title = mb_substr(trim(pz_in('title')), 0, 160);
			$pts = max(1, min(1000, (int)@$_POST['points']));
			$dl = preg_match('~^\d{4}-\d{2}-\d{2}$~', pz_in('deadline')) ? "'".db::esc(pz_in('deadline'))."'" : 'null';
			$target = @$_POST['target'] === 'some' ? 'some' : 'all';
			$who = array_map('intval', (array)@$_POST['u']);
			if ($title === '') { pz_flash('Тапсырма атауын жазыңыз'); go($t ? 'tasks.php?id='.$id : 'tasks.php?new=1'); }
			if ($target == 'some' && !$who) { pz_flash('Кімге берілетінін белгілеңіз'); go($t ? 'tasks.php?id='.$id : 'tasks.php?new=1'); }
			$f = "title = '".db::esc($title)."', descr = '".db::esc(mb_substr(trim(pz_in('descr')), 0, 2000))."', title_ru = '".db::esc(mb_substr(trim(pz_in('title_ru')), 0, 160))."', descr_ru = '".db::esc(mb_substr(trim(pz_in('descr_ru')), 0, 2000))."', points = '$pts', deadline = $dl, target = '$target'";
			if ($t) db::query("update pz_task set $f where id = '$id'");
			else { db::query("insert into pz_task set $f"); $id = (int)db::id(); }
			db::query("delete from pz_task_user where task_id = '$id'");
			if ($target == 'some') foreach ($who as $w) db::query("insert ignore into pz_task_user (task_id, user_id) values ('$id', '$w')");
			pz_flash($t ? 'Сақталды' : 'Тапсырма берілді'); go('tasks.php?id='.$id);
		}
		if ($t && in_array($a, ['ok', 'no', 'give', 'undo'])) {
			$uid = (int)@$_POST['uid'];
			if ($a == 'ok' || $a == 'give') db::query("insert into pz_task_done (task_id, user_id, status, ok_at) values ('$id', '$uid', 'ok', now()) on duplicate key update status = 'ok', ok_at = now()");
			if ($a == 'no') db::query("update pz_task_done set status = 'no' where task_id = '$id' and user_id = '$uid'");
			if ($a == 'undo') db::query("delete from pz_task_done where task_id = '$id' and user_id = '$uid'");
			go('tasks.php?id='.$id.'#who');
		}
		if ($t && $a == 'okall') { db::query("update pz_task_done set status = 'ok', ok_at = now() where task_id = '$id' and status = 'wait'"); pz_flash('Барлығы расталды'); go('tasks.php?id='.$id.'#who'); }
		if ($t && $a == 'close') { db::query("update pz_task set closed = 1 - closed where id = '$id'"); go('tasks.php?id='.$id); }
		if ($t && $a == 'del') { db::query("delete from pz_task_done where task_id = '$id'"); db::query("delete from pz_task_user where task_id = '$id'"); db::query("delete from pz_task where id = '$id'"); pz_flash('Тапсырма өшірілді'); go('tasks.php'); }
	}
	$S_res = count($res);
?>
<?php include "../block/header.php"; ?>
<div class="pa">
<?php if ($t || $new): ?>
	<a class="pa_back" href="tasks.php"><i class="fal fa-long-arrow-left"></i> Тапсырмалар</a>
	<h1 class="pa_h"><?=($t ? e($t['title']) : 'Жаңа тапсырма')?></h1>
	<?=pz_flash()?>
	<?php
		$sel = $t ? array_flip(array_column(pz::rows("select user_id from pz_task_user where task_id = '$id'"), 'user_id')) : [];
		$tg = $t ? $t['target'] : 'all';
	?>
	<form method="post" class="pa_card pa_tform">
		<input type="hidden" name="a" value="save">
		<label class="pa_fl">Тапсырма<input name="title" maxlength="160" required value="<?=e(@$t['title'])?>" placeholder="Мысалы, Instagram-да клуб туралы сторис жариялау"></label>
		<label class="pa_fl">Түсіндірме<textarea name="descr" rows="3" placeholder="Не істеу керек, қалай тексеріледі"><?=e(@$t['descr'])?></textarea></label>
		<details class="pa_ru" <?=(trim((string)@$t['title_ru']) !== '' ? 'open' : '')?>><summary>Орысша нұсқасы</summary>
			<label class="pa_fl">Тапсырма (орысша)<input name="title_ru" maxlength="160" value="<?=e(@$t['title_ru'])?>"></label>
			<label class="pa_fl">Түсіндірме (орысша)<textarea name="descr_ru" rows="3"><?=e(@$t['descr_ru'])?></textarea></label>
			<p class="pa_mut">Сайт орыс тілінде ашылғанда осы мәтін шығады. Бос қалса, қазақшасы көрінеді</p>
		</details>
		<div class="pa_tform_r">
			<label class="pa_fl">Балл<input type="number" name="points" min="1" max="1000" required value="<?=(int)($t['points'] ?? 20)?>"></label>
			<label class="pa_fl">Мерзімі (міндетті емес)<input type="date" name="deadline" value="<?=e(@$t['deadline'])?>"></label>
		</div>
		<fieldset class="pa_who">
			<legend>Кімге</legend>
			<div class="pa_seg" role="radiogroup">
				<label><input type="radio" name="target" value="all" <?=($tg == 'all' ? 'checked' : '')?>> Барлық резидентке</label>
				<label><input type="radio" name="target" value="some" <?=($tg == 'some' ? 'checked' : '')?>> Таңдалғандарға</label>
			</div>
			<div class="pa_who_l" <?=($tg == 'all' ? 'hidden' : '')?>>
				<input type="search" class="pa_q" placeholder="Есім бойынша іздеу" aria-label="Резидент іздеу">
				<div class="pa_tagl"><?php foreach ($res as $r): ?><label data-n="<?=e(mb_strtolower($r['name'].' '.$r['surname']))?>"><input type="checkbox" name="u[]" value="<?=(int)$r['id']?>" <?=(isset($sel[$r['id']]) ? 'checked' : '')?>> <?=pz::name($r)?></label><?php endforeach ?></div>
			</div>
		</fieldset>
		<div class="pa_up_a"><button class="pa_btn"><?=($t ? 'Сақтау' : 'Тапсырма беру')?></button><span class="pa_mut">Резидент «Орындадым» басады, Сіз растағанда балл қосылады</span></div>
	</form>
	<script>
	(function () {
		var f = document.querySelector('.pa_tform'), l = f.querySelector('.pa_who_l');
		f.querySelectorAll('input[name=target]').forEach(function (r) { r.addEventListener('change', function () { l.hidden = f.target.value !== 'some'; }); });
		var q = l.querySelector('.pa_q');
		q.addEventListener('input', function () { var v = q.value.trim().toLowerCase(); l.querySelectorAll('[data-n]').forEach(function (x) { x.hidden = v && x.dataset.n.indexOf(v) < 0; }); });
	})();
	</script>

	<?php if ($t):
		$done = []; foreach (pz::rows("select * from pz_task_done where task_id = '$id'") as $d) $done[$d['user_id']] = $d;
		$who = $t['target'] == 'all' ? $res : array_values(array_filter($res, function ($r) use ($sel) { return isset($sel[$r['id']]); }));
		usort($who, function ($a, $b) use ($done) { $o = ['wait' => 0, 'no' => 2, 'ok' => 3]; $x = isset($done[$a['id']]) ? $o[$done[$a['id']]['status']] : 1; $y = isset($done[$b['id']]) ? $o[$done[$b['id']]['status']] : 1; return $x - $y; });
		$c = ['wait' => 0, 'ok' => 0]; foreach ($done as $d) if (isset($c[$d['status']])) $c[$d['status']]++;
	?>
	<div class="pa_card" id="who">
		<div class="pa_head" style="margin-bottom:8px"><h3 style="margin:0">Орындағандар</h3>
			<?php if ($c['wait']): ?><form method="post"><input type="hidden" name="a" value="okall"><button class="pa_btn pa_btn_s">Барлығын растау · <?=$c['wait']?></button></form><?php endif ?>
		</div>
		<p class="pa_mut">Расталды <?=$c['ok']?> · тексеруді күтеді <?=$c['wait']?> · барлығы <?=count($who)?></p>
		<?php foreach ($who as $r): $d = @$done[$r['id']]; $s = $d ? $d['status'] : ''; ?>
			<div class="pa_trow">
				<div class="pa_u"><?=pz::av($r)?><span><b><?=pz::name($r)?></b><?php if ($d && $d['note'] !== ''): ?><small>«<?=e($d['note'])?>»</small><?php endif ?></span></div>
				<div class="pa_trow_a">
					<?php if ($s == 'wait'): ?>
						<span class="pa_badge y">тексеруді күтеді</span>
						<form method="post"><input type="hidden" name="a" value="ok"><input type="hidden" name="uid" value="<?=(int)$r['id']?>"><button class="pa_btn pa_btn_s">Растау +<?=(int)$t['points']?></button></form>
						<form method="post"><input type="hidden" name="a" value="no"><input type="hidden" name="uid" value="<?=(int)$r['id']?>"><button class="pa_btn pa_btn_s pa_btn_l">Қайтару</button></form>
					<?php elseif ($s == 'ok'): ?>
						<span class="pa_badge g">+<?=(int)$t['points']?> балл</span>
						<form method="post" data-confirm="Балл алынып тасталсын ба?"><input type="hidden" name="a" value="undo"><input type="hidden" name="uid" value="<?=(int)$r['id']?>"><button class="pa_del">Болдырмау</button></form>
					<?php else: ?>
						<?php if ($s == 'no'): ?><span class="pa_badge r">қайтарылды</span><?php endif ?>
						<form method="post"><input type="hidden" name="a" value="give"><input type="hidden" name="uid" value="<?=(int)$r['id']?>"><button class="pa_btn pa_btn_s pa_btn_l">Орындады деп белгілеу</button></form>
					<?php endif ?>
				</div>
			</div>
		<?php endforeach ?>
		<?php if (!$who): ?><p class="pa_mut">Резидент таңдалмаған</p><?php endif ?>
	</div>
	<div class="pa_card pa_danger">
		<span><?=($t['closed'] ? 'Тапсырма жабық: резиденттерге көрінбейді, жиналған балл сақталады' : 'Жабылса, резиденттерге көрінбейді. Жиналған балл сақталады')?></span>
		<div class="pa_acts">
			<form method="post"><input type="hidden" name="a" value="close"><button class="pa_btn pa_btn_l"><?=($t['closed'] ? 'Қайта ашу' : 'Жабу')?></button></form>
			<form method="post" data-confirm="Тапсырма өшірілсін бе? Ол үшін берілген балл да алынады"><input type="hidden" name="a" value="del"><button class="pa_btn pa_btn_r">Өшіру</button></form>
		</div>
	</div>
	<?php endif ?>

<?php else:
	$list = pz::rows("select k.*, (select count(*) from pz_task_done d where d.task_id = k.id and d.status = 'wait') w, (select count(*) from pz_task_done d where d.task_id = k.id and d.status = 'ok') o, (select count(*) from pz_task_user u where u.task_id = k.id) n from pz_task k order by k.closed, k.id desc");
?>
	<div class="pa_head"><h1 class="pa_h" style="margin:0">Тапсырмалар</h1><a class="pa_btn" href="tasks.php?new=1"><i class="fal fa-plus"></i> Жаңа тапсырма</a></div>
	<?=pz_flash()?>
	<p class="pa_mut">Резидент тапсырманы орындап, «Орындадым» басады. Сіз растағанда балл қосылады. Кездесуге келгені үшін де балл беріледі: <?=pz::pts_meet()?> балл (Баптаулар ▸ Клуб)</p>
	<?php $dl_n = pz::n("select count(*) from pz_daily where active = 1"); $dl_t = pz::n("select count(distinct user_id) from pz_daily_done where day = '".pz::today()."'"); ?>
	<a class="pa_card pa_row_a pa_dlink" href="daily.php"><div class="pa_u"><span class="pa_dico"><i class="fal fa-check-square"></i></span><span><b>Күнделікті тапсырмалар</b><small><?=$dl_n?> тапсырма · резидент өзі белгілейді, балл бірден қосылады</small></span></div><div class="pa_row_m"><span>Бүгін белгілегендер <b><?=$dl_t?></b></span></div></a>
	<div class="pa_card pa_list" style="padding:0">
		<?php foreach ($list as $k): ?>
			<a class="pa_row_a <?=($k['closed'] ? 'pa_off' : '')?>" href="tasks.php?id=<?=(int)$k['id']?>">
				<div><b><?=e($k['title'])?></b><small class="pa_sm"><?=($k['target'] == 'all' ? 'Барлық резидентке' : $k['n'].' резидентке')?><?=($k['deadline'] ? ' · '.e(pz::d($k['deadline'])).' дейін' : '')?><?=($k['closed'] ? ' · жабық' : '')?></small></div>
				<div class="pa_row_m">
					<span class="pa_pts">+<?=(int)$k['points']?></span>
					<?php if ($k['w']): ?><span class="pa_badge y"><?=$k['w']?> тексеруді күтеді</span><?php endif ?>
					<span>Расталды <b><?=$k['o']?></b></span>
				</div>
			</a>
		<?php endforeach ?>
		<?php if (!$list): ?><div class="pa_empty"><i class="fal fa-tasks"></i><p>Әзірге тапсырма жоқ. Резиденттерге алғашқы тапсырманы беріңіз</p><a class="pa_btn" href="tasks.php?new=1">Жаңа тапсырма</a></div><?php endif ?>
	</div>
<?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
