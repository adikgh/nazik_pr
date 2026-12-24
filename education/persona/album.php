<?php include "inc.php";
	$id = (int)@$_GET['id']; $uid = (int)$user_id; $mine = !empty($_GET['mine']);
	$m = pz::row("select * from pz_meeting where id = '$id'");
	if (!$m) go('/education/persona/media.php');
	$ph = pz::rows("select p.id, p.file from pz_photo p ".($mine ? "join pz_photo_tag t on t.photo_id = p.id and t.user_id = '$uid' " : '')."where p.meeting_id = '$id' order by p.id");
	$came = pz::rows("select u.id, u.name, u.surname, u.img from pz_checkin c join user u on u.id = c.user_id where c.meeting_id = '$id' and u.`right` is null order by u.name");
	$site_set['utop_nm'] = 'Альбом'; $menu_name = 'pz_media';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<a class="pz_back" href="media.php"><i class="fal fa-arrow-left"></i> Медиа</a>
	<div class="pz_top"><span class="pz_k"><?=e(pz::d($m['date']))?> · <?=e(pz::KIND[$m['kind']] ?? '')?></span><h1 class="pz_h1"><?=e($m['title'])?></h1>
		<?php if ($m['speaker']): ?><div class="pz_sub"><i class="fal fa-microphone"></i> <?=e($m['speaker'])?></div><?php endif ?></div>
	<?php if ($m['takeaway']): ?><blockquote class="pz_q"><?=e($m['takeaway'])?></blockquote><?php endif ?>
	<div class="pz_chips">
		<a class="pz_chip <?=(!$mine ? 'on' : '')?>" href="?id=<?=$id?>">Барлық фото</a>
		<a class="pz_chip <?=($mine ? 'on' : '')?>" href="?id=<?=$id?>&mine=1">Менің суреттерім</a>
	</div>
	<div class="pz_gal">
		<?php foreach ($ph as $p): $u = pz::photo_url($p['file']); ?>
			<div class="pz_gali"><a href="<?=e($u)?>" data-lb="1"><img src="<?=e($u)?>" alt="" loading="lazy"></a><a class="pz_dl" href="<?=e($u)?>&dl=1" title="Жүктеу"><i class="fal fa-arrow-to-bottom"></i></a></div>
		<?php endforeach ?>
	</div>
	<?php if (!count($ph)): ?><div class="pz_card pz_empty"><?=($mine ? 'Сізбен белгіленген фото әзірге жоқ' : 'Фото әлі жүктелмеген')?></div><?php endif ?>
	<?php if (count($came)): ?>
		<div class="pz_card"><span class="pz_k">Келгендер · <?=count($came)?></span>
			<div class="pz_avs pz_avs_w"><?php foreach ($came as $c) echo '<a href="profile.php?id='.(int)$c['id'].'">'.pz::av($c).'</a>'; ?></div></div>
	<?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
