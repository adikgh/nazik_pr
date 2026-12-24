-- Nazik Persona клубы (ТЗ бойынша): кездесулер, кодпен тіркелу (мөр), паспорт, суреттер, медиа, визиткалар.
-- 003_nazik_seed.sql-ден кейін импорттаңыз.
SET NAMES utf8mb4;

ALTER TABLE `user`
  ADD COLUMN `offer` text DEFAULT NULL,
  ADD COLUMN `seeking` text DEFAULT NULL,
  ADD COLUMN `perk` varchar(500) DEFAULT NULL,
  ADD COLUMN `instagram` varchar(100) DEFAULT NULL,
  ADD COLUMN `whatsapp` varchar(20) DEFAULT NULL,
  ADD COLUMN `featured` int(1) DEFAULT NULL,
  ADD COLUMN `featured_note` varchar(500) DEFAULT NULL,
  ADD COLUMN `confirmed` int(1) DEFAULT NULL,
  ADD COLUMN `in_catalog` int(1) NOT NULL DEFAULT 1;

CREATE TABLE `pz_meeting` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `time` varchar(5) NOT NULL DEFAULT '19:00',
  `title` varchar(255) NOT NULL,
  `speaker` varchar(255) DEFAULT NULL,
  `place` varchar(255) DEFAULT NULL,
  `kind` varchar(10) NOT NULL DEFAULT 'speaker',
  `code` varchar(4) NOT NULL,
  `takeaway` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_rsvp` (
  `meeting_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`meeting_id`,`user_id`),
  CONSTRAINT `pz_rsvp_m` FOREIGN KEY (`meeting_id`) REFERENCES `pz_meeting` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pz_rsvp_u` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_checkin` (
  `meeting_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`meeting_id`,`user_id`),
  CONSTRAINT `pz_chk_m` FOREIGN KEY (`meeting_id`) REFERENCES `pz_meeting` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pz_chk_u` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_photo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `meeting_id` int(11) NOT NULL,
  `file` varchar(255) NOT NULL,
  `ins_dt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `pz_ph_m` FOREIGN KEY (`meeting_id`) REFERENCES `pz_meeting` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_photo_tag` (
  `photo_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`photo_id`,`user_id`),
  CONSTRAINT `pz_pt_p` FOREIGN KEY (`photo_id`) REFERENCES `pz_photo` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pz_pt_u` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL DEFAULT 'youtube',
  `title` varchar(255) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `url` varchar(500) NOT NULL,
  `ins_dt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `pz_media_u` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_support` (
  `media_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`media_id`,`user_id`),
  CONSTRAINT `pz_sup_m` FOREIGN KEY (`media_id`) REFERENCES `pz_media` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pz_sup_u` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_contact` (
  `user_id` int(11) NOT NULL,
  `other_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`other_id`),
  CONSTRAINT `pz_ct_u` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pz_ct_o` FOREIGN KEY (`other_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pz_setting` (
  `k` varchar(40) NOT NULL,
  `v` text NOT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `pz_setting` (`k`,`v`) VALUES
('rewards','[{"at":10,"title":"Спикермен жеке кофе"},{"at":20,"title":"Подкаст немесе обзорға кезексіз шығу"},{"at":30,"title":"Маусым соңындағы ерекше кеш"}]'),
('season_total','30'),
('goal_percent','70'),
('goal_prize','бүкіл клуб құпия эксперттің кешіне барады'),
('tagline','Nazik Persona · жабық клуб');

-- Дина Рысбек — айдың резиденті, 15 желтоқсандағы кездесу
UPDATE `user` SET `featured`=1, `featured_note`='15 желтоқсанда резиденттерге «Камера алдында еркін болу» шеберлік сабағын өткізді.', `instagram`='dina_rysbek'
  WHERE `name`='Дина' AND `surname`='Рысбек';
INSERT INTO `pz_meeting` (`date`,`time`,`title`,`speaker`,`kind`,`code`) VALUES ('2026-12-15','19:00','Камера алдында еркін болу','Дина Рысбек','speaker', LPAD(FLOOR(1000 + RAND()*9000), 4, '0'));
