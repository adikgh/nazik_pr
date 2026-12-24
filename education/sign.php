<?php include "../config/core_edu.php";
	// Кіру беті. Негізгі жол — жеке сілтеме (/r/?t=...). Телефон мен құпия сөз — кураторлар мен сынақ үшін.
	if ($user_id) go(core::home());
	$menu_name = 'sign';
	$site_set['cl_wh'] = 0; $site_set['header'] = false; $site_set['footer'] = false;
	$css = []; $js = [];
?>
<?php include "block/header.php"; ?>
<main class="nz_sign">
	<div class="nz_sign_c">
		<?=nzi::switcher()?>
		<div class="nz_sign_logo">Нәзік Persona</div>
		<p class="nz_sign_lead">Жабық клуб. Куратор жіберген жеке сілтеме арқылы кіріңіз</p>
		<details class="nz_sign_alt">
			<summary>Телефон мен құпия сөз арқылы кіру</summary>
			<form id="nzSign" class="nz_sign_f" autocomplete="on">
				<label>Телефон<input name="phone" type="tel" inputmode="tel" autocomplete="username" required placeholder="8 7__ ___ __ __"></label>
				<label>Құпия сөз<input name="password" type="password" autocomplete="current-password" required></label>
				<p class="nz_sign_err" id="nzSignErr" role="alert" hidden></p>
				<button class="nz_btn" type="submit">Кіру</button>
			</form>
		</details>
		<p class="nz_sign_help">Сілтеме жоғалса, куратордан жаңасын сұраңыз<?php if (!empty($site['whatsapp'])): ?>: <a href="https://wa.me/<?=e($site['whatsapp'])?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?></p>
	</div>
</main>
<script>
document.getElementById('nzSign').addEventListener('submit', function (e) {
	e.preventDefault();
	var f = this, err = document.getElementById('nzSignErr'), b = f.querySelector('button');
	var ph = f.phone.value.replace(/\D/g, ''); if (ph.length === 11 && ph[0] === '7') ph = '8' + ph.slice(1); if (ph.length === 10) ph = '8' + ph;
	var M = { phone: nzt('Бұл нөмір тіркелмеген'), password: nzt('Құпия сөз қате'), locked: nzt('Аккаунт бұғатталған. Куратормен хабарласыңыз'), code: nzt('Бұл аккаунтқа құпия сөз қойылмаған. Жеке сілтемені қолданыңыз') };
	b.disabled = true; err.hidden = true;
	fetch('/education/get.php?phone', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'phone=' + encodeURIComponent(ph) + '&password=' + encodeURIComponent(f.password.value) })
		.then(function (r) { return r.text(); })
		.then(function (t) { t = t.trim(); if (t === 'yes') location.href = '/'; else { err.textContent = M[t] || nzt('Кіру мүмкін болмады. Қайта көріңіз'); err.hidden = false; } })
		.catch(function () { err.textContent = nzt('Байланыс қатесі. Қайта көріңіз'); err.hidden = false; })
		.then(function () { b.disabled = false; });
});
</script>
<?php include "block/footer.php"; ?>
