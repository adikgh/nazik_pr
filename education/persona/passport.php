<?php include "inc.php";
	$uid = (int)$user_id;
	$st = pz::stamps($uid); $n = count($st);
	$tot = max(1, $S['season_total']);
	$att = pz::attendance($uid);
	$goal = pz::goal();
	$p = $att['percent'];
	$gp = (int)$S['goal_percent'];
	$lvl = !$att['held'] ? ['', 'Маусым жаңа басталды']
		: ($p >= $gp ? ['pz_ok', 'Тұрақты келесіз. Клубтағы байланыс пен нәтиже дәл осындай жүйеліліктен келеді.']
		: ($p >= 40 ? ['pz_mid', 'Әр кездесу — жаңа таныс, жаңа идея. Келген сайын клубтан алатыныңыз көбейеді.']
		: ['pz_low', 'Клубтан алатын нәтиже кездесулерге келуден басталады. Келесі кездесуде Сізді күтеміз.']));
	$next = $lvl[0] == 'pz_low' ? pz::row("select m.id, m.date, m.title, (select 1 from pz_rsvp r where r.meeting_id = m.id and r.user_id = '$uid') going from pz_meeting m where m.date >= '".pz::today()."' order by m.date, m.time limit 1") : null;
	// Сақина: келесі артықшылыққа дейінгі прогресс
	$rw_at = array_map(function ($r) { return (int)@$r['at']; }, $S['rewards']);
	$nx = null; $prev = 0; foreach ($rw_at as $a) { if ($a > $n) { $nx = $a; break; } $prev = $a; }
	$ring_t = $nx ?: $tot;
	$photos = pz::rows("select p.file from pz_photo_tag t join pz_photo p on p.id = t.photo_id where t.user_id = '$uid' order by p.id desc");
	$contacts = pz::rows("select u.id, u.name, u.surname, u.img, u.business from pz_contact c join user u on u.id = c.other_id where c.user_id = '$uid' order by u.name");
	$sup = pz::n("select count(*) from pz_support where user_id = '$uid'");
	$card = pz::row("select name, surname, img, business, sector, offer, seeking, perk, confirmed from user where id = '$uid'");
	$R = 54; $C = 2 * M_PI * $R; $ring = $C * (1 - min(1, $ring_t ? $n / $ring_t : 0));
	$site_set['utop_nm'] = 'Паспорт'; $menu_name = 'pz_pass';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><span class="pz_k">Маусым паспорты</span><h1 class="pz_h1"><?=e($me['name'])?></h1></div>

	<div class="pz_card pz_ringc">
		<svg viewBox="0 0 120 120" class="pz_ring" aria-hidden="true"><defs><linearGradient id="pzFoil" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F6E2B5"/><stop offset=".45" stop-color="#D8B27A"/><stop offset="1" stop-color="#A97A43"/></linearGradient></defs><circle cx="60" cy="60" r="<?=$R?>" class="bg"/><circle cx="60" cy="60" r="<?=$R?>" class="fg" stroke-dasharray="<?=round($C, 2)?>" stroke-dashoffset="<?=round($ring, 2)?>"/></svg>
		<div class="pz_ringt"><b><?=$n?></b><span><?=($nx ? 'келесі артықшылық '.$nx.' мөрде' : 'мөр жиналды')?></span></div>
	</div>
	<p class="pz_sub" style="text-align:center;margin:-4px 0 16px"><?=($nx ? 'Артықшылыққа '.($nx - $n).' мөр қалды' : 'Барлық артықшылық ашылды')?></p>

	<div class="pz_card">
		<span class="pz_k">Мөрлер</span>
		<div class="pz_stamps">
			<?php for ($i = 0; $i < $tot; $i++): $s = $st[$i] ?? null; ?>
				<span class="pz_st <?=($s ? 'pz_st_'.e($s['kind']) : '')?> <?=(in_array($i + 1, $rw_at) ? 'pz_st_star' : '')?>" <?=($s ? 'title="'.e(pz::d($s['date']).' · '.$s['title']).'"' : '')?>><?=($s ? pz::KIND_S[$s['kind']] ?? '✓' : $i + 1)?></span>
			<?php endfor ?>
		</div>
		<div class="pz_legend"><?php foreach (pz::KIND as $k => $nm): ?><span><i class="pz_st pz_st_<?=$k?>"></i><?=e($nm)?></span><?php endforeach ?></div>
	</div>

	<?php if (count($S['rewards'])): ?>
		<div class="pz_card"><span class="pz_k">Артықшылықтар</span>
			<?php foreach ($S['rewards'] as $r): $need = (int)@$r['at']; $got = $n >= $need; ?>
				<div class="pz_rw <?=($got ? 'on' : '')?>"><b><?=$need?></b><span><?=e(@$r['title'])?></span><em><?=($got ? 'Ашылды ✓' : ($need - $n).' мөр қалды')?></em></div>
			<?php endforeach ?>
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
		<?php foreach ($contacts as $c): ?><a class="pz_who" href="profile.php?id=<?=(int)$c['id']?>"><?=pz::av($c)?><span><?=pz::name($c)?><small><?=e($c['business'])?></small></span></a><?php endforeach ?>
		<?php if (!count($contacts)): ?><p class="pz_p pz_mut">Кездесуде танысқан резиденттерді белгілеңіз</p><?php endif ?>
	</div>
	<div class="pz_card"><span class="pz_k">Қолдау белгілері</span><div class="pz_goal_r"><b><?=$sup?></b><span>контентті қолдадыңыз</span></div></div>

	<?php if (!$user_right): ?>
	<div class="pz_card" id="mycard"><span class="pz_k">Менің визиткам</span>
		<div class="pz_who"><?=pz::av($card, 'pz_av_l')?><span><?=pz::name($card)?><small><?=e($card['business'])?><?=($card['sector'] ? ' · '.e($card['sector']) : '')?></small></span></div>
		<?php foreach (['offer' => 'Ұсына аламын', 'seeking' => 'Іздеймін', 'perk' => 'Резиденттерге арнайы ұсыныс'] as $k => $h): ?>
			<p class="pz_p"><b><?=$h?>:</b> <?=(trim((string)$card[$k]) ? e($card[$k]) : '<span class="pz_mut">команда жақында толтырады</span>')?></p>
		<?php endforeach ?>
		<?php if ($card['confirmed'] == 1): ?><p class="pz_p pz_okt">Расталған ✓</p>
		<?php else: ?>
			<?php if ($card['confirmed'] == 2): ?><p class="pz_p pz_mut">Түзету сұралды, куратор жаңартады</p><?php endif ?>
			<div class="pz_btns"><button class="pz_btn" data-confirm="1">Дұрыс</button><button class="pz_btn pz_btn_l" data-confirm="0">Түзету керек</button></div>
		<?php endif ?>
	</div>
	<?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
