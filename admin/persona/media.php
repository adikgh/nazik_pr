<?php include "inc.php";
	if ($is_post) {
		if (@$_POST['a'] == 'add') {
			$url = pz::safe_url(pz_in('url'));
			$kind = isset(pz::MEDIA[pz_in('kind')]) ? pz_in('kind') : 'youtube';
			$uid = (int)@$_POST['user_id'];
			if (!$url || trim(pz_in('title')) === '') pz_flash('Атауы мен https:// сілтеме керек');
			else { db::query("insert into pz_media (kind, title, user_id, url) values ('$kind', '".pz_q('title')."', ".($uid ? "'$uid'" : 'null').", '".db::esc($url)."')"); pz_flash('Қосылды'); }
		}
		if (@$_POST['a'] == 'del') { $id = (int)@$_POST['id']; db::query("delete from pz_media where id = '$id'"); pz_flash('Өшірілді'); }
		go('media.php');
	}
	$list = pz::rows("select m.*, u.name, u.surname, (select count(*) from pz_support s where s.media_id = m.id) sup from pz_media m left join user u on u.id = m.user_id order by m.id desc");
	$res = pz::rows("select id, name, surname from user where `right` is null and locked is null order by name");
?>
<?php include "../block/header.php"; ?>
<div class="pa">
	<h1 class="pa_h">Медиа</h1>
	<?=pz_tabs('media')?>
	<?=pz_flash()?>
	<form method="post" class="pa_card pa_form">
		<input type="hidden" name="a" value="add">
		<label>Түрі<select name="kind"><?php foreach (pz::MEDIA as $k => $v): ?><option value="<?=$k?>"><?=e($v)?></option><?php endforeach ?></select></label>
		<label>Резидент<select name="user_id"><option value="">— клубтың өзі —</option><?php foreach ($res as $r): ?><option value="<?=(int)$r['id']?>"><?=pz::name($r)?></option><?php endforeach ?></select></label>
		<label class="w">Атауы<input name="title" required maxlength="255"></label>
		<label class="w">Сілтеме (https://...)<input name="url" type="url" required></label>
		<button class="pa_btn">Қосу</button>
	</form>
	<div class="pa_card">
		<table class="pa_t pa_t_med">
			<tr><th>Материал</th><th>Резидент</th><th>Қолдау</th><th></th></tr>
			<?php foreach ($list as $m): ?>
				<tr><td><b><?=e($m['title'])?></b><small><?=e(pz::MEDIA[$m['kind']] ?? $m['kind'])?> · <a href="<?=e(pz::safe_url($m['url']))?>" target="_blank" rel="noopener">ашу</a></small></td>
					<td><?=($m['name'] ? pz::name($m) : '—')?></td><td><?=$m['sup']?></td>
					<td class="r"><form method="post" data-confirm="Материал өшірілсін бе?" data-yes="Өшіру"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=(int)$m['id']?>"><button class="pa_del">Өшіру</button></form></td></tr>
			<?php endforeach ?>
		</table>
		<?php if (!count($list)): ?><p class="pa_mut">Әзірге материал жоқ</p><?php endif ?>
	</div>
</div>
<?php include "../block/footer.php"; ?>
