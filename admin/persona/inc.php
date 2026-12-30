<?php include dirname(__FILE__)."/../../config/core_admin.php";
	require_once dirname(__FILE__)."/../../config/persona.php";
	pz::ensure();
	if (!$user_id) go('/admin/');
	$S = pz::set();
	$site_set['um_menu'] = true;
	$site_set['utop'] = false;
	$css = ['persona_admin']; $js = [];
	$_pz_b = basename($_SERVER['SCRIPT_NAME'], '.php');
	$menu_name = in_array($_pz_b, ['tasks', 'daily']) ? 'pz_task' : (in_array($_pz_b, ['residents', 'resident']) ? 'pz_res' : ($_pz_b == 'media' ? 'pz_media' : (in_array($_pz_b, ['settings', 'pages', 'page', 'menu', 'drive', 'translate']) ? 'company' : 'pz_meet')));

	function pz_in($k) { return pz::in($k); }
	function pz_q($k) { return db::esc(pz::in($k)); }
	function pz_flash($m = null) {
		if ($m !== null) { $_SESSION['pz_flash'] = $m; return; }
		$m = @$_SESSION['pz_flash']; unset($_SESSION['pz_flash']);
		return $m ? '<div class="pa_flash">'.e($m).'</div>' : '';
	}
	function pz_tabs($act) {
		// Баптаулар бөлімінің ішкі қойындылары ғана (негізгі бөлімдер жоғарғы мәзірде)
		if (!in_array($act, ['company', 'settings', 'pages', 'menu', 'drive', 'translate'])) return '';
		$t = ['company' => ['Сайт', '/admin/company/'], 'settings' => ['Клуб', '/admin/persona/settings.php'], 'pages' => ['Беттер', '/admin/persona/pages.php'], 'menu' => ['Мәзір', '/admin/persona/menu.php'], 'drive' => ['Google Drive', '/admin/persona/drive.php'], 'translate' => ['Аудармалар', '/admin/persona/translate.php']];
		$o = '<div class="pa_tabs">';
		foreach ($t as $k => $v) $o .= '<a class="'.($k == $act ? 'on' : '').'" href="'.$v[1].'">'.$v[0].'</a>';
		return $o.'</div>';
	}
	$is_post = $_SERVER['REQUEST_METHOD'] === 'POST';
