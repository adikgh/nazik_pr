// Нәзік Persona: ортақ мінез-құлық (файл таңдау, растау терезесі, мәзір)
(function () {
	var T = window.NZ_T || {};
	function t(s) { return T[s] || s; }

	// Файл таңдау: браузердің шикі батырмасының орнына
	function wrapFile(inp) {
		if (inp.dataset.nzf || inp.hasAttribute('data-drop') || inp.closest('.acc_pop') || inp.classList.contains('dsp_n') || inp.hidden) return;
		inp.dataset.nzf = 1;
		var w = document.createElement(inp.closest('label') ? 'span' : 'label'); w.className = 'nz_file';
		var b = document.createElement('span'); b.className = 'nz_file_b';
		b.innerHTML = '<i class="fal ' + (/video/.test(inp.accept || '') ? 'fa-video' : (/image/.test(inp.accept || '') ? 'fa-image' : 'fa-paperclip')) + '"></i>';
		b.appendChild(document.createTextNode(inp.multiple ? t('Фото таңдау') : t('Файл таңдау')));
		var n = document.createElement('span'); n.className = 'nz_file_n'; n.textContent = t('Ештеңе таңдалмады');
		inp.parentNode.insertBefore(w, inp); w.appendChild(inp); w.appendChild(b); w.appendChild(n);
		inp.addEventListener('change', function () {
			var c = inp.files ? inp.files.length : 0;
			n.textContent = !c ? t('Ештеңе таңдалмады') : (c === 1 ? inp.files[0].name : c + ' ' + t('файл таңдалды'));
		});
	}
	document.querySelectorAll('input[type=file]').forEach(wrapFile);

	// Растау терезесі: <form data-confirm="..."> немесе <button data-confirm="...">
	var dlg = document.createElement('div'); dlg.className = 'nz_dlg'; dlg.hidden = true;
	dlg.innerHTML = '<div class="nz_dlg_b" role="alertdialog" aria-modal="true"><p></p><div class="nz_dlg_a"><button type="button" class="nz_btn nz_btn_l" data-no></button><button type="button" class="nz_btn nz_btn_r" data-yes></button></div></div>';
	document.body.appendChild(dlg);
	dlg.querySelector('[data-no]').textContent = t('Болдырмау');
	var pending = null;
	function ask(msg, yes, cb) {
		dlg.querySelector('p').textContent = msg; dlg.querySelector('[data-yes]').textContent = yes || t('Өшіру');
		pending = cb; dlg.hidden = false; dlg.querySelector('[data-no]').focus();
	}
	dlg.addEventListener('click', function (e) {
		if (e.target === dlg || e.target.closest('[data-no]')) { dlg.hidden = true; pending = null; }
		if (e.target.closest('[data-yes]')) { dlg.hidden = true; var c = pending; pending = null; if (c) c(); }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dlg.hidden) { dlg.hidden = true; pending = null; } });
	document.addEventListener('submit', function (e) {
		var f = e.target; if (!f.dataset || !f.dataset.confirm || f.dataset.ok) return;
		e.preventDefault();
		ask(f.dataset.confirm, f.dataset.yes, function () { f.dataset.ok = 1; if (f.requestSubmit) f.requestSubmit(); else f.submit(); });
	}, true);
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a[data-confirm]'); if (!a) return;
		e.preventDefault(); ask(a.dataset.confirm, a.dataset.yes, function () { location.href = a.href; });
	});

	// Мәзір: «Тағы» батырмасы аккаунт мәзірін ашады; сырт басса жабылады
	document.addEventListener('click', function (e) {
		var me = document.querySelector('.nz_me');
		if (e.target.closest('[data-nzmore]')) { if (me) { me.open = !me.open; window.scrollTo({ top: 0, behavior: 'smooth' }); } return; }
		if (me && me.open && !e.target.closest('.nz_me')) me.open = false;
		if (e.target.closest('.nz_menu [data-acc]') && me) me.open = false;
	});

	// Көшіру батырмалары: <button data-copy="мәтін">
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-copy]'); if (!b) return;
		e.preventDefault();
		var txt = b.getAttribute('data-copy'), old = b.textContent;
		function done() { b.textContent = t('Көшірілді'); setTimeout(function () { b.textContent = old; }, 1500); }
		if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(txt).then(done);
		else { var ta = document.createElement('textarea'); ta.value = txt; ta.style.position = 'fixed'; ta.style.opacity = 0; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); } catch (x) {} ta.remove(); done(); }
	});

	// Сурет жүктегенде браузерде кішірейту (ТЗ 4.1): <input type=file data-shrink="1600">
	document.querySelectorAll('input[type=file][data-shrink]').forEach(function (inp) {
		var max = +inp.dataset.shrink || 1600, form = inp.form; if (!form || !window.DataTransfer) return;
		form.addEventListener('submit', function (e) {
			if (form.dataset.shrunk || !inp.files.length) return;
			e.preventDefault();
			var files = Array.prototype.slice.call(inp.files), dt = new DataTransfer(), left = files.length;
			files.forEach(function (f) {
				var img = new Image(), url = URL.createObjectURL(f);
				img.onload = function () {
					var k = Math.min(1, max / Math.max(img.width, img.height));
					if (k >= 1) { dt.items.add(f); return fin(); }
					var c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
					c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
					c.toBlob(function (b) { dt.items.add(new File([b], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })); fin(); }, 'image/jpeg', 0.86);
				};
				img.onerror = function () { dt.items.add(f); fin(); };
				img.src = url;
			});
			function fin() { if (--left) return; inp.files = dt.files; form.dataset.shrunk = 1; if (form.requestSubmit) form.requestSubmit(); else form.submit(); }
		});
	});
	// Сүйреп әкелетін аймақ: <label class="pa_drop"><input type=file data-drop>...</label>
	document.querySelectorAll('input[type=file][data-drop]').forEach(function (inp) {
		var z = inp.closest('.pa_drop'); if (!z) return;
		var b = z.querySelector('b'), sp = z.querySelector('span'), b0 = b ? b.textContent : '', s0 = sp ? sp.textContent : '';
		var pv = z.parentNode.querySelector('.pa_drop_pv');
		function show() {
			var fs = Array.prototype.slice.call(inp.files || []);
			z.classList.toggle('on', fs.length > 0);
			if (!fs.length) { if (b) b.textContent = b0; if (sp) sp.textContent = s0; if (pv) { pv.hidden = true; pv.innerHTML = ''; } return; }
			var mb = fs.reduce(function (a, f) { return a + f.size; }, 0) / 1048576;
			if (b) b.textContent = fs.length === 1 ? fs[0].name : fs.length + ' ' + t('файл таңдалды');
			if (sp) sp.textContent = mb.toFixed(mb < 10 ? 1 : 0) + ' МБ · ' + t('басқасын таңдау үшін басыңыз');
			if (pv) {
				pv.innerHTML = ''; pv.hidden = false;
				fs.slice(0, 24).forEach(function (f) { if (!/^image\//.test(f.type)) return; var im = document.createElement('img'); im.alt = ''; im.src = URL.createObjectURL(f); pv.appendChild(im); });
				if (!pv.children.length) pv.hidden = true;
			}
		}
		inp.addEventListener('change', function () { if (inp.form) delete inp.form.dataset.shrunk; show(); });
		['dragenter', 'dragover'].forEach(function (ev) { z.addEventListener(ev, function (e) { e.preventDefault(); z.classList.add('drag'); }); });
		['dragleave', 'drop'].forEach(function (ev) { z.addEventListener(ev, function (e) { e.preventDefault(); z.classList.remove('drag'); }); });
		z.addEventListener('drop', function (e) {
			var fl = e.dataTransfer && e.dataTransfer.files; if (!fl || !fl.length) return;
			try { inp.files = fl; } catch (x) { return; }
			show();
		});
	});
})();
