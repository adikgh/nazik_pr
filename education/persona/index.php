<?php include "inc.php";

	$t = pz::today(); $uid = (int)$user_id;

	// Келесі кездесу
	$next = pz::row("select * from pz_meeting where date >= '$t' order by date, time limit 1");
	if ($next) {
		$nid = (int)$next['id'];
		$going = pz::rows("select u.id, u.name, u.surname, u.img from pz_rsvp r join user u on u.id = r.user_id where r.meeting_id = '$nid' and u.`right` is null");
		$me_going = (bool)pz::n("select count(*) from pz_rsvp where meeting_id = '$nid' and user_id = '$uid'");
		$checked = (bool)pz::n("select count(*) from pz_checkin where meeting_id = '$nid' and user_id = '$uid'");
	}

	// Айдың нүктелері
	$mon = substr($t, 0, 7);
	$month = pz::rows("select m.id, m.date, m.title, m.title_ru, (select 1 from pz_checkin c where c.meeting_id = m.id and c.user_id = '$uid') att
		from pz_meeting m where date_format(m.date, '%Y-%m') = '$mon' order by m.date");
	$m_past = 0; $m_came = 0;
	foreach ($month as $m) { if ($m['date'] < $t || $m['att']) $m_past++; if ($m['att']) $m_came++; } // бүгінгісі тіркелсе ғана есептеледі

	// Өткен кездесу
	$last = pz::row("select * from pz_meeting where date < '$t' order by date desc, time desc limit 1");
	if ($last) {
		$lid = (int)$last['id'];
		$l_photos = pz::rows("select id, file from pz_photo where meeting_id = '$lid' order by id limit 3");
		$l_count = pz::n("select count(*) from pz_photo where meeting_id = '$lid'");
		$l_mine = pz::n("select count(*) from pz_photo_tag t join pz_photo p on p.id = t.photo_id where p.meeting_id = '$lid' and t.user_id = '$uid'");
		$l_people = pz::rows("select u.id, u.name, u.surname, u.img, (select 1 from pz_contact x where x.user_id = '$uid' and x.other_id = u.id) met
			from pz_checkin c join user u on u.id = c.user_id where c.meeting_id = '$lid' and u.id <> '$uid' and u.`right` is null order by u.name");
	}

	$att = pz::attendance($uid);
	$goal = pz::goal();
	$hour = (int)date('G'); $hello = $hour < 12 ? 'Қайырлы таң' : ($hour < 18 ? 'Сәлем' : 'Қайырлы кеш');

	$menu_name = 'pz_home';
	$site_set['utop_nm'] = 'Кездесу';
?>
<?php include "../block/header.php"; ?>

<div class="pz">
	<div class="pz_top">
		<span class="pz_k"><?=e($S['tagline'])?></span>
		<h1 class="pz_h1">Сәлем, <?=e($me['name'])?></h1>
	</div>

	<?php if ($next): ?>
		<?php $isToday = $next['date'] == $t; ?>
		<div class="pz_card pz_next">
			<div class="pz_next_d">
				<span><?=e(pz::wd($next['date']))?></span>
				<b><?=(int)date('j', strtotime($next['date']))?></b>
				<span><?=pz::MON[(int)date('n', strtotime($next['date'])) - 1]?></span>
			</div>
			<div class="pz_next_b">
				<span class="pz_tag"><?=e(pz::KIND[$next['kind']] ?? '')?> · <?=pz::when($next['date'])?></span>
				<h2><?=e($next['title'])?></h2>
				<div class="pz_sub">
					<?php if (trim((string)$next['time']) !== ''): ?><i class="fal fa-clock"></i> <?=e($next['time'])?><?php endif ?><?php if ($next['place']): ?><?=(trim((string)$next['time']) !== '' ? ' · ' : '')?><i class="fal fa-map-marker-alt"></i> <?=e($next['place'])?><?php endif ?>
				</div>
				<?=pz::speaker($next, 'pz_spk_s')?>
				<?php if (trim((string)@$next['about']) !== ''): ?><p class="pz_p pz_next_ab"><?=nl2br(e($next['about']))?></p><?php endif ?>
				<div class="pz_stack">
					<span class="pz_avs"><?php foreach (array_slice($going, 0, 6) as $g) echo pz::av($g); ?></span>
					<span><?=count($going) ? count($going).' резидент барады' : 'Бірінші болып белгіленіңіз'?></span>
				</div>
				<div class="pz_btns">
					<?php if (!$user_right): ?>
						<button class="pz_btn <?=($me_going ? 'pz_btn_done' : '')?>" data-rsvp="<?=$nid?>" data-v="<?=($me_going ? 0 : 1)?>"><?=($me_going ? 'Барасыз ✓' : 'Барамын')?></button>
						<?php if ($isToday): ?>
							<?php if ($checked): ?><span class="pz_btn pz_btn_ok">Тіркелдіңіз ✓</span>
							<?php else: ?><button class="pz_btn pz_btn_gold" data-checkin="1">Кездесудемін</button><?php endif ?>
						<?php endif ?>
					<?php endif ?>
				</div>
			</div>
		</div>
	<?php else: ?>
		<div class="pz_card pz_empty">Келесі кездесу жақында жарияланады</div>
	<?php endif ?>

	<?php include "daily.php"; ?>

	<div class="pz_card">
		<span class="pz_k">Осы айдың кездесулері</span>
		<?php if (count($month)): ?>
			<div class="pz_dots">
				<?php foreach ($month as $m): ?>
					<span class="pz_dot <?=($m['att'] ? 'pz_dot_on' : ($m['date'] < $t ? 'pz_dot_miss' : ''))?>" title="<?=e(pz::d($m['date']).' · '.$m['title'])?>"></span>
				<?php endforeach ?>
			</div>
			<p class="pz_p">Осы айда <?=$m_past?> кездесудің <?=$m_came?>-іне келдіңіз</p>
		<?php else: ?>
			<p class="pz_p">Бұл айда кездесу әлі жоспарланбаған</p>
		<?php endif ?>
		<a class="pz_link" href="/education/persona/passport.php">Маусым бойы қатысуым: <?=$att['percent']?>% <i class="fal fa-arrow-right"></i></a>
	</div>

	<?php include "goal.php"; ?>

	<?php if ($last): ?>
		<div class="pz_card">
			<span class="pz_k">Өткен кездесу · <?=e(pz::d($last['date']))?></span>
			<h3 class="pz_h3"><?=e($last['title'])?></h3>
			<?php if (count($l_photos)): ?>
				<div class="pz_grid3">
					<?php foreach ($l_photos as $p): ?><a href="<?=e(pz::photo_url($p['file']))?>" class="pz_ph" data-lb="1"><img src="<?=e(pz::photo_url($p['file']))?>" alt="" loading="lazy"></a><?php endforeach ?>
				</div>
				<div class="pz_btns">
					<a class="pz_btn pz_btn_l" href="/education/persona/album.php?id=<?=$lid?>">Барлық фото · <?=$l_count?></a>
					<a class="pz_btn pz_btn_l" href="/education/persona/album.php?id=<?=$lid?>&mine=1">Менің суреттерім · <?=$l_mine?></a>
				</div>
			<?php endif ?>
			<?php if ($last['takeaway']): ?><blockquote class="pz_q"><?=e($last['takeaway'])?><?php if ($last['speaker']): ?><span><?=e($last['speaker'])?></span><?php endif ?></blockquote><?php endif ?>
		</div>

		<?php if (count($l_people)): ?>
			<div class="pz_card">
				<span class="pz_k">Сол кеште кіммен таныстыңыз?</span>
				<p class="pz_p">Белгілегендеріңіз «Менің байланыстарым» тізіміне сақталады</p>
				<div class="pz_met">
					<?php foreach ($l_people as $p): ?>
						<button class="pz_metb <?=($p['met'] ? 'on' : '')?>" data-met="<?=(int)$p['id']?>" data-v="<?=($p['met'] ? 0 : 1)?>">
							<?=pz::av($p, 'pz_av_l')?><span><?=e($p['name'])?></span>
						</button>
					<?php endforeach ?>
				</div>
			</div>
		<?php endif ?>
	<?php endif ?>
</div>

<div class="pz_modal" id="pzCode" hidden>
	<div class="pz_modal_b">
		<h3 class="pz_h3">Кездесуге тіркелу</h3>
		<p class="pz_p">Залдағы экранда немесе куратор көрсеткен 4 таңбалы кодты енгізіңіз</p>
		<input class="pz_code" id="pzCodeIn" inputmode="numeric" maxlength="4" autocomplete="one-time-code" aria-label="Код">
		<button class="pz_btn" data-sendcode="1">Тіркелу</button>
		<button class="pz_btn pz_btn_l" data-close="1">Жабу</button>
	</div>
</div>

<?php include "../block/footer.php"; ?>
