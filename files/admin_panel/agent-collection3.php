<?php include("admin-session-header.php"); ?>
<?php

include("../library/dbconnect.php");

$aid = $_REQUEST["aid"];

//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");
	
	$sql = "update `loan_collection` set collection_status='collected', collection_by = '$utype', collection_by_id = '$uid', collection_date = '$d', collection_time = '$t' WHERE collection_status = 'paid' and md5(loan_paid_by_id) = '$aid' and loan_paid_by = 'agent'";
	
	$db_class->updatequery($sql);


			header("Location: agent-collection.php?status=Amount Received! ");

?>