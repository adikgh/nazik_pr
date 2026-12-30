<?php include "inc.php";
	// Аудармалар: резидент көретін қазақша мазмұн (курс атауы, бизнес сипаттамасы, бонус т.б.) орыс тілінде қалай шығатынын куратор өзі жазады.
	// Тізім өзі толады: сайт орысша ашылғанда аудармасы жоқ мәтін осында түседі.
	nzi::t('ә'); // кесте болмаса жасалады
	$f = @$_GET['f'] == 'all' ? 'all' : (@$_GET['f'] == 'skip' ? 'skip' : 'new');
	$q = trim(pz_in('q'));
	if ($is_post) {
		$n = 0;
		foreach ((array)@$_POST['ru'] as $id => $v) {
			$id = (int)$id; $ru = trim(pz::in($id, (array)$_POST['ru'])); $en = trim(pz::in($id, (array)@$_POST['en']));
			$sk = isset($_POST['skip'][$id]) ? 1 : 0;
			db::query("update nz_tr set ru = '".db::esc(mb_substr($ru, 0, 2000))."', en = '".db::esc(mb_substr($en, 0, 2000))."', skip = '$sk' where id = '$id'");
			$n++;
		}
		if (@$_POST['add_kz'] !== null && trim(pz_in('add_kz')) !== '') {
			db::query("insert into nz_tr (kz, ru, url) values ('".db::esc(mb_substr(trim(pz_in('add_kz')), 0, 500))."', '".db::esc(trim(pz_in('add_ru')))."', 'қолмен') on duplicate key update ru = values(ru), skip = 0");
		}
		pz_flash('Сақталды'); go('translate.php?f='.$f.($q !== '' ? '&q='.rawurlencode($q) : ''));
	}
	$w = $f == 'new' ? "skip = 0 and (ru is null or ru = '')" : ($f == 'skip' ? 'skip = 1' : '1');
	if ($q !== '') $w .= " and (kz like '%".db::esc($q)."%' or ru like '%".db::esc($q)."%')";
	$list = pz::rows("select * from nz_tr where $w order by seen desc, id desc limit 200");
	$cnt = pz::n("select count(*) from nz_tr where skip = 0 and (ru is null or ru = '')");
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Аудармалар</h1>
	<?=pz_tabs('translate')?>
	<?=pz_flash()?>
	<p class="pa_mut">Сайт орысша ашылғанда аудармасы жоқ қазақша мәтін осында өзі түседі: курс атауы, бизнес сипаттамасы, бонус т.б. Орысшасын жазып сақтасаңыз, сайтта бірден орысша шығады. Аудару керек емес мәтінді (мысалы, адамның аты) «Аудармау» деп белгілеңіз.</p>
	<div class="pa_tabs pa_tabs_s">
		<a class="<?=($f == 'new' ? 'on' : '')?>" href="?f=new">Аударылмаған · <?=$cnt?></a>
		<a class="<?=($f == 'all' ? 'on' : '')?>" href="?f=all">Барлығы</a>
		<a class="<?=($f == 'skip' ? 'on' : '')?>" href="?f=skip">Аударылмайтындар</a>
	</div>
	<form method="get" class="pa_search"><input type="hidden" name="f" value="<?=e($f)?>"><input type="search" name="q" value="<?=e($q)?>" placeholder="Мәтін бойынша іздеу" aria-label="Іздеу"></form>
	<form method="post" class="pa_card pa_tr">
		<?php foreach ($list as $r): ?>
			<div class="pa_tr_r">
				<div class="pa_tr_kz"><!--nzraw--><b><?=e($r['kz'])?></b><!--/nzraw--><small><?=e($r['url'])?></small></div>
				<input name="ru[<?=(int)$r['id']?>]" value="<?=e($r['ru'])?>" placeholder="Орысша" aria-label="Орысша" lang="ru">
				<label class="pa_chk"><input type="checkbox" name="skip[<?=(int)$r['id']?>]" value="1" <?=($r['skip'] ? 'checked' : '')?>> Аудармау</label>
				<input type="hidden" name="en[<?=(int)$r['id']?>]" value="<?=e($r['en'])?>">
			</div>
		<?php endforeach ?>
		<?php if (!$list): ?><p class="pa_mut"><?=($f == 'new' ? 'Барлығы аударылған. Сайт орысша ашылғанда жаңа мәтін шықса, осында түседі' : 'Ештеңе табылмады')?></p><?php endif ?>
		<details class="pa_ru"><summary>Мәтінді қолмен қосу</summary>
			<label class="pa_fl">Қазақша (сайттағыдай дәл)<input name="add_kz" maxlength="500"></label>
			<label class="pa_fl">Орысша<input name="add_ru"></label>
		</details>
		<div class="pa_up_a"><button class="pa_btn">Сақтау</button></div>
	</form>
</div>
<?php include "../block/footer.php"; ?>
