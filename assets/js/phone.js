// Нәзік Persona: телефон маскасы. Барлық нөмір бір түрде: 8 7XX XXX XX XX
(function () {
	function digits(v) {
		var d = String(v || '').replace(/\D/g, '');
		if (d.length === 11 && (d[0] === '7' || d[0] === '8')) d = '8' + d.slice(1);
		else if (d.length === 10 && d[0] === '7') d = '8' + d;
		else if (d[0] === '7') d = '8' + d.slice(1);
		else if (d && d[0] !== '8') d = '8' + d;
		return d.slice(0, 11);
	}
	function fmt(d) {
		if (!d) return '';
		var p = [d.slice(0, 1), d.slice(1, 4), d.slice(4, 7), d.slice(7, 9), d.slice(9, 11)];
		return p.filter(Boolean).join(' ');
	}
	function apply(inp, keepEnd) {
		var raw = inp.value, pos = inp.selectionStart, before = raw.slice(0, pos).replace(/\D/g, '').length;
		var f = fmt(digits(raw));
		if (f === raw) return;
		inp.value = f;
		if (keepEnd || document.activeElement !== inp) return;
		var n = 0, i = 0;
		while (i < f.length && n < before) { if (/\d/.test(f[i])) n++; i++; }
		try { inp.setSelectionRange(i, i); } catch (e) {}
	}
	function bind(inp) {
		if (inp.dataset.nzph) return;
		inp.dataset.nzph = 1;
		inp.setAttribute('inputmode', 'tel');
		inp.setAttribute('maxlength', '15');
		if (!inp.placeholder || /7701|\(___\)/.test(inp.placeholder)) inp.placeholder = '8 7__ ___ __ __';
		inp.addEventListener('input', function () { apply(inp); });
		inp.addEventListener('paste', function () { setTimeout(function () { apply(inp, true); }, 0); });
		if (inp.value) apply(inp, true);
	}
	function scan(root) {
		(root || document).querySelectorAll('input[name=phone], input[name=whatsapp], input[data-phone]').forEach(function (i) {
			if (i.type !== 'hidden') bind(i);
		});
	}
	window.nzPhone = { digits: digits, fmt: fmt, scan: scan };
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { scan(); });
	else scan();
})();
