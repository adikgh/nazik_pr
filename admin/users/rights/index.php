<?php include "../../../config/core_admin.php";
	require_once "../../../config/persona.php";
	if (!$user_id || !$user_right) go('/admin/');

	// Кураторлар: тізім, жаңа куратор, құқықты алу
	$flash = '';
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$a = @$_POST['a'];
		if ($a == 'add') {
			$name = trim(pz::in('name')); $pass = pz::in('pass');
			$phone = preg_replace('~\D~', '', pz::in('phone')); if (strlen($phone) == 11 && $phone[0] == '7') $phone = '8'.substr($phone, 1); if (strlen($phone) == 10) $phone = '8'.$phone;
			if ($name === '' || strlen($phone) != 11 || strlen($pass) < 8) $_SESSION['pz_flash'] = 'Аты, телефон (11 сан) және кемі 8 таңбалы құпия сөз керек';
			elseif (mysqli_num_rows(db::query("select id from user where phone = '$phone'"))) $_SESSION['pz_flash'] = 'Бұл телефон тіркелген';
			else {
				db::query("insert into user (name, phone, password, `right`, ins_dt) values ('".db::esc($name)."', '$phone', '".db::esc(fun::pass_hash($pass))."', 1, now())");
				$_SESSION['pz_flash'] = 'Куратор қосылды';
			}
		}
		if ($a == 'off') {
			$id = (int)@$_POST['id'];
			if ($id == $user_id) $_SESSION['pz_flash'] = 'Өз құқығыңызды ала алмайсыз';
			else { db::query("update user set `right` = null, super_right = null where id = '$id'"); $_SESSION['pz_flash'] = 'Құқық алынды'; }
		}
		go('/admin/users/rights/');
	}
	$flash = @$_SESSION['pz_flash']; unset($_SESSION['pz_flash']);
	$list = pz::rows("select id, name, surname, phone, img, ins_dt from user where `right` is not null order by id");

	$menu_name = 'users';
	$site_set['um_menu'] = true; $site_set['utop'] = false;
	$css = ['persona_admin'];
?>
<?php include "../../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Кураторлар</h1>
	<div class="pa_tabs"><a href="/admin/users/">Резиденттер</a><a class="on" href="/admin/users/rights/">Кураторлар</a></div>
	<?php if ($flash): ?><div class="pa_flash"><?=e($flash)?></div><?php endif ?>
	<div class="pa_card">
		<table class="pa_t pa_t_cur">
			<tr><th>Куратор</th><th>Телефон</th><th></th></tr>
			<?php foreach ($list as $u): ?>
				<tr><td><div class="pa_u"><?=pz::av($u)?><b><?=pz::name($u)?></b></div></td><td class="pa_num"><?=e(pz::phone_view($u['phone']))?></td>
					<td class="r"><?php if ($u['id'] != $user_id): ?><form method="post" data-confirm="Куратор құқығын алу керек пе?"><input type="hidden" name="a" value="off"><input type="hidden" name="id" value="<?=(int)$u['id']?>"><button class="pa_del">Құқықты алу</button></form><?php else: ?><small>сіз</small><?php endif ?></td></tr>
			<?php endforeach ?>
		</table>
	</div>
	<form method="post" class="pa_card pa_form">
		<input type="hidden" name="a" value="add">
		<h3 class="w">Жаңа куратор</h3>
		<label>Аты<input name="name" required></label>
		<label>Телефон<input name="phone" type="tel" inputmode="tel" required placeholder="8 7__ ___ __ __"></label>
		<label>Құпия сөз (кемі 8 таңба)<input name="pass" type="password" minlength="8" required autocomplete="new-password"></label>
		<button class="pa_btn">Қосу</button>
	</form>
</div>
<?php include "../../block/footer.php"; ?>
