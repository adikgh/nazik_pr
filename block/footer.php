<!-- body end -->
</div>

	<?php if ($site_set['footer']): ?>
		<footer class="footer">
			<div class="bl_c">
				
				<?php if ($site_set['footer_t']): ?>
					<div class="footer_t">
						<div class="foot_c">
							<ul>
								<li><a href="/#products">Курстар</a></li>
								<li><a href="/cours/">Барлық курстар</a></li>
								<li><a href="/education/">Жеке кабинет</a></li>
							</ul>
						</div>
						<div class="foot_c">
							<ul>
								<li><a href="/a/">Nazik Persona</a></li>
								<li><a href="/all/about/faq/privacy.php">Құпиялылық саясаты</a></li>
								<li><a href="/all/about/faq/offer.php">Ұсыныс шарты (оферта)</a></li>
							</ul>
						</div>
						<div class="footer_tr">
							<a class="footer_tr_phone" href="tel:<?=$site['phone']?>">
								<p><?=$site['phone_view']?></p>
								<div class="footer_tr_phone_act">Қызмет көрсету бөлімі</div>
							</a>
							<div class="footer_tr_s">
								<a href="https://www.instagram.com/<?=$site['instagram']?>" class="footer_tr_si">
									<i class="fab fa-instagram"></i>
								</a>
								<a href="https://wa.me/<?=$site['whatsapp']?>" class="footer_tr_si">
									<i class="fab fa-whatsapp"></i>
								</a>
							</div>
						</div>
					</div>
				<?php endif ?>

				<div class="footer_b">
					<div class="footer_bl">© <?=$site['name']?>, <?=date('Y')?></div>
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

	<?php include "modal.php"; ?>