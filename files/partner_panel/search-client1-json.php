<?php
header('Content-Type: application/json');
 include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'This page is not available for Partner accounts.');
$search = trim(strip_tags($_GET['q']));


$sql = "SELECT clients_id, clients_name ,clients_mobileno FROM clients 
                WHERE (clients_name LIKE '%".$search."%' or clients_id LIKE '%".$search."%' or clients_mobileno LIKE '%".$search."%') and clients_status='Y' ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$client_id = $resultset_query[$i][0];
		$client_name = $resultset_query[$i][1];
		$client_mobile = $resultset_query[$i][2];
		
		$t = $client_id .' - '.$client_name .' - '.$client_mobile;
		$countrylist[1][$i]['desc'] = $t;
		$countrylist[1][$i]['id'] = $client_id;
	}
}

	$country['items'] = $countrylist[1];
	echo json_encode($country);
?>