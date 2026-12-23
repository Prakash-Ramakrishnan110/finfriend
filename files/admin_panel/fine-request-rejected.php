<?php include("admin-session-header.php"); 

$lsid = $_REQUEST["lsid"];

//Get Current time and date
	$cip= $_SERVER['REMOTE_ADDR'];
	$timezone = new DateTimeZone("Asia/Kolkata" );
	$date = new DateTime();
	$date->setTimezone($timezone );
	$t = $date->format( 'H:i:s A');
	$d = $date->format( "Y/m/d");

	//Reject Loan
	$sql_cus = " update loan_schedule set fine_request_status = 'Rejected', fine_approved_by = '$utype', fine_approved_by_id = '$uid', fine_approved_date = '$d', fine_approved_time = '$t'
	where loan_schedule_id  = '$lsid'";
	
	$db_class->updatequery($sql_cus);
	
	echo "<center><span style='color:red'>Fine Request Rejected</span></center>";

?>