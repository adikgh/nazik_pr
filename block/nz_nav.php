<?php
	// Ортақ навигация: үстіңгі жолақ (компьютер) және төменгі таб-жолақ (телефон).
	// Резидент пен куратор үшін бір ғана үлгі.
	$nz_admin = !empty($user_right);
	$mn = isset($menu_name) ? $menu_name : '';
	if ($nz_admin) {
		$nz_items = [
			['pz_meet', '/admin/persona/', 'fa-calendar-star', 'Кездесулер'],
			['pz_res', '/admin/persona/residents.php', 'fa-users', 'Резиденттер'],
			['list', '/admin/list/', 'fa-graduation-cap', 'Курстар'],
			['pz_media', '/admin/persona/media.php', 'fa-play-circle', 'Медиа'],
		];
		$nz_more = [
			['users', '/admin/users/rights/', 'fa-user-shield', 'Кураторлар'],
			['company', '/admin/company/', 'fa-cog', 'Баптаулар'],
			['', '/a/', 'fa-external-link', 'Сайтты ашу'],
		];
		$nz_home = '/admin/persona/'; $nz_exit = '/admin/exit.php'; $nz_role = 'Куратор';
		if (in_array($mn, ['persona', 'item'])) $mn = $mn == 'item' ? 'list' : 'pz_meet';
	} else {
		require_once __DIR__.'/../config/persona.php';
		$nz_items = [];
		foreach (pz::menu() as $m) $nz_items[] = [$m['act'], $m['url'], $m['icon'], $m['label']];
		$nz_more = [];
		$nz_home = '/education/persona/'; $nz_exit = '/education/exit.php'; $nz_role = 'Резидент';
		if ($mn == 'item') $mn = 'my';
	}
	$nz_more_act = false; foreach ($nz_more as $i) if ($i[0] && $i[0] == $mn) $nz_more_act = true;
	$nz_uname = trim(@$user['name'].' '.(@$user['surname'] ? mb_substr($user['surname'], 0, 1).'.' : ''));
	$nz_img = !empty($user['img']) ? '/assets/uploads/users/'.rawurlencode($user['img']) : '';
	$nz_langs = ['kz' => 'Қаз', 'ru' => 'Рус', 'en' => 'Eng'];
	$nz_cur = isset($GLOBALS['nz_lang']) ? $GLOBALS['nz_lang'] : 'kz';
?>
<?php if ($user_id): ?>
<header class="nz_top">
	<div class="nz_top_c">
		<a class="nz_brand" href="<?=$nz_home?>">Нәзік Persona<small><?=$nz_role?></small></a>
		<nav class="nz_nav">
			<?php foreach ($nz_items as $i): ?><a class="<?=($i[0] == $mn ? 'on' : '')?>" href="<?=$i[1]?>"><?=$i[3]?></a><?php endforeach ?>
			<?php foreach ($nz_more as $i): if (!$i[0]) continue; ?><a class="<?=($i[0] == $mn ? 'on' : '')?>" href="<?=$i[1]?>"><?=$i[3]?></a><?php endforeach ?>
		</nav>
		<div class="nz_lang" role="group" aria-label="Тіл">
			<?php foreach ($nz_langs as $k => $v): ?><a class="<?=($k == $nz_cur ? 'on' : '')?>" href="<?=e(nzi::url($k))?>" data-nzlang="<?=$k?>" hreflang="<?=$k?>"><?=$v?></a><?php endforeach ?>
		</div>
		<details class="nz_me">
			<summary aria-label="Аккаунт"><span class="nz_av" <?=($nz_img ? 'style="background-image:url('.$nz_img.')"' : '')?>><?php if (!$nz_img): ?><i class="fal fa-user"></i><?php endif ?></span></summary>
			<div class="nz_menu">
				<div class="nz_menu_h"><b><?=e($nz_uname)?></b><small><?=e(@$user['phone'])?></small></div>
				<?php foreach ($nz_more as $i): ?><a href="<?=$i[1]?>" <?=(!$i[0] ? 'target="_blank" rel="noopener"' : '')?>><i class="fal <?=$i[2]?>"></i><?=$i[3]?></a><?php endforeach ?>
				<button type="button" data-acc="edit"><i class="fal fa-user"></i>Менің аккаунтым</button>
				<button type="button" data-acc="phone"><i class="fal fa-mobile"></i>Телефон номерім</button>
				<?php if (!empty($site['whatsapp'])): ?><a href="https://wa.me/<?=e($site['whatsapp'])?>" target="_blank" rel="noopener"><i class="fal fa-comment-dots"></i>Көмек (WhatsApp)</a><?php endif ?>
				<a href="<?=$nz_exit?>"><i class="fal fa-sign-out"></i>Шығу</a>
			</div>
		</details>
	</div>
</header>
<nav class="nz_tab" aria-label="Мәзір">
	<?php foreach ($nz_items as $i): ?><a class="<?=($i[0] == $mn ? 'on' : '')?>" href="<?=$i[1]?>"><i class="fal <?=$i[2]?>"></i><span><?=$i[3]?></span></a><?php endforeach ?>
	<?php if ($nz_more): ?><button type="button" class="<?=($nz_more_act ? 'on' : '')?>" data-nzmore><i class="fal fa-ellipsis-h"></i><span>Тағы</span></button><?php endif ?>
</nav>
<?php endif ?>
