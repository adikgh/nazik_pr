<?php include __DIR__."/../../block/nz_nav.php"; ?>

<div class="app nz_app">

	<?php if ($site_set['header']): ?>
		<div class="uhead">
			<?php if (@$site_set['utop_bk']): ?>
				<a class="uhead_lb clc_back" <?=($site_set['utop_bk']!=' '?'href="/education/'.$site_set['utop_bk'].'"':'')?>>
					<i class="fal fa-long-arrow-left"></i>
				</a>
			<?php endif ?>
			<h4 class="uhead_c"><?=$site_set['utop_nm']?></h4>
			<a href="/education/acc/">
				<div class="cuser_i">
					<div class="lazy_img" data-src="/assets/uploads/users/<?=$user['img']?>"><?=($user['img']?'':'<i class="fal fa-user"></i>')?></div>
				</div>
			</a>
		</div>
	<?php endif ?>
