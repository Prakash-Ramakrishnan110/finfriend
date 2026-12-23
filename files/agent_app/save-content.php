<?php include("admin-session-header.php"); 

$id = $_REQUEST["id"];
$content = $_REQUEST["content"];

$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");

$sql_cus="UPDATE loan_schedule set content='$content', 	content_date='$d', content_time='$t', content_by='$utype', content_by_id='$uid' where loan_schedule_id ='$id' ";
			
$db_class->updatequery($sql_cus);  //Insert  query using insertquery() function

			
			$t = $date->format( 'h:i:s A');
			$d = $date->format( "d-m-Y");
			echo "<Center>Last updated on ".$d." ".$t."</center>";
			
			?>