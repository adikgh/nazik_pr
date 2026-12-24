<?php include "inc.php";
	// Залға арналған толық экран: 4 таңбалы код
	$id = (int)@$_GET['id'];
	$m = pz::row("select * from pz_meeting where id = '$id'");
	if (!$m) go('/admin/persona/');
	if ($is_post && @$_POST['a'] == 'new') { $c = pz::code(); db::query("update pz_meeting set code = '$c' where id = '$id'"); go('code.php?id='.$id); }
	$n = pz::n("select count(*) from pz_checkin where meeting_id = '$id'");
?><!DOCTYPE html>
<html lang="kk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="refresh" content="20">
<title>Код · <?=e($m['title'])?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;1,600&family=Montserrat:wght@400;600&display=swap">
<style>
	html, body { margin: 0; height: 100%; background: #4A1111; color: #F8F1E7; font-family: Montserrat, Arial, sans-serif; }
	.w { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 24px; box-sizing: border-box; }
	.k { letter-spacing: .3em; text-transform: uppercase; font-size: 14px; color: #F6C99A; }
	h1 { font-family: 'Cormorant Garamond', serif; font-style: italic; font-weight: 600; font-size: clamp(28px, 5vw, 56px); margin: 12px 0 28px; }
	.c { font-weight: 600; font-size: clamp(90px, 22vw, 260px); letter-spacing: .12em; line-height: 1; }
	p { font-size: 18px; color: #EBD3C4; margin-top: 28px; }
	form { position: fixed; right: 16px; bottom: 16px; } button { background: none; border: 1px solid #ffffff44; color: #ffffffaa; border-radius: 20px; padding: 8px 14px; cursor: pointer; }
</style></head>
<body><div class="w">
	<div class="k">Nazik Persona · <?=e(pz::d($m['date']))?></div>
	<h1><?=e($m['title'])?></h1>
	<div class="c"><?=e($m['code'])?></div>
	<p>Платформада «Кездесудемін» басып, осы кодты енгізіңіз · тіркелді: <?=$n?></p>
</div>
<form method="post"><input type="hidden" name="a" value="new"><button>Жаңа код</button></form>
</body></html>
