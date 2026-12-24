<?php include "inc.php";
	// Резиденттер (ТЗ 4.1): тізім, іздеу, сала сүзгісі, сұрыптау, қосу
	$q = trim(pz_in('q')); $sec = trim(pz_in('sector')); $st = pz_in('st'); $sort = pz_in('sort');
	$w = ["`right` is null"];
	if ($q !== '') { $qq = db::esc($q); $w[] = "(name like '%$qq%' or surname like '%$qq%' or business like '%$qq%' or phone like '%$qq%')"; }
	if ($sec !== '') $w[] = "sector = '".db::esc($sec)."'";
	if ($st == 'off') $w[] = "locked is not null"; elseif ($st == 'wait') $w[] = "(confirmed is null or confirmed = 2) and locked is null"; else $w[] = "locked is null";
	$order = $sort == 'new' ? 'id desc' : 'name, surname';
	$list = pz::rows("select id, name, surname, img, business, sector, featured, in_catalog, confirmed, locked, ins_dt from user where ".implode(' and ', $w)." order by $order");
	$PA = pz::points_all(); foreach ($list as &$u) { $u['_a'] = pz::attendance($u['id']); $u['_st'] = (int)@$PA[$u['id']]; } unset($u);
	if ($sort == 'att') usort($list, function ($a, $b) { return $a['_a']['percent'] - $b['_a']['percent']; });
	if ($sort == 'stamp') usort($list, function ($a, $b) { return $b['_st'] - $a['_st']; });
	$sectors = pz::rows("select sector, count(*) n from user where `right` is null and locked is null and sector <> '' group by sector order by sector");
	$cnt = ['on' => pz::n("select count(*) from user where `right` is null and locked is null"), 'off' => pz::n("select count(*) from user where `right` is null and locked is not null")];
	$fix = []; foreach (pz::rows("select k, v from pz_setting where k like 'fix\\_%'") as $r) $fix[(int)substr($r['k'], 4)] = $r['v'];
	$qs = function ($k, $v) use ($q, $sec, $st, $sort) { $p = array_filter(['q' => $q, 'sector' => $sec, 'st' => $st, 'sort' => $sort], 'strlen'); $p[$k] = $v; return '?'.http_build_query(array_filter($p, 'strlen')); };
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<div class="pa_head"><h1 class="pa_h">Резиденттер</h1><a class="pa_btn" href="resident.php?new=1"><i class="fal fa-plus"></i> Резидент қосу</a></div>
	<?=pz_flash()?>
	<div class="pa_chips">
		<a class="<?=($st == '' ? 'on' : '')?>" href="<?=$qs('st', '')?>">Белсенді · <?=$cnt['on']?></a>
		<a class="<?=($st == 'wait' ? 'on' : '')?>" href="<?=$qs('st', 'wait')?>">Карточкасы расталмаған</a>
		<a class="<?=($st == 'off' ? 'on' : '')?>" href="<?=$qs('st', 'off')?>">Бұғатталған · <?=$cnt['off']?></a>
	</div>
	<form class="pa_bar" method="get">
		<?php if ($st): ?><input type="hidden" name="st" value="<?=e($st)?>"><?php endif ?>
		<input class="pa_q" type="search" name="q" value="<?=e($q)?>" placeholder="Есім, бизнес немесе телефон">
		<select name="sector" onchange="this.form.submit()" aria-label="Сала">
			<option value="">Барлық сала</option>
			<?php foreach ($sectors as $s): ?><option value="<?=e($s['sector'])?>" <?=($s['sector'] === $sec ? 'selected' : '')?>><?=e($s['sector'])?> · <?=$s['n']?></option><?php endforeach ?>
		</select>
		<select name="sort" onchange="this.form.submit()" aria-label="Сұрыптау">
			<option value="">Аты бойынша</option>
			<option value="new" <?=($sort == 'new' ? 'selected' : '')?>>Жаңадан қосылған</option>
			<option value="att" <?=($sort == 'att' ? 'selected' : '')?>>Қатысуы аз алдымен</option>
			<option value="stamp" <?=($sort == 'stamp' ? 'selected' : '')?>>Баллы көп алдымен</option>
		</select>
		<button class="pa_btn pa_btn_l">Іздеу</button>
	</form>
	<div class="pa_card pa_list" style="padding:0">
		<?php foreach ($list as $u): $a = $u['_a']; $c = !$a['held'] ? '' : ($a['percent'] >= 70 ? 'g' : ($a['percent'] < 40 ? 'r' : '')); ?>
			<a class="pa_row_a" href="resident.php?id=<?=(int)$u['id']?>">
				<div class="pa_u"><?=pz::av($u)?><span><b><?=pz::name($u)?></b><?=($u['featured'] ? '<em class="pa_star">айдың резиденті</em>' : '')?><small><?=e(trim($u['sector'].($u['sector'] && $u['business'] ? ' · ' : '').$u['business']))?></small></span></div>
				<div class="pa_row_m">
					<span>Балл <b><?=$u['_st']?></b></span>
					<span>Қатысу <b class="pa_pct <?=$c?>"><?=$a['percent']?>%</b></span>
					<?php if ($u['confirmed'] == 1): ?><span class="pa_badge g">расталды</span><?php elseif ($u['confirmed'] == 2): ?><span class="pa_badge r" title="<?=e(@$fix[$u['id']])?>">түзету керек</span><?php else: ?><span class="pa_badge">күтуде</span><?php endif ?>
					<?php if (!$u['in_catalog']): ?><span class="pa_badge">каталогта жоқ</span><?php endif ?>
				</div>
			</a>
		<?php endforeach ?>
		<?php if (!count($list)): ?><p class="pa_mut" style="padding:16px">Ешкім табылмады</p><?php endif ?>
	</div>
	<p class="pa_mut">Қатысу: 70%-дан жоғары жасыл, 40%-дан төмен қызыл. Бұл кіммен сөйлесу керегін көру үшін, резиденттерге көрінбейді</p>
</div>
<?php include "../block/footer.php"; ?>
