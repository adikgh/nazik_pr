<?php include "inc.php";
	// Күнделікті тапсырмалар: куратор өзі қосады, өзгертеді, баллын қояды. Резидент күн сайын өзі белгілейді.
	pz::$loc = false; pz::ensure();
	$id = (int)@$_GET['id']; $new = isset($_GET['new']);
	$k = $id ? pz::row("select * from pz_daily where id = '$id'") : null;
	if ($id && !$k) go('daily.php');
	$day = preg_match('~^\d{4}-\d{2}-\d{2}$~', (string)@$_GET['day']) ? $_GET['day'] : pz::today();

	if ($is_post) {
		$a = @$_POST['a'];
		if ($a == 'save') {
			$title = mb_substr(trim(pz_in('title')), 0, 160);
			if ($title === '') { pz_flash('Тапсырма атауын жазыңыз'); go($k ? 'daily.php?id='.$id : 'daily.php?new=1'); }
			$d = function ($n) { $v = pz_in($n); return preg_match('~^\d{4}-\d{2}-\d{2}$~', $v) ? "'".db::esc($v)."'" : 'null'; };
			$f = "title = '".db::esc($title)."', title_ru = '".db::esc(mb_substr(trim(pz_in('title_ru')), 0, 160))."', descr = '".db::esc(mb_substr(trim(pz_in('descr')), 0, 2000))."', descr_ru = '".db::esc(mb_substr(trim(pz_in('descr_ru')), 0, 2000))."'"
				.", points = '".max(0, min(1000, (int)@$_POST['points']))."', date_from = ".$d('date_from').", date_to = ".$d('date_to').", active = '".(@$_POST['active'] ? 1 : 0)."'";
			if ($k) db::query("update pz_daily set $f where id = '$id'");
			else { $s = pz::n("select coalesce(max(sort), 0) + 1 from pz_daily"); db::query("insert into pz_daily set $f, sort = '$s'"); }
			pz_flash($k ? 'Сақталды' : 'Тапсырма қосылды'); go('daily.php');
		}
		if ($k && $a == 'del') { db::query("delete from pz_daily_done where daily_id = '$id'"); db::query("delete from pz_daily where id = '$id'"); pz_flash('Тапсырма өшірілді, ол үшін берілген балл да алынды'); go('daily.php'); }
		if ($a == 'move') {
			$mid = (int)@$_POST['id']; $dir = @$_POST['dir'] == 'up' ? -1 : 1;
			$all = pz::rows("select id from pz_daily order by sort, id"); $ids = array_column($all, 'id');
			$i = array_search($mid, $ids); $j = $i + $dir;
			if ($i !== false && isset($ids[$j])) { $tmp = $ids[$i]; $ids[$i] = $ids[$j]; $ids[$j] = $tmp; }
			foreach ($ids as $n => $x) db::query("update pz_daily set sort = '".($n + 1)."' where id = '".(int)$x."'");
			go('daily.php');
		}
	}
	$list = pz::rows("select k.*, (select count(*) from pz_daily_done d where d.daily_id = k.id and d.day = '".db::esc($day)."') n from pz_daily k order by k.sort, k.id");
	$res = pz::rows("select u.id, u.name, u.surname, u.img, (select count(*) from pz_daily_done d where d.user_id = u.id and d.day = '".db::esc($day)."') n from user u where u.`right` is null and u.locked is null order by n desc, u.name");
	$today_n = count(pz::daily_for(0, $day));
	$t = pz::today();
?>
<?php include "../block/header.php"; ?>
<div class="pa">
<?php if ($k || $new): ?>
	<h1 class="pa_h"><?=($k ? e($k['title']) : 'Жаңа күнделікті тапсырма')?></h1>
	<?=pz_flash()?>
	<form method="post" class="pa_card pa_tform">
		<input type="hidden" name="a" value="save">
		<label class="pa_fl">Тапсырма<input name="title" maxlength="160" required value="<?=e(@$k['title'])?>" placeholder="Мысалы, Кітап оқу — 20 минут"></label>
		<label class="pa_fl">Түсіндірме<textarea name="descr" rows="3" placeholder="Не істеу керек, рецепт, кеңес"><?=e(@$k['descr'])?></textarea></label>
		<details class="pa_ru" <?=(trim((string)@$k['title_ru']) !== '' || $new ? 'open' : '')?>><summary>Орысша нұсқасы</summary>
			<label class="pa_fl">Тапсырма (орысша)<input name="title_ru" maxlength="160" value="<?=e(@$k['title_ru'])?>"></label>
			<label class="pa_fl">Түсіндірме (орысша)<textarea name="descr_ru" rows="3"><?=e(@$k['descr_ru'])?></textarea></label>
			<p class="pa_mut">Сайт орыс тілінде ашылғанда осы мәтін шығады. Бос қалса, қазақшасы көрінеді</p>
		</details>
		<div class="pa_tform_r">
			<label class="pa_fl">Балл (әр күнге)<input type="number" name="points" min="0" max="1000" required value="<?=(int)($k['points'] ?? 2)?>"></label>
			<label class="pa_fl">Басталуы (міндетті емес)<input type="date" name="date_from" value="<?=e(@$k['date_from'])?>"></label>
			<label class="pa_fl">Аяқталуы (міндетті емес)<input type="date" name="date_to" value="<?=e(@$k['date_to'])?>"></label>
		</div>
		<label class="pa_chk"><input type="checkbox" name="active" value="1" <?=(!$k || $k['active'] ? 'checked' : '')?>> Резиденттерге көрінеді</label>
		<div class="pa_up_a"><button class="pa_btn"><?=($k ? 'Сақтау' : 'Қосу')?></button><a class="pa_btn pa_btn_l" href="daily.php">Артқа</a></div>
		<p class="pa_mut">Мерзім қойылмаса, тапсырма күн сайын шыға береді. Мысалы, «10 күн» тапсырмасына басталу және аяқталу күнін қойыңыз, мерзімі біткенде өзі жасырылады</p>
	</form>
	<?php if ($k): ?>
		<div class="pa_card pa_danger"><div class="pa_acts">
			<form method="post" data-confirm="Тапсырма өшірілсін бе? Ол үшін берілген балл да алынады" data-yes="Өшіру"><input type="hidden" name="a" value="del"><button class="pa_btn pa_btn_r">Өшіру</button></form>
		</div></div>
	<?php endif ?>
