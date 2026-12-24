<?php include dirname(__FILE__)."/../../config/core.php";
	require_once dirname(__FILE__)."/../../config/persona.php";
	// Кездесу фотолары мен беттердің суреттері тек кірген адамға беріледі.
	// Файл хостингте болса сол жерден, Google Drive-қа көшірілген болса Drive-тан (жабық күйде) алынады.
	if (!$user_id) { http_response_code(401); exit('Кіру керек'); }
	$raw = isset($_GET['f']) ? (string)$_GET['f'] : '';
	$sub = strpos($raw, 'pages/') === 0 ? 'pages/' : ''; // беттердің суреттері
	$f = basename($raw);
	if (!preg_match('~^[\w.-]+\.(jpg|png|webp)$~', $f)) { http_response_code(404); exit('Табылмады'); }
	$path = dirname(__DIR__, 2).'/assets/uploads/persona/'.$sub.$f;
	$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($f, PATHINFO_EXTENSION)];
	$row = is_file($path) ? null : gd::find($sub.$f);
	if ($row && !gd::on()) $row = null; // Drive ажыратылған: файлды ала алмаймыз
	if (!is_file($path) && !$row) { http_response_code(404); exit('Табылмады'); }
	while (ob_get_level()) ob_end_clean(); // аудармашы буферін өткізіп жібереміз (сурет)
	header('Content-Type: '.$mime);
	header('Cache-Control: private, max-age=604800');
	header('X-Content-Type-Options: nosniff');
	if (isset($_GET['dl'])) header('Content-Disposition: attachment; filename="nazik-'.$f.'"');
	if ($row) { if ($row['size']) header('Content-Length: '.(int)$row['size']); gd::stream($row); exit; }
	header('Content-Length: '.filesize($path));
	readfile($path);
