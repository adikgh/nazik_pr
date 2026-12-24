<?php include "inc.php";
	// Бет құрастырғыш (ТЗ 4.4): блоктар, ретін ауыстыру, өшіру, «Кім көрді» есебі
	pz::ensure();
	$id = (int)@$_GET['id'];
	$p = pz::row("select * from pz_page where id = '$id'");
	if (!$p) go('pages.php');
	$blocks = json_decode($p['blocks'], true) ?: [];
	$TYPES = ['title' => 'Тақырып', 'text' => 'Мәтін', 'quote' => 'Дәйексөз', 'image' => 'Сурет', 'button' => 'Батырма-сілтеме', 'lesson' => 'Сабақ (видео)'];
	$dir = pz::upload_dir().'/pages';

	if ($is_post) {
		$a = @$_POST['a'];
		if ($a == 'del') {
			foreach ($blocks as $b) if (!empty($b['img']) && preg_match('~^[\w.-]+$~', $b['img'])) { @unlink($dir.'/'.$b['img']); gd::remove('pages/'.$b['img']); }
			db::query("delete from pz_page where id = '$id'"); db::query("delete from pz_page_open where page_id = '$id'");
			pz_flash('Бет өшірілді'); go('pages.php');
		}
		// 1) барлық өрісті сақтау
		$t = mb_substr(trim(pz_in('title')), 0, 60); if ($t === '') $t = $p['title'];
		$ic = in_array(pz_in('icon'), pz::ICONS) ? pz_in('icon') : $p['icon'];
		$in = (array)@$_POST['b']; $bad = 0; $new = [];
		foreach ($blocks as $i => $b) {
			$f = isset($in[$i]) ? $in[$i] : [];
			$g = function ($k, $max) use ($f) { return mb_substr(trim(pz::in($k, $f)), 0, $max); };
			if (in_array($b['type'], ['title', 'text', 'quote'])) $b['text'] = $g('text', $b['type'] == 'title' ? 200 : 4000);
			if ($b['type'] == 'quote') $b['author'] = $g('author', 120);
			if ($b['type'] == 'image') {
				$b['caption'] = $g('caption', 200);
				if (!empty($_FILES['img']['tmp_name'][$i]) && $_FILES['img']['error'][$i] === UPLOAD_ERR_OK) {
					$fn = pz::save_upload($_FILES['img']['tmp_name'][$i], $dir, 'pg'.$id, 1600);
					if ($fn) { if (!empty($b['img']) && preg_match('~^[\w.-]+$~', $b['img'])) { @unlink($dir.'/'.$b['img']); gd::remove('pages/'.$b['img']); } $b['img'] = $fn; gd::push('pages/'.$fn, $dir.'/'.$fn, 'Беттер'); } else pz_flash('Сурет қабылданбады (JPG, PNG немесе WEBP)');
				}
			}
			if (in_array($b['type'], ['button', 'lesson'])) {
				$b['label'] = $g('label', 120);
				$raw = $g('url', 500); $u = pz::link_url($raw);
				if ($raw !== '' && $u === '') $bad++;
				if ($b['type'] == 'lesson' && $u !== '' && strpos($u, 'https://') !== 0) { $u = ''; $bad++; }
				$b['url'] = $u;
				if ($b['type'] == 'lesson') $b['note'] = $g('note', 120);
			}
			$new[] = $b;
		}
		$blocks = $new;
		// 2) әрекет: блок қосу / жылжыту / өшіру
		$op = (string)@$_POST['op'];
		if (preg_match('~^(up|down|rm):(\d+)$~', $op, $m)) {
			$i = (int)$m[2];
			if ($m[1] == 'up' && $i > 0) { $x = $blocks[$i - 1]; $blocks[$i - 1] = $blocks[$i]; $blocks[$i] = $x; }
			if ($m[1] == 'down' && $i < count($blocks) - 1) { $x = $blocks[$i + 1]; $blocks[$i + 1] = $blocks[$i]; $blocks[$i] = $x; }
			if ($m[1] == 'rm' && isset($blocks[$i])) { if (!empty($blocks[$i]['img']) && preg_match('~^[\w.-]+$~', $blocks[$i]['img'])) { @unlink($dir.'/'.$blocks[$i]['img']); gd::remove('pages/'.$blocks[$i]['img']); } array_splice($blocks, $i, 1); }
		}
		if (preg_match('~^add:(\w+)$~', $op, $m) && isset($TYPES[$m[1]])) $blocks[] = ['type' => $m[1], 'key' => bin2hex(random_bytes(4))];
		foreach ($blocks as &$b) if (empty($b['key'])) $b['key'] = bin2hex(random_bytes(4)); unset($b);
		db::query("update pz_page set title = '".db::esc($t)."', icon = '$ic', blocks = '".db::esc(json_encode(array_values($blocks), JSON_UNESCAPED_UNICODE))."' where id = '$id'");
		if ($bad) pz_flash('Қауіпті немесе қате сілтеме сақталмады. Тек https://, tel: немесе mailto: болады (сабаққа тек https://)');
		elseif (!isset($_SESSION['pz_flash'])) pz_flash('Сақталды');
		go('page.php?id='.$id.(strpos($op, 'add:') === 0 ? '#b'.(count($blocks) - 1) : ''));
	}

	// «Кім көрді»: әр сабақ пен батырма бойынша (кураторлар есепке кірмейді)
	$mem = pz::members();
	$seen = []; foreach (pz::rows("select o.bkey, u.id, u.name, u.surname, u.img from pz_page_open o join user u on u.id = o.user_id where o.page_id = '$id' and u.`right` is null order by o.at") as $r) $seen[$r['bkey']][] = $r;
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<a class="pa_back" href="pages.php"><i class="fal fa-long-arrow-left"></i> Беттер</a>
	<div class="pa_head"><h1 class="pa_h"><?=e($p['title'])?></h1><a class="pa_btn pa_btn_l" target="_blank" href="/education/persona/page.php?id=<?=$id?>">Резидент көзімен</a></div>
	<?=pz_flash()?>
	<form method="post" enctype="multipart/form-data" id="pgForm">
		<div class="pa_card pa_form">
			<label>Бет атауы (мәзірде)<input name="title" required maxlength="60" value="<?=e($p['title'])?>"></label>
			<div class="w pa_fl">Белгішесі
				<div class="pa_icons"><?php foreach (pz::ICONS as $ic): ?><label><input type="radio" name="icon" value="<?=$ic?>" <?=($p['icon'] == $ic ? 'checked' : '')?>><i class="fal <?=$ic?>"></i></label><?php endforeach ?></div>
			</div>
		</div>

		<h3>Блоктар</h3>
		<?php foreach ($blocks as $i => $b): $ty = $b['type']; ?>
			<div class="pa_blk" id="b<?=$i?>">
				<div class="pa_blk_h"><b><?=e($TYPES[$ty] ?? $ty)?></b>
					<button name="op" value="up:<?=$i?>" title="Жоғары" aria-label="Жоғары" <?=($i ? '' : 'disabled')?>><i class="fal fa-arrow-up"></i></button>
					<button name="op" value="down:<?=$i?>" title="Төмен" aria-label="Төмен" <?=($i < count($blocks) - 1 ? '' : 'disabled')?>><i class="fal fa-arrow-down"></i></button>
					<button name="op" value="rm:<?=$i?>" title="Өшіру" aria-label="Өшіру" data-rm><i class="fal fa-trash-alt"></i></button>
				</div>
				<div class="pa_form">
					<?php if ($ty == 'title'): ?><label class="w">Мәтін<input name="b[<?=$i?>][text]" maxlength="200" value="<?=e(@$b['text'])?>"></label><?php endif ?>
					<?php if ($ty == 'text'): ?><label class="w">Мәтін<textarea name="b[<?=$i?>][text]" rows="5"><?=e(@$b['text'])?></textarea></label><?php endif ?>
					<?php if ($ty == 'quote'): ?><label class="w">Дәйексөз<textarea name="b[<?=$i?>][text]" rows="3"><?=e(@$b['text'])?></textarea></label><label class="w">Авторы<input name="b[<?=$i?>][author]" value="<?=e(@$b['author'])?>"></label><?php endif ?>
					<?php if ($ty == 'image'): ?>
						<?php if (!empty($b['img'])): ?><img class="w" src="/education/persona/photo.php?f=pages/<?=rawurlencode($b['img'])?>" alt="" style="max-width:260px;border-radius:10px"><?php endif ?>
						<label class="w">Сурет<input type="file" name="img[<?=$i?>]" accept="image/jpeg,image/png,image/webp"></label>
						<label class="w">Астындағы жазу<input name="b[<?=$i?>][caption]" maxlength="200" value="<?=e(@$b['caption'])?>"></label>
					<?php endif ?>
					<?php if ($ty == 'button' || $ty == 'lesson'): ?>
						<label><?=($ty == 'lesson' ? 'Сабақ атауы' : 'Батырма мәтіні')?><input name="b[<?=$i?>][label]" maxlength="120" value="<?=e(@$b['label'])?>"></label>
						<label><?=($ty == 'lesson' ? 'Видео сілтемесі (https://, мысалы YouTube unlisted)' : 'Сілтеме (https://, tel: немесе mailto:)')?><input name="b[<?=$i?>][url]" maxlength="500" value="<?=e(@$b['url'])?>" placeholder="https://"></label>
						<?php if ($ty == 'lesson'): ?><label class="w">Қысқа жазу<input name="b[<?=$i?>][note]" maxlength="120" value="<?=e(@$b['note'])?>" placeholder="12 мин · спикер"></label><?php endif ?>
						<?php $who = isset($seen[$b['key']]) ? $seen[$b['key']] : []; ?>
						<div class="w pa_mut" style="margin:0">Кім көрді: <b><?=count($who)?> / <?=$mem?></b> · <?=($mem ? round(count($who) * 100 / $mem) : 0)?>%<?php if ($who): ?> — <?=implode(', ', array_map(function ($r) { return pz::name($r); }, $who))?><?php endif ?></div>
					<?php endif ?>
				</div>
			</div>
		<?php endforeach ?>
		<?php if (!count($blocks)): ?><p class="pa_mut">Әзірге блок жоқ. Төменнен қосыңыз</p><?php endif ?>

		<div class="pa_card">
			<div class="pa_acts">
				<?php foreach ($TYPES as $k => $v): ?><button class="pa_btn pa_btn_l pa_btn_s" name="op" value="add:<?=$k?>"><i class="fal fa-plus"></i> <?=$v?></button><?php endforeach ?>
			</div>
		</div>
		<button class="pa_btn">Сақтау</button>
	</form>
	<p class="pa_mut" style="margin-top:16px">«Кім көрді» сабақ пен сілтемені ашқан резиденттерді көрсетеді (бір адам бір рет). Видеоны соңына дейін көргенін емес, ашқанын ғана көрсетеді</p>
	<div class="pa_card pa_danger" style="margin-top:16px">
		<span>Бетті суреттерімен бірге өшіру</span>
		<form method="post" data-confirm="«<?=e($p['title'])?>» беті суреттерімен бірге өшірілсін бе?" data-yes="Өшіру"><input type="hidden" name="a" value="del"><button class="pa_btn pa_btn_r">Бетті өшіру</button></form>
	</div>
</div>
<script>
document.querySelectorAll('[data-rm]').forEach(function (b) {
	b.addEventListener('click', function (e) { if (!b.dataset.ok) { e.preventDefault(); b.dataset.ok = 1; b.style.color = '#B0413A'; b.title = 'Растау үшін тағы басыңыз'; setTimeout(function () { delete b.dataset.ok; b.style.color = ''; }, 3000); } });
});
</script>
<?php include "../block/footer.php"; ?>
