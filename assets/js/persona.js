// Nazik Persona клубы: резидент әрекеттері
(function ($) {
	var URL = '/education/persona/get.php';
	function toast(t) { if (!t) return; var el = $('<div class="pz_toast"></div>').text(t).appendTo('body'); setTimeout(function () { el.fadeOut(300, function () { el.remove(); }); }, 2600); }
	function post(d, ok) {
		$.post(URL, d, function (r) { if (r && r.ok) ok(r); else toast(r && r.msg ? r.msg : nzt('Қате')); }, 'json').fail(function () { toast(nzt('Байланыс қатесі')); });
	}

	$(document).on('click', '[data-rsvp]', function () {
		var b = $(this); post({ a: 'rsvp', id: b.data('rsvp'), v: b.attr('data-v') }, function () { location.reload(); });
	});

	// Визитка: «Өзім туралы» өзгерту
	$(document).on('click', '[data-about-edit]', function () { var c = $(this).closest('.pz_card'); c.find('.pz_about_f').prop('hidden', false).find('textarea').focus(); c.find('.pz_about_t').prop('hidden', true); });
	$(document).on('click', '[data-about-cancel]', function () { var c = $(this).closest('.pz_card'); c.find('.pz_about_f').prop('hidden', true); c.find('.pz_about_t').prop('hidden', false); });
	$(document).on('click', '[data-about-save]', function () {
		var b = $(this), c = b.closest('.pz_card'); b.prop('disabled', true);
		post({ a: 'about', about: c.find('.pz_about_f textarea').val() }, function (r) { toast(r.msg); setTimeout(function () { location.reload(); }, 600); });
		setTimeout(function () { b.prop('disabled', false); }, 1500);
	});

	// Күнделікті тапсырма: белгі бірден сақталады
	$(document).on('change', '[data-daily]', function () {
		var c = $(this), on = c.prop('checked'), row = c.closest('.pz_dly'), box = c.closest('.pz_daily');
		row.toggleClass('on', on);
		var upd = function () { var all = box.find('[data-daily]').length, n = box.find('[data-daily]:checked').length; box.find('[data-daily-n]').text(n); box.find('[data-daily-bar]').css('width', Math.round(n / all * 100) + '%'); };
		upd(); c.prop('disabled', true);
		$.post(URL, { a: 'daily', id: c.data('daily'), v: on ? 1 : 0 }, function (r) {
			c.prop('disabled', false);
			if (r && r.ok) { toast(r.msg); if (r.pts !== undefined) $('[data-pts]').text(r.pts); }
			else { c.prop('checked', !on); row.toggleClass('on', !on); upd(); toast(r && r.msg ? r.msg : nzt('Қате')); }
		}, 'json').fail(function () { c.prop('disabled', false).prop('checked', !on); row.toggleClass('on', !on); upd(); toast(nzt('Байланыс қатесі')); });
	});

	// Тапсырма: «Орындадым» → қысқа түсініктеме (міндетті емес) → жіберу
	$(document).on('click', '[data-task]', function () {
		var b = $(this), box = b.closest('.pz_task'), f = box.find('.pz_task_f');
		if (f.length && f.prop('hidden')) { f.prop('hidden', false); f.find('textarea').focus(); b.text(nzt('Жіберу')); return; }
		b.prop('disabled', true);
		post({ a: 'task', id: b.data('task'), note: f.find('textarea').val() || '' }, function (r) { toast(r.msg); setTimeout(function () { location.reload(); }, 900); });
		setTimeout(function () { b.prop('disabled', false); }, 1500);
	});
	$(document).on('click', '[data-task-undo]', function () {
		post({ a: 'task_undo', id: $(this).data('task-undo') }, function () { location.reload(); });
	});

	$(document).on('click', '[data-checkin]', function () { $('#pzCode').prop('hidden', false); $('#pzCodeIn').val('').focus(); });
	$(document).on('click', '[data-close]', function () { $(this).closest('.pz_modal').prop('hidden', true); });
	$(document).on('input', '#pzCodeIn', function () { this.value = this.value.replace(/\D/g, '').slice(0, 4); if (this.value.length == 4) $('[data-sendcode]').trigger('click'); });
	$(document).on('click', '[data-sendcode]', function () {
		var b = $(this); if (b.prop('disabled')) return; b.prop('disabled', true);
		$.post(URL, { a: 'checkin', code: $('#pzCodeIn').val() }, function (r) {
			b.prop('disabled', false); toast(r.msg);
			if (r.ok) setTimeout(function () { location.reload(); }, 1200); else $('#pzCodeIn').val('').focus();
		}, 'json').fail(function () { b.prop('disabled', false); toast(nzt('Байланыс қатесі')); });
	});

	$(document).on('click', '[data-met]', function () {
		var b = $(this), v = +b.attr('data-v');
		post({ a: 'contact', id: b.data('met'), v: v }, function (r) {
			b.attr('data-v', v ? 0 : 1).toggleClass('on', !!v);
			if (b.hasClass('pz_btn')) b.toggleClass('pz_btn_done', !!v).toggleClass('pz_btn_l', !v).text(v ? nzt('Таныстым ✓') : nzt('Кездесуде таныстым'));
			toast(r.msg);
		});
	});

	$(document).on('click', '[data-sup]', function () {
		var b = $(this); post({ a: 'support', id: b.data('sup') }, function (r) {
			b.toggleClass('pz_btn_done', r.on).find('i').attr('class', (r.on ? 'fas' : 'fal') + ' fa-heart'); b.find('span').text(r.n);
		});
	});

	$(document).on('click', '[data-confirm]', function () {
		var ok = +$(this).data('confirm'), note = '';
		if (!ok) { note = prompt(nzt('Нені түзету керек?')) || ''; if (!note) return; }
		post({ a: 'confirm', ok: ok, note: note }, function (r) { toast(r.msg); setTimeout(function () { location.reload(); }, 1000); });
	});

	$(document).on('click', '[data-lb]', function (e) {
		e.preventDefault();
		var lb = $('<div class="pz_lb"><img alt=""></div>').appendTo('body');
		lb.find('img').attr('src', this.href); lb.on('click', function () { lb.remove(); });
	});
})(jQuery);
