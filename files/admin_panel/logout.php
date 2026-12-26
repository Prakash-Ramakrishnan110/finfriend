<?php
require_once("../library/security_helper.php");
ff_destroy_web_session();
header("Location: ../index.php?logged_out=1");
exit();
