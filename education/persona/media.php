<?php include "inc.php";
	// Медиа = кездесулер архиві: әр кездесудің фото мен видеосы (2026-12-24, Айдостың шешімі)
	$t = pz::today(); pz::ensure();
	$arch = pz::rows("select m.id, m.date, m.title, m.title_ru, m.speaker, m.speaker_img, m.kind, (select count(*) from pz_photo p where p.meeting_id = m.id) ph,
		(select count(*) from pz_video v where v.meeting_id = m.id) vd,
		(select file from pz_photo p where p.meeting_id = m.id order by p.id limit 1) cover
		from pz_meeting m where m.date <= '$t' order by m.date desc");
	$site_set['utop_nm'] = 'Медиа'; $menu_name = 'pz_media';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><h1 class="pz_h1">Кездесулер архиві</h1></div>
	<div class="pz_arch">
		<?php foreach ($arch as $m): ?>
			<a class="pz_archi" href="album.php?id=<?=(int)$m['id']?>">
				<?php if ($m['cover']): ?><span class="pz_archc" style="background-image:url('<?=e(pz::photo_url($m['cover']))?>')"></span>
				<?php elseif (pz::sp_img($m)): ?><span class="pz_archc pz_archc_sp" style="background-image:url('<?=e(pz::sp_img($m))?>')"></span>
				<?php else: ?><span class="pz_archc pz_archc_e"><i class="fal <?=($m['vd'] ? 'fa-play-circle' : 'fa-camera')?>"></i></span><?php endif ?>
				<em><?=e(pz::d($m['date']))?> · <?=e(pz::KIND[$m['kind']] ?? '')?></em>
				<b><?=e($m['title'])?></b>
				<span><?=($m['ph'] || $m['vd']) ? trim(($m['ph'] ? $m['ph'].' фото' : '').($m['ph'] && $m['vd'] ? ' · ' : '').($m['vd'] ? $m['vd'].' видео' : '')) : 'Фото мен видео жақында қосылады'?></span>
			</a>
		<?php endforeach ?>
	</div>
	<?php if (!count($arch)): ?><div class="pz_card pz_empty">Архив кездесулерден кейін толады</div><?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
