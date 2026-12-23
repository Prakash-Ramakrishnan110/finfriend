<?php include("admin-session-header.php"); 
include '../library/data-table-dbconnection-new.php';
global $connection;

	$cip= $_SERVER['REMOTE_ADDR'];
	$timezone = new DateTimeZone("Africa/Accra" );
	$date = new DateTime();
	$date->setTimezone($timezone );
	$t = $date->format( 'H:i:s A');
	$d = $date->format( "Y/m/d");
	$today = $date->format( "Y/m/d");


if($_REQUEST['action'] == 'fetch_users'){

    $requestData = $_REQUEST;
    $start = $_REQUEST['start'];

    $initial_date = $_REQUEST['initial_date'];
    $final_date = $_REQUEST['final_date'];
    $gender = $_REQUEST['gender'];

    if(!empty($initial_date) && !empty($final_date)){
		$initial_date2 = date("Y-m-d",strtotime($initial_date));
		$final_date2 = date("Y-m-d",strtotime($final_date));
        $date_range = "";
    }else{
        $date_range = "";
		$initial_date2 = "2023-01-01";
		$final_date2 = "2099-12-01";
    }

    if($gender != ''){
        $gender = " AND clients_id = '$gender' ";
    }
	


    $columns = "clients_id,clients_name, (select sum(weight) from invoice_details where clients_id = clients.clients_id and active_status='Y' and  created_date between '".$initial_date2."' AND '".$final_date2."' ) as weight_total ,(select sum(total) from invoice_details where clients_id = clients.clients_id and active_status='Y' and  created_date between '".$initial_date2."' AND '".$final_date2."' ) as total_amount ,(select sum(interest_amount) from interest_invoice where clients_id = clients.clients_id and interest_payout_status='Y' and  interest_payout_date between '".$initial_date2."' AND '".$final_date2."' ) as paid_interest,(select sum(interest_amount) from interest_invoice where clients_id = clients.clients_id and interest_payout_status='N' and  interest_date between '".$initial_date2."' AND '".$final_date2."' ) as balance_interest";
    $table = ' clients ';
    $where = " WHERE clients_status='Y' ".$gender;


    $columns_order = array(
        0 => 'clients_id',
        1 => 'clients_name',
        2 => 'paid_interest',
		3 => 'balance_interest',
        4 => 'weight_total',
        5 => 'total_amount'
    );

    $sql = "SELECT ".$columns." FROM ".$table." ".$where;

//echo $sql;
    $result = mysqli_query($connection, $sql);
    $totalData = mysqli_num_rows($result);
    $totalFiltered = $totalData;

    if( !empty($requestData['search']['value']) ) {
        $sql.=" AND ( clients_id LIKE '%".$requestData['search']['value']."%' ";
        $sql.=" OR clients_name LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR paid_interest LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR balance_interest LIKE '".$requestData['search']['value']."'";
        $sql.=" OR weight_total LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR total_amount LIKE '%".$requestData['search']['value']."%'";
    }



if(!empty($requestData['columns'][0]['search']['value']))
	$sql .= " AND clients_id LIKE '%".$requestData['columns'][0]['search']['value']."%' ";
if(!empty($requestData['columns'][1]['search']['value']))
{
	$sql .= " AND clients_name LIKE '%".$requestData['columns'][1]['search']['value']."%' ";
}
if(!empty($requestData['columns'][2]['search']['value']))
	$sql .= " AND paid_interest LIKE '%".$requestData['columns'][2]['search']['value']."%' ";
if(!empty($requestData['columns'][3]['search']['value']))
{
	$sql .= " AND balance_interest LIKE '%".$requestData['columns'][3]['search']['value']."%' ";
}


if(!empty($requestData['columns'][4]['search']['value']))
	$sql .= " AND weight_total LIKE '%".$requestData['columns'][4]['search']['value']."%' ";
if(!empty($requestData['columns'][5]['search']['value']))
	$sql .= " AND total_amount LIKE '%".$requestData['columns'][5]['search']['value']."%' ";


	
	

    $result = mysqli_query($connection, $sql);
    $totalData = mysqli_num_rows($result);
    $totalFiltered = $totalData;

    $sql .= " ORDER BY ". $columns_order[$requestData['order'][0]['column']]."   ".$requestData['order'][0]['dir'];
    
    // #if all records are set display, remove the LIMIT from SQL clause
    if($requestData['length'] != "-1"){
        $sql .= " LIMIT ".$requestData['start']." ,".$requestData['length'];
    }

	//echo $sql; 
    $result = mysqli_query($connection, $sql);
    $data = array();
    $counter = $start;

    $count = $start;
    while($row = mysqli_fetch_array($result)){
        $count++;
        $nestedData = array();

        $nestedData['clients_id'] = "<center>".$row["clients_id"]."</center>";

// #convert the timestamp() date into friendly date
        //$time = strtotime($row["created_date"]);
       $nestedData['clients_name'] =$row["clients_name"];
		
        $nestedData['paid_interest'] = "<a href='invoice-outstanding-interest2.php?client_id=$row[clients_id]'><div style='text-align:right;'>".$row["paid_interest"]."</div></a>";  
		
		
		$nestedData['balance_interest'] = "<a href='invoice-outstanding-interest3.php?client_id=$row[clients_id]'><div style='float:right;'>". $row["balance_interest"]."</div></a>";
		$nestedData['weight_total'] = "<a href='client-invoice-details.php?client_id=$row[clients_id]'><div style='float:right;'>". $row["weight_total"]."</div></a>";
		$nestedData['total_amount'] = "<a href='client-invoice-details.php?client_id=$row[clients_id]'><div style='float:right;'>". $row["total_amount"]."</div></a>";
		/*$iidd = $row["credit_note_id"];
        
		
				$action_value= ' <center> 
                <a class="btn text-primary btn-sm" href="view-pre-closure.php?cnid='.md5($iidd).'"><span class="fe fe-check fs-14"></span></a>
				'; 
			
			
		
		
    
        $nestedData['action'] = $action_value;
		 
		$sql1 = "select users_id, users_contact_name from gold_crest_users where users_id = '".$row["created_by_id"]."' "; 
		$result1 = mysqli_query($connection, $sql1);
		$row1 = mysqli_fetch_row($result1);
		$cb_name = strtoupper($row1[1]);
		$ccdd = $row["created_by_id"];
		 
        $nestedData['created'] = "<span style='font-size:12px;'> ".$ccdd." (".$cb_name.")</span>";
*/
        $data[] = $nestedData; 
    }

    $json_data = array(
        "draw"            => intval( $requestData['draw'] ),
        "recordsTotal"    => intval( $totalData),
        "recordsFiltered" => intval( $totalFiltered ),
        "records"         => $data
    );

    echo json_encode($json_data);
}
?>