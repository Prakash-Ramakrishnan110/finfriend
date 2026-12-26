<?php
include("admin-session-header.php");
$cidInt = (int)($_GET['customer_id'] ?? 0);
if ($cidInt > 0) {
    header("Location: view-customer.php?cid=" . md5((string)$cidInt));
    exit();
}
header("Location: customer.php");
exit();
