<?php include "inc.php";
	$uid = (int)$user_id; $t = pz::today();
	$k = (string)@$_GET['k']; if (!isset(pz::MEDIA[$k])) $k = '';
	$media = pz::rows("select m.*, u.name, u.surname, u.img, (select count(*) from pz_support s where s.media_id = m.id) sup,
		(select 1 from pz_support s where s.media_id = m.id and s.user_id = '$uid') mine
		from pz_media m left join user u on u.id = m.user_id ".($k ? "where m.kind = '$k'" : '')." order by m.id desc");
	$arch = pz::rows("select m.id, m.date, m.title, m.speaker, m.kind, (select count(*) from pz_photo p where p.meeting_id = m.id) ph,
		(select file from pz_photo p where p.meeting_id = m.id order by p.id limit 1) cover
		from pz_meeting m where m.date <= '$t' order by m.date desc");
	$site_set['utop_nm'] = 'Медиа'; $menu_name = 'pz_media';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<div class="pz_top"><span class="pz_k">Клуб</span><h1 class="pz_h1">Медиа</h1>
		<p class="pz_p">Резиденттердің эфирлері мен подкасттарын қолдаңыз: көріп, «Қолдаймын» басыңыз.</p></div>
	<div class="pz_chips">
		<a class="pz_chip <?=($k === '' ? 'on' : '')?>" href="?">Барлығы</a>
		<?php foreach (pz::MEDIA as $kk => $nm): ?><a class="pz_chip <?=($k === $kk ? 'on' : '')?>" href="?k=<?=$kk?>"><?=e($nm)?></a><?php endforeach ?>
	</div>
	<?php foreach ($media as $m): $url = pz::safe_url($m['url']); ?>
		<div class="pz_card pz_media">
			<span class="pz_tag"><?=e(pz::MEDIA[$m['kind']] ?? $m['kind'])?></span>
			<h3 class="pz_h3"><?=e($m['title'])?></h3>
			<?php if ($m['name']): ?><a class="pz_who" href="profile.php?id=<?=(int)$m['user_id']?>"><?=pz::av($m)?><span><?=pz::name($m)?></span></a><?php endif ?>
			<div class="pz_btns">
				<?php if ($url): ?><a class="pz_btn pz_btn_l" href="<?=e($url)?>" target="_blank" rel="noopener">Ашу <i class="fal fa-external-link"></i></a><?php endif ?>
				<button class="pz_btn <?=($m['mine'] ? 'pz_btn_done' : '')?>" data-sup="<?=(int)$m['id']?>"><i class="fa<?=($m['mine'] ? 's' : 'l')?> fa-heart"></i> <span><?=$m['sup']?></span></button>
			</div>
		</div>
	<?php endforeach ?>
	<?php if (!count($media)): ?><div class="pz_card pz_empty">Әзірге материал жоқ</div><?php endif ?>

	<div class="pz_top"><h2 class="pz_h2">Кездесулер архиві</h2></div>
	<div class="pz_arch">
		<?php foreach ($arch as $m): ?>
			<a class="pz_archi" href="album.php?id=<?=(int)$m['id']?>">
				<span class="pz_archc" <?=($m['cover'] ? 'style="background-image:url(\''.e(pz::photo_url($m['cover'])).'\')"' : '')?>></span>
				<em><?=e(pz::d($m['date']))?> · <?=e(pz::KIND[$m['kind']] ?? '')?></em>
				<b><?=e($m['title'])?></b>
				<span><?=$m['ph']?> фото</span>
			</a>
		<?php endforeach ?>
		<?php if (!count($arch)): ?><div class="pz_card pz_empty">Архив кездесулерден кейін толады</div><?php endif ?>
	</div>
</div>
<?php include "../block/footer.php"; ?>
