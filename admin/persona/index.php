<?php include "inc.php";
	// Кездесулер: тізім және жаңасын қосу
	if ($is_post && @$_POST['a'] == 'add') {
		$date = pz_in('date'); $time = pz_in('time');
		if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $date) || trim(pz_in('title')) === '') { pz_flash('Күн мен тақырып міндетті'); go('/admin/persona/'); }
		$kind = isset(pz::KIND[pz_in('kind')]) ? pz_in('kind') : 'speaker';
		$code = pz::code();
		db::query("insert into pz_meeting (date, time, title, speaker, place, kind, code, takeaway) values ('".db::esc($date)."', '".db::esc(substr($time, 0, 5))."', '".pz_q('title')."', '".pz_q('speaker')."', '".pz_q('place')."', '$kind', '$code', '".pz_q('takeaway')."')");
		pz_flash('Кездесу қосылды. Код: '.$code);
		go('/admin/persona/meeting.php?id='.db::id());
	}
	$t = pz::today();
	$list = pz::rows("select m.*, (select count(*) from pz_rsvp r where r.meeting_id = m.id) rs, (select count(*) from pz_checkin c where c.meeting_id = m.id) ch, (select count(*) from pz_photo p where p.meeting_id = m.id) ph from pz_meeting m order by m.date desc, m.time desc");
	$mon = pz::month(); $mem = pz::members();
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<div class="pa_head"><h1 class="pa_h">Кездесулер</h1><button type="button" class="pa_btn" id="paNewBtn"><i class="fal fa-plus"></i> Жаңа кездесу</button></div>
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
			<label class="w">Спикердің негізгі ойы (бір сөйлем)<input name="takeaway" maxlength="500"></label>
			<button class="pa_btn">Қосу</button>
		</form>
		<p class="pa_mut">Тіркелу коды автоматты жасалады</p>
	</div>

	<div class="pa_card pa_list" style="padding:0">
		<?php foreach ($list as $m): $st = $m['date'] == $t ? 'бүгін' : ($m['date'] < $t ? '' : pz::when($m['date'])); ?>
			<a class="pa_row_a <?=($m['date'] < $t ? 'past' : '')?>" href="meeting.php?id=<?=(int)$m['id']?>" style="<?=($m['date'] < $t ? 'opacity:.7' : '')?>">
				<div class="pa_u"><span class="pz_av" style="width:46px;height:46px;border-radius:12px;flex-direction:column;font-size:15px;line-height:1"><?=(int)date('j', strtotime($m['date']))?><small style="font-size:9px;font-weight:400"><?=e(mb_substr(pz::MON[(int)date('n', strtotime($m['date'])) - 1], 0, 3))?></small></span>
					<span><b><?=e($m['title'])?></b><?=($m['date'] == $t ? ' <em class="pa_star">бүгін</em>' : '')?><small><?=e(pz::wd($m['date']))?><?=(trim((string)$m['time']) !== '' ? ' · '.e($m['time']) : '')?> · <?=e(pz::KIND[$m['kind']] ?? '')?><?=($m['speaker'] ? ' · '.e($m['speaker']) : '')?></small></span></div>
				<div class="pa_row_m"><span>Барады <b><?=$m['rs']?></b></span><span>Келді <b><?=$m['ch']?></b></span><span>Фото <b><?=$m['ph']?></b></span><span>Код <b><?=e($m['code'])?></b></span></div>
			</a>
		<?php endforeach ?>
		<?php if (!count($list)): ?><p class="pa_mut" style="padding:16px">Әзірге кездесу жоқ</p><?php endif ?>
	</div>
</div>
<script>document.getElementById('paNewBtn').addEventListener('click', function () { var f = document.getElementById('paNew'); f.hidden = !f.hidden; if (!f.hidden) f.querySelector('input[name=title]').focus(); });</script>
<?php include "../block/footer.php"; ?>
