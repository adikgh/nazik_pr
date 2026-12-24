<?php include "inc.php";
	// Кездесулер: тізім және жаңасын қосу
	if ($is_post && @$_POST['a'] == 'add') {
		$date = pz_in('date'); $time = pz_in('time');
		if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $date) || trim(pz_in('title')) === '') { pz_flash('Күн мен тақырып міндетті'); go('/admin/persona/'); }
		$kind = isset(pz::KIND[pz_in('kind')]) ? pz_in('kind') : 'speaker';
		$code = pz::code();
		db::query("insert into pz_meeting (date, time, title, speaker, place, kind, code) values ('".db::esc($date)."', '".db::esc(substr($time, 0, 5))."', '".pz_q('title')."', '".pz_q('speaker')."', '".pz_q('place')."', '$kind', '$code')");
		pz_flash('Кездесу қосылды. Код: '.$code);
		go('/admin/persona/meeting.php?id='.db::id());
	}
	$t = pz::today();
	$list = pz::rows("select m.*, (select count(*) from pz_rsvp r where r.meeting_id = m.id) rs, (select count(*) from pz_checkin c where c.meeting_id = m.id) ch, (select count(*) from pz_photo p where p.meeting_id = m.id) ph from pz_meeting m order by m.date desc, m.time desc");
	$mon = pz::month(); $mem = pz::members();
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<div class="pa_head"><h1 class="pa_h">Клуб</h1><button type="button" class="pa_btn" id="paNewBtn"><i class="fal fa-plus"></i> Жаңа кездесу</button></div>
	<?=pz_tabs('index')?>
	<?=pz_flash()?>
	<div class="pa_kpi">
		<div><b><?=$mem?></b><span>белсенді резидент</span></div>
		<div><b><?=$mon['past']?></b><span>осы айда өткен кездесу</span></div>
		<div><b><?=$mon['percent']?>%</b><span>айдағы орташа қатысу (мақсат <?=$S['goal_percent']?>%)</span></div>
	</div>

	<div class="pa_card pa_new" id="paNew" <?=(count($list) ? 'hidden' : '')?>>
		<h3>Жаңа кездесу</h3>
		<form method="post" class="pa_form">
			<input type="hidden" name="a" value="add">
			<label>Күні<input type="date" name="date" required value="<?=$t?>"></label>
			<label>Уақыты<input type="time" name="time" value="19:00"></label>
			<label>Түрі<select name="kind"><?php foreach (pz::KIND as $k => $v): ?><option value="<?=$k?>"><?=$v?></option><?php endforeach ?></select></label>
			<label class="w">Тақырыбы<input name="title" required maxlength="255"></label>
			<label>Спикер<input name="speaker" maxlength="255"></label>
			<label>Орны<input name="place" maxlength="255"></label>
			<button class="pa_btn">Қосу</button>
		</form>
		<p class="pa_mut">Тіркелу коды автоматты жасалады</p>
	</div>

	<div class="pa_card">
		<table class="pa_t">
			<tr><th>Күні</th><th>Кездесу</th><th>Код</th><th>Барады</th><th>Келді</th><th>Фото</th><th></th></tr>
			<?php foreach ($list as $m): ?>
				<tr class="<?=($m['date'] == $t ? 'today' : ($m['date'] < $t ? 'past' : ''))?>">
					<td><?=e(pz::d($m['date']))?><small><?=e($m['time'])?></small></td>
					<td><b><?=e($m['title'])?></b><small><?=e(pz::KIND[$m['kind']] ?? '')?><?=($m['speaker'] ? ' · '.e($m['speaker']) : '')?></small></td>
					<td><code><?=e($m['code'])?></code></td>
					<td><?=$m['rs']?></td><td><?=$m['ch']?></td><td><?=$m['ph']?></td>
					<td class="r"><a class="pa_btn pa_btn_l" href="meeting.php?id=<?=(int)$m['id']?>">Ашу</a> <a class="pa_btn pa_btn_l" target="_blank" href="code.php?id=<?=(int)$m['id']?>">Код экраны</a></td>
				</tr>
			<?php endforeach ?>
		</table>
		<?php if (!count($list)): ?><p class="pa_mut">Әзірге кездесу жоқ</p><?php endif ?>
	</div>
</div>
<script>document.getElementById('paNewBtn').addEventListener('click', function () { var f = document.getElementById('paNew'); f.hidden = !f.hidden; if (!f.hidden) f.querySelector('input[name=title]').focus(); });</script>
<?php include "../block/footer.php"; ?>
