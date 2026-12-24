<?php include "inc.php";
	// Резиденттер: мөр, қатысу %, карточка расталуы
	$list = pz::rows("select id, name, surname, img, business, sector, featured, in_catalog, confirmed, locked from user where `right` is null order by locked is not null, name");
	$fix = []; foreach (pz::rows("select k, v from pz_setting where k like 'fix\\_%'") as $r) $fix[(int)substr($r['k'], 4)] = $r['v'];
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Клуб</h1>
	<?=pz_tabs('residents')?>
	<?=pz_flash()?>
	<p class="pa_mut">Жаңа резидентті «Резиденттер» бөлімінде қосыңыз (жеке сілтеме сонда). Мұнда клуб карточкасын толтырасыз.</p>
	<div class="pa_card">
		<table class="pa_t">
			<tr><th>Резидент</th><th>Мөр</th><th>Қатысу</th><th>Карточка</th><th></th></tr>
			<?php foreach ($list as $u): $a = pz::attendance($u['id']); $st = count(pz::stamps($u['id'])); $c = !$a['held'] ? '' : ($a['percent'] >= 70 ? 'g' : ($a['percent'] < 40 ? 'r' : '')); ?>
				<tr class="<?=($u['locked'] ? 'past' : '')?>">
					<td><div class="pa_u"><?=pz::av($u)?><span><b><?=pz::name($u)?></b><?=($u['featured'] ? ' <em class="pa_star">апта резиденті</em>' : '')?><small><?=e($u['business'])?></small></span></div></td>
					<td><?=$st?></td>
					<td><span class="pa_pct <?=$c?>"><?=$a['percent']?>%</span><small><?=$a['came']?>/<?=$a['held']?></small></td>
					<td><?=($u['confirmed'] == 1 ? '<span class="pa_pct g">расталды</span>' : ($u['confirmed'] == 2 ? '<span class="pa_pct r">түзету керек</span><small>'.e(@$fix[$u['id']]).'</small>' : '<small>күтуде</small>'))?><?=(!$u['in_catalog'] ? '<small>каталогта жоқ</small>' : '')?></td>
					<td class="r"><a class="pa_btn pa_btn_l" href="resident.php?id=<?=(int)$u['id']?>">Өңдеу</a></td>
				</tr>
			<?php endforeach ?>
		</table>
	</div>
</div>
<?php include "../block/footer.php"; ?>
