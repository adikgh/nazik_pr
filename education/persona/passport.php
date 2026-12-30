<?php include "inc.php";
	$uid = (int)$user_id;
	$pts = pz::points($uid); $log = pz::points_log($uid); $nx = pz::bonus($pts);
	$tasks = pz::tasks_for($uid);
	$t_open = array_values(array_filter($tasks, function ($k) { return $k['status'] !== 'ok'; }));
	$t_done = array_values(array_filter($tasks, function ($k) { return $k['status'] === 'ok'; }));
	$att = pz::attendance($uid);
	$goal = pz::goal();
	$p = $att['percent'];
	$gp = (int)$S['goal_percent'];
	$lvl = !$att['held'] ? ['', 'Маусым жаңа басталды']
		: ($p >= $gp ? ['pz_ok', 'Тұрақты келесіз. Клубтағы байланыс пен нәтиже дәл осындай жүйеліліктен келеді.']
		: ($p >= 40 ? ['pz_mid', 'Әр кездесу — жаңа таныс, жаңа идея. Келген сайын клубтан алатыныңыз көбейеді.']
		: ['pz_low', 'Клубтан алатын нәтиже кездесулерге келуден басталады. Келесі кездесуде Сізді күтеміз.']));
	$next = $lvl[0] == 'pz_low' ? pz::row("select m.id, m.date, m.title, m.title_ru, (select 1 from pz_rsvp r where r.meeting_id = m.id and r.user_id = '$uid') going from pz_meeting m where m.date >= '".pz::today()."' order by m.date, m.time limit 1") : null;
	$photos = pz::rows("select p.file from pz_photo_tag t join pz_photo p on p.id = t.photo_id where t.user_id = '$uid' order by p.id desc");
	$contacts = pz::rows("select u.id, u.name, u.surname, u.img, u.business from pz_contact c join user u on u.id = c.other_id where c.user_id = '$uid' order by u.name");
	$sup = pz::n("select count(*) from pz_support where user_id = '$uid'");
	$card = pz::row("select name, surname, img, business, sector, about, confirmed from user where id = '$uid'");
	$R = 54; $C = 2 * M_PI * $R; $ring = $C * (1 - ($nx ? $nx['pct'] / 100 : 1));
	$site_set['utop_nm'] = 'Паспорт'; $menu_name = 'pz_pass';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><span class="pz_k">Маусым паспорты</span><h1 class="pz_h1"><?=e($me['name'])?></h1></div>

	<?php if (!$user_right): ?>
	<div class="pz_card" id="mycard"><span class="pz_k">Менің визиткам</span>
		<div class="pz_who"><button type="button" class="pz_avbtn" data-acc="edit" aria-label="Фотоны ауыстыру"><?=pz::av($card, 'pz_av_l')?><i class="fal fa-camera"></i></button><span><?=pz::name($card)?><small><?=e($card['business'])?><?=($card['sector'] ? ' · '.e($card['sector']) : '')?></small></span></div>
		<p class="pz_p pz_pre pz_about_t <?=(trim((string)$card['about']) ? '' : 'pz_mut')?>"><?=(trim((string)$card['about']) ? e($card['about']) : 'Өзіңіз туралы қысқаша жазыңыз: кімсіз, немен айналысасыз')?></p>
		<div class="pz_about_f" hidden><textarea rows="5" maxlength="1500" placeholder="Кімсіз, немен айналысасыз, клубтан не күтесіз"><?=e($card['about'])?></textarea><div class="pz_btns"><button class="pz_btn" data-about-save>Сақтау</button><button class="pz_btn pz_btn_l" data-about-cancel>Болдырмау</button></div></div>
		<div class="pz_acts"><button type="button" class="pz_chipb" data-about-edit><i class="fal fa-pen"></i> <?=(trim((string)$card['about']) ? 'Өзім туралы өзгерту' : 'Өзім туралы жазу')?></button><button type="button" class="pz_chipb" data-acc="edit"><i class="fal fa-camera"></i> <?=(trim((string)$card['img']) ? 'Фотоны ауыстыру' : 'Фото қою')?></button></div>
		<?php if ($card['confirmed'] == 1): ?><p class="pz_p pz_okt">Расталған ✓</p>
		<?php else: ?>
			<?php if ($card['confirmed'] == 2): ?><p class="pz_p pz_mut">Түзету сұралды, куратор жаңартады</p><?php endif ?>
			<div class="pz_btns"><button class="pz_btn" data-confirm="1">Дұрыс</button><button class="pz_btn pz_btn_l" data-confirm="0">Түзету керек</button></div>
		<?php endif ?>
	</div>
	<?php endif ?>

	<div class="pz_card pz_pts">
		<div class="pz_ringc">
			<svg viewBox="0 0 120 120" class="pz_ring" aria-hidden="true"><defs><linearGradient id="pzFoil" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F6E2B5"/><stop offset=".45" stop-color="#D8B27A"/><stop offset="1" stop-color="#A97A43"/></linearGradient></defs><circle cx="60" cy="60" r="<?=$R?>" class="bg"/><circle cx="60" cy="60" r="<?=$R?>" class="fg" stroke-dasharray="<?=round($C, 2)?>" stroke-dashoffset="<?=round($ring, 2)?>"/></svg>
			<div class="pz_ringt"><b data-pts><?=$pts?></b><span>балл</span></div>
		</div>
		<?php if ($nx): ?>
			<div class="pz_pts_nx">
				<span class="pz_k">Келесі бонус</span>
				<b class="pz_pts_t"><?=e($nx['title'])?></b>
				<div class="pz_bar"><i style="width:<?=$nx['pct']?>%"></i></div>
				<p class="pz_pts_l"><span>Тағы <?=$nx['left']?> балл</span><span><?=$nx['pct_left']?>% қалды</span></p>
			</div>
		<?php elseif (count($S['rewards'])): ?>
			<p class="pz_pts_all">Барлық бонус ашылды</p>
		<?php endif ?>
		<div class="pz_pts_how">
			<span><i class="fal fa-calendar-check"></i>Кездесу: +<?=pz::pts_meet()?> балл</span>
			<a href="#daily"><i class="fal fa-check-square"></i>Күнделікті тапсырма</a>
			<a href="#tasks"><i class="fal fa-tasks"></i>Тапсырмалар</a>
		</div>
	</div>

	<?php include "daily.php"; ?>

	<div class="pz_card" id="tasks"><span class="pz_k">Тапсырмалар<?=(count($t_open) ? ' · '.count($t_open) : '')?></span>
		<?php foreach ($t_open as $k): $stt = (string)$k['status']; ?>
			<div class="pz_task <?=($stt ? 'pz_task_'.$stt : '')?>">
				<div class="pz_task_h"><b><?=e($k['title'])?></b><span class="pz_task_p">+<?=(int)$k['points']?></span></div>
				<?php if (trim((string)$k['descr']) !== ''): ?><p class="pz_p"><?=nl2br(e($k['descr']))?></p><?php endif ?>
				<?php if ($k['deadline']): $dd = pz::days_to($k['deadline']); ?><small class="pz_task_d <?=($dd < 0 ? 'late' : '')?>"><i class="fal fa-clock"></i><?=e(pz::d($k['deadline']))?> дейін</small><?php endif ?>
				<?php if ($stt === 'wait'): ?>
					<div class="pz_task_a"><span class="pz_chip"><i class="fal fa-hourglass-half"></i>Куратор тексеріп жатыр</span><button class="pz_link" data-task-undo="<?=(int)$k['id']?>">Болдырмау</button></div>
				<?php else: ?>
					<?php if ($stt === 'no'): ?><p class="pz_task_no">Куратор қайтарды. Орындап, қайта жіберіңіз</p><?php endif ?>
					<div class="pz_task_f" hidden><textarea rows="2" maxlength="500" placeholder="Қысқаша не істедіңіз, сілтеме (міндетті емес)"></textarea></div>
					<div class="pz_task_a"><button class="pz_btn" data-task="<?=(int)$k['id']?>">Орындадым</button></div>
				<?php endif ?>
			</div>
		<?php endforeach ?>
		<?php if (!$t_open): ?><p class="pz_p pz_mut"><?=($t_done ? 'Барлық тапсырма орындалды. Жаңасы келгенде осында шығады' : 'Әзірге тапсырма жоқ. Куратор берген тапсырмалар осында шығады')?></p><?php endif ?>
		<?php if ($t_done): ?>
			<details class="pz_more"><summary>Орындалғандар · <?=count($t_done)?></summary>
				<?php foreach ($t_done as $k): ?><div class="pz_hist"><i class="fal fa-check"></i><span><?=e($k['title'])?></span><b>+<?=(int)$k['points']?></b></div><?php endforeach ?>
			</details>
		<?php endif ?>
	</div>

	<?php if (count($S['rewards'])): ?>
		<div class="pz_card"><span class="pz_k">Бонустар</span>
			<?php foreach ($S['rewards'] as $r): $need = max(1, (int)@$r['at']); $got = $pts >= $need; $pc = min(100, (int)floor($pts / $need * 100)); ?>
				<div class="pz_bn <?=($got ? 'on' : '')?>">
					<div class="pz_bn_h"><span><?=e(@$r['title'])?></span><b><?=$need?> балл</b></div>
					<div class="pz_bar"><i style="width:<?=$pc?>%"></i></div>
					<small><?=($got ? 'Ашылды ✓ Куратормен хабарласыңыз' : 'Тағы '.($need - $pts).' балл · '.(100 - $pc).'% қалды')?></small>
				</div>
			<?php endforeach ?>
		</div>
	<?php endif ?>

	<?php if ($log): ?>
		<div class="pz_card"><span class="pz_k">Балл тарихы</span>
			<?php foreach (array_slice($log, 0, 6) as $h): ?><div class="pz_hist"><i class="fal <?=($h['t'] == 'meet' ? 'fa-calendar-check' : ($h['t'] == 'day' ? 'fa-check-square' : 'fa-tasks'))?>"></i><span><?=($h['t'] == 'day' ? 'Күнделікті тапсырмалар · '.(int)$h['title'] : e($h['title']))?><small><?=e(pz::d($h['d']))?> · <?=($h['t'] == 'meet' ? 'кездесу' : ($h['t'] == 'day' ? 'күнделікті' : 'тапсырма'))?></small></span><b>+<?=(int)$h['p']?></b></div><?php endforeach ?>
			<?php if (count($log) > 6): ?><details class="pz_more"><summary>Барлығын көрсету · <?=count($log)?></summary>
				<?php foreach (array_slice($log, 6) as $h): ?><div class="pz_hist"><i class="fal <?=($h['t'] == 'meet' ? 'fa-calendar-check' : ($h['t'] == 'day' ? 'fa-check-square' : 'fa-tasks'))?>"></i><span><?=($h['t'] == 'day' ? 'Күнделікті тапсырмалар · '.(int)$h['title'] : e($h['title']))?><small><?=e(pz::d($h['d']))?> · <?=($h['t'] == 'meet' ? 'кездесу' : ($h['t'] == 'day' ? 'күнделікті' : 'тапсырма'))?></small></span><b>+<?=(int)$h['p']?></b></div><?php endforeach ?>
			</details><?php endif ?>
		</div>
	<?php endif ?>

	<div class="pz_card <?=$lvl[0]?>"><span class="pz_k">Менің қатысуым · маусым бойы</span>
		<div class="pz_goal_r"><b><?=$p?>%</b><span>Өткен <?=$att['held']?> кездесудің <?=$att['came']?>-іне келдіңіз</span></div>
		<div class="pz_bar" title="Клуб мақсаты <?=$gp?>%"><i style="width:<?=min(100, $p)?>%"></i><s style="left:<?=$gp?>%"></s></div>
		<p class="pz_sub" style="margin-top:6px">Белгі — клуб мақсаты, <?=$gp?>%</p>
		<p class="pz_p"><?=$lvl[1]?></p>
		<?php if ($next && !$next['going']): ?><div class="pz_btns"><button class="pz_btn" data-rsvp="<?=(int)$next['id']?>" data-v="1">Келесі кездесуге белгілену</button></div>
		<?php elseif ($next): ?><p class="pz_p pz_okt">Келесі кездесуге белгілендіңіз · <?=e(pz::d($next['date']))?></p><?php endif ?>
		<p class="pz_sub" style="margin-top:8px">Бұл пайызды тек Сіз және куратор көресіз</p>
	</div>

	<?php include "goal.php"; ?>

	<?php if (count($photos)): ?>
		<div class="pz_card"><span class="pz_k">Менің суреттерім · <?=count($photos)?></span>
			<div class="pz_gal"><?php foreach ($photos as $ph): ?><div class="pz_gali"><a class="pz_ph" href="<?=e(pz::photo_url($ph['file']))?>" data-lb="1"><img src="<?=e(pz::photo_url($ph['file']))?>" alt="" loading="lazy"></a><a class="pz_dl" href="<?=e(pz::photo_url($ph['file']))?>&amp;dl=1" aria-label="Телефонға сақтау"><i class="fal fa-arrow-to-bottom"></i></a></div><?php endforeach ?></div></div>
	<?php endif ?>

	<div class="pz_card"><span class="pz_k">Менің байланыстарым · <?=count($contacts)?></span>
		<?php foreach ($contacts as $c): ?><div class="pz_who"><?=pz::av($c)?><span><?=pz::name($c)?><small><?=e($c['business'])?></small></span></div><?php endforeach ?>
		<?php if (!count($contacts)): ?><p class="pz_p pz_mut">Кездесуде танысқан резиденттерді белгілеңіз</p><?php endif ?>
	</div>


</div>
<?php include "../block/footer.php"; ?>
