<?php
header('Content-Type: application/json');
 include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'This page is not available for Partner accounts.');
$search = trim(strip_tags($_GET['q']));




$sql = "SELECT agent_id, name, mobileno FROM agent 
                WHERE (name LIKE '%".$search."%' or mobileno LIKE '%".$search."%' or agent_id LIKE '%".$search."%')  ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$clientid = $resultset_query[$i][0];
		$clientname = $resultset_query[$i][1];
		$clientmno = $resultset_query[$i][2];
		
		$t = $clientid." - ".$clientname." - ".$clientmno;
		$countrylist[1][$i]['desc'] = $t;
		$countrylist[1][$i]['id'] = $clientid;
	}
}

	$country['items'] = $countrylist[1];
	echo json_encode($country);
?>