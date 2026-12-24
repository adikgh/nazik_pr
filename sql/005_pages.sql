-- Куратор құрастыратын беттер (ТЗ 4.4) және «Кім көрді» есебі.
-- Платформа бұл кестелерді өзі де жасайды (config/persona.php, pz::ensure).
create table if not exists pz_page (id int not null auto_increment primary key, title varchar(60) not null, icon varchar(40) not null default 'fa-file-alt', blocks mediumtext, ins_dt datetime default current_timestamp) engine=InnoDB default charset=utf8mb4;
create table if not exists pz_page_open (page_id int not null, bkey varchar(16) not null, user_id int not null, at datetime default current_timestamp, primary key (page_id, bkey, user_id)) engine=InnoDB default charset=utf8mb4;
