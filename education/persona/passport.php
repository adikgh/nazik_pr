<?php include "inc.php";
	$uid = (int)$user_id;
	$st = pz::stamps($uid); $n = count($st);
	$tot = max(1, $S['season_total']);
	$att = pz::attendance($uid);
	$goal = pz::goal();
	$p = $att['percent'];
	$lvl = !$att['held'] ? ['', 'Маусым жаңа басталды. Алғашқы кездесуде көрісейік']
		: ($p >= 70 ? ['pz_ok', 'Керемет, сіз клубтың ең белсенді резиденттерінің бірісіз.']
		: ($p >= 40 ? ['pz_mid', 'Жақсы қарқын. Тағы бірнеше кездесу, сонда сыйлыққа жетесіз.']
		: ['pz_low', 'Сізді сағындық. Келесі кездесуге келіңіз, клуб сізсіз толық емес.']));
	$photos = pz::rows("select p.file from pz_photo_tag t join pz_photo p on p.id = t.photo_id where t.user_id = '$uid' order by p.id desc limit 6");
	$contacts = pz::rows("select u.id, u.name, u.surname, u.img, u.business from pz_contact c join user u on u.id = c.other_id where c.user_id = '$uid' order by u.name");
	$sup = pz::n("select count(*) from pz_support where user_id = '$uid'");
	$card = pz::row("select name, surname, img, business, sector, offer, seeking, perk, confirmed from user where id = '$uid'");
	$R = 54; $C = 2 * M_PI * $R; $ring = $C * (1 - min(1, $n / $tot));
	$site_set['utop_nm'] = 'Паспорт'; $menu_name = 'pz_pass';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><span class="pz_k">Маусым паспорты</span><h1 class="pz_h1"><?=e($me['name'])?></h1></div>

	<div class="pz_card pz_ringc">
		<svg viewBox="0 0 120 120" class="pz_ring" aria-hidden="true"><circle cx="60" cy="60" r="<?=$R?>" class="bg"/><circle cx="60" cy="60" r="<?=$R?>" class="fg" stroke-dasharray="<?=round($C, 2)?>" stroke-dashoffset="<?=round($ring, 2)?>"/></svg>
		<div class="pz_ringt"><b><?=$n?></b><span>/ <?=$tot?> мөр</span></div>
	</div>

	<div class="pz_card">
		<span class="pz_k">Мөрлер</span>
		<div class="pz_stamps">
			<?php for ($i = 0; $i < $tot; $i++): $s = $st[$i] ?? null; ?>
				<span class="pz_st <?=($s ? 'pz_st_'.e($s['kind']) : '')?>" <?=($s ? 'title="'.e(pz::d($s['date']).' · '.$s['title']).'"' : '')?>><?=($s ? pz::KIND_S[$s['kind']] ?? '✓' : $i + 1)?></span>
			<?php endfor ?>
		</div>
		<div class="pz_legend"><?php foreach (pz::KIND as $k => $nm): ?><span><i class="pz_st pz_st_<?=$k?>"></i><?=e($nm)?></span><?php endforeach ?></div>
	</div>

	<?php if (count($S['rewards'])): ?>
		<div class="pz_card"><span class="pz_k">Сыйлықтар</span>
			<?php foreach ($S['rewards'] as $r): $need = (int)@$r['at']; $got = $n >= $need; ?>
				<div class="pz_rw <?=($got ? 'on' : '')?>"><b><?=$need?></b><span><?=e(@$r['title'])?></span><em><?=($got ? 'Алынды ✓' : ($need - $n).' мөр қалды')?></em></div>
			<?php endforeach ?>
		</div>
	<?php endif ?>

	<div class="pz_card <?=$lvl[0]?>"><span class="pz_k">Менің қатысуым</span>
		<div class="pz_goal_r"><b><?=$p?>%</b><span><?=$att['held']?> кездесудің <?=$att['came']?>-іне келдіңіз</span></div>
		<p class="pz_p"><?=$lvl[1]?></p></div>

	<?php include "goal.php"; ?>

	<?php if (count($photos)): ?>
		<div class="pz_card"><span class="pz_k">Менің суреттерім</span>
			<div class="pz_grid3"><?php foreach ($photos as $ph): ?><a class="pz_ph" href="<?=e(pz::photo_url($ph['file']))?>" data-lb="1"><img src="<?=e(pz::photo_url($ph['file']))?>" alt="" loading="lazy"></a><?php endforeach ?></div></div>
	<?php endif ?>

	<div class="pz_card"><span class="pz_k">Менің байланыстарым · <?=count($contacts)?></span>
		<?php foreach ($contacts as $c): ?><a class="pz_who" href="profile.php?id=<?=(int)$c['id']?>"><?=pz::av($c)?><span><?=pz::name($c)?><small><?=e($c['business'])?></small></span></a><?php endforeach ?>
		<?php if (!count($contacts)): ?><p class="pz_p pz_mut">Кездесуде танысқан резиденттерді белгілеңіз</p><?php endif ?>
		<p class="pz_p">Медиада <?=$sup?> материалды қолдадыңыз</p>
	</div>

	<?php if (!$user_right): ?>
	<div class="pz_card" id="mycard"><span class="pz_k">Каталогтағы менің карточкам</span>
		<div class="pz_who"><?=pz::av($card, 'pz_av_l')?><span><?=pz::name($card)?><small><?=e($card['business'])?><?=($card['sector'] ? ' · '.e($card['sector']) : '')?></small></span></div>
		<?php foreach (['offer' => 'Ұсынысым', 'seeking' => 'Іздейтінім', 'perk' => 'Резиденттерге бонус'] as $k => $h): ?>
			<p class="pz_p"><b><?=$h?>:</b> <?=(trim((string)$card[$k]) ? e($card[$k]) : '<span class="pz_mut">толтырылмаған</span>')?></p>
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
