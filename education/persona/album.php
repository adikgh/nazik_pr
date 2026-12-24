<?php include "inc.php";
	$id = (int)@$_GET['id']; $uid = (int)$user_id; $mine = !empty($_GET['mine']);
	$m = pz::row("select * from pz_meeting where id = '$id'");
	if (!$m) go('/education/persona/media.php');
	$ph = pz::rows("select p.id, p.file from pz_photo p ".($mine ? "join pz_photo_tag t on t.photo_id = p.id and t.user_id = '$uid' " : '')."where p.meeting_id = '$id' order by p.id");
	pz::ensure(); $vids = $mine ? [] : pz::rows("select * from pz_video where meeting_id = '$id' order by id");
	$came = pz::rows("select u.id, u.name, u.surname, u.img from pz_checkin c join user u on u.id = c.user_id where c.meeting_id = '$id' and u.`right` is null order by u.name");
	$site_set['utop_nm'] = 'Альбом'; $menu_name = 'pz_media';
?>
<?php include "../block/header.php"; ?>
<div class="pz">
	<a class="pz_back" href="media.php"><i class="fal fa-arrow-left"></i> Кездесулер архиві</a>
	<div class="pz_top"><span class="pz_k"><?=e(pz::d($m['date']))?> · <?=e(pz::KIND[$m['kind']] ?? '')?></span><h1 class="pz_h1"><?=e($m['title'])?></h1>
</div>
	<?php if ($m['speaker'] || trim((string)$m['about']) !== ''): ?><div class="pz_card pz_about"><?=pz::speaker($m)?><?php if (trim((string)$m['about']) !== ''): ?><p class="pz_p"><?=nl2br(e($m['about']))?></p><?php endif ?></div><?php endif ?>
	<?php if ($m['takeaway']): ?><blockquote class="pz_q"><?=e($m['takeaway'])?></blockquote><?php endif ?>
	<?php foreach ($vids as $v): $yt = pz::yt($v['url']); $gid = gd::link_id($v['url']); $vu = pz::link_url($v['url']); ?>
		<div class="pz_card pz_vid">
			<?php if ($v['title'] !== ''): ?><span class="pz_k"><?=e($v['title'])?></span><?php endif ?>
			<?php if ($yt): ?><div class="pz_vid_f"><iframe src="https://www.youtube-nocookie.com/embed/<?=e($yt)?>" title="<?=e($v['title'] !== '' ? $v['title'] : 'Видео')?>" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></div>
			<?php elseif ($gid): ?><div class="pz_vid_f"><iframe src="https://drive.google.com/file/d/<?=e($gid)?>/preview" title="<?=e($v['title'] !== '' ? $v['title'] : 'Видео')?>" loading="lazy" allow="autoplay; fullscreen" allowfullscreen></iframe></div>
			<?php elseif ($vu): ?><a class="pz_btn pz_btn_l" href="<?=e($vu)?>" target="_blank" rel="noopener"><i class="fal fa-play-circle"></i> Видеоны ашу</a><?php endif ?>
		</div>
	<?php endforeach ?>
	<div class="pz_chips">
		<a class="pz_chip <?=(!$mine ? 'on' : '')?>" href="?id=<?=$id?>">Барлық фото</a>
		<a class="pz_chip <?=($mine ? 'on' : '')?>" href="?id=<?=$id?>&mine=1">Менің суреттерім</a>
	</div>
	<div class="pz_gal">
		<?php foreach ($ph as $p): $u = pz::photo_url($p['file']); ?>
			<div class="pz_gali"><a href="<?=e($u)?>" data-lb="1"><img src="<?=e($u)?>" alt="" loading="lazy"></a><a class="pz_dl" href="<?=e($u)?>&dl=1" title="Жүктеу"><i class="fal fa-arrow-to-bottom"></i></a></div>
		<?php endforeach ?>
	</div>
	<?php if (!count($ph)): ?><div class="pz_card pz_empty"><?=($mine ? 'Сізбен белгіленген фото әзірге жоқ' : 'Фото әлі жүктелмеген. Куратор жақында қосады')?></div><?php endif ?>
	<?php if (count($came)): ?>
		<div class="pz_card"><span class="pz_k">Келгендер · <?=count($came)?></span>
			<div class="pz_avs pz_avs_w"><?php foreach ($came as $c) echo '<span>'.pz::av($c).'</span>'; ?></div></div>
	<?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
