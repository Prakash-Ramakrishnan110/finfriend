<?php
include("admin-session-header.php");
require_once("../library/upload_helper.php");

if (isset($_POST["image"])) {
    echo ff_handle_base64_image_upload((string)$_POST["image"], '../profile/');
}
