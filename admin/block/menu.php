<?php include __DIR__."/../../block/nz_nav.php"; ?>

<!-- body start -->
<div class="app nz_app">

	<?php if ($site_set['utop']): ?>
		<div class="uhead">
			<?php if ($site_set['utop_bk']): ?> <a class="uhead_lb" href="/admin/<?=$site_set['utop_bk']?>"><i class="fal fa-long-arrow-left"></i></a> <?php endif ?>
			<h4 class="uhead_c"><?=$site_set['utop_nm']?></h4>
		</div>
	<?php endif ?>