<?php include "inc.php"; pz::$loc = false; // форма екі тілді бөлек көрсетеді
	$id = (int)@$_GET['id'];
	$m = pz::row("select * from pz_meeting where id = '$id'");
	if (!$m) go('/admin/persona/');
	$back = 'meeting.php?id='.$id;

	if ($is_post) {
		$a = @$_POST['a'];
		if ($a == 'save') {
			$date = pz_in('date');
			if (preg_match('~^\d{4}-\d{2}-\d{2}$~', $date) && trim(pz_in('title')) !== '') {
				$kind = isset(pz::KIND[pz_in('kind')]) ? pz_in('kind') : 'speaker';
				$code = preg_replace('~\D~', '', pz_in('code')); if (strlen($code) != 4) $code = $m['code'];
				db::query("update pz_meeting set date = '".db::esc($date)."', time = '".db::esc(substr(pz_in('time'), 0, 5))."', title = '".pz_q('title')."', speaker = '".pz_q('speaker')."', place = '".pz_q('place')."', kind = '$kind', code = '$code', takeaway = '".pz_q('takeaway')."', speaker_role = '".db::esc(mb_substr(trim(pz_in('speaker_role')), 0, 255))."', about = '".db::esc(mb_substr(trim(pz_in('about')), 0, 3000))."', title_ru = '".db::esc(mb_substr(trim(pz_in('title_ru')), 0, 255))."', speaker_role_ru = '".db::esc(mb_substr(trim(pz_in('speaker_role_ru')), 0, 255))."', about_ru = '".db::esc(mb_substr(trim(pz_in('about_ru')), 0, 3000))."', takeaway_ru = '".db::esc(mb_substr(trim(pz_in('takeaway_ru')), 0, 3000))."', points = ".(trim(pz_in('points')) === '' ? 'null' : max(0, min(1000, (int)pz_in('points'))))." where id = '$id'");
				if (!empty($_FILES['sp_img']['tmp_name'])) {
					$dir = pz::upload_dir().'/sp'; if (!is_dir($dir)) @mkdir($dir, 0755, true);
					$fn = pz::save_upload($_FILES['sp_img']['tmp_name'], $dir, 'sp'.$id, 800);
					if ($fn) { if ($m['speaker_img'] && is_file($dir.'/'.$m['speaker_img'])) @unlink($dir.'/'.$m['speaker_img']); db::query("update pz_meeting set speaker_img = '".db::esc($fn)."' where id = '$id'"); }
					else { pz_flash('Спикер фотосы сақталмады: JPG, PNG не WEBP, 12 МБ дейін'); go($back); }
				}
				if (!empty($_POST['sp_img_del']) && $m['speaker_img']) { @unlink(pz::upload_dir().'/sp/'.$m['speaker_img']); db::query("update pz_meeting set speaker_img = '' where id = '$id'"); }
				pz_flash('Сақталды');
			} else pz_flash('Күн мен тақырып міндетті');
		}
		if ($a == 'newcode') { db::query("update pz_meeting set code = '".pz::code()."' where id = '$id'"); pz_flash('Жаңа код жасалды'); }
		// Қолмен белгілеу: балл береді немесе алады
		if ($a == 'att') {
			$uid = (int)@$_POST['uid'];
			if (pz::n("select count(*) from user where id = '$uid' and `right` is null")) {
				if (@$_POST['v']) db::query("insert ignore into pz_checkin (meeting_id, user_id, at) values ('$id', '$uid', now())");
				else db::query("delete from pz_checkin where meeting_id = '$id' and user_id = '$uid'");
			}
			go($back.'#att');
		}
		if ($a == 'upload' && !empty($_FILES['ph'])) {
			$ok = 0; $okd = 0; $f = $_FILES['ph'];
			for ($i = 0; $i < count((array)$f['tmp_name']); $i++) {
				if ($f['error'][$i] !== UPLOAD_ERR_OK) continue;
				$name = pz::save_upload($f['tmp_name'][$i], pz::upload_dir(), 'm'.$id);
				if ($name) { db::query("insert into pz_photo (meeting_id, file) values ('$id', '".db::esc($name)."')"); $ok++; if (gd::push($name, pz::upload_dir().'/'.$name, 'Кездесулер')) $okd++; }
			}
			pz_flash($ok.' фото жүктелді'.(gd::on() ? ($okd == $ok ? ', Google Drive-та сақталды' : '. Drive-қа '.$okd.' фото ғана кетті, қалғаны хостингте тұр: «Google Drive» бетінде көшіре аласыз') : '')); go($back.'#ph');
		}
		if ($a == 'tag') {
			$pid = (int)@$_POST['pid'];
			if (pz::n("select count(*) from pz_photo where id = '$pid' and meeting_id = '$id'")) {
				db::query("delete from pz_photo_tag where photo_id = '$pid'");
				foreach ((array)@$_POST['u'] as $u) { $u = (int)$u; if ($u) db::query("insert ignore into pz_photo_tag (photo_id, user_id) values ('$pid', '$u')"); }
			}
			go($back.'#p'.$pid);
		}
		if ($a == 'vid') {
			$url = pz::link_url(pz_in('url'));
			if (strpos($url, 'https://') !== 0) { pz_flash('Видеоға https:// сілтеме керек (YouTube, Google Drive, Instagram т.б.)'); go($back.'#vid'); }
			db::query("insert into pz_video (meeting_id, title, url) values ('$id', '".db::esc(mb_substr(trim(pz_in('title')), 0, 120))."', '".db::esc($url)."')");
			pz_flash('Видео қосылды'); go($back.'#vid');
		}
		if ($a == 'delvid') {
			$v = pz::row("select url from pz_video where id = '".(int)@$_POST['vid']."' and meeting_id = '$id'");
			if ($v && ($did = gd::link_id($v['url'])) && gd::on()) gd::delete_id($did);
			db::query("delete from pz_video where id = '".(int)@$_POST['vid']."' and meeting_id = '$id'"); go($back.'#vid'); }
		if ($a == 'delph') {
			$pid = (int)@$_POST['pid'];
			$p = pz::row("select file from pz_photo where id = '$pid' and meeting_id = '$id'");
			if ($p) { db::query("delete from pz_photo where id = '$pid'"); if (preg_match('~^[\w.-]+$~', $p['file'])) { @unlink(pz::upload_dir().'/'.$p['file']); gd::remove($p['file']); } }
			go($back.'#ph');
		}
		if ($a == 'del') {
			foreach (pz::rows("select file from pz_photo where meeting_id = '$id'") as $p) if (preg_match('~^[\w.-]+$~', $p['file'])) { @unlink(pz::upload_dir().'/'.$p['file']); gd::remove($p['file']); }
			foreach (pz::rows("select url from pz_video where meeting_id = '$id'") as $v) if (($did = gd::link_id($v['url'])) && gd::on()) gd::delete_id($did);
			db::query("delete from pz_video where meeting_id = '$id'");
			db::query("delete from pz_meeting where id = '$id'"); pz_flash('Кездесу өшірілді'); go('/admin/persona/');
		}
		go($back);
	}

	$res = pz::rows("select u.id, u.name, u.surname, u.img, (select 1 from pz_checkin c where c.meeting_id = '$id' and c.user_id = u.id) came, (select 1 from pz_rsvp r where r.meeting_id = '$id' and r.user_id = u.id) going from user u where u.`right` is null and u.locked is null order by u.name");
	$ph = pz::rows("select * from pz_photo where meeting_id = '$id' order by id");
	pz::ensure(); $vids = pz::rows("select * from pz_video where meeting_id = '$id' order by id");
	$tags = []; foreach (pz::rows("select t.photo_id, t.user_id from pz_photo_tag t join pz_photo p on p.id = t.photo_id where p.meeting_id = '$id'") as $r) $tags[$r['photo_id']][$r['user_id']] = 1;
	$came = 0; foreach ($res as $r) if ($r['came']) $came++;
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<a class="pa_back" href="/admin/persona/">← Кездесулер</a>
	<h1 class="pa_h"><?=e($m['title'])?></h1>
	<?=pz_flash()?>
	<div class="pa_codebox">
		<div><span>Тіркелу коды</span><b><?=e($m['code'])?></b><small>Тек <?=e(pz::d($m['date']))?> күні жарамды</small></div>
		<a class="pa_btn" target="_blank" href="code.php?id=<?=$id?>">Толық экранда көрсету</a>
		<form method="post"><input type="hidden" name="a" value="newcode"><button class="pa_btn pa_btn_l">Жаңа код</button></form>
	</div>

	<form method="post" class="pa_card pa_form" enctype="multipart/form-data">
		<input type="hidden" name="a" value="save">
		<label>Күні<input type="date" name="date" required value="<?=e($m['date'])?>"></label>
		<label>Уақыты<input type="time" name="time" value="<?=e($m['time'])?>"></label>
		<label>Түрі<select name="kind"><?php foreach (pz::KIND as $k => $v): ?><option value="<?=$k?>" <?=($m['kind'] == $k ? 'selected' : '')?>><?=$v?></option><?php endforeach ?></select></label>
		<label>Код<input name="code" maxlength="4" inputmode="numeric" value="<?=e($m['code'])?>"></label>
		<label>Келгені үшін балл<input type="number" name="points" min="0" max="1000" value="<?=e($m['points'])?>" placeholder="<?=pz::pts_meet()?> (баптаудағы)"></label>
		<label class="w">Тақырыбы<input name="title" required maxlength="255" value="<?=e($m['title'])?>"></label>
		<label>Орны<input name="place" maxlength="255" value="<?=e($m['place'])?>"></label>
		<div class="w pa_spk_f">
			<span class="pa_spk_ph">
				<?php if (pz::sp_img($m)): ?><img src="<?=e(pz::sp_img($m))?>" alt=""><?php else: ?><i class="fal fa-user"></i><?php endif ?>
			</span>
			<div class="pa_spk_in">
				<label>Спикер<input name="speaker" maxlength="255" value="<?=e($m['speaker'])?>" placeholder="Аты-жөні"></label>
				<label>Спикер кім<input name="speaker_role" maxlength="255" value="<?=e($m['speaker_role'])?>" placeholder="Мысалы, Психолог · Алматы"></label>
				<label class="pa_fl">Спикердің фотосы<input type="file" name="sp_img" accept="image/jpeg,image/png,image/webp"></label>
				<?php if (pz::sp_img($m)): ?><label class="ck"><input type="checkbox" name="sp_img_del" value="1"> Фотоны алып тастау</label><?php endif ?>
			</div>
		</div>
		<label class="w">Кездесу туралы (резиденттерге көрінеді)<textarea name="about" rows="3" placeholder="Не туралы, кімге пайдалы"><?=e($m['about'])?></textarea></label>
		<label class="w">Кездесудің басты ойы (резиденттерге цитата ретінде көрінеді)<textarea name="takeaway" rows="3"><?=e($m['takeaway'])?></textarea></label>
		<details class="pa_ru w" <?=(trim((string)@$m['title_ru']) !== '' ? 'open' : '')?>><summary>Орысша нұсқасы</summary>
			<label class="pa_fl">Тақырыбы (орысша)<input name="title_ru" maxlength="255" value="<?=e(@$m['title_ru'])?>"></label>
			<label class="pa_fl">Спикер кім (орысша)<input name="speaker_role_ru" maxlength="255" value="<?=e(@$m['speaker_role_ru'])?>" placeholder="Например, Психолог · Алматы"></label>
			<label class="pa_fl">Кездесу туралы (орысша)<textarea name="about_ru" rows="3"><?=e(@$m['about_ru'])?></textarea></label>
			<label class="pa_fl">Басты ойы (орысша)<textarea name="takeaway_ru" rows="3"><?=e(@$m['takeaway_ru'])?></textarea></label>
			<p class="pa_mut">Сайт орыс тілінде ашылғанда осы мәтін шығады. Бос қалса, қазақшасы көрінеді</p>
		</details>
		<button class="pa_btn">Сақтау</button>
	</form>

	<div class="pa_card" id="att">
		<h3>Қатысу · <?=$came?> / <?=count($res)?></h3>
		<p class="pa_mut">Код енгізе алмағандарды қолмен белгілеңіз: белгі балл береді, алып тастау баллды алады.</p>
		<div class="pa_att">
			<?php foreach ($res as $r): ?>
				<form method="post" class="pa_atti <?=($r['came'] ? 'on' : '')?>">
					<input type="hidden" name="a" value="att"><input type="hidden" name="uid" value="<?=(int)$r['id']?>"><input type="hidden" name="v" value="<?=($r['came'] ? 0 : 1)?>">
					<button><?=pz::av($r)?><span><?=pz::name($r)?><small><?=($r['came'] ? 'келді ✓' : ($r['going'] ? 'барамын деген' : ''))?></small></span></button>
				</form>
			<?php endforeach ?>
		</div>
	</div>

	<div class="pa_card" id="ph">
		<h3>Фото · <?=count($ph)?></h3>
		<form method="post" enctype="multipart/form-data" class="pa_up">
			<input type="hidden" name="a" value="upload">
			<label class="pa_drop">
				<input type="file" name="ph[]" accept="image/jpeg,image/png,image/webp" multiple required data-shrink="2000" data-drop>
				<i class="fal fa-images"></i>
				<b>Фото таңдаңыз немесе осында сүйреп әкеліңіз</b>
				<span>JPG, PNG, WEBP · 12 МБ дейін · бірнешеуін бірден</span>
			</label>
			<div class="pa_drop_pv" hidden></div>
			<div class="pa_up_a"><button class="pa_btn">Жүктеу</button><span class="pa_mut">Фотодағы резиденттерді белгілесеңіз, олар «Менің суреттерім»-де көреді</span></div>
		</form>
		<div class="pa_ph">
			<?php foreach ($ph as $p): ?>
				<div class="pa_phi" id="p<?=(int)$p['id']?>">
					<a href="<?=e(pz::photo_url($p['file']))?>" target="_blank"><img src="<?=e(pz::photo_url($p['file']))?>" alt="" loading="lazy"></a>
					<details><summary>Белгілеу (<?=count($tags[$p['id']] ?? [])?>)</summary>
						<form method="post"><input type="hidden" name="a" value="tag"><input type="hidden" name="pid" value="<?=(int)$p['id']?>">
							<div class="pa_tagl"><?php foreach ($res as $r): ?><label><input type="checkbox" name="u[]" value="<?=(int)$r['id']?>" <?=(isset($tags[$p['id']][$r['id']]) ? 'checked' : '')?>> <?=pz::name($r)?></label><?php endforeach ?></div>
							<button class="pa_btn">Сақтау</button></form>
					</details>
					<form method="post" data-confirm="Бұл фото өшірілсін бе?"><input type="hidden" name="a" value="delph"><input type="hidden" name="pid" value="<?=(int)$p['id']?>"><button class="pa_del">Өшіру</button></form>
				</div>
			<?php endforeach ?>
		</div>
	</div>

	<div class="pa_card" id="vid">
		<h3>Видео · <?=count($vids)?></h3>
		<?php $gon = gd::on(); ?>
		<form method="post" class="pa_vform" id="vform" data-meeting="<?=$id?>" data-mode="<?=($gon ? 'file' : 'link')?>">
			<input type="hidden" name="a" value="vid">
			<?php if ($gon): ?>
			<div class="pa_seg" role="radiogroup" aria-label="Видео қалай қосылады">
				<button type="button" data-m="file" aria-pressed="true"><i class="fal fa-cloud-upload"></i> Файл жүктеу</button>
				<button type="button" data-m="link" aria-pressed="false"><i class="fal fa-link"></i> Сілтеме қою</button>
			</div>
			<?php endif ?>
			<label class="pa_fl">Атауы<input name="title" maxlength="120" placeholder="Мысалы, Спикердің сөзі"></label>
			<?php if ($gon): ?>
			<div class="pa_vm" data-for="file">
				<label class="pa_drop">
					<input type="file" accept="video/*" id="vupF" data-drop>
					<i class="fal fa-video"></i>
					<b>Видео файлды таңдаңыз немесе осында сүйреп әкеліңіз</b>
					<span>Google Drive-қа түседі, резиденттің альбомында ойнайды</span>
				</label>
				<progress id="vupP" max="100" value="0" hidden></progress>
			</div>
			<?php endif ?>
			<div class="pa_vm" data-for="link"<?=($gon ? ' hidden' : '')?>>
				<label class="pa_fl">Сілтеме<input name="url" type="url" placeholder="https://youtu.be/..."></label>
				<p class="pa_mut">YouTube видеосы альбомда бірден ойнайды, басқа сілтеме батырма болып шығады<?=($gon ? '' : '. Файлды тікелей жүктеу үшін «Баптаулар ▸ Google Drive» қосыңыз')?></p>
			</div>
			<div class="pa_up_a"><button class="pa_btn" id="vupB"><?=($gon ? 'Жүктеу' : 'Видео қосу')?></button><span class="pa_vup_m" id="vupM" role="status"></span></div>
		</form>
		<script>
		(function () {
			var f = document.getElementById('vform'), T = window.nzt || function (s) { return s; };
			var b = document.getElementById('vupB'), m = document.getElementById('vupM'), url = f.elements.url;
			function mode(x) {
				f.dataset.mode = x;
				f.querySelectorAll('.pa_seg button').forEach(function (k) { k.setAttribute('aria-pressed', k.dataset.m === x ? 'true' : 'false'); });
				f.querySelectorAll('.pa_vm').forEach(function (d) { d.hidden = d.dataset.for !== x; });
				url.required = x === 'link'; b.textContent = T(x === 'link' ? 'Видео қосу' : 'Жүктеу'); m.textContent = '';
			}
			f.querySelectorAll('.pa_seg button').forEach(function (k) { k.addEventListener('click', function () { mode(k.dataset.m); }); });
			mode(f.dataset.mode);
			function post(u, d) { var fd = new FormData(); for (var k in d) fd.append(k, d[k]); return fetch(u, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
			f.addEventListener('submit', function (e) {
				if (f.dataset.mode !== 'file') return;
				e.preventDefault();
				var inp = document.getElementById('vupF'), p = document.getElementById('vupP'), file = inp.files[0];
				if (!file) { m.textContent = T('Видео файлды таңдаңыз'); return; }
				var mime = file.type || 'video/mp4', mid = f.dataset.meeting;
				b.disabled = true; m.textContent = T('Дайындалып жатыр...');
				post('drive.php?vsession', { meeting: mid, name: file.name, mime: mime, size: file.size }).then(function (j) {
					if (!j.ok) throw new Error(j.msg || 'Қате');
					return new Promise(function (ok, no) {
						var x = new XMLHttpRequest(); x.open('PUT', j.url); x.setRequestHeader('Content-Type', mime);
						p.hidden = false;
						x.upload.onprogress = function (ev) { if (ev.lengthComputable) { p.value = Math.round(ev.loaded / ev.total * 100); m.textContent = T('Жүктеліп жатыр') + ': ' + p.value + '%'; } };
						x.onload = function () { if (x.status == 200 || x.status == 201) { try { ok(JSON.parse(x.responseText).id); } catch (er) { no(new Error('Drive')); } } else no(new Error('Drive ' + x.status)); };
						x.onerror = function () { no(new Error(T('Байланыс қатесі. Қайта көріңіз'))); };
						x.send(file);
					});
				}).then(function (id) {
					m.textContent = T('Тексеріліп жатыр...');
					return post('drive.php?vdone', { meeting: mid, id: id, title: f.elements.title.value });
				}).then(function (j) {
					if (!j.ok) throw new Error(j.msg || 'Қате');
					location.hash = 'vid'; location.reload();
				}).catch(function (er) { m.textContent = er.message; b.disabled = false; });
			});
		})();
		</script>
		<?php if ($vids): ?><div class="pa_vlist"><?php endif ?>
		<?php foreach ($vids as $v): ?>
			<div class="pa_row_a"><i class="fal <?=(gd::link_id($v['url']) ? 'fa-video' : 'fa-link')?> pa_vic"></i><div><b><?=e($v['title'] !== '' ? $v['title'] : 'Видео')?></b><small><?=e($v['url'])?></small></div>
				<form method="post" data-confirm="Бұл видео өшірілсін бе?"><input type="hidden" name="a" value="delvid"><input type="hidden" name="vid" value="<?=(int)$v['id']?>"><button class="pa_del">Өшіру</button></form></div>
		<?php endforeach ?>
		<?php if ($vids): ?></div><?php endif ?>
	</div>

	<div class="pa_card pa_danger">
		<span>Кездесуді толық өшіру: келгендер баллы, фото мен видеолары да өшеді</span>
		<form method="post" data-confirm="Кездесу толық өшірілсін бе? Келгендер баллы мен фотолар да өшеді, мұны қайтару мүмкін емес." data-yes="Өшіру"><input type="hidden" name="a" value="del"><button class="pa_btn pa_btn_r">Кездесуді өшіру</button></form>
	</div>
</div>
<?php include "../block/footer.php"; ?>
