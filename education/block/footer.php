<!-- body end -->
</div>

	<?php if ($site_set['footer'] == true): ?>
		<footer class="footer">
			<div class="bl_c">
				<div class="footer_b">
					<div class="footer_bl">© <?=date("Y")?> «<?=$site['name']?>»</div>
					<div class="footer_br">
					</div>
				</div>
			</div>
		</footer>
	<?php endif ?>
	
	<!-- main js -->
	<?php foreach ($sjs as $i): ?> <script src="/assets/js/<?=$i?>.js?v=<?=$ver?>"></script> <?php endforeach ?>
	<?php foreach ($js as $i): ?> <script src="/assets/js/<?=$i?>.js?v=<?=$ver?>"></script> <?php endforeach ?>
		
</body>
</html>

	<?php include __DIR__."/modal.php"; ?>