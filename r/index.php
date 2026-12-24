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
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500&family=Montserrat:wght@400;500&display=swap">
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:radial-gradient(120% 80% at 50% 0%,#2a1212 0%,#160A0B 60%);color:#F5EBDD;font:16px/1.6 Montserrat,Arial,sans-serif;text-align:center;padding:24px;box-sizing:border-box}
h1{font:500 44px/1 "Cormorant Garamond",Georgia,serif;margin:0 0 16px;background:linear-gradient(135deg,#F6E2B5,#D8B27A 45%,#A97A43);-webkit-background-clip:text;background-clip:text;color:transparent}p{max-width:340px;color:#B99E8E;margin:0 auto 20px;font-size:15px}a{color:#D8B27A}</style></head>
<body><div><h1>Нәзік Persona</h1><p>Сілтеме ескірген немесе қате. Куратордан жаңа сілтеме сұраңыз.</p><a href="/education/sign.php">Телефон арқылы кіру</a></div></body></html>
