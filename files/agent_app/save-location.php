<?php include("admin-session-header.php");  
		$lat = $_COOKIE["lat"];
		$long = $_COOKIE["long"];  
		$cid = $_REQUEST["cid"];

		$sql_cus= " update customer set 
latitude = '".$validation_class->PrepSQL($lat)."',
longitude = '".$validation_class->PrepSQL($long)."'
 where customer_id = '$cid'

";
			

			
			$db_class->updatequery($sql_cus);
		
?>