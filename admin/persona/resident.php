<?php include "inc.php";
	// Резидент: қосу, өңдеу, жеке сілтеме, бұғаттау, өшіру (ТЗ 4.1)
	$new = !empty($_GET['new']);
	$id = (int)@$_GET['id'];
	$u = $new ? null : pz::row("select * from user where id = '$id' and `right` is null");
	if (!$new && !$u) go('/admin/persona/residents.php');
	$phone_of = function ($p) { $p = preg_replace('~\D~', '', $p); if (strlen($p) == 11 && $p[0] == '7') $p = '8'.substr($p, 1); if (strlen($p) == 10) $p = '8'.$p; return $p; };

	if ($is_post) {
		$a = @$_POST['a'];
		if ($a == 'save') {
			$name = trim(pz_in('name'));
			if ($name === '') { pz_flash('Есімін жазыңыз'); go($new ? 'resident.php?new=1' : 'resident.php?id='.$id); }
			$phone = $phone_of(pz_in('phone'));
			if ($phone !== '' && strlen($phone) != 11) { pz_flash('Телефон 11 саннан тұрсын'); go($new ? 'resident.php?new=1' : 'resident.php?id='.$id); }
			if ($phone !== '' && pz::n("select count(*) from user where phone = '$phone' and id <> '$id'")) { pz_flash('Бұл телефон басқа адамға тіркелген'); go($new ? 'resident.php?new=1' : 'resident.php?id='.$id); }
			if ($new) {
				db::query("insert into user (name, phone, token, in_catalog, ins_dt) values ('".db::esc(mb_substr($name, 0, 100))."', ".($phone !== '' ? "'$phone'" : 'null').", '".bin2hex(random_bytes(16))."', 1, now())");
				$id = db::id();
			}
			$f = ["phone = ".($phone !== '' ? "'$phone'" : 'null')];
			foreach (['name' => 100, 'surname' => 100, 'business' => 255, 'sector' => 100, 'offer' => 1000, 'seeking' => 1000, 'perk' => 1000, 'featured_note' => 500] as $k => $max)
				$f[] = "`$k` = '".db::esc(mb_substr(trim(pz_in($k)), 0, $max))."'";
			$f[] = "instagram = '".db::esc(mb_substr(ltrim(preg_replace('~^https?://(www\.)?instagram\.com/~i', '', trim(pz_in('instagram'))), '@'), 0, 100))."'";
			$f[] = "whatsapp = '".db::esc(substr(pz::phone(pz_in('whatsapp')), 0, 15))."'";
			$feat = !empty($_POST['featured']) ? 1 : 0;
			if ($feat) db::query("update user set featured = null where featured = 1");
			$f[] = "featured = ".($feat ? 1 : 'null');
			$f[] = "in_catalog = ".(!empty($_POST['in_catalog']) ? 1 : 0);
			if (!empty($_POST['confirmed_reset'])) { $f[] = "confirmed = null"; db::query("delete from pz_setting where k = 'fix_$id'"); }
			if (!empty($_FILES['img']['tmp_name']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
				$fn = pz::save_upload($_FILES['img']['tmp_name'], dirname(__DIR__, 2).'/assets/uploads/users', 'u'.$id, 800);
				if ($fn) $f[] = "img = '".db::esc($fn)."'"; else pz_flash('Сурет қабылданбады (JPG, PNG немесе WEBP керек)');
			}
			db::query("update user set ".implode(', ', $f)." where id = '$id'");
			if (!isset($_SESSION['pz_flash'])) pz_flash($new ? 'Резидент қосылды. Енді жеке сілтемесін жіберіңіз' : 'Сақталды');
			go('resident.php?id='.$id);
		}
		if ($a == 'pass_reset') { db::query("update user set password = null where id = '$id' and `right` is null"); pz_flash('Құпия сөз өшірілді. Сілтемені ашқанда резидент жаңа құпия сөз ойлап табады'); go('resident.php?id='.$id); }
		if ($a == 'token') { db::query("update user set token = '".bin2hex(random_bytes(16))."' where id = '$id'"); pz_flash('Жаңа сілтеме жасалды, ескісі енді істемейді'); go('resident.php?id='.$id); }
		if ($a == 'lock') { db::query("update user set locked = ".($u['locked'] ? 'null' : '1')." where id = '$id'"); pz_flash($u['locked'] ? 'Қайта ашылды' : 'Бұғатталды: кіре алмайды, каталогта көрінбейді'); go('resident.php?id='.$id); }
		if ($a == 'del') {
			foreach (['pz_rsvp', 'pz_checkin', 'pz_photo_tag', 'pz_support', 'pz_task_done', 'pz_task_user'] as $tb) db::query("delete from $tb where user_id = '$id'");
			db::query("delete from pz_contact where user_id = '$id' or other_id = '$id'");
			db::query("update pz_media set user_id = null where user_id = '$id'");
			db::query("delete from pz_setting where k = 'fix_$id'");
			db::query("delete from user where id = '$id' and `right` is null");
			pz_flash('Резидент өшірілді'); go('/admin/persona/residents.php');
		}
	}
	if ($new) $u = ['id' => 0, 'name' => '', 'surname' => '', 'phone' => '', 'business' => '', 'sector' => '', 'offer' => '', 'seeking' => '', 'perk' => '', 'instagram' => '', 'whatsapp' => '', 'featured' => null, 'featured_note' => '', 'in_catalog' => 1, 'confirmed' => null, 'img' => '', 'locked' => null, 'token' => ''];
	else {
		if (empty($u['token'])) { $u['token'] = bin2hex(random_bytes(16)); db::query("update user set token = '{$u['token']}' where id = '$id'"); }
		$a = pz::attendance($id); $st = pz::points_log($id); $pts = 0; foreach ($st as $x) $pts += (int)$x['p'];
		$fix = pz::row("select v from pz_setting where k = 'fix_$id'");
		$c = !$a['held'] ? '' : ($a['percent'] >= 70 ? 'g' : ($a['percent'] < 40 ? 'r' : ''));
		$host = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http').'://'.$_SERVER['HTTP_HOST'];
		$link = $host.'/r/?t='.$u['token'];
		$msg = 'Сәлеметсіз бе, '.$u['name'].'! Nazik Persona клубының жеке бетіңіз: '.$link.' Алғаш ашқанда өз құпия сөзіңізді ойлап табасыз. Сілтемені басқа адамға жібермеңіз.';
		$wa = preg_replace('~\D~', '', $u['whatsapp'] ?: $u['phone']); if (strlen($wa) == 11 && $wa[0] == '8') $wa = '7'.substr($wa, 1);
	}
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<a class="pa_back" href="residents.php"><i class="fal fa-long-arrow-left"></i> Резиденттер</a>
	<?php if ($new): ?>
		<h1 class="pa_h">Жаңа резидент</h1>
	<?php else: ?>
		<div class="pa_u pa_u_big"><?=pz::av($u, 'pz_av_l')?><span><h1 class="pa_h"><?=pz::name($u)?></h1><small><?=e(pz::phone_view($u['phone']))?><?=($u['locked'] ? ' · бұғатталған' : '')?></small></span></div>
	<?php endif ?>
	<?=pz_flash()?>

	<?php if (!$new): ?>
		<div class="pa_kpi">
			<div><b><?=$pts?></b><span>балл</span></div>
			<div><b class="pa_pct <?=$c?>"><?=$a['percent']?>%</b><span>қатысу, <?=$a['came']?> / <?=$a['held']?></span></div>
			<div><b><?=($u['confirmed'] == 1 ? 'Иә' : ($u['confirmed'] == 2 ? 'Түзету' : 'Күтуде'))?></b><span>карточканы растауы</span></div>
		</div>
		<?php if ($u['confirmed'] == 2 && $fix): ?><div class="pa_flash">Резидент сұраған түзету: <?=e($fix['v'])?></div><?php endif ?>

		<div class="pa_card pa_link">
			<h3>Жеке сілтеме</h3>
			<?php $hasp = $u['password'] !== null && $u['password'] !== ''; ?>
			<p class="pa_mut" style="margin:0"><?=($hasp ? '<span class="pa_badge g">құпия сөз қойылған</span> Сілтеме ашылғанда резиденттің құпия сөзін сұрайды' : '<span class="pa_badge">құпия сөз әлі жоқ</span> Сілтемені алғаш ашқанда резидент өз құпия сөзін ойлап табады')?></p>
			<code><?=e($link)?></code>
			<div class="pa_acts">
				<button type="button" class="pa_btn" data-copy="<?=e($link)?>">Сілтемені көшіру</button>
				<button type="button" class="pa_btn pa_btn_l" data-copy="<?=e($msg)?>">Хабарламаны көшіру</button>
				<?php if ($wa): ?><a class="pa_btn pa_btn_l" target="_blank" rel="noopener" href="https://wa.me/<?=e($wa)?>?text=<?=rawurlencode($msg)?>"><i class="fab fa-whatsapp"></i> WhatsApp-та ашу</a><?php endif ?>
				<form method="post" data-confirm="Жаңа сілтеме жасалса, ескісі істемей қалады. Жалғастырасыз ба?" data-yes="Жаңа сілтеме"><input type="hidden" name="a" value="token"><button class="pa_btn pa_btn_l">Жаңа сілтеме</button></form>
				<?php if ($hasp): ?><form method="post" data-confirm="Құпия сөз өшірілсін бе? Резидент сілтемені ашқанда жаңасын ойлап табады" data-yes="Өшіру"><input type="hidden" name="a" value="pass_reset"><button class="pa_btn pa_btn_l">Құпия сөзді қайта қою</button></form><?php endif ?>
			</div>
		</div>
	<?php endif ?>

	<form method="post" enctype="multipart/form-data" class="pa_card pa_form">
		<input type="hidden" name="a" value="save">
		<label>Есімі<input name="name" required maxlength="100" value="<?=e($u['name'])?>"></label>
		<label>Тегі<input name="surname" maxlength="100" value="<?=e($u['surname'])?>"></label>
		<label>Телефон (кіру үшін, міндетті емес)<input name="phone" type="tel" inputmode="tel" value="<?=e(pz::phone_view($u['phone']))?>" placeholder="8 7__ ___ __ __"></label>
		<label>Сала<input name="sector" value="<?=e($u['sector'])?>" list="sectors" maxlength="100"></label>
		<label class="w">Бизнесі<input name="business" value="<?=e($u['business'])?>" maxlength="255"></label>
		<label>Instagram (логин)<input name="instagram" value="<?=e($u['instagram'])?>" placeholder="nazik_persona"></label>
		<label>WhatsApp нөмірі<input name="whatsapp" type="tel" inputmode="tel" value="<?=e(pz::phone_view($u['whatsapp']))?>" placeholder="8 7__ ___ __ __"></label>
		<label class="w">Сурет<input type="file" name="img" accept="image/jpeg,image/png,image/webp" data-shrink="1200"></label>
		<label class="w">Ұсына алады<textarea name="offer" rows="3"><?=e($u['offer'])?></textarea></label>
		<label class="w">Іздейді<textarea name="seeking" rows="3"><?=e($u['seeking'])?></textarea></label>
		<label class="w">Резиденттерге арнайы ұсыныс<textarea name="perk" rows="2"><?=e($u['perk'])?></textarea></label>
		<label class="w ck"><input type="checkbox" name="in_catalog" value="1" <?=($u['in_catalog'] ? 'checked' : '')?>> Каталогта көрсету</label>
		<label class="w ck"><input type="checkbox" name="featured" value="1" <?=($u['featured'] ? 'checked' : '')?>> Айдың резиденті (біреу ғана болады)</label>
		<label class="w">Айдың резиденті туралы бір сөйлем<input name="featured_note" maxlength="500" value="<?=e($u['featured_note'])?>"></label>
		<?php if ($u['confirmed']): ?><label class="w ck"><input type="checkbox" name="confirmed_reset" value="1"> Карточканы қайта растауды сұрау</label><?php endif ?>
		<button class="pa_btn"><?=($new ? 'Резидентті қосу' : 'Сақтау')?></button>
	</form>
	<datalist id="sectors"><?php foreach (pz::rows("select distinct sector from user where sector <> '' order by sector") as $s): ?><option value="<?=e($s['sector'])?>"><?php endforeach ?></datalist>

	<?php if (!$new): ?>
		<?php if (count($st)): ?>
			<div class="pa_card"><h3>Балл тарихы · <?=$pts?></h3>
				<?php foreach ($st as $s): ?><div class="pa_row"><span><?=e(pz::d($s['d']))?></span><b><?=($s['t'] == 'day' ? 'Күнделікті тапсырмалар · '.(int)$s['title'] : e($s['title']))?></b><small><?=($s['t'] == 'meet' ? 'кездесу' : ($s['t'] == 'day' ? 'күнделікті' : 'тапсырма'))?> · +<?=(int)$s['p']?></small></div><?php endforeach ?>
			</div>
		<?php endif ?>
		<div class="pa_card pa_danger">
			<span><?=($u['locked'] ? 'Резидент бұғатталған: кіре алмайды және каталогта жоқ' : 'Бұғатталса, кіре алмайды және каталогтан жасырылады')?></span>
			<form method="post"><input type="hidden" name="a" value="lock"><button class="pa_btn pa_btn_l"><?=($u['locked'] ? 'Қайта ашу' : 'Бұғаттау')?></button></form>
		</div>
		<div class="pa_card pa_danger">
			<span>Резидентті толық өшіру: баллы, белгілері мен байланыстары да өшеді</span>
			<form method="post" data-confirm="<?=e(pz::name($u))?> толық өшірілсін бе? Мұны қайтару мүмкін емес." data-yes="Өшіру"><input type="hidden" name="a" value="del"><button class="pa_btn pa_btn_r">Өшіру</button></form>
		</div>
	<?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
