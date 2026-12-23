<?php include("admin-session-header.php"); 
//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");


$lrid = $_REQUEST["lrid"];
$cid = $_REQUEST["cid"];
$card = $_REQUEST["card"];
$status = $_REQUEST["status"];

if($card == "aadhar")
{ 
	$sql_cus = " update customer set aadhar_card_verification_status = '$status'
	where customer_id = '$cid'";
	$db_class->updatequery($sql_cus);  
}

if($card == "pan")
{ 
	$sql_cus = " update customer set pan_verification_status = '$status'
	where customer_id = '$cid'";
	$db_class->updatequery($sql_cus);  
}

if($card == "bank")
{ 
	$sql_cus = " update customer set bank_verification_status = '$status'
	where customer_id = '$cid'";
	$db_class->updatequery($sql_cus);  
}

if($status == "R")
{
	//Reject Loan
	$sql_cus = " update loan_request set request_status = 'Rejected', reason = '$card', status_by = '$utype', status_by_id = '$uid', status_date = '$d', status_time = '$t'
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
}


$sql = " select 
	bank_verification_status,
	pan_verification_status,
	aadhar_card_verification_status from customer
	where customer_id = '$cid'
	";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);

$bv = $resultset_query[0][0];
$pv = $resultset_query[0][1];
$av = $resultset_query[0][2];
	
if($bv == "Y" && $pv == "Y" && $av=="Y")
{
	$sql_cus = " update customer set active_sts = 'Y'
	where customer_id = '$cid'";
	$db_class->updatequery($sql_cus);  
}

			header("Location: loan-request2.php?lrid=".$lrid);

?>