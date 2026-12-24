<?php include "../config/core_edu.php";
	// Аккаунт: аты-жөні, фото, құпия сөз және телефон нөмірі
	header('Content-Type: application/json; charset=utf-8');
	$out = function ($ok, $msg) { echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE); exit; };
	if (!$user_id || $_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(403); $out(false, 'Кіру керек'); }
	$raw = function ($k) { return isset($_POST[$k]) ? trim(stripslashes((string)$_POST[$k])) : ''; };
	$uid = (int)$user_id;

	if (isset($_GET['save'])) {
		$name = strip_tags($raw('name')); $surname = strip_tags($raw('surname')); $pass = $raw('pass');
		if (mb_strlen($name) < 2) $out(false, 'Есіміңізді жазыңыз');
		if ($pass !== '' && strlen($pass) < 8) $out(false, 'Құпия сөз кемі 8 таңба болсын');
		$set = "name = '".db::esc($name)."', surname = '".db::esc($surname)."'";
		if (!empty($_FILES['img']['tmp_name']) && is_uploaded_file($_FILES['img']['tmp_name'])) {
			$info = @getimagesize($_FILES['img']['tmp_name']);
			$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
			if (!$info || !isset($ext[$info['mime']])) $out(false, 'Тек JPG, PNG немесе WEBP сурет');
			if ($_FILES['img']['size'] > 8 * 1024 * 1024) $out(false, 'Сурет 8 МБ-тан аспасын');
			$fn = 'u'.$uid.'-'.date('YmdHis').'-'.bin2hex(random_bytes(3)).'.'.$ext[$info['mime']];
			if (!move_uploaded_file($_FILES['img']['tmp_name'], __DIR__.'/../assets/uploads/users/'.$fn)) $out(false, 'Суретті сақтау мүмкін болмады');
			$set .= ", img = '$fn'";
		}
		if ($pass !== '') $set .= ", password = '".db::esc(fun::pass_hash($pass))."'";
		db::query("UPDATE `user` SET $set WHERE id = '$uid'");
		$out(true, 'Сақталды');
	}

	if (isset($_GET['phone'])) {
		$phone = preg_replace('~\D~', '', $raw('phone'));
		if (strlen($phone) == 11 && $phone[0] == '7') $phone = '8'.substr($phone, 1);
		if (strlen($phone) == 10) $phone = '8'.$phone;
		if (strlen($phone) != 11) $out(false, 'Нөмір 11 саннан тұрсын');
		$me = mysqli_fetch_assoc(db::query("SELECT password FROM `user` WHERE id = '$uid'"));
		if (!$me || !fun::pass_check($raw('pass'), $me['password'], $uid)) $out(false, 'Құпия сөз қате');
		if (mysqli_num_rows(db::query("SELECT id FROM `user` WHERE phone = '$phone' AND id <> '$uid'"))) $out(false, 'Бұл нөмір басқа адамға тіркелген');
		db::query("UPDATE `user` SET phone = '$phone' WHERE id = '$uid'");
		$out(true, 'Нөмір жаңартылды');
	}
	$out(false, 'Белгісіз сұраныс');
