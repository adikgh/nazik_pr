<?php
	// Интерфейс тілі: қазақша (негізгі), орысша, ағылшынша.
	// Тіл ?nzlang=kz|ru|en арқылы таңдалып, cookie-де сақталады.
	// Беттер қазақша жазылады, шығар алдында lang/dict.php бойынша аударылады.
	class nzi {
		public static $lang = 'kz';
		private static $D = null;
		private static $ix = 1;
		private static $miss = [];

		public static function init() {
			$ok = ['kz', 'ru', 'en'];
			if (isset($_GET['nzlang']) && in_array($_GET['nzlang'], $ok, true)) {
				$l = $_GET['nzlang'];
				// PHP 7.0–7.2 үшін де жұмыс істесін: cookie-ді header арқылы қоямыз
				$sec = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? '; Secure' : '';
				header('Set-Cookie: nzlang='.$l.'; Expires='.gmdate('D, d M Y H:i:s', time() + 31536000).' GMT; Max-Age=31536000; Path=/; HttpOnly; SameSite=Lax'.$sec, false);
				$u = strtok($_SERVER['REQUEST_URI'], '?'); $q = $_GET; unset($q['nzlang']);
				header('Location: '.$u.($q ? '?'.http_build_query($q) : ''), true, 302); exit;
			}
			self::$lang = isset($_COOKIE['nzlang']) && in_array($_COOKIE['nzlang'], $ok, true) ? $_COOKIE['nzlang'] : 'kz';
			$GLOBALS['nz_lang'] = self::$lang;
			self::$ix = self::$lang === 'ru' ? 1 : 2;
			if (PHP_SAPI !== 'cli') ob_start([__CLASS__, 'out']);
		}

		private static function dict() {
			if (self::$D !== null) return self::$D;
			$raw = require __DIR__.'/../lang/dict.php'; $i = self::$ix;
			$D = ['exact' => [], 're' => [], 'words' => []];
			foreach ($raw['exact'] as $r) $D['exact'][$r[0]] = $r[$i];
			foreach ($raw['re'] as $r) $D['re'][] = [$r[0], $r[$i]];
			$w = []; foreach ($raw['words'] as $r) $w[$r[0]] = $r[$i];
			uksort($w, function ($a, $b) { return mb_strlen($b) - mb_strlen($a); });
			$D['words'] = $w;
			// Куратор админде өзі толтыратын аудармалар (мазмұн: курс атауы, бизнес сипаттамасы т.б.)
			$D['db'] = [];
			if (class_exists('db') && db::$connect) {
				$q = @mysqli_query(db::$connect, "select kz, ru, en from nz_tr where skip = 0");
				if ($q) while ($r = mysqli_fetch_assoc($q)) { $v = $i == 1 ? $r['ru'] : $r['en']; if (trim((string)$v) !== '') $D['db'][$r['kz']] = $v; }
				elseif (mysqli_errno(db::$connect) == 1146) @mysqli_query(db::$connect, "create table if not exists nz_tr (id int not null auto_increment primary key, kz varchar(500) not null, ru text, en text, skip tinyint(1) not null default 0, url varchar(255) not null default '', seen datetime default current_timestamp, unique key (kz(250))) engine=InnoDB default charset=utf8mb4");
			}
			$D['wre'] = $w ? '~(?<![\p{L}\p{M}])('.implode('|', array_map(function ($k) { return preg_quote($k, '~'); }, array_keys($w))).')(?![\p{L}\p{M}])~u' : null;
			return self::$D = $D;
		}

		// Бір мәтінді аудару
		public static function t($s) {
			if (self::$lang === 'kz' || $s === '' || !preg_match('~[А-Яа-яӘәІіҢңҒғҮүҰұҚқӨөҺһ]~u', $s)) return $s;
			$D = self::dict();
			$k = trim(preg_replace('~\s+~u', ' ', $s));
			if (isset($D['exact'][$k])) return self::keep($s, $D['exact'][$k]);
			if (isset($D['db'][$k])) return self::keep($s, $D['db'][$k]);
			foreach ($D['re'] as $r) if (preg_match($r[0], $k)) return self::keep($s, self::words(preg_replace($r[0], $r[1], $k)));
			if (preg_match('~^([←→↑↓✓·]\s*)(.+)$~u', $k, $m) && ($n = self::t($m[2])) !== $m[2]) return self::keep($s, $m[1].$n);
			// « · » арқылы бөлінген бөліктер
			if (strpos($k, ' · ') !== false) {
				$parts = explode(' · ', $k); $ch = false;
				foreach ($parts as &$p) { $n = self::t($p); if ($n !== $p) $ch = true; $p = $n; } unset($p);
				if ($ch) return self::keep($s, implode(' · ', $parts));
			}
			if (substr($k, -1) === ':' && isset($D['exact'][rtrim($k, ': ')])) return self::keep($s, $D['exact'][rtrim($k, ': ')].':');
			$n = self::words($k); if ($n !== $k) return self::keep($s, $n);
			// Аудармасы жоқ қазақша мәтін: админдегі «Аудармалар» тізіміне түседі
			if (count(self::$miss) < 60 && mb_strlen($k) >= 3 && mb_strlen($k) <= 500 && preg_match('~[ӘәІіҢңҒғҮүҰұҚқӨөҺһ]~u', $k) && strpos($k, ' · ') === false) self::$miss[$k] = 1;
			return $s;
		}
		private static function save_miss() {
			if (!self::$miss || !class_exists('db') || !db::$connect) return;
			if (preg_match('~^/(admin)/~', (string)@$_SERVER['REQUEST_URI'])) { self::$miss = []; return; } // админ беттері емес, резидент көретін мәтін ғана
			$u = mysqli_real_escape_string(db::$connect, mb_substr(strtok((string)$_SERVER['REQUEST_URI'], '?'), 0, 255));
			$v = []; foreach (array_keys(self::$miss) as $k) $v[] = "('".mysqli_real_escape_string(db::$connect, $k)."', '$u')";
			@mysqli_query(db::$connect, "insert ignore into nz_tr (kz, url) values ".implode(',', $v));
			self::$miss = [];
		}
		private static function words($k) {
			$D = self::dict(); if (!$D['wre']) return $k;
			return preg_replace_callback($D['wre'], function ($m) use ($D) { return $D['words'][$m[1]]; }, $k);
		}
		// Тіл ауыстыратын сілтеме (беттің қалған параметрлерін сақтайды)
		public static function url($l) {
			$q = $_GET; $q['nzlang'] = $l;
			return strtok($_SERVER['REQUEST_URI'], '?').'?'.http_build_query($q);
		}
		public static function switcher() {
			$h = '<div class="nz_lang" role="group" aria-label="Тіл">';
			foreach (['kz' => 'Қаз', 'ru' => 'Рус', 'en' => 'Eng'] as $k => $v) $h .= '<a class="'.($k == self::$lang ? 'on' : '').'" href="'.htmlspecialchars(self::url($k)).'" hreflang="'.$k.'">'.$v.'</a>';
			return $h.'</div>';
		}
		private static function keep($orig, $new) {
			preg_match('~^\s*~u', $orig, $a); preg_match('~\s*$~u', $orig, $b);
			return $a[0].$new.$b[0];
		}

		// Шығатын HTML/JSON-ды аудару
		public static function out($html) {
			$ct = ''; foreach (headers_list() as $h) if (stripos($h, 'content-type:') === 0) $ct = strtolower($h);
			$t0 = ltrim($html);
			$isj = strpos($ct, 'json') !== false || ($ct === '' || strpos($ct, 'text/html') !== false) && $t0 !== '' && $t0[0] === '{' && is_array(json_decode($t0, true));
			if ($isj && self::$lang === 'kz') return $html;
			if ($isj) {
				$d = json_decode($html, true); if (!is_array($d)) return $html;
				array_walk_recursive($d, function (&$v, $k) { if (is_string($v) && in_array($k, ['msg', 'error'], true)) $v = self::t($v); });
				return json_encode($d, JSON_UNESCAPED_UNICODE);
			}
			if ($ct && strpos($ct, 'text/html') === false) return $html;
			if (self::$lang === 'kz') return preg_replace('~<head>~i', '<head>'.nz_js_head(), $html, 1);
			if (stripos($html, '<') === false) return self::t($html);
			$parts = preg_split('~(<script\b.*?</script>|<style\b.*?</style>|<textarea\b.*?</textarea>|<[^>]+>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
			$raw = false; // <!--nzraw--> ... <!--/nzraw--> арасы аударылмайды (мысалы, «Аудармалар» бетіндегі түпнұсқа мәтін)
			foreach ($parts as $i => &$p) {
				if ($p === '') continue;
				if ($p === '<!--nzraw-->') { $raw = true; continue; }
				if ($p === '<!--/nzraw-->') { $raw = false; continue; }
				if ($raw) continue;
				if ($p[0] === '<') {
					if (preg_match('~^<(script|style)~i', $p)) continue;
					$attr = function ($tag) { return preg_replace_callback('~\s(placeholder|title|aria-label|data-confirm|data-yes|alt|data-title|data-txt)="([^"]*)"~u', function ($m) {
						return ' '.$m[1].'="'.htmlspecialchars(self::t(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8')), ENT_QUOTES, 'UTF-8').'"';
					}, $tag); };
					// textarea: мазмұны өзгермейді, тек ашылатын тегтің атрибуттары аударылады
					if (preg_match('~^(<textarea\b[^>]*>)(.*)$~is', $p, $tm)) { $p = $attr($tm[1]).$tm[2]; continue; }
					$p = $attr($p);
					continue;
				}
				$p = self::t($p);
			}
			unset($p);
			$out = implode('', $parts);
			self::save_miss();
			// JS-ке арналған сөздік (nzt)
			$hl = self::$lang === 'ru' ? 'ru' : 'en';
			$out = preg_replace('~<html lang="[^"]*"~i', '<html lang="'.$hl.'"', $out, 1);
			return preg_replace('~<head>~i', '<head>'.self::js().nz_js_head(), $out, 1);
		}
		public static function js() {
			$D = self::dict(); $keys = ['Қате', 'Байланыс қатесі', 'Қате. Қайта көріңіз', 'Байланыс қатесі. Қайта көріңіз', 'Таныстым ✓', 'Кездесуде таныстым', 'Нені түзету керек?', 'Болдырмау', 'Өшіру', 'Көшірілді', 'Файл таңдау', 'Фото таңдау', 'Ештеңе таңдалмады', 'файл таңдалды', 'Бұл нөмір тіркелмеген', 'Құпия сөз қате', 'Аккаунт бұғатталған. Куратормен хабарласыңыз', 'Бұл аккаунтқа құпия сөз қойылмаған. Жеке сілтемені қолданыңыз', 'Кіру мүмкін болмады. Қайта көріңіз', 'Мәзірге ең көбі 5 бет сыяды', 'Кемінде 1 бет көрініп тұруы керек'];
			$m = []; foreach ($keys as $k) if (isset($D['exact'][$k])) $m[$k] = $D['exact'][$k];
			return '<script>window.NZ_T='.json_encode($m, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).';</script>';
		}
	}
	// JS-тегі nzt() әрқашан болсын (қазақшада мәтінді өзгертпейді)
	function nz_js_head() { return '<script>window.NZ_T=window.NZ_T||{};function nzt(s){return window.NZ_T[s]||s}</script>'; }
