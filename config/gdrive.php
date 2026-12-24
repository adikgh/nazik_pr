<?php
	// Google Drive: кездесу фотолары, беттердің суреттері және видеолар Drive-та сақталады.
	// Berik POS-тағы Google қосымшасы (OAuth web client) қолданылады, scope drive.file: сайт тек өзі жасаған файлдарды көреді.
	// Кілттер config/db.php (компьютер) не config/db.live.php (хостинг) ішінде: $config['gdrive'] = ['client_id', 'client_secret', 'redirect'].
	// Токен базада сақталады (pz_setting.gdrive_token), кодқа да, репоға да түспейді.
	// Фото: файл аты бұрынғыдай (m1-....jpg), ал файлдың өзі Drive-та. Қай файл Drive-тағы қай id екені pz_drive кестесінде.
	// Фото Drive-та жабық тұрады және тек кірген адамға photo.php арқылы беріледі (ТЗ 8). Видео «сілтемесі бар адам көре алады» болып ашылады.
	class gd {
		public static $err = '';
		const SCOPE = 'https://www.googleapis.com/auth/drive.file';
		const ROOT = 'Nazik Persona';

		public static function conf() {
			$c = isset($GLOBALS['config']['gdrive']) ? $GLOBALS['config']['gdrive'] : [];
			return ['id' => trim((string)@$c['client_id']), 'secret' => trim((string)@$c['client_secret']), 'redirect' => trim((string)@$c['redirect'])];
		}
		public static function configured() { $c = self::conf(); return $c['id'] !== '' && $c['secret'] !== '' && $c['redirect'] !== ''; }
		public static function install() {
			static $d = false; if ($d) return; $d = true;
			db::query("create table if not exists pz_drive (file varchar(120) not null primary key, drive_id varchar(100) not null, mime varchar(60) not null default '', size int not null default 0, ins_dt datetime default current_timestamp) engine=InnoDB default charset=utf8mb4");
		}
		// Токен әр жолы базадан оқылады (pz::set() бет басында бір рет оқиды)
		public static function tok() { $r = pz::row("select v from pz_setting where k = 'gdrive_token'"); $t = $r ? json_decode((string)$r['v'], true) : null; return is_array($t) ? $t : []; }
		private static function tok_save($t) { pz::save('gdrive_token', json_encode($t, JSON_UNESCAPED_UNICODE)); }
		public static function on() { $t = self::tok(); return self::configured() && !empty($t['refresh_token']) && empty($t['dead']); }

		public static function auth_url($state) {
			$c = self::conf();
			return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
				'client_id' => $c['id'], 'redirect_uri' => $c['redirect'], 'response_type' => 'code',
				'scope' => 'openid email '.self::SCOPE, 'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
			]);
		}
		private static function http($method, $url, $body = null, $headers = [], $sink = null, $hdrs = false) {
			$ch = curl_init($url);
			curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => $sink === null, CURLOPT_TIMEOUT => 300, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_HTTPHEADER => $headers, CURLOPT_HEADER => $hdrs]);
			if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
			if ($sink) curl_setopt($ch, CURLOPT_WRITEFUNCTION, $sink);
			$res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $e = curl_error($ch); curl_close($ch);
			if ($res === false) self::$err = 'Байланыс қатесі: '.$e;
			return [$code, $res];
		}
		// Google-дан қайтқан code → refresh_token (бір рет, қосқанда)
		public static function connect($code) {
			$c = self::conf();
			list($s, $r) = self::http('POST', 'https://oauth2.googleapis.com/token', http_build_query([
				'code' => $code, 'client_id' => $c['id'], 'client_secret' => $c['secret'], 'redirect_uri' => $c['redirect'], 'grant_type' => 'authorization_code',
			]), ['Content-Type: application/x-www-form-urlencoded']);
			$j = json_decode((string)$r, true);
			if ($s != 200 || empty($j['refresh_token'])) { self::$err = 'Google жауабы: '.(isset($j['error_description']) ? $j['error_description'] : (isset($j['error']) ? $j['error'] : $s)); return false; }
			$t = ['refresh_token' => $j['refresh_token'], 'access_token' => $j['access_token'], 'expires' => time() + (int)$j['expires_in'] - 60, 'folders' => [], 'email' => ''];
			if (!empty($j['id_token'])) { $p = explode('.', $j['id_token']); $p = json_decode(base64_decode(strtr(isset($p[1]) ? $p[1] : '', '-_', '+/')), true); $t['email'] = isset($p['email']) ? $p['email'] : ''; }
			self::tok_save($t); return true;
		}
		public static function disconnect() {
			$t = self::tok();
			if (!empty($t['refresh_token'])) self::http('POST', 'https://oauth2.googleapis.com/revoke', http_build_query(['token' => $t['refresh_token']]), ['Content-Type: application/x-www-form-urlencoded']);
			pz::save('gdrive_token', '');
		}
		private static function access() {
			$t = self::tok(); $c = self::conf();
			if (empty($t['refresh_token'])) { self::$err = 'Google Drive қосылмаған'; return null; }
			if (!empty($t['access_token']) && $t['expires'] > time()) return $t['access_token'];
			list($s, $r) = self::http('POST', 'https://oauth2.googleapis.com/token', http_build_query([
				'refresh_token' => $t['refresh_token'], 'client_id' => $c['id'], 'client_secret' => $c['secret'], 'grant_type' => 'refresh_token',
			]), ['Content-Type: application/x-www-form-urlencoded']);
			$j = json_decode((string)$r, true);
			if ($s != 200 || empty($j['access_token'])) {
				self::$err = 'Google Drive токені жаңармады';
				if (isset($j['error']) && $j['error'] === 'invalid_grant') { $t['dead'] = date('Y-m-d H:i:s'); unset($t['access_token']); self::tok_save($t); }
				return null;
			}
			$t['access_token'] = $j['access_token']; $t['expires'] = time() + (int)$j['expires_in'] - 60; self::tok_save($t);
			return $t['access_token'];
		}
		private static function api($method, $url, $body = null, $ctype = 'application/json', $sink = null, $extra = []) {
			$a = self::access(); if (!$a) return [0, null];
			$h = array_merge(['Authorization: Bearer '.$a], $extra);
			if ($body !== null) $h[] = 'Content-Type: '.$ctype;
			return self::http($method, $url, $body, $h, $sink, false);
		}
		// Папка: Nazik Persona / Кездесулер (кэшпен)
		public static function folder($name) {
			$t = self::tok(); $path = [self::ROOT, $name]; $parent = 'root'; $acc = [];
			foreach ($path as $n) {
				$acc[] = $n; $k = implode('/', $acc);
				if (!empty($t['folders'][$k])) { $parent = $t['folders'][$k]; continue; }
				$q = "name = '".str_replace(["\\", "'"], ["\\\\", "\\'"], $n)."' and mimeType = 'application/vnd.google-apps.folder' and '$parent' in parents and trashed = false";
				list($s, $r) = self::api('GET', 'https://www.googleapis.com/drive/v3/files?fields=files(id)&q='.rawurlencode($q));
				$j = json_decode((string)$r, true);
				if ($s == 200 && !empty($j['files'][0]['id'])) $id = $j['files'][0]['id'];
				else {
					list($s, $r) = self::api('POST', 'https://www.googleapis.com/drive/v3/files?fields=id', json_encode(['name' => $n, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => [$parent]], JSON_UNESCAPED_UNICODE));
					$j = json_decode((string)$r, true);
					if ($s != 200 || empty($j['id'])) { self::$err = 'Drive папкасы жасалмады ('.$s.')'; return null; }
					$id = $j['id'];
				}
				$t = self::tok(); $t['folders'][$k] = $id; self::tok_save($t); $parent = $id;
			}
			return $parent;
		}
		private static function upload($bytes, $name, $mime, $folder) {
			$b = 'nz'.bin2hex(random_bytes(8));
			$body = "--$b\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n".json_encode(['name' => $name, 'parents' => [$folder]], JSON_UNESCAPED_UNICODE)
				."\r\n--$b\r\nContent-Type: $mime\r\n\r\n".$bytes."\r\n--$b--";
			list($s, $r) = self::api('POST', 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id', $body, 'multipart/related; boundary='.$b);
			$j = json_decode((string)$r, true);
			if ($s != 200 || empty($j['id'])) { self::$err = self::$err ?: 'Drive-қа жүктелмеді ('.$s.')'; return null; }
			return $j['id'];
		}
		public static function delete_id($id) { list($s) = self::api('DELETE', 'https://www.googleapis.com/drive/v3/files/'.rawurlencode($id)); return $s == 204 || $s == 404; }

		// ---------- Фото: хостингтегі файлды Drive-қа көшіріп, хостингтен өшіру ----------
		const MIME = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
		// $file — базадағы атауы (m1-....jpg не pages/pg1-....jpg), $path — хостингтегі жолы
		public static function push($file, $path, $folder) {
			self::install(); self::$err = '';
			if (!self::on() || !is_file($path)) return false;
			$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)); $mime = isset(self::MIME[$ext]) ? self::MIME[$ext] : 'application/octet-stream';
			$f = self::folder($folder); if (!$f) return false;
			$bytes = file_get_contents($path);
			$id = self::upload($bytes, basename($path), $mime, $f); if (!$id) return false;
			if (!db::query("insert into pz_drive (file, drive_id, mime, size) values ('".db::esc($file)."', '".db::esc($id)."', '$mime', '".strlen($bytes)."') on duplicate key update drive_id = values(drive_id), mime = values(mime), size = values(size)")) { self::delete_id($id); return false; }
			@unlink($path);
			return true;
		}
		public static function find($file) { self::install(); return pz::row("select * from pz_drive where file = '".db::esc($file)."'"); }
		// Файлды өшіру: Drive-тағы көшірмесін де
		public static function remove($file) {
			$r = self::find($file); if (!$r) return;
			if (self::on()) self::delete_id($r['drive_id']);
			db::query("delete from pz_drive where file = '".db::esc($file)."'");
		}
		// Drive-тан браузерге ағынмен беру
		public static function stream($row) {
			list($s) = self::api('GET', 'https://www.googleapis.com/drive/v3/files/'.rawurlencode($row['drive_id']).'?alt=media', null, null, function ($ch, $data) { echo $data; return strlen($data); });
			if ($s != 200) error_log('gd stream '.$row['file'].': '.$s.' '.self::$err);
			return $s == 200;
		}

		// ---------- Видео: браузер файлды Drive-қа өзі жүктейді (хостингтің шегі әсер етпейді) ----------
		// Сервер жүктеу сессиясын ашады, браузер файлды сол сілтемеге PUT етеді. Токен браузерге берілмейді.
		public static function video_session($name, $mime, $size, $origin) {
			self::$err = '';
			if (!self::on()) { self::$err = 'Google Drive қосылмаған'; return null; }
			$f = self::folder('Видео'); if (!$f) return null;
			$a = self::access(); if (!$a) return null;
			$ch = curl_init('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id');
			curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 30,
				CURLOPT_POSTFIELDS => json_encode(['name' => $name, 'parents' => [$f]], JSON_UNESCAPED_UNICODE),
				CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$a, 'Content-Type: application/json; charset=UTF-8', 'X-Upload-Content-Type: '.$mime, 'X-Upload-Content-Length: '.(int)$size, 'Origin: '.$origin]]);
			$res = (string)curl_exec($ch); $s = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
			if ($s == 200 && preg_match('~^location:\s*(\S+)~mi', $res, $m)) return trim($m[1]);
			self::$err = 'Drive жүктеу сессиясы ашылмады ('.$s.')'; return null;
		}
		// Жүктелген видеоны тексеріп, «сілтемесі бар адам көре алады» етеді
		public static function video_done($id) {
			self::$err = '';
			list($s, $r) = self::api('GET', 'https://www.googleapis.com/drive/v3/files/'.rawurlencode($id).'?fields=id,name,mimeType,size');
			$j = json_decode((string)$r, true);
			if ($s != 200 || empty($j['id']) || strpos((string)@$j['mimeType'], 'video/') !== 0) { self::$err = 'Видео Drive-та табылмады'; return null; }
			self::api('POST', 'https://www.googleapis.com/drive/v3/files/'.rawurlencode($id).'/permissions', json_encode(['role' => 'reader', 'type' => 'anyone']));
			return $j;
		}
		// Drive сілтемесінен файл id
		public static function link_id($u) { return preg_match('~^https://drive\.google\.com/(?:file/d/|open\?id=)([\w-]{20,})~', (string)$u, $m) ? $m[1] : ''; }
	}
