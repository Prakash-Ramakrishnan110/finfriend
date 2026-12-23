<?php include("admin-session-header.php");  
		$gbox = $_REQUEST["gbox"];
		$cid = $_REQUEST["cid"];

		$sql_cus= " update customer set 
google_map_link = '".$validation_class->PrepSQL($gbox)."' 
 where customer_id = '$cid'

";
			

			
			$db_class->updatequery($sql_cus);
		
?>