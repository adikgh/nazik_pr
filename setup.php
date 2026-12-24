<?php include "config/core.php";

	// Алғашқы іске қосу: куратор (әкімші) аккаунтын бір рет жасау.
	// Базада әкімші болса, бұл бет ештеңе істемейді.
	$has_admin = mysqli_num_rows(db::query("select id from user where `right` = 1 and password is not null limit 1")) > 0;
	$err = '';
	if (!$has_admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
		$name = trim(strip_tags($_POST['name']));
		$phone = preg_replace('~\D~', '', $_POST['phone']);
		if (strlen($phone) == 11 && $phone[0] == '7') $phone = '8'.substr($phone, 1);
		$pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
		if (!$name || strlen($phone) != 11 || mb_strlen($pass) < 8) $err = 'Есім, 11 таңбалы телефон және кемінде 8 таңбалы құпия сөз керек.';
		else {
			$hash = db::esc(fun::pass_hash($pass));
			db::query("insert into user (name, phone, password, `right`, super_right, sex) values ('$name', '$phone', '$hash', 1, 1, 2)");
			core::login(db::id());
			go('/admin/');
		}
	}
?><!DOCTYPE html>
<html lang="kk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Орнату · Nazik Persona</title>
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#F8F1E7;color:#2E1414;font:15px/1.5 Montserrat,Arial,sans-serif;padding:24px;box-sizing:border-box}
form,div.b{background:#FFFBF5;border:1px solid #E8D8C6;border-radius:18px;padding:26px;width:min(380px,100%);display:flex;flex-direction:column;gap:12px}
h1{font:600 32px "Cormorant Garamond",Georgia,serif;color:#4A1111;margin:0}label{display:flex;flex-direction:column;gap:4px;font-size:13px;font-weight:600;color:#7E625A}
input{font:15px Montserrat,Arial,sans-serif;border:1px solid #E8D8C6;border-radius:10px;padding:10px 12px}button,a.btn{font:600 14px Montserrat,Arial,sans-serif;background:#4A1111;color:#F8F1E7;border:0;border-radius:10px;padding:12px;cursor:pointer;text-align:center;text-decoration:none}
.e{color:#A3303C;font-size:13px}</style></head><body>
<?php if ($has_admin): ?>
	<div class="b"><h1>Орнатылған</h1><p>Куратор аккаунты бар. Телефон мен құпия сөз арқылы кіріңіз.</p><a class="btn" href="/education/sign.php">Кіру</a></div>
<?php else: ?>
	<form method="post">
		<h1>Куратор аккаунты</h1>
		<p style="margin:0;color:#7E625A">Бір рет толтырылады. Кейін осы телефон мен құпия сөз арқылы панельге кіресіз.</p>
		<label>Есіміңіз<input name="name" required></label>
		<label>Телефон<input name="phone" inputmode="tel" placeholder="8 777 123 45 67" required></label>
		<label>Құпия сөз (кемінде 8 таңба)<input name="password" type="password" minlength="8" required></label>
		<?php if ($err): ?><div class="e"><?=e($err)?></div><?php endif ?>
		<button>Жасау</button>
	</form>
<?php endif ?>
</body></html>
