<?php include("admin-session-header.php");
$loan_schedule_id = $_REQUEST["loan_schedule_id"];  
$loan_request_amount = $_REQUEST["loan_request_amount"]; 

//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$tt = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");
			$dd = $date->format( "d/m/Y");
			
			

$sql_cus = " update loan_schedule set fine_request_status = 'Requested', fine_request_amount = '$loan_request_amount', fine_request_date = '$d', fine_request_time = '$t', fine_request_by = '$utype', fine__request_by_id = '$uid' where loan_schedule_id = '$loan_schedule_id'";
$db_class->updatequery($sql_cus); 

echo "<br>Requested Amount: Rs.$loan_request_amount/- $dd $tt ";
?>