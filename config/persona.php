<?php
	// Nazik Persona клубы: кездесулер, мөр, қатысу пайызы, баптаулар (ТЗ бойынша)

	class pz {
		const KIND = ['speaker' => 'Спикер кездесуі', 'network' => 'Нетворкинг', 'outing' => 'Шығу кездесуі'];
		const KIND_S = ['speaker' => 'С', 'network' => 'Н', 'outing' => 'Ш'];
		const MEDIA = ['youtube' => 'YouTube · бизнес обзор', 'podcast' => 'Подкаст', 'instagram' => 'Instagram', 'reels' => 'Reels'];
		const MON = ['қаңтар', 'ақпан', 'наурыз', 'сәуір', 'мамыр', 'маусым', 'шілде', 'тамыз', 'қыркүйек', 'қазан', 'қараша', 'желтоқсан'];
		const WD = ['жексенбі', 'дүйсенбі', 'сейсенбі', 'сәрсенбі', 'бейсенбі', 'жұма', 'сенбі'];

		// core.php барлық кірісті алдын ала экрандайды; түпнұсқа мәтінді қайтару (SQL-ге тек db::esc арқылы)
		public static function in($k, $src = null) {
			$src = $src === null ? $_POST : $src;
			if (!isset($src[$k]) || is_array($src[$k])) return '';
			return strtr((string)$src[$k], ['\\0' => "\0", '\\n' => "\n", '\\r' => "\r", '\\Z' => "\x1a", "\\'" => "'", '\\"' => '"', '\\\\' => '\\']);
		}

		public static function today() { return date('Y-m-d'); } // уақыт белдеуі core.php-де Asia/Almaty

		public static function rows($sql) {
			$out = []; $q = db::query($sql);
			if ($q) while ($r = mysqli_fetch_assoc($q)) $out[] = $r;
			return $out;
		}
		public static function row($sql) { $q = db::query($sql); return $q ? mysqli_fetch_assoc($q) : null; }
		public static function n($sql) { $r = self::row($sql); return $r ? (int)reset($r) : 0; }

		// баптаулар
		public static function set() {
			static $s = null;
			if ($s !== null) return $s;
			$s = ['rewards' => '[]', 'season_total' => 30, 'goal_percent' => 70, 'goal_prize' => '', 'tagline' => 'Nazik Persona'];
			foreach (self::rows("select k, v from pz_setting") as $r) $s[$r['k']] = $r['v'];
			$s['rewards'] = json_decode($s['rewards'], true) ?: [];
			$s['season_total'] = (int)$s['season_total']; $s['goal_percent'] = (int)$s['goal_percent'];
			return $s;
		}
		public static function save($k, $v) {
			$k = db::esc($k); $v = db::esc($v);
			db::query("insert into pz_setting (k, v) values ('$k', '$v') on duplicate key update v = values(v)");
		}

		// резиденттер саны (кураторлар есептелмейді)
		public static function members() { return self::n("select count(*) from user where `right` is null and locked is null"); }

		// Айдағы орташа қатысу: тіркелулер ÷ (өткен кездесу × резидент) × 100
		public static function month($t = null) {
			$t = $t ?: self::today(); $m = substr($t, 0, 7);
			$past = self::n("select count(*) from pz_meeting where date_format(date, '%Y-%m') = '$m' and date <= '$t'");
			$mem = self::members(); $pct = 0;
			if ($past && $mem) {
				$c = self::n("select count(*) from pz_checkin c join user u on u.id = c.user_id join pz_meeting m on m.id = c.meeting_id
					where u.`right` is null and date_format(m.date, '%Y-%m') = '$m' and m.date <= '$t'");
				$pct = (int)round($c / ($past * $mem) * 100);
			}
			return ['past' => $past, 'percent' => $pct];
		}
		public static function goal() {
			$s = self::set(); $m = self::month();
			return ['percent' => $m['percent'], 'target' => $s['goal_percent'], 'prize' => $s['goal_prize'], 'past' => $m['past']];
		}

		// Жеке қатысу: тек нақты өткен кездесулерден; бүгінгісі тіркелсе ғана есептеледі
		public static function attendance($uid) {
			$uid = (int)$uid; $t = self::today();
			$held = self::n("select count(*) from pz_meeting m where m.date < '$t' or (m.date = '$t' and exists (select 1 from pz_checkin c where c.meeting_id = m.id and c.user_id = '$uid'))");
			$came = self::n("select count(*) from pz_checkin c join pz_meeting m on m.id = c.meeting_id where c.user_id = '$uid' and m.date <= '$t'");
			return ['held' => $held, 'came' => $came, 'percent' => $held ? (int)round($came / $held * 100) : 0];
		}
		public static function stamps($uid) {
			$uid = (int)$uid;
			return self::rows("select m.id, m.date, m.title, m.kind from pz_checkin c join pz_meeting m on m.id = c.meeting_id where c.user_id = '$uid' order by m.date, m.id");
		}

		// Күн жазуы: «15 желтоқсан»
		public static function d($date) { $t = strtotime($date); return (int)date('j', $t).' '.self::MON[(int)date('n', $t) - 1]; }
		public static function wd($date) { return self::WD[(int)date('w', strtotime($date))]; }
		public static function days_to($date) { return (int)round((strtotime($date) - strtotime(self::today())) / 86400); }
		public static function when($date) {
			$n = self::days_to($date);
			if ($n == 0) return 'бүгін'; if ($n == 1) return 'ертең'; return $n.' күннен кейін';
		}

		// Сурет / аватар
		public static function img($u) { return !empty($u['img']) ? '/assets/uploads/users/'.rawurlencode($u['img']) : ''; }
		public static function ini($u) {
			$a = mb_substr(trim($u['name']), 0, 1); $b = mb_substr(trim((string)@$u['surname']), 0, 1);
			return e(mb_strtoupper($a.$b));
		}
		public static function av($u, $cls = '') {
			$src = self::img($u);
			if ($src) return '<span class="pz_av '.$cls.'" style="background-image:url(\''.e($src).'\')" title="'.e(trim($u['name'].' '.@$u['surname'])).'"></span>';
			return '<span class="pz_av pz_av_t '.$cls.'" title="'.e(trim($u['name'].' '.@$u['surname'])).'">'.self::ini($u).'</span>';
		}
		public static function name($u) { return e(trim($u['name'].' '.@$u['surname'])); }
		public static function photo_url($file) { return '/education/persona/photo.php?f='.rawurlencode($file); }

		// https:// сілтеме ғана (javascript: т.б. өтпейді)
		public static function safe_url($u) {
			$u = trim((string)$u);
			return preg_match('~^https?://~i', $u) ? $u : '';
		}
		public static function wa($n) {
			$n = preg_replace('~\D~', '', (string)$n);
			if (strlen($n) == 11 && $n[0] == '8') $n = '7'.substr($n, 1);
			return $n;
		}
		public static function code() { return str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT); }

		// Суретті сақтау (jpeg/png/webp, 12 МБ дейін), үлкенін кішірейту
		public static function save_upload($tmp, $dir, $prefix, $max = 1600) {
			if (!is_uploaded_file($tmp) || filesize($tmp) > 12 * 1024 * 1024) return null;
			$info = @getimagesize($tmp);
			$types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
			if (!$info || !isset($types[$info[2]])) return null;
			$ext = $types[$info[2]];
			if (!is_dir($dir)) @mkdir($dir, 0775, true);
			$name = $prefix.'-'.date('ymdHis').'-'.bin2hex(random_bytes(4)).'.'.$ext;
			$path = rtrim($dir, '/').'/'.$name;
			$w = $info[0]; $h = $info[1]; $k = min(1, $max / max($w, $h));
			if ($k < 1 && function_exists('imagecreatetruecolor')) {
				$src = $ext == 'jpg' ? @imagecreatefromjpeg($tmp) : ($ext == 'png' ? @imagecreatefrompng($tmp) : (function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : null));
				if ($src) {
					$nw = (int)round($w * $k); $nh = (int)round($h * $k);
					$dst = imagecreatetruecolor($nw, $nh);
					if ($ext != 'jpg') { imagealphablending($dst, false); imagesavealpha($dst, true); }
					imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
					$ok = $ext == 'jpg' ? imagejpeg($dst, $path, 85) : ($ext == 'png' ? imagepng($dst, $path, 6) : imagewebp($dst, $path, 85));
					imagedestroy($src); imagedestroy($dst);
					if ($ok) return $name;
				}
			}
			return move_uploaded_file($tmp, $path) ? $name : null;
		}
		public static function upload_dir() { return dirname(__DIR__).'/assets/uploads/persona'; }
	}
