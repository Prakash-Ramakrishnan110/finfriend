<?php include("admin-session-header.php"); 

$lrid = $_REQUEST["lrid"];

//Get Current time and date
	$cip= $_SERVER['REMOTE_ADDR'];
	$timezone = new DateTimeZone("Asia/Kolkata" );
	$date = new DateTime();
	$date->setTimezone($timezone );
	$t = $date->format( 'H:i:s A');
	$d = $date->format( "Y/m/d");

	//Reject Loan
	$sql_cus = " update loan_request set request_status = 'Rejected', reason = 'Admin', status_by = '$utype', status_by_id = '$uid', status_date = '$d', status_time = '$t'
	where md5(loan_request_id) = '$lrid'";
	
	$db_class->updatequery($sql_cus);


	$sql = " select 
	loan_id from loan_request
	where md5(loan_request_id) = '$lrid'";
	
	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);

	$lid = $resultset_query[0][0];


	//Reject Loan and mark for resale
	$sql_cus = " update loan set loan_status = 'Re-Sales'
	where loan_id = '$lid'";
	$db_class->updatequery($sql_cus);	

	header("Location: loan-request2.php?lrid=".$lrid);

?>