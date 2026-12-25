<?php
require_once __DIR__ . '/../library/databaseclass.php';
require_once __DIR__ . '/../library/password_reset_helper.php';
$db = new DatabaseClass();
ff_render_reset_password_page('partner', $db);
