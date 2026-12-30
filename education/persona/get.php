<?php include "inc.php";
	// Резидент әрекеттері (AJAX). Жауап: JSON {ok, msg}
	header('Content-Type: application/json; charset=utf-8');
	function out($ok, $msg = '', $x = []) { echo json_encode(['ok' => $ok, 'msg' => $msg] + $x, JSON_UNESCAPED_UNICODE); exit; }
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'POST керек');

	$uid = (int)$user_id; $t = pz::today();
	$a = isset($_POST['a']) ? $_POST['a'] : '';

	// Барамын / бармаймын
	if ($a == 'rsvp') {
		$mid = (int)@$_POST['id']; $v = (int)@$_POST['v'];
		if (!pz::n("select count(*) from pz_meeting where id = '$mid' and date >= '$t'")) out(false, 'Кездесу табылмады');
		if ($v) db::query("insert ignore into pz_rsvp (meeting_id, user_id) values ('$mid', '$uid')");
		else db::query("delete from pz_rsvp where meeting_id = '$mid' and user_id = '$uid'");
		out(true, $v ? 'Белгіленді' : 'Алынды');
	}

	// Кездесуге тіркелу: код тек кездесу күні жарамды
	if ($a == 'checkin') {
		$code = preg_replace('~\D~', '', (string)@$_POST['code']);
		if (strlen($code) != 4) out(false, '4 таңбалы кодты енгізіңіз');
		$fail = (int)@$_SESSION['pz_fail']; $at = (int)@$_SESSION['pz_fail_at'];
		if ($fail >= 5 && time() - $at < 300) out(false, 'Тым көп әрекет. 5 минуттан кейін қайталаңыз');
		$m = pz::row("select id, title, title_ru from pz_meeting where date = '$t' and code = '$code' limit 1");
		if (!$m) {
			$_SESSION['pz_fail'] = ($fail >= 5 ? 0 : $fail) + 1; $_SESSION['pz_fail_at'] = time();
			out(false, 'Код дұрыс емес немесе бүгін кездесу жоқ');
		}
		$_SESSION['pz_fail'] = 0;
		$mid = (int)$m['id'];
		db::query("insert ignore into pz_checkin (meeting_id, user_id, at) values ('$mid', '$uid', now())");
		db::query("insert ignore into pz_rsvp (meeting_id, user_id) values ('$mid', '$uid')");
		$mp = pz::row("select coalesce(points, ".pz::pts_meet().") p from pz_meeting where id = '$mid'");
		$n = pz::points($uid);
		out(true, 'Тіркелдіңіз. +'.(int)$mp['p'].' балл, барлығы '.$n.' балл', ['points' => $n]);
	}

	// Күнделікті тапсырма: бүгінгі белгі қою / алу (балл бірден қосылады не алынады)
	if ($a == 'daily') {
		$did = (int)@$_POST['id']; $on = (int)@$_POST['v'];
		$k = null; foreach (pz::daily_for($uid, $t) as $x) if ((int)$x['id'] === $did) $k = $x;
		if (!$k) out(false, 'Тапсырма табылмады');
		if ($on) db::query("insert ignore into pz_daily_done (daily_id, user_id, day, points) values ('$did', '$uid', '$t', '".(int)$k['points']."')");
		else db::query("delete from pz_daily_done where daily_id = '$did' and user_id = '$uid' and day = '$t'");
		out(true, $on ? '+'.(int)$k['points'].' балл' : 'Белгі алынды', ['pts' => pz::points($uid)]);
	}

	// Тапсырма: «Орындадым» (куратор растағанда балл қосылады) немесе қайтып алу
	if ($a == 'task' || $a == 'task_undo') {
		$tid = (int)@$_POST['id'];
		$ok = false; foreach (pz::tasks_for($uid) as $k) if ((int)$k['id'] === $tid && !$k['closed']) { $ok = $k; break; }
		if (!$ok) out(false, 'Тапсырма табылмады');
		if ($ok['status'] === 'ok') out(false, 'Бұл тапсырма расталып қойған');
		if ($a == 'task_undo') { db::query("delete from pz_task_done where task_id = '$tid' and user_id = '$uid' and status <> 'ok'"); out(true, 'Белгі алынды'); }
		$note = db::esc(mb_substr(trim(pz::in('note')), 0, 500));
		db::query("insert into pz_task_done (task_id, user_id, status, note, at) values ('$tid', '$uid', 'wait', '$note', now()) on duplicate key update status = 'wait', note = values(note), at = now()");
		out(true, 'Жіберілді. Куратор растағанда балл қосылады');
	}

	// Кездесуде таныстым
	if ($a == 'contact') {
		$oid = (int)@$_POST['id']; $v = (int)@$_POST['v'];
		if (!$oid || $oid == $uid || !pz::n("select count(*) from user where id = '$oid' and `right` is null")) out(false, 'Резидент табылмады');
		if ($v) db::query("insert ignore into pz_contact (user_id, other_id) values ('$uid', '$oid')");
		else db::query("delete from pz_contact where user_id = '$uid' and other_id = '$oid'");
		out(true, $v ? 'Байланыстарыңызға қосылды' : 'Алынды');
	}

	// Қолдау (лайк сияқты): медиа материалына
	if ($a == 'support') {
		$id = (int)@$_POST['id'];
		if (!pz::n("select count(*) from pz_media where id = '$id'")) out(false, 'Табылмады');
		if (pz::n("select count(*) from pz_support where media_id = '$id' and user_id = '$uid'")) db::query("delete from pz_support where media_id = '$id' and user_id = '$uid'");
		else db::query("insert ignore into pz_support (media_id, user_id) values ('$id', '$uid')");
		out(true, '', ['n' => pz::n("select count(*) from pz_support where media_id = '$id'"), 'on' => (bool)pz::n("select count(*) from pz_support where media_id = '$id' and user_id = '$uid'")]);
	}

	// Каталогтағы карточкам: «Дұрыс» немесе «Түзету керек»
	// Визитка: «Өзім туралы»
	if ($a == 'about') {
		$ab = mb_substr(trim(strip_tags(pz::in('about'))), 0, 1500);
		db::query("update user set about = '".db::esc($ab)."' where id = '$uid'");
		out(true, 'Сақталды');
	}

	if ($a == 'confirm') {
		$ok = (int)@$_POST['ok'];
		$note = mb_substr(trim(pz::in('note')), 0, 500);
		if ($ok) db::query("update user set confirmed = 1 where id = '$uid'");
		else {
			db::query("update user set confirmed = 2 where id = '$uid'");
			if ($note !== '') db::query("insert into pz_setting (k, v) values ('fix_$uid', '".db::esc($note)."') on duplicate key update v = values(v)");
		}
		out(true, $ok ? 'Рақмет, карточкаңыз расталды' : 'Куратор түзетеді');
	}

	out(false, 'Белгісіз әрекет');
