<!-- css -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,600&family=Inter:wght@300;400;500;600;700&family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" />
<link rel="stylesheet" href="/assets/pl/fontawesome/css/all.min.css" />
<?php if ($site_set['swiper']): ?> <link rel="stylesheet" href="/assets/pl/swiper-bundle.min.css" /> <?php endif ?>
<?php if ($site_set['plyr']): ?> <link rel="stylesheet" href="/assets/pl/plyr.css" /> <?php endif ?>

<!-- main css -->
<?php foreach ($scss as $i): ?> <link rel="stylesheet" type="text/css" href="/assets/css/<?=$i?>.css?v=<?=$ver?>" /> <?php endforeach ?>
<?php foreach ($css as $i): ?> <link rel="stylesheet" type="text/css" href="/assets/css/<?=$i?>.css?v=<?=$ver?>" /> <?php endforeach ?>
<link rel="stylesheet" href="/assets/css/nz.css?v=<?=$ver?>" />
<link rel="manifest" href="/manifest.webmanifest" />
<meta name="robots" content="noindex, nofollow" />
<meta name="theme-color" content="#160A0B" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
<meta name="apple-mobile-web-app-title" content="Nazik Persona" />
<link rel="apple-touch-icon" href="/assets/img/pwa-180.png" />

<!-- js -->
<script src="/assets/pl/jquery.min.js"></script>
<script src="/assets/pl/jquery.lazy.min.js"></script>
<script src="/assets/pl/jquery.lazy.plugins.min.js"></script>
<script src="/assets/pl/jquery.mask.min.js"></script>
<script src="/assets/js/fun.js?v=<?=$ver?>"></script>
<script src="/assets/js/phone.js?v=<?=$ver?>" defer></script>
<?php if ($site_set['swiper']): ?> <script src="/assets/pl/swiper-bundle.min.js"></script> <?php endif ?>
<?php if ($site_set['plyr']): ?> <script src="/assets/pl/plyr.polyfilled.js"></script> <?php endif ?>
<?php if ($site_set['aos']): ?> <script src="/assets/pl/aos.js"></script> <?php endif ?>
<?php if ($site_set['autosize']): ?> <script src="/assets/pl/autosize.min.js"></script> <?php endif ?>