-- Балл жүйесі: тапсырмалар және кездесу баллы.
-- Қолмен іске қосу міндетті емес: куратор панелі алғаш ашылғанда кестелер өздігінен жасалады.
create table if not exists pz_task (id int not null auto_increment primary key, title varchar(160) not null, descr text, points int not null default 10, target varchar(4) not null default 'all', deadline date default null, closed tinyint(1) not null default 0, ins_dt datetime default current_timestamp) engine=InnoDB default charset=utf8mb4;
create table if not exists pz_task_user (task_id int not null, user_id int not null, primary key (task_id, user_id)) engine=InnoDB default charset=utf8mb4;
create table if not exists pz_task_done (task_id int not null, user_id int not null, status varchar(4) not null default 'wait', note varchar(500) not null default '', at datetime default current_timestamp, ok_at datetime default null, primary key (task_id, user_id), key (user_id)) engine=InnoDB default charset=utf8mb4;
alter table pz_meeting add column if not exists points int default null;
