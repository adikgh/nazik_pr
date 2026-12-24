<?php include dirname(__FILE__)."/../../config/core_edu.php";
	require_once dirname(__FILE__)."/../../config/persona.php";
	pz::ensure();

	// Клуб беттері тек кірген адамға (резидент немесе куратор)
	if (!$user_id) go('/education/sign.php');
	$me = $user;
	$S = pz::set();

	$site_set['header'] = true;
	$css = ['persona'];
	$js = ['persona'];
