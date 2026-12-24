<?php include "config/core.php";

	// / — платформаның кіре берісі. Басты сайт nazik.gprog.kz түбірінде тұр.
	if ($user_id) go(core::home());
	go('/education/sign.php');
