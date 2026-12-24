<?php include "../config/core.php";

	// Жеке сілтеме арқылы кіру: /r/?t=<токен> (құпия сөз жоқ)
	$t = isset($_GET['t']) ? (string)$_GET['t'] : '';
	if (preg_match('~^[A-Za-z0-9_-]{20,64}$~', $t)) {
		$u = mysqli_fetch_assoc(db::query("select id, locked from user where token = '$t' limit 1"));
		if ($u && !$u['locked']) {
			core::login($u['id']);
			$to = (string)@$_GET['to']; go(preg_match('~^/(education|admin)/[A-Za-z0-9_./?=&-]*$~', $to) && strpos($to, '..') === false ? $to : core::home());
		}
	}
?><!DOCTYPE html>
<html lang="kk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Nazik Persona</title>
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#F8F1E7;color:#2E1414;font:16px/1.5 Montserrat,Arial,sans-serif;text-align:center;padding:24px;box-sizing:border-box}
h1{font:600 40px "Cormorant Garamond",Georgia,serif;color:#4A1111;margin:0 0 12px}p{max-width:360px;color:#7E625A;margin:0 auto 18px}a{color:#4A1111;font-weight:600}</style></head>
<body><div><h1>Nazik Persona</h1><p>Сілтеме ескірген немесе қате. Куратордан жаңа сілтеме сұраңыз.</p><a href="/education/sign.php">Телефон арқылы кіру</a></div></body></html>
