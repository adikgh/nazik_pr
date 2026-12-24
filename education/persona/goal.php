<?php // Клуб мақсаты (бас бет пен паспортта ортақ) ?>
<div class="pz_card pz_goal">
	<span class="pz_k">Клубтың осы айғы мақсаты</span>
	<div class="pz_goal_r">
		<b><?=$goal['percent']?>%</b>
		<span>/ <?=$goal['target']?>% орташа қатысу</span>
	</div>
	<div class="pz_bar"><i style="width:<?=min(100, $goal['target'] ? round($goal['percent'] / $goal['target'] * 100) : 0)?>%"></i></div>
	<?php if ($goal['prize']): ?><p class="pz_p">Мақсатқа жетсек: <b><?=e($goal['prize'])?></b></p><?php endif ?>
	<?php if (!$goal['past']): ?><p class="pz_p pz_mut">Осы айдың алғашқы кездесуінен кейін есептеледі</p><?php endif ?>
</div>
