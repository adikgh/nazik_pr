// Аккаунт терезелері: «Менің аккаунтым», «Телефон номерім»
(function () {
	function open(id) { var p = document.getElementById(id); if (!p) return; p.hidden = false; document.documentElement.classList.add('acc_lock'); var f = p.querySelector('input:not([type=file])'); if (f) setTimeout(function () { f.focus() }, 50); }
	function close() { document.querySelectorAll('.acc_pop').forEach(function (p) { p.hidden = true }); document.documentElement.classList.remove('acc_lock'); }
	function toast(t) { var el = document.getElementById('accToast'); if (!el) return; el.textContent = t; el.hidden = false; clearTimeout(el._t); el._t = setTimeout(function () { el.hidden = true }, 3500); }
	document.addEventListener('click', function (e) {
		var a = e.target.closest('[data-acc]');
		if (a) { e.preventDefault(); open(a.getAttribute('data-acc') === 'phone' ? 'accPhone' : 'accEdit'); return; }
		if (e.target.closest('[data-acc-close]')) close();
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
	document.addEventListener('change', function (e) {
		var inp = e.target; if (!inp.matches || !inp.matches('#accEditForm input[name=img]') || !inp.files[0]) return;
		var av = document.getElementById('accAv'); av.innerHTML = '';
		av.style.backgroundImage = 'url(' + URL.createObjectURL(inp.files[0]) + ')';
	});
	document.addEventListener('submit', function (e) {
		var form = e.target, url = form.id === 'accEditForm' ? '/education/acc.php?save' : (form.id === 'accPhoneForm' ? '/education/acc.php?phone' : '');
		if (!url) return;
		e.preventDefault(); var b = form.querySelector('.acc_btn'); b.disabled = true;
		fetch(url, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
			.then(function (r) { return r.json() })
			.then(function (d) { toast(d.msg); if (d.ok) setTimeout(function () { location.reload() }, 700); })
			.catch(function () { toast(nzt('Қате. Қайта көріңіз')) })
			.then(function () { b.disabled = false });
	});
})();