<?php else: ?>
	<div class="pa_head"><h1 class="pa_h" style="margin:0">Күнделікті тапсырмалар</h1><a class="pa_btn" href="daily.php?new=1"><i class="fal fa-plus"></i> Тапсырма қосу</a></div>
	<?=pz_flash()?>
	<p class="pa_mut">Резидент күн сайын өзі белгілейді, балл бірден қосылады және бонусқа есептеледі. Ертеңіне тізім қайта басталады. <a href="tasks.php">Басқа тапсырмалар</a></p>
	<div class="pa_card pa_list" style="padding:0">
		<?php foreach ($list as $i => $x): $live = $x['active'] && (!$x['date_from'] || $x['date_from'] <= $t) && (!$x['date_to'] || $x['date_to'] >= $t); ?>
			<div class="pa_row_a pa_dly <?=($live ? '' : 'pa_off')?>">
				<a class="pa_dly_l" href="daily.php?id=<?=(int)$x['id']?>"><b><?=e($x['title'])?></b><small class="pa_sm"><?=(trim($x['title_ru']) !== '' ? e($x['title_ru']) : '<span class="pa_badge">орысшасы жоқ</span>')?><?=($x['date_from'] || $x['date_to'] ? ' · '.($x['date_from'] ? e(pz::d($x['date_from'])) : '…').' – '.($x['date_to'] ? e(pz::d($x['date_to'])) : '…') : '')?><?=(!$x['active'] ? ' · жасырылған' : (!$live ? ' · мерзімі емес' : ''))?></small></a>
				<div class="pa_row_m">
					<span class="pa_pts">+<?=(int)$x['points']?></span>
					<span>Бүгін <b><?=$x['n']?></b></span>
					<form method="post"><input type="hidden" name="a" value="move"><input type="hidden" name="id" value="<?=(int)$x['id']?>"><input type="hidden" name="dir" value="up"><button class="pa_ico" aria-label="Жоғары" <?=($i == 0 ? 'disabled' : '')?>><i class="fal fa-arrow-up"></i></button></form>
					<form method="post"><input type="hidden" name="a" value="move"><input type="hidden" name="id" value="<?=(int)$x['id']?>"><input type="hidden" name="dir" value="down"><button class="pa_ico" aria-label="Төмен" <?=($i == count($list) - 1 ? 'disabled' : '')?>><i class="fal fa-arrow-down"></i></button></form>
				</div>
			</div>
		<?php endforeach ?>
		<?php if (!$list): ?><div class="pa_empty"><i class="fal fa-check-square"></i><p>Әзірге күнделікті тапсырма жоқ</p><a class="pa_btn" href="daily.php?new=1">Тапсырма қосу</a></div><?php endif ?>
	</div>

	<div class="pa_card">
		<div class="pa_head" style="margin-bottom:8px"><h3 style="margin:0">Кім орындады</h3>
			<form method="get" class="pa_day"><input type="date" name="day" value="<?=e($day)?>" max="<?=e($t)?>" aria-label="Күн" data-autosubmit></form>
		</div>
		<?php foreach ($res as $r): ?>
			<div class="pa_trow"><div class="pa_u"><?=pz::av($r)?><span><?=pz::name($r)?></span></div><span class="pa_dn <?=($today_n && $r['n'] >= $today_n ? 'ok' : '')?>"><?=(int)$r['n']?>/<?=$today_n?></span></div>
		<?php endforeach ?>
	</div>
<?php endif ?>
</div>
<script>document.querySelectorAll("[data-autosubmit]").forEach(function (i) { i.addEventListener("change", function () { i.form.submit(); }); });</script>
<?php include "../block/footer.php"; ?>
