<?php
	// Ортақ навигация: үстіңгі жолақ (компьютер) және төменгі таб-жолақ (телефон).
	// Резидент пен куратор үшін бір ғана үлгі.
	$nz_admin = !empty($user_right);
	$mn = isset($menu_name) ? $menu_name : '';
	require_once __DIR__.'/../config/persona.php';
	$nz_badge = [];
	if ($nz_admin) {
		$nz_badge['pz_task'] = pz::task_wait();
		$nz_items = [
			['pz_meet', '/admin/persona/', 'fa-calendar-star', 'Кездесулер'],
			['pz_res', '/admin/persona/residents.php', 'fa-users', 'Резиденттер'],
			['pz_task', '/admin/persona/tasks.php', 'fa-tasks', 'Тапсырмалар', 'Тапсырма'],
			['list', '/admin/list/', 'fa-graduation-cap', 'Курстар'],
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
		foreach (pz::menu() as $nzm) $nz_items[] = [$nzm["act"], $nzm["url"], $nzm["icon"], $nzm["label"]];
		$nz_more = [];
		$nz_home = '/education/persona/'; $nz_exit = '/education/exit.php'; $nz_role = 'Резидент';
		if ($mn == 'item') $mn = 'my';
	}
	$nz_more_act = false; foreach ($nz_more as $nzit) if ($nzit[0] && $nzit[0] == $mn) $nz_more_act = true;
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
			<?php foreach ($nz_items as $nzit): ?><a class="<?=($nzit[0] == $mn ? 'on' : '')?>" href="<?=$nzit[1]?>"><?=$nzit[3]?><?php if (!empty($nz_badge[$nzit[0]])): ?><em class="nz_bdg"><?=$nz_badge[$nzit[0]]?></em><?php endif ?></a><?php endforeach ?>
			<?php foreach ($nz_more as $nzit): if (!$nzit[0]) continue; ?><a class="<?=($nzit[0] == $mn ? 'on' : '')?>" href="<?=$nzit[1]?>"><?=$nzit[3]?></a><?php endforeach ?>
		</nav>
		<div class="nz_lang" role="group" aria-label="Тіл">
			<?php foreach ($nz_langs as $nzk => $nzv): ?><a class="<?=($nzk == $nz_cur ? 'on' : '')?>" href="<?=e(nzi::url($nzk))?>" data-nzlang="<?=$nzk?>" hreflang="<?=$nzk?>"><?=$nzv?></a><?php endforeach ?>
		</div>
		<details class="nz_me">
			<summary aria-label="Аккаунт"><span class="nz_av" <?=($nz_img ? 'style="background-image:url('.$nz_img.')"' : '')?>><?php if (!$nz_img): ?><i class="fal fa-user"></i><?php endif ?></span></summary>
			<div class="nz_menu">
				<div class="nz_menu_h"><b><?=e($nz_uname)?></b><small class="nz_num"><?=e(pz::phone_view(@$user['phone']))?></small></div>
				<?php foreach ($nz_more as $nzit): ?><a href="<?=$nzit[1]?>" <?=(!$nzit[0] ? 'target="_blank" rel="noopener"' : '')?>><i class="fal <?=$nzit[2]?>"></i><?=$nzit[3]?></a><?php endforeach ?>
				<button type="button" data-acc="edit"><i class="fal fa-user"></i>Менің аккаунтым</button>
				<button type="button" data-acc="phone"><i class="fal fa-mobile"></i>Телефон номерім</button>
				<?php if (!empty($site['whatsapp'])): ?><a href="https://wa.me/<?=e($site['whatsapp'])?>" target="_blank" rel="noopener"><i class="fal fa-comment-dots"></i>Көмек (WhatsApp)</a><?php endif ?>
				<a href="<?=$nz_exit?>"><i class="fal fa-sign-out"></i>Шығу</a>
			</div>
		</details>
	</div>
</header>
<nav class="nz_tab" aria-label="Мәзір">
	<?php foreach ($nz_items as $nzit): ?><a class="<?=($nzit[0] == $mn ? 'on' : '')?>" href="<?=$nzit[1]?>"><i class="fal <?=$nzit[2]?>"></i><?php if (!empty($nz_badge[$nzit[0]])): ?><em class="nz_bdg"><?=$nz_badge[$nzit[0]]?></em><?php endif ?><span><?=(isset($nzit[4]) ? $nzit[4] : $nzit[3])?></span></a><?php endforeach ?>
	<?php if ($nz_more): ?><button type="button" class="<?=($nz_more_act ? 'on' : '')?>" data-nzmore><i class="fal fa-ellipsis-h"></i><span>Тағы</span></button><?php endif ?>
</nav>
<?php endif ?>
