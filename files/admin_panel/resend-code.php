<?php
include("admin-session-header.php");
include_once("../library/abc_functions.php");

$mobileno = preg_replace('/\D+/', '', (string)($_REQUEST["mn"] ?? ''));
if (strlen($mobileno) !== 10) {
    http_response_code(400);
    exit('Invalid mobile number.');
}

$otp = (string)random_int(10000, 99999);
$_SESSION['agent_customer_otp'] = password_hash($otp, PASSWORD_DEFAULT);
$_SESSION['agent_customer_otp_exp'] = time() + 600;
sendsms("Your mobile verification code is $otp - FinFriend", $mobileno, "");
