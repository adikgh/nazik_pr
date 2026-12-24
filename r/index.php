<?php include "../config/core.php";
	require_once "../config/persona.php";

	// Жеке сілтеме: /r/?t=<токен>
	// Бірінші ашқанда резидент өз құпия сөзін ойлап табады. Құпия сөз қойылған соң сілтеме сол құпия сөзді сұрайды.
	// Ұмытса: куратор резидент бетінде «Құпия сөзді қайта қою» басады, сілтеме жаңа құпия сөз сұрайды.
	$t = isset($_GET['t']) ? (string)$_GET['t'] : '';
	$u = preg_match('~^[A-Za-z0-9_-]{20,64}$~', $t) ? mysqli_fetch_assoc(db::query("select id, name, phone, password, locked from user where token = '".db::esc($t)."' limit 1")) : null;
	if ($u && $u['locked']) $u = null;
	$to = (string)@$_GET['to'];
	$dest = function () use ($to) { return preg_match('~^/(education|admin)/[A-Za-z0-9_./?=&-]*$~', $to) && strpos($to, '..') === false ? $to : core::home(); };
	// Бұрын осы сілтемемен кіріп отырған адам: қайта сұрамаймыз
	if ($u && !empty($user_id) && (int)$user_id === (int)$u['id']) go($dest());

	$has = $u && $u['password'] !== null && $u['password'] !== '';
	$err = '';
	$fails = (int)@$_SESSION['r_fail']; $wait = max(0, (int)@$_SESSION['r_until'] - time());
	if ($u && $_SERVER['REQUEST_METHOD'] === 'POST') {
		$p1 = (string)@$_POST['p1']; $p2 = (string)@$_POST['p2'];
		if ($has) {
			if ($wait) $err = 'Тым көп әрекет. '.ceil($wait / 60).' минуттан кейін қайта көріңіз';
			elseif (fun::pass_check($p1, $u['password'], $u['id'])) { $_SESSION['r_fail'] = 0; core::login($u['id']); go($dest()); }
			else {
				$_SESSION['r_fail'] = ++$fails; if ($fails >= 5) { $_SESSION['r_until'] = time() + 600; $_SESSION['r_fail'] = 0; }
				$err = 'Құпия сөз қате';
			}
		} else {
			$ph = pz::phone(pz::in('phone'));
			if (mb_strlen($p1) < 8) $err = 'Құпия сөз кемі 8 таңба болсын';
			elseif ($p1 !== $p2) $err = 'Құпия сөздер сәйкес емес';
			elseif (!$u['phone'] && strlen($ph) != 11) $err = 'Нөмір 11 саннан тұрсын';
			elseif (!$u['phone'] && mysqli_num_rows(db::query("select id from user where phone = '$ph' and id <> '".(int)$u['id']."'"))) $err = 'Бұл нөмір басқа адамға тіркелген';
			else {
				db::query("update user set password = '".db::esc(fun::pass_hash($p1))."'".(!$u['phone'] ? ", phone = '$ph'" : '')." where id = '".(int)$u['id']."'");
				core::login($u['id']); go($dest());
			}
		}
	}
	$site = mysqli_fetch_assoc(db::query("select whatsapp from site where id = 1")) ?: [];
	$wa = pz::wa(@$site['whatsapp']);
