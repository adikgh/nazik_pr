<?php include dirname(__FILE__)."/../../config/core.php";
	// Кездесу суреттері тек кірген адамға беріледі
	if (!$user_id) { http_response_code(401); exit('Кіру керек'); }
	$f = isset($_GET['f']) ? basename((string)$_GET['f']) : '';
	$path = dirname(__DIR__, 2).'/assets/uploads/persona/'.$f;
	if (!preg_match('~^[\w.-]+\.(jpg|png|webp)$~', $f) || !is_file($path)) { http_response_code(404); exit('Табылмады'); }
	$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($f, PATHINFO_EXTENSION)];
	header('Content-Type: '.$mime);
	header('Cache-Control: private, max-age=86400');
	header('X-Content-Type-Options: nosniff');
	if (isset($_GET['dl'])) header('Content-Disposition: attachment; filename="nazik-'.$f.'"');
	readfile($path);
