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

		// Орысша нұсқа: «title_ru» сияқты баған толтырылса, орыс тілінде «title» орнына сол шығады.
		// Өңдеу беттерінде pz::$loc = false (форма екі тілді бөлек көрсетеді).
		public static $loc = true;
		public static function ru() { return self::$loc && class_exists('nzi') && nzi::$lang === 'ru'; }
		public static function loc($r) {
			if (!$r || !self::ru()) return $r;
			foreach ($r as $k => $v) if (substr($k, -3) === '_ru' && trim((string)$v) !== '') $r[substr($k, 0, -3)] = $v;
			return $r;
		}
		public static function rows($sql) {
			$out = []; $q = db::query($sql);
			if ($q) while ($r = mysqli_fetch_assoc($q)) $out[] = self::loc($r);
			return $out;
		}
		public static function row($sql) { $q = db::query($sql); return $q ? self::loc(mysqli_fetch_assoc($q)) : null; }
		public static function n($sql) { $r = self::row($sql); return $r ? (int)reset($r) : 0; }

		// баптаулар
		public static function set() {
			static $s = null;
			if ($s === null) {
				$s = ['rewards' => '[]', 'season_total' => 30, 'goal_percent' => 70, 'goal_prize' => '', 'tagline' => 'Nazik Persona', 'quotes' => '', 'quotes_ru' => ''];
				foreach (self::rows("select k, v from pz_setting") as $r) $s[$r['k']] = $r['v'];
				$s['rewards'] = json_decode($s['rewards'], true) ?: [];
				$s['season_total'] = (int)$s['season_total']; $s['goal_percent'] = (int)$s['goal_percent'];
			}
			if (!self::ru()) return $s;
			$o = self::loc($s); foreach ($o['rewards'] as &$x) $x = self::loc($x); unset($x);
			return $o;
		}
		// Күн ойы: баптаудағы тізімнен (әр жол бір ой), бос болса әдепкі тізім. Орыс тілінде орысша тізім.
		public static function quote() {
			$def = [
				['Бейсанадан санаға көтерілгенде барлық нәрсенің шешімі пайда болады.', 'Когда поднимаешься от бессознательного к осознанности, появляется решение всего.'],
				['Өміріңіз өзгерсін десеңіз, алдымен ойыңызды өзгертіңіз.', 'Хотите изменить жизнь — сначала измените мышление.'],
				['Сенің қолыңнан бәрі келеді. Тек сол нәрсені жасауға өзіңе рұқсат бер.', 'Ты способна на всё. Просто разреши себе это сделать.'],
				['Мәселенің шешімі көбіне сыртта емес, ішімізде.', 'Решение проблемы чаще всего не снаружи, а внутри нас.'],
				['Өзіңді бар қалпыңда қабылдау — өзгерістің бірінші қадамы.', 'Принять себя такой, какая ты есть, — первый шаг к переменам.'],
			];
			$was = self::$loc; self::$loc = false; $s = self::set(); self::$loc = $was;
			$lines = function ($t) { return array_values(array_filter(array_map('trim', preg_split('~\R~', (string)$t)), 'strlen')); };
			$kz = $lines($s['quotes']); $ru = $lines($s['quotes_ru']);
			if (!$kz) { $kz = array_column($def, 0); if (!$ru) $ru = array_column($def, 1); }
			$i = (int)date('z') % count($kz);
			return self::ru() && isset($ru[$i]) ? $ru[$i] : $kz[$i];
		}
		public static function save($k, $v) {
			$k = db::esc($k); $v = db::esc($v);
			db::query("insert into pz_setting (k, v) values ('$k', '$v') on duplicate key update v = values(v)");
		}

		// Сынақ аккаунттары клуб санына және орташа пайызға кірмейді
		const TEST_PHONES = "'87000000091', '87000000092'";
		// резиденттер саны (кураторлар мен сынақ аккаунты есептелмейді)
		public static function members() { return self::n("select count(*) from user where `right` is null and locked is null and coalesce(phone, '') not in (".self::TEST_PHONES.")"); }

		// Айдағы орташа қатысу: тіркелулер ÷ (өткен кездесу × резидент) × 100
		public static function month($t = null) {
			$t = $t ?: self::today(); $m = substr($t, 0, 7);
			$past = self::n("select count(*) from pz_meeting where date_format(date, '%Y-%m') = '$m' and date <= '$t'");
			$mem = self::members(); $pct = 0;
			if ($past && $mem) {
				$c = self::n("select count(*) from pz_checkin c join user u on u.id = c.user_id join pz_meeting m on m.id = c.meeting_id
					where u.`right` is null and coalesce(u.phone, '') not in (".self::TEST_PHONES.") and date_format(m.date, '%Y-%m') = '$m' and m.date <= '$t'");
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
			return self::rows("select m.id, m.date, m.title, m.title_ru, m.kind from pz_checkin c join pz_meeting m on m.id = c.meeting_id where c.user_id = '$uid' order by m.date, m.id");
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

		// Құрастырылған беттер үшін кестелер (бір рет жасалады, sql/005_pages.sql-пен бірдей)
		public static function ensure() {
			static $done = false; if ($done) return; $done = true;
			$has = function ($t) { return self::n("select count(*) from information_schema.tables where table_schema = database() and table_name = '$t'"); };
			if (!$has('pz_video'))
				db::query("create table if not exists pz_video (id int not null auto_increment primary key, meeting_id int not null, title varchar(120) not null default '', url varchar(500) not null, ins_dt datetime default current_timestamp, key (meeting_id)) engine=InnoDB default charset=utf8mb4");
			if (!$has('pz_page_open')) {
				db::query("create table if not exists pz_page (id int not null auto_increment primary key, title varchar(60) not null, icon varchar(40) not null default 'fa-file-alt', blocks mediumtext, ins_dt datetime default current_timestamp) engine=InnoDB default charset=utf8mb4");
				db::query("create table if not exists pz_page_open (page_id int not null, bkey varchar(16) not null, user_id int not null, at datetime default current_timestamp, primary key (page_id, bkey, user_id)) engine=InnoDB default charset=utf8mb4");
			}
			// Балл жүйесі (sql/007_points.sql-пен бірдей)
			if (!$has('pz_task_done')) {
				db::query("create table if not exists pz_task (id int not null auto_increment primary key, title varchar(160) not null, descr text, points int not null default 10, target varchar(4) not null default 'all', deadline date default null, closed tinyint(1) not null default 0, ins_dt datetime default current_timestamp) engine=InnoDB default charset=utf8mb4");
				db::query("create table if not exists pz_task_user (task_id int not null, user_id int not null, primary key (task_id, user_id)) engine=InnoDB default charset=utf8mb4");
				db::query("create table if not exists pz_task_done (task_id int not null, user_id int not null, status varchar(4) not null default 'wait', note varchar(500) not null default '', at datetime default current_timestamp, ok_at datetime default null, primary key (task_id, user_id), key (user_id)) engine=InnoDB default charset=utf8mb4");
			}
			// pz_meeting жаңа бағандары: балл және спикер карточкасы (фото, кім екені, кездесу туралы)
			$cols = array_column(self::rows("select column_name c from information_schema.columns where table_schema = database() and table_name = 'pz_meeting'"), 'c');
			$cols = array_map('strtolower', $cols);
			foreach (['points' => 'int default null', 'speaker_role' => "varchar(255) not null default ''", 'speaker_img' => "varchar(120) not null default ''", 'about' => 'text',
				'title_ru' => "varchar(255) not null default ''", 'speaker_role_ru' => "varchar(255) not null default ''", 'about_ru' => 'text', 'takeaway_ru' => 'text'] as $c => $def)
				if (!in_array($c, $cols)) db::query("alter table pz_meeting add `$c` $def");
			$cols = array_map('strtolower', array_column(self::rows("select column_name c from information_schema.columns where table_schema = database() and table_name = 'pz_task'"), 'c'));
			foreach (['title_ru' => "varchar(160) not null default ''", 'descr_ru' => 'text'] as $c => $def)
				if (!in_array($c, $cols)) db::query("alter table pz_task add `$c` $def");
			// Күнделікті тапсырмалар (чек-лист): резидент әр күні өзі белгілейді, балл бірден қосылады
			if (!$has('pz_daily_done')) {
				db::query("create table if not exists pz_daily (id int not null auto_increment primary key, title varchar(160) not null, title_ru varchar(160) not null default '', descr text, descr_ru text, points int not null default 2, date_from date default null, date_to date default null, sort int not null default 0, active tinyint(1) not null default 1, ins_dt datetime default current_timestamp) engine=InnoDB default charset=utf8mb4");
				db::query("create table if not exists pz_daily_done (daily_id int not null, user_id int not null, day date not null, points int not null default 0, at datetime default current_timestamp, primary key (daily_id, user_id, day), key (user_id, day)) engine=InnoDB default charset=utf8mb4");
				if (!self::n("select count(*) from pz_daily")) {
					$t = date('Y-m-d'); $t10 = date('Y-m-d', strtotime('+9 days'));
					$seed = [
						['Таңғы жаттығу — 10 минут', 'Утренняя зарядка — 10 минут', 'Күнді қозғалыстан бастаймыз: денені оятып, қуат аламыз.', 'Начинаем день с движения, пробуждаем тело и заряжаемся энергией.', null, null],
						['Аш қарынға жасыл сусын', 'Зелёный напиток натощак', "10 күн бойы әр таң сайын жаңа дайындалған жасыл сусын ішеміз.\nРецепт: 1 жасыл алма, 1–2 сабақ балдыркөк (сельдерей), 1–2 қияр, 1 киви, қалауыңызша лимон. Барлығын блендерде ұсақтаңыз.", "В течение 10 дней каждое утро пьём свежеприготовленный зелёный напиток.\nРецепт: 1 зелёное яблоко, 1–2 стебля сельдерея, 1–2 огурца, 1 киви, лимон — по желанию. Всё измельчить в блендере.", $t, $t10],
						['Кітап оқу — 20 минут', 'Чтение книги — 20 минут', 'Күн сайын өзімізді дамытуға уақыт бөлеміз, ой-өрісімізді кеңейтіп, жаңа біліммен толығамыз.', 'Ежедневно уделяем время саморазвитию, расширяем кругозор и наполняем себя новыми знаниями.', null, null],
						['Instagram — күніне 8 сторис', 'Instagram — 8 сторис ежедневно', 'Өзімізді көрсетеміз: өміріміз, ойымыз және біліміміз туралы бөлісеміз. Камера алдында сенімді сөйлеуге үйренеміз, көзге түсуден қорықпаймыз.', 'Проявляемся, делимся своей жизнью, мыслями и знаниями. Учимся уверенно говорить на камеру и не бояться быть заметными.', null, null],
					];
					foreach ($seed as $i => $r) db::query("insert into pz_daily (title, title_ru, descr, descr_ru, points, date_from, date_to, sort) values ('".db::esc($r[0])."', '".db::esc($r[1])."', '".db::esc(str_replace('\\n', "\n", $r[2]))."', '".db::esc(str_replace('\\n', "\n", $r[3]))."', 2, ".($r[4] ? "'$r[4]'" : 'null').", ".($r[5] ? "'$r[5]'" : 'null').", ".($i + 1).")");
				}
			}
			// Резиденттің «Өзім туралы» мәтіні (бұрынғы «Ұсына аламын / Іздеймін» орнына, ескі деректер сақталады)
			$uc = array_map('strtolower', array_column(self::rows("select column_name c from information_schema.columns where table_schema = database() and table_name = 'user'"), 'c'));
			if (!in_array('about', $uc)) db::query("alter table user add `about` text");
			if (!self::n("select count(*) from pz_setting where k = 'ru_seed2'")) {
				if (!self::n("select count(*) from pz_setting where k = 'goal_prize_ru' and v <> ''") && self::n("select count(*) from pz_setting where k = 'goal_prize' and v = '".db::esc('бүкіл клуб құпия эксперттің кешіне барады')."'"))
					self::save('goal_prize_ru', 'весь клуб идёт на вечер секретного эксперта');
				self::save('ru_seed2', '1');
			}
			// Бар мазмұнның орысша нұсқасы (бір рет, атауы дәл сәйкес келгенде ғана; кейін куратор өзі өзгерте алады)
			if (!self::n("select count(*) from pz_setting where k = 'ru_seed1'")) {
				$m = [
					'Динара Сатжанмен кездесу' => ['Встреча с Динарой Сатжан', 'Медийная личность · Предприниматель · Продюсер', 'Направление: личный бренд и узнаваемость.'],
					'Трансформациялық тренинг · 1-күн' => ['Трансформационный тренинг · день 1', 'Психолог · Казань, Россия', '3-дневный трансформационный тренинг, день 1. Направление: психология и личностный рост.'],
					'Трансформациялық тренинг · 2-күн' => ['Трансформационный тренинг · день 2', 'Психолог · Казань, Россия', '3-дневный трансформационный тренинг, день 2. Направление: психология и личностный рост.'],
					'Трансформациялық тренинг · 3-күн' => ['Трансформационный тренинг · день 3', 'Психолог · Казань, Россия', '3-дневный трансформационный тренинг, день 3. Направление: психология и личностный рост.'],
					'Камера алдында еркін болу' => ['Свобода перед камерой', '', ''],
					'Жаңа жыл нетворкингі' => ['Новогодний нетворкинг', '', ''],
				];
				foreach ($m as $kz => $r) db::query("update pz_meeting set title_ru = '".db::esc($r[0])."'".($r[1] !== '' ? ", speaker_role_ru = '".db::esc($r[1])."'" : '').($r[2] !== '' ? ", about_ru = if(about <> '', '".db::esc($r[2])."', about_ru)" : '')." where title = '".db::esc($kz)."' and title_ru = ''");
				$t = [
					'Instagram-да клуб туралы сторис жариялау' => ['Опубликовать сторис о клубе в Instagram', 'Поделитесь фото и впечатлениями со встречи и отметьте @nazik_persona'],
					'Резидентке өз бизнесіңізден ұсыныс жасау' => ['Сделать резиденту предложение от своего бизнеса', 'Сделайте конкретное предложение одному из резидентов клуба и напишите результат'],
					'Келесі кездесуге бір қонақ әкелу' => ['Привести гостя на следующую встречу', ''],
				];
				foreach ($t as $kz => $r) db::query("update pz_task set title_ru = '".db::esc($r[0])."'".($r[1] !== '' ? ", descr_ru = '".db::esc($r[1])."'" : '')." where title = '".db::esc($kz)."' and title_ru = ''");
				$b = ['Спикермен жеке кофе' => 'Личный кофе со спикером', 'Подкаст немесе обзорға кезексіз шығу' => 'Участие в подкасте или обзоре без очереди', 'Маусым соңындағы ерекше кеш' => 'Особый вечер в конце сезона'];
				$r = self::row("select v from pz_setting where k = 'rewards'");
				$rw = $r ? (json_decode((string)$r['v'], true) ?: []) : [];
				foreach ($rw as &$x) if (empty($x['title_ru']) && isset($b[$x['title']])) $x['title_ru'] = $b[$x['title']]; unset($x);
				if ($rw) self::save('rewards', json_encode($rw, JSON_UNESCAPED_UNICODE));
				self::save('ru_seed1', '1');
			}
			// Бұрынғы «мөр» сыйлықтары баллға көшеді: 10 мөр → 100 балл (бір рет)
			if (!self::n("select count(*) from pz_setting where k = 'pts_mig'")) {
				$r = self::row("select v from pz_setting where k = 'rewards'");
				$rw = $r ? (json_decode((string)$r['v'], true) ?: []) : [];
				foreach ($rw as &$x) $x['at'] = (int)$x['at'] * 10; unset($x);
				if ($rw) self::save('rewards', json_encode($rw, JSON_UNESCAPED_UNICODE));
				self::save('pts_mig', '1');
			}
		}

		// Балл: кездесуге келгені үшін (кездесуде бөлек көрсетілмесе, баптаудағы сан) + расталған тапсырмалар
		public static function pts_meet() { $s = self::set(); return isset($s['checkin_points']) ? max(0, (int)$s['checkin_points']) : 10; }
		public static function points_log($uid) {
			self::ensure(); $uid = (int)$uid; $d = self::pts_meet();
			$a = self::rows("select 'meet' t, m.id, m.title, m.title_ru, m.date d, coalesce(m.points, $d) p from pz_checkin c join pz_meeting m on m.id = c.meeting_id where c.user_id = '$uid'");
			$b = self::rows("select 'task' t, k.id, k.title, k.title_ru, date(coalesce(x.ok_at, x.at)) d, k.points p from pz_task_done x join pz_task k on k.id = x.task_id where x.user_id = '$uid' and x.status = 'ok'");
			$c = self::rows("select 'day' t, 0 id, concat(count(*), '') title, '' title_ru, d.day d, sum(d.points) p from pz_daily_done d where d.user_id = '$uid' group by d.day");
			$all = array_merge($a, $b, $c);
			usort($all, function ($x, $y) { return strcmp($y['d'], $x['d']) ?: ($y['t'] === 'task') - ($x['t'] === 'task'); });
			return $all;
		}
		public static function points($uid) { $n = 0; foreach (self::points_log($uid) as $r) $n += (int)$r['p']; return $n; }
		public static function points_all() {
			self::ensure(); $d = self::pts_meet(); $o = [];
			foreach (self::rows("select c.user_id u, sum(coalesce(m.points, $d)) p from pz_checkin c join pz_meeting m on m.id = c.meeting_id group by c.user_id") as $r) $o[$r['u']] = (int)$r['p'];
			foreach (self::rows("select x.user_id u, sum(k.points) p from pz_task_done x join pz_task k on k.id = x.task_id where x.status = 'ok' group by x.user_id") as $r) $o[$r['u']] = (int)@$o[$r['u']] + (int)$r['p'];
			foreach (self::rows("select user_id u, sum(points) p from pz_daily_done group by user_id") as $r) $o[$r['u']] = (int)@$o[$r['u']] + (int)$r['p'];
			return $o;
		}
		// Келесі бонус: қанша балл және неше пайыз қалды
		public static function bonus($pts) {
			$rw = self::set()['rewards']; usort($rw, function ($a, $b) { return (int)$a['at'] - (int)$b['at']; });
			foreach ($rw as $r) {
				$at = (int)$r['at']; if ($at <= $pts) continue;
				return ['title' => (string)$r['title'], 'at' => $at, 'left' => $at - $pts, 'pct' => (int)floor($pts / $at * 100), 'pct_left' => 100 - (int)floor($pts / $at * 100)];
			}
			return null;
		}
		// Резиденттің ашық тапсырмалары (барлығына немесе оған берілген)
		public static function tasks_for($uid) {
			self::ensure(); $uid = (int)$uid;
			return self::rows("select k.*, x.status, x.note from pz_task k left join pz_task_done x on x.task_id = k.id and x.user_id = '$uid'
				where (k.target = 'all' or exists (select 1 from pz_task_user tu where tu.task_id = k.id and tu.user_id = '$uid'))
				and (k.closed = 0 or x.status = 'ok') order by (x.status = 'ok'), k.deadline is null, k.deadline, k.id desc");
		}
		// Бүгінгі күнделікті тапсырмалар (мерзімі келгендері) және резидент белгілегені
		public static function daily_for($uid, $day = null) {
			self::ensure(); $uid = (int)$uid; $day = $day ?: self::today();
			return self::rows("select k.*, (d.daily_id is not null) done from pz_daily k left join pz_daily_done d on d.daily_id = k.id and d.user_id = '$uid' and d.day = '$day'
				where k.active = 1 and (k.date_from is null or k.date_from <= '$day') and (k.date_to is null or k.date_to >= '$day') order by k.sort, k.id");
		}
		public static function task_wait() { self::ensure(); return self::n("select count(*) from pz_task_done where status = 'wait'"); }

		// Резидент мәзірі: кірістірілген бөлімдер + құрастырылған беттер. Ең көбі 5 көрінеді.
		const BUILTIN = [
			'home' => ['Кездесу', '/education/persona/', 'fa-calendar-star', 'pz_home'],
			'my' => ['Оқу', '/education/my/', 'fa-graduation-cap', 'my'],
			'media' => ['Медиа', '/education/persona/media.php', 'fa-play-circle', 'pz_media'],
			'pass' => ['Паспорт', '/education/persona/passport.php', 'fa-passport', 'pz_pass'],
		];
		const ICONS = ['fa-file-alt', 'fa-book-open', 'fa-play-circle', 'fa-gift', 'fa-star', 'fa-handshake', 'fa-list-ul', 'fa-calendar-alt', 'fa-info-circle', 'fa-heart', 'fa-graduation-cap', 'fa-tags'];
		public static function menu($all = false) {
			self::ensure();
			$pages = []; foreach (self::rows("select id, title, icon from pz_page order by id") as $p) $pages['p'.$p['id']] = [$p['title'], '/education/persona/page.php?id='.$p['id'], $p['icon'], 'pz_p'.$p['id']];
			$saved = json_decode((string)@self::set()['menu'], true) ?: [];
			$out = []; $seen = [];
			foreach ($saved as $m) {
				$k = (string)@$m['k']; if (isset($seen[$k])) continue;
				$base = isset(self::BUILTIN[$k]) ? self::BUILTIN[$k] : (isset($pages[$k]) ? $pages[$k] : null); if (!$base) continue;
				$seen[$k] = 1; $out[] = ['k' => $k, 'label' => trim((string)@$m['label']) !== '' ? $m['label'] : $base[0], 'url' => $base[1], 'icon' => $base[2], 'act' => $base[3], 'show' => !empty($m['show'])];
			}
			$shown = 0; foreach ($out as $o) if ($o['show']) $shown++;
			foreach (self::BUILTIN + $pages as $k => $b) if (!isset($seen[$k])) { $show = isset(self::BUILTIN[$k]) && $shown < 5; if ($show) $shown++; $out[] = ['k' => $k, 'label' => $b[0], 'url' => $b[1], 'icon' => $b[2], 'act' => $b[3], 'show' => $show]; }
			return $all ? $out : array_values(array_filter($out, function ($o) { return $o['show']; }));
		}
		// YouTube сілтемесінен видео id (кірістіріп көрсету үшін), басқа сілтемеде бос
		public static function yt($u) {
			return preg_match('~^https://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})~i', (string)$u, $m) ? $m[1] : '';
		}
		// Беттегі батырма: тек https://, tel:, mailto: (javascript:, data: т.б. өтпейді)
		public static function link_url($u) {
			$u = trim(preg_replace('~[\x00-\x20]+~', '', (string)$u));
			if (preg_match('~^https://[^\s"<>]+$~i', $u)) return $u;
			if (preg_match('~^tel:\+?[0-9()\-]{5,20}$~i', $u)) return $u;
			if (preg_match('~^mailto:[^\s"<>@]+@[^\s"<>@]+\.[a-z]{2,}$~i', $u)) return $u;
			return '';
		}

		// https:// сілтеме ғана (javascript: т.б. өтпейді)
		public static function safe_url($u) {
			$u = trim((string)$u);
			return preg_match('~^https?://~i', $u) ? $u : '';
		}
		// Телефон: базада 11 сан (8...), көрсетуде 8 7XX XXX XX XX
		public static function phone($p) {
			$p = preg_replace('~\D~', '', (string)$p);
			if (strlen($p) == 11 && $p[0] == '7') $p = '8'.substr($p, 1);
			if (strlen($p) == 10) $p = '8'.$p;
			return $p;
		}
		public static function phone_view($p) {
			$d = preg_replace('~\D~', '', (string)$p);
			if (strlen($d) == 11 && $d[0] == '7') $d = '8'.substr($d, 1);
			if (strlen($d) != 11) return (string)$p;
			return $d[0].' '.substr($d, 1, 3).' '.substr($d, 4, 3).' '.substr($d, 7, 2).' '.substr($d, 9, 2);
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
		public static function sp_img($m) { return !empty($m['speaker_img']) ? '/assets/uploads/persona/sp/'.rawurlencode($m['speaker_img']) : ''; }
		// Спикер карточкасы (фото + аты + кім екені)
		public static function speaker($m, $cls = '') {
			if (trim((string)@$m['speaker']) === '') return '';
			$img = self::sp_img($m);
			$o = '<div class="pz_spk '.$cls.'">'.($img ? '<span class="pz_spk_i" style="background-image:url(\''.e($img).'\')"></span>' : '<span class="pz_spk_i pz_spk_n"><i class="fal fa-microphone"></i></span>');
			$o .= '<span class="pz_spk_t"><small>Спикер</small><b>'.e($m['speaker']).'</b>'.(trim((string)@$m['speaker_role']) !== '' ? '<em>'.e($m['speaker_role']).'</em>' : '').'</span></div>';
			return $o;
		}
		public static function upload_dir() { return dirname(__DIR__).'/assets/uploads/persona'; }
	}
	require_once __DIR__.'/gdrive.php';