?><!DOCTYPE html>
<html lang="kk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Nazik Persona</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500&family=Montserrat:wght@400;500&display=swap">
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:radial-gradient(120% 80% at 50% 0%,#2a1212 0%,#160A0B 60%);color:#F5EBDD;font:16px/1.6 Montserrat,Arial,sans-serif;padding:24px;box-sizing:border-box}
.c{width:100%;max-width:360px;text-align:center}
h1{font:500 44px/1 "Cormorant Garamond",Georgia,serif;margin:0 0 12px;background:linear-gradient(135deg,#F6E2B5,#D8B27A 45%,#A97A43);-webkit-background-clip:text;background-clip:text;color:transparent}
h2{font:500 24px/1.2 "Cormorant Garamond",Georgia,serif;margin:0 0 6px;color:#F5EBDD}
p{color:#B99E8E;margin:0 auto 20px;font-size:14px}
form{display:grid;gap:14px;text-align:left;margin-top:8px}
label{display:grid;gap:6px;font-size:13px;color:#B99E8E}
input{height:48px;border-radius:12px;border:1px solid rgba(216,178,122,.3);background:rgba(255,236,214,.05);color:#F5EBDD;padding:0 14px;font:16px Montserrat,Arial,sans-serif;box-sizing:border-box;width:100%}
input:focus{outline:2px solid rgba(216,178,122,.5);outline-offset:1px}
input[readonly]{opacity:.7}
button{height:50px;border:0;border-radius:14px;background:linear-gradient(135deg,#F6E2B5,#D8B27A 45%,#A97A43);color:#2a1408;font:500 16px Montserrat,Arial,sans-serif;cursor:pointer;margin-top:4px}
.e{background:rgba(227,154,142,.12);color:#E39A8E;border-radius:10px;padding:10px 12px;font-size:14px;margin:0}
.s{font-size:13px;margin:16px 0 0;text-align:center}
a{color:#D8B27A}
.hi{font-size:12px;color:#8f7769;margin-top:-6px}
</style></head>
<body><div class="c">
<h1>Нәзік Persona</h1>
<?php if (!$u): ?>
	<p>Сілтеме ескірген немесе қате. Куратордан жаңа сілтеме сұраңыз.</p><a href="/education/sign.php">Телефон арқылы кіру</a>
<?php elseif (!$has): ?>
	<h2>Қош келдіңіз, <?=e($u['name'])?></h2>
	<p>Алдымен өз құпия сөзіңізді ойлап табыңыз. Келесі жолы осы сілтеме немесе телефон нөміріңіз арқылы сол құпия сөзбен кіресіз</p>
	<form method="post" autocomplete="on">
		<?php if ($err): ?><p class="e" role="alert"><?=e($err)?></p><?php endif ?>
		<label>Телефон<input name="phone" type="tel" inputmode="tel" autocomplete="username" <?=($u['phone'] ? 'readonly value="'.e(pz::phone_view($u['phone'])).'"' : 'required placeholder="8 7__ ___ __ __" value="'.e(pz::in('phone')).'"')?>></label>
		<label>Жаңа құпия сөз<input name="p1" type="password" autocomplete="new-password" minlength="8" required autofocus></label>
		<span class="hi">Кемі 8 таңба</span>
		<label>Құпия сөзді қайталаңыз<input name="p2" type="password" autocomplete="new-password" minlength="8" required></label>
		<button type="submit">Сақтап, кіру</button>
	</form>
<?php else: ?>
	<h2>Сәлем, <?=e($u['name'])?></h2>
	<p>Кіру үшін құпия сөзіңізді енгізіңіз</p>
	<form method="post" autocomplete="on">
		<?php if ($err): ?><p class="e" role="alert"><?=e($err)?></p><?php endif ?>
		<?php if ($u['phone']): ?><input type="hidden" name="phone" autocomplete="username" value="<?=e($u['phone'])?>"><?php endif ?>
		<label>Құпия сөз<input name="p1" type="password" autocomplete="current-password" required autofocus></label>
		<button type="submit">Кіру</button>
	</form>
	<p class="s">Құпия сөзді ұмыттыңыз ба? Куратормен хабарласыңыз<?php if ($wa): ?>: <a href="https://wa.me/<?=e($wa)?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?>. Куратор құпия сөзді қайта қойса, осы сілтеме жаңа құпия сөз сұрайды.</p>
<?php endif ?>
</div>
<script src="/assets/js/phone.js" defer></script>
</body></html>
