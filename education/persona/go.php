<?php include "inc.php";
	// Беттегі сабақ пен батырманы ашу: «Кім көрді» үшін бір адамға бір жазба (кураторлар есептелмейді)
	pz::ensure();
	$id = (int)@$_GET['p']; $key = preg_replace('~[^a-f0-9]~', '', (string)@$_GET['b']);
	$p = pz::row("select blocks from pz_page where id = '$id'");
	$url = '';
	if ($p) foreach (json_decode($p['blocks'], true) ?: [] as $b) if (@$b['key'] === $key) $url = pz::link_url(@$b['url']);
	if ($url === '') go('/education/persona/');
	if (empty($user_right)) db::query("insert ignore into pz_page_open (page_id, bkey, user_id) values ('$id', '".db::esc($key)."', '".(int)$user_id."')");
	header('Location: '.$url, true, 302); exit;
