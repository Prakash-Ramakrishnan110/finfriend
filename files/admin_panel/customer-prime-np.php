<?php include("admin-session-header.php"); 
$cid = $_REQUEST["customer_id"];
$status = $_REQUEST["status"];

if($status == 'Prime')
    $sql_cus= " update customer set prime = 'Y' where customer_id = '$cid'";
else 
    $sql_cus= " update customer set prime = 'N' where customer_id = '$cid'";
			
$db_class->updatequery($sql_cus);  //Insert  query using insertquery() function

if($status == 'Prime')
    echo '<span style="background-color:green; color:white; padding:3px; font-size:10px;"  onclick="change_to_p_np('.$cid.',\'Non\')">P</span>';
else 
	echo '<span style="background-color:orange; color:white; padding:3px; font-size:10px;"  onclick="change_to_p_np('.$cid.',\'Prime\')">NP</span>';

?>
