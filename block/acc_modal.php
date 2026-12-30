<?php // Аккаунт терезелері: «Менің аккаунтым» және «Телефон номерім» (админ мен кабинетке ортақ) ?>
<div class="acc_pop" id="accEdit" hidden>
	<div class="acc_pop_bg" data-acc-close></div>
	<form class="acc_pop_c" id="accEditForm" enctype="multipart/form-data" autocomplete="off">
		<div class="acc_pop_h"><h5>Менің аккаунтым</h5><button type="button" class="acc_x" data-acc-close aria-label="Жабу"><i class="fal fa-times"></i></button></div>
		<label class="acc_ph">
			<span class="acc_av" id="accAv" <?=(!empty($user['img'])?'style="background-image:url(/assets/uploads/users/'.e($user['img']).')"':'')?>><?php if (empty($user['img'])): ?><i class="fal fa-camera"></i><?php endif ?></span>
			<span>Фотоны ауыстыру</span>
			<input type="file" name="img" accept="image/jpeg,image/png,image/webp" data-shrink="1200" hidden>
		</label>
		<label class="acc_f">Есіміңіз<input name="name" value="<?=e($user['name'])?>" required maxlength="60"></label>
		<label class="acc_f">Тегіңіз<input name="surname" value="<?=e($user['surname'])?>" maxlength="60"></label>
		<label class="acc_f">Жаңа құпия сөз<input type="password" name="pass" minlength="8" placeholder="Өзгертпесеңіз, бос қалдырыңыз" autocomplete="new-password"></label>
		<button class="acc_btn" type="submit">Сақтау</button>
	</form>
</div>
<div class="acc_pop" id="accPhone" hidden>
	<div class="acc_pop_bg" data-acc-close></div>
	<form class="acc_pop_c" id="accPhoneForm" autocomplete="off">
		<div class="acc_pop_h"><h5>Телефон номерім</h5><button type="button" class="acc_x" data-acc-close aria-label="Жабу"><i class="fal fa-times"></i></button></div>
		<p class="acc_note">Қазіргі нөміріңіз: <b class="nz_num"><?=e(pz::phone_view($user['phone']))?></b></p>
		<label class="acc_f">Жаңа нөмір<input name="phone" type="tel" required placeholder="8 7__ ___ __ __"></label>
		<label class="acc_f">Құпия сөзіңіз<input name="pass" type="password" required autocomplete="current-password"></label>
		<button class="acc_btn" type="submit">Сақтау</button>
	</form>
</div>
<div class="acc_toast" id="accToast" hidden></div>
