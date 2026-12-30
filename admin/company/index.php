<?php include "../../config/core_admin.php";
	require_once "../../config/persona.php";
	if (!$user_id) go('/admin/');

	// Платформа баптаулары (site кестесі, id = 1)
	$F = ['name' => 'Платформа атауы', 'site' => 'Домен (мысалы nazik.gprog.kz)', 'phone' => 'Телефон', 'phone_view' => 'Телефон (көрінетін түрі)',
		'whatsapp' => 'WhatsApp', 'whatsapp_view' => 'WhatsApp (көрінетін түрі)', 'instagram' => 'Instagram логин', 'telegram' => 'Telegram', 'youtube' => 'YouTube', 'mail' => 'Email'];
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$set = [];
		foreach ($F as $k => $v) {
			$val = trim(pz::in($k));
			if ($k === 'phone') $val = pz::phone($val);
			if ($k === 'whatsapp') $val = pz::wa($val);
			$set[] = "`$k` = '".db::esc(mb_substr($val, 0, 255))."'";
		}
		if (!mysqli_num_rows(db::query("select id from site where id = 1"))) db::query("insert into site (id) values (1)");
		db::query("update site set ".implode(', ', $set)." where id = 1");
		$_SESSION['pz_flash'] = 'Сақталды';
		go('/admin/company/');
	}
	$s = mysqli_fetch_assoc(db::query("select * from site where id = 1")) ?: [];
	$flash = @$_SESSION['pz_flash']; unset($_SESSION['pz_flash']);

	$menu_name = 'company';
	$site_set['um_menu'] = true; $site_set['utop'] = false;
	$css = ['persona_admin'];
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Баптаулар</h1>
	<div class="pa_tabs"><a class="on" href="/admin/company/">Сайт</a><a href="/admin/persona/settings.php">Клуб</a><a href="/admin/persona/pages.php">Беттер</a><a href="/admin/persona/menu.php">Мәзір</a><a href="/admin/persona/drive.php">Google Drive</a><a href="/admin/persona/translate.php">Аудармалар</a></div>
	<?php if ($flash): ?><div class="pa_flash"><?=e($flash)?></div><?php endif ?>
	<form method="post" class="pa_card pa_form">
		<?php foreach ($F as $k => $v): ?>
			<label><?=e($v)?><input name="<?=$k?>" value="<?=e(@$s[$k])?>"></label>
		<?php endforeach ?>
		<button class="pa_btn">Сақтау</button>
	</form>
</div>
<?php include "../block/footer.php"; ?>
