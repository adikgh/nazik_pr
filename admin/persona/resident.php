<?php include "inc.php";
	$id = (int)@$_GET['id'];
	$u = pz::row("select * from user where id = '$id' and `right` is null");
	if (!$u) go('/admin/persona/residents.php');

	if ($is_post && @$_POST['a'] == 'save') {
		$f = [];
		foreach (['name' => 100, 'surname' => 100, 'business' => 255, 'sector' => 100, 'offer' => 1000, 'seeking' => 1000, 'perk' => 1000, 'instagram' => 100, 'whatsapp' => 30, 'featured_note' => 500] as $k => $max)
			$f[] = "`$k` = '".db::esc(mb_substr(trim(pz_in($k)), 0, $max))."'";
		$feat = !empty($_POST['featured']) ? 1 : 0;
		if ($feat) db::query("update user set featured = null where featured = 1");
		$f[] = "featured = ".($feat ? 1 : 'null');
		$f[] = "in_catalog = ".(!empty($_POST['in_catalog']) ? 1 : 0);
		if (!empty($_POST['confirmed_reset'])) { $f[] = "confirmed = null"; db::query("delete from pz_setting where k = 'fix_$id'"); }
		if (!empty($_FILES['img']['tmp_name']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
			$name = pz::save_upload($_FILES['img']['tmp_name'], dirname(__DIR__, 2).'/assets/uploads/users', 'u'.$id, 800);
			if ($name) $f[] = "img = '".db::esc($name)."'"; else pz_flash('Сурет қабылданбады (JPG/PNG/WEBP керек)');
		}
		db::query("update user set ".implode(', ', $f)." where id = '$id'");
		if (!isset($_SESSION['pz_flash'])) pz_flash('Сақталды');
		go('resident.php?id='.$id);
	}
	$a = pz::attendance($id); $st = pz::stamps($id);
	$fix = pz::row("select v from pz_setting where k = 'fix_$id'");
	$c = !$a['held'] ? '' : ($a['percent'] >= 70 ? 'g' : ($a['percent'] < 40 ? 'r' : ''));
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<a class="pa_back" href="residents.php">← Резиденттер</a>
	<div class="pa_u pa_u_big"><?=pz::av($u, 'pz_av_l')?><span><h1 class="pa_h"><?=pz::name($u)?></h1><small><?=e($u['phone'])?></small></span></div>
	<?=pz_flash()?>
	<div class="pa_kpi">
		<div><b><?=count($st)?></b><span>мөр / <?=$S['season_total']?></span></div>
		<div><b class="pa_pct <?=$c?>"><?=$a['percent']?>%</b><span>қатысу (<?=$a['came']?>/<?=$a['held']?>)</span></div>
		<div><b><?=($u['confirmed'] == 1 ? 'Иә' : ($u['confirmed'] == 2 ? 'Түзету' : '—'))?></b><span>карточка расталуы</span></div>
	</div>
	<?php if ($u['confirmed'] == 2 && $fix): ?><div class="pa_flash">Резидент сұраған түзету: <?=e($fix['v'])?></div><?php endif ?>

	<form method="post" enctype="multipart/form-data" class="pa_card pa_form">
		<input type="hidden" name="a" value="save">
		<label>Аты<input name="name" required value="<?=e($u['name'])?>"></label>
		<label>Тегі<input name="surname" value="<?=e($u['surname'])?>"></label>
		<label class="w">Бизнесі / рөлі<input name="business" value="<?=e($u['business'])?>"></label>
		<label>Сала<input name="sector" value="<?=e($u['sector'])?>" list="sectors"></label>
		<label>Фото<input type="file" name="img" accept="image/jpeg,image/png,image/webp"></label>
		<label>Instagram (логин)<input name="instagram" value="<?=e($u['instagram'])?>"></label>
		<label>WhatsApp<input name="whatsapp" value="<?=e($u['whatsapp'])?>" placeholder="7701..."></label>
		<label class="w">Не ұсына алады<textarea name="offer" rows="3"><?=e($u['offer'])?></textarea></label>
		<label class="w">Нені іздейді<textarea name="seeking" rows="3"><?=e($u['seeking'])?></textarea></label>
		<label class="w">Резиденттерге арнайы ұсыныс (бонус)<textarea name="perk" rows="2"><?=e($u['perk'])?></textarea></label>
		<label class="w ck"><input type="checkbox" name="in_catalog" value="1" <?=($u['in_catalog'] ? 'checked' : '')?>> Каталогта көрсету</label>
		<label class="w ck"><input type="checkbox" name="featured" value="1" <?=($u['featured'] ? 'checked' : '')?>> Апта резиденті (біреу ғана болады)</label>
		<label class="w">Апта резиденті туралы жазба<input name="featured_note" value="<?=e($u['featured_note'])?>"></label>
		<?php if ($u['confirmed']): ?><label class="w ck"><input type="checkbox" name="confirmed_reset" value="1"> Расталуды қайта сұрау (карточка өзгерсе)</label><?php endif ?>
		<button class="pa_btn">Сақтау</button>
	</form>
	<datalist id="sectors"><?php foreach (pz::rows("select distinct sector from user where sector <> '' order by sector") as $s): ?><option value="<?=e($s['sector'])?>"><?php endforeach ?></datalist>

	<?php if (count($st)): ?>
		<div class="pa_card"><h3>Мөрлер</h3>
			<?php foreach ($st as $s): ?><div class="pa_row"><span><?=e(pz::d($s['date']))?></span><b><?=e($s['title'])?></b><small><?=e(pz::KIND[$s['kind']] ?? '')?></small></div><?php endforeach ?>
		</div>
	<?php endif ?>
</div>
<?php include "../block/footer.php"; ?>
