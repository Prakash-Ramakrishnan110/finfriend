<?php include("admin-session-header.php");
include("../library/dbconnect.php");

$customer_id = $_REQUEST["customer_id"];

	$sql = "update customer set active_sts = 'deleted' where customer_id = $customer_id";
	
	$db_class->updatequery($sql);
	
	$status = "Customer Deleted ";
	header("Location: customer.php?status=".$status);

?>