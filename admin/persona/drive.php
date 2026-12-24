<?php include "inc.php";
	// Google Drive: қосу, ажырату, хостингтегі фотоларды Drive-қа көшіру, видео жүктеу сессиясы
	// Сайттың өз адресі (видео жүктеу сессиясы осы адреске байланады). Plesk-те https прокси артында болуы мүмкін
	$sc = (core::https() || strtolower((string)@$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https' || !preg_match('~^(nazik\.c|localhost|127\.0\.0\.1)(:\d+)?$~', (string)$_SERVER['HTTP_HOST'])) ? 'https' : 'http';
	$origin = $sc.'://'.$_SERVER['HTTP_HOST'];

	// ---------- Видео (кездесу бетіндегі батырма шақырады, JSON) ----------
	if (isset($_GET['vsession']) || isset($_GET['vdone'])) {
		header('Content-Type: application/json; charset=utf-8');
		$out = function ($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; };
		if (!$is_post) $out(['ok' => 0, 'msg' => 'Белгісіз сұраныс']);
		$mid = (int)@$_POST['meeting'];
		if (!pz::n("select count(*) from pz_meeting where id = '$mid'")) $out(['ok' => 0, 'msg' => 'Кездесу табылмады']);
		if (isset($_GET['vsession'])) {
			$mime = (string)@$_POST['mime']; $size = (int)@$_POST['size'];
			if (!preg_match('~^video/[\w.+-]+$~', $mime)) $out(['ok' => 0, 'msg' => 'Тек видео файл жүктеуге болады']);
			if ($size <= 0 || $size > 5 * 1024 * 1024 * 1024) $out(['ok' => 0, 'msg' => 'Видео 5 ГБ-тан аспасын']);
			$name = mb_substr(preg_replace('~[\x00-\x1f\\\\/]+~u', ' ', (string)@$_POST['name']), 0, 150) ?: 'video';
			$url = gd::video_session('m'.$mid.' '.$name, $mime, $size, $origin);
			$out($url ? ['ok' => 1, 'url' => $url] : ['ok' => 0, 'msg' => gd::$err]);
		}
		$j = gd::video_done((string)@$_POST['id']);
		if (!$j) $out(['ok' => 0, 'msg' => gd::$err]);
		$title = mb_substr(trim(pz::in('title')), 0, 120);
		db::query("insert into pz_video (meeting_id, title, url) values ('$mid', '".db::esc($title)."', '".db::esc('https://drive.google.com/file/d/'.$j['id'].'/view')."')");
		$out(['ok' => 1]);
	}

	// ---------- Google-дан қайту ----------
	if (isset($_GET['code']) || isset($_GET['error'])) {
		$st = (string)@$_GET['state'];
		if (isset($_GET['error'])) pz_flash('Google рұқсат бермеді: '.$_GET['error']);
		elseif ($st === '' || !hash_equals((string)@$_SESSION['gd_state'], $st)) pz_flash('Қосу сілтемесі ескірген. Қайта басыңыз');
		elseif (gd::connect((string)$_GET['code'])) pz_flash('Google Drive қосылды');
		else pz_flash(gd::$err);
		unset($_SESSION['gd_state']); go('drive.php');
	}

	if ($is_post) {
		$a = @$_POST['a'];
		if ($a == 'connect' && gd::configured()) { $_SESSION['gd_state'] = bin2hex(random_bytes(16)); header('Location: '.gd::auth_url($_SESSION['gd_state'])); exit; }
		if ($a == 'off') { gd::disconnect(); pz_flash('Google Drive ажыратылды. Жаңа фотолар хостингте сақталады'); }
		if ($a == 'move' && gd::on()) {
			// бір басқанда 15 файл: хостингтің уақыт шегінен аспау үшін
			@set_time_limit(300); $n = 0; $bad = 0; $dir = pz::upload_dir();
			foreach (pz::rows("select file from pz_photo order by id") as $p) {
				if ($n + $bad >= 15) break;
				if (!preg_match('~^[\w.-]+$~', $p['file']) || !is_file($dir.'/'.$p['file'])) continue;
				gd::push($p['file'], $dir.'/'.$p['file'], 'Кездесулер') ? $n++ : $bad++;
			}
			foreach (pz::rows("select blocks from pz_page") as $pg) foreach ((array)json_decode($pg['blocks'], true) as $b) {
				if ($n + $bad >= 15) break 2;
				if (empty($b['img']) || !preg_match('~^[\w.-]+$~', $b['img']) || !is_file($dir.'/pages/'.$b['img'])) continue;
				gd::push('pages/'.$b['img'], $dir.'/pages/'.$b['img'], 'Беттер') ? $n++ : $bad++;
			}
			pz_flash($n.' файл Drive-қа көшірілді'.($bad ? ', '.$bad.' файл көшпеді: '.gd::$err : ''));
		}
		go('drive.php');
	}

	gd::install(); $t = gd::tok();
	$dir = pz::upload_dir(); $local = 0;
	foreach (pz::rows("select file from pz_photo") as $p) if (preg_match('~^[\w.-]+$~', $p['file']) && is_file($dir.'/'.$p['file'])) $local++;
	foreach (pz::rows("select blocks from pz_page") as $pg) foreach ((array)json_decode($pg['blocks'], true) as $b) if (!empty($b['img']) && preg_match('~^[\w.-]+$~', $b['img']) && is_file($dir.'/pages/'.$b['img'])) $local++;
	$ind = pz::row("select count(*) n, coalesce(sum(size), 0) s from pz_drive");
	$vids = pz::n("select count(*) from pz_video where url like 'https://drive.google.com/%'");
	$c = gd::conf();
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Баптаулар</h1>
	<?=pz_tabs('drive')?>
	<?=pz_flash()?>

	<div class="pa_card">
		<h3>Google Drive</h3>
		<?php if (!gd::configured()): ?>
			<p>Кілттер әлі жазылмаған. Төмендегі нұсқаулық бойынша <b>config/db.live.php</b> (компьютерде <b>config/db.php</b>) файлына 3 жол қосыңыз.</p>
		<?php elseif (gd::on()): ?>
			<p class="pa_ok"><i class="fal fa-check-circle"></i> Қосулы<?=(!empty($t['email']) ? ': '.e($t['email']) : '')?></p>
			<p class="pa_mut">Жаңа фотолар мен видеолар Drive-тағы «<?=e(gd::ROOT)?>» папкасына түседі.</p>
		<?php elseif (!empty($t['dead'])): ?>
			<p class="pa_bad"><i class="fal fa-exclamation-triangle"></i> Google рұқсатты қабылдамады (<?=e($t['dead'])?>). Қайта қосыңыз.</p>
		<?php else: ?>
			<p>Қосылмаған. Жаңа фотолар әзірге хостингте сақталады.</p>
		<?php endif ?>
		<?php if (gd::configured()): ?>
			<div class="pa_btns">
				<form method="post"><input type="hidden" name="a" value="connect"><button class="pa_btn"><i class="fab fa-google"></i> <?=(gd::on() ? 'Басқа аккаунтпен қайта қосу' : 'Google Drive қосу')?></button></form>
				<?php if (!empty($t['refresh_token'])): ?><form method="post" data-confirm="Google Drive ажыратылсын ба? Drive-тағы файлдар өшпейді, бірақ сайт оларды көрсете алмай қалады." data-yes="Ажырату"><input type="hidden" name="a" value="off"><button class="pa_btn pa_btn_l">Ажырату</button></form><?php endif ?>
			</div>
		<?php endif ?>
	</div>

	<div class="pa_card">
		<h3>Файлдар</h3>
		<div class="pa_kpi">
			<div><b><?=(int)$ind['n']?></b><span>сурет Drive-та (<?=round($ind['s'] / 1048576, 1)?> МБ)</span></div>
			<div><b><?=$vids?></b><span>видео Drive-та</span></div>
			<div><b><?=$local?></b><span>сурет әлі хостингте</span></div>
		</div>
		<?php if ($local && gd::on()): ?>
			<form method="post"><input type="hidden" name="a" value="move"><button class="pa_btn">Хостингтегі суреттерді Drive-қа көшіру (15-тен)</button></form>
			<p class="pa_mut">Бір басқанда 15 сурет көшеді. Сан 0 болғанша қайта басыңыз.</p>
		<?php endif ?>
	</div>

	<details class="pa_card">
		<summary><b>Қалай қосылады</b></summary>
		<ol class="pa_steps">
			<li>Berik-тің админкасында <b>dev ▸ Кілттер</b> бетін ашып, <b>Google Client ID</b> мен <b>Client Secret</b> мәндерін көшіріңіз.</li>
			<li><a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud ▸ Credentials</a> бетінде Berik-тің OAuth клиентін ашып, <b>Authorized redirect URIs</b> тізіміне мына сілтемені қосып, Save басыңыз:<br><code><?=e($origin)?>/admin/persona/drive.php</code></li>
			<li>Хостингтегі <b>config/db.live.php</b> ішіне, <code>'debug' =&gt; false,</code> жолынан кейін қосыңыз:<br><code>'gdrive' =&gt; ['client_id' =&gt; '...', 'client_secret' =&gt; '...', 'redirect' =&gt; '<?=e($origin)?>/admin/persona/drive.php'],</code></li>
			<li>Осы бетті жаңартып, «Google Drive қосу» батырмасын басыңыз да, Drive-ы керек Google аккаунтын таңдаңыз.</li>
		</ol>
		<p class="pa_mut">Google қосымшасы «Testing» күйінде тұрса, Google рұқсатты 7 күнде өшіреді. Сондықтан Google Cloud ▸ OAuth consent screen бетінде <b>Publish app</b> басылған болуы керек.</p>
	</details>
</div>
<?php include "../block/footer.php"; ?>
