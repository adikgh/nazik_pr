<?php include dirname(__FILE__)."/../../config/core_admin.php";
	require_once dirname(__FILE__)."/../../config/persona.php";
	if (!$user_id) go('/admin/');
	$S = pz::set();
	$site_set['um_menu'] = true;
	$site_set['utop'] = false;
	$css = ['persona_admin']; $js = [];
	$menu_name = 'persona';

	function pz_in($k) { return pz::in($k); }
	function pz_q($k) { return db::esc(pz::in($k)); }
	function pz_flash($m = null) {
		if ($m !== null) { $_SESSION['pz_flash'] = $m; return; }
		$m = @$_SESSION['pz_flash']; unset($_SESSION['pz_flash']);
		return $m ? '<div class="pa_flash">'.e($m).'</div>' : '';
	}
	function pz_tabs($act) {
		$t = ['index' => ['Кездесулер', '/admin/persona/'], 'residents' => ['Резиденттер', '/admin/persona/residents.php'], 'media' => ['Медиа', '/admin/persona/media.php'], 'settings' => ['Баптаулар', '/admin/persona/settings.php']];
		$o = '<div class="pa_tabs">';
		foreach ($t as $k => $v) $o .= '<a class="'.($k == $act ? 'on' : '').'" href="'.$v[1].'">'.$v[0].'</a>';
		return $o.'</div>';
	}
	$is_post = $_SERVER['REQUEST_METHOD'] === 'POST';
