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
        $gender = " AND users_id = '$gender' ";
    }
	


    $columns = "users_id, users_contact_name, (select count(*) from clients where clients_created_by_id = gold_crest_users.users_id and clients_created_date between '".$initial_date2."' AND '".$final_date2."' ) as no_of_clients, (select sum(weight_total) from sales_booking where overall_status='Confirmed' and created_by_id = gold_crest_users.users_id and created_by = 'ggmt' and created_date between '".$initial_date2."' AND '".$final_date2."') as booking,  (select sum(weight_total) from invoice where overall_status='Paid' and created_by_id = gold_crest_users.users_id and created_by = 'ggmt' and created_date between '".$initial_date2."' AND '".$final_date2."') as paid_invoices, (select sum(weight_total) from invoice where overall_status='Unpaid' and created_by_id = gold_crest_users.users_id and created_by = 'ggmt' and created_date between '".$initial_date2."' AND '".$final_date2."') as unpaid_invoices ";
    $table = ' gold_crest_users ';
    $where = " WHERE users_id!='' ".$gender;


    $columns_order = array(
        0 => 'users_id',
        1 => 'users_contact_name',
        2 => 'no_of_clients',
		3 => 'booking',
        4 => 'paid_invoices',
        5 => 'unpaid_invoices',
        6 => 'paid_interest',
        7 => 'unpaid_interest'
    );

    $sql = "SELECT ".$columns." FROM ".$table." ".$where;

//echo $sql;
    $result = mysqli_query($connection, $sql);
    $totalData = mysqli_num_rows($result);
    $totalFiltered = $totalData;

    if( !empty($requestData['search']['value']) ) {
        $sql.=" AND ( users_id LIKE '%".$requestData['search']['value']."%' ";
        $sql.=" OR users_contact_name LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR no_of_clients LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR paid_invoices LIKE '".$requestData['search']['value']."'";
        $sql.=" OR unpaid_invoices LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR booking LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR paid_interest LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR unpaid_interest LIKE '%".$requestData['search']['value']."%'";
    }



if(!empty($requestData['columns'][0]['search']['value']))
	$sql .= " AND users_id LIKE '%".$requestData['columns'][0]['search']['value']."%' ";
if(!empty($requestData['columns'][1]['search']['value']))
{
	$sql .= " AND users_contact_name LIKE '%".$requestData['columns'][1]['search']['value']."%' ";
}
if(!empty($requestData['columns'][2]['search']['value']))
	$sql .= " AND no_of_clients LIKE '%".$requestData['columns'][2]['search']['value']."%' ";
if(!empty($requestData['columns'][3]['search']['value']))
{
	$sql .= " AND booking LIKE '%".$requestData['columns'][3]['search']['value']."%' ";
}


if(!empty($requestData['columns'][4]['search']['value']))
	$sql .= " AND paid_invoices LIKE '%".$requestData['columns'][4]['search']['value']."%' ";
if(!empty($requestData['columns'][5]['search']['value']))
	$sql .= " AND unpaid_invoices LIKE '%".$requestData['columns'][5]['search']['value']."%' ";

	if(!empty($requestData['columns'][6]['search']['value']))
	$sql .= " AND paid_interest LIKE '%".$requestData['columns'][6]['search']['value']."%' ";

	if(!empty($requestData['columns'][7]['search']['value']))
	$sql .= " AND unpaid_interest LIKE '%".$requestData['columns'][7]['search']['value']."%' ";

	
	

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

        $nestedData['users_id'] = "<center>".$row["users_id"]."</center>";

// #convert the timestamp() date into friendly date
        //$time = strtotime($row["created_date"]);
		
		
       $nestedData['users_contact_name'] =$row["users_contact_name"];
		
        $nestedData['no_of_clients'] = "<a href='clients.php?agent=$row[users_id]'><div style='text-align:center;'>".$row["no_of_clients"]."</div></a>";  
	
		
		$nestedData['booking'] = "<a href='salesbook3.php?gender=Confirmed&agent=$row[users_id]'><div style='float:right;'>". $row["booking"]."</div></a>";
		$nestedData['paid_invoices'] = "<a href='invoices.php?gender=Paid&agent=$row[users_id]'><div style='float:right;'>". $row["paid_invoices"]."</div></a>";
		$nestedData['unpaid_invoices'] = "<a href='invoices.php?gender=Unpaid&agent=$row[users_id]'><div style='float:right;'>". $row["unpaid_invoices"]."</div></a>";
		
		$sql11="select sum(interest_amount) from interest_invoice where interest_payout_status='Y' and pr_no in (select pr_no from invoice where  created_by_id = '$row[users_id]' and created_by = 'ggmt' ) and interest_payout_date between '".$initial_date2."' AND '".$final_date2."'";
		 $result1 = mysqli_query($connection, $sql11);
		 $row1 = mysqli_fetch_row($result1);
		 
        $nestedData['paid_interest'] = "<a href='agent-invoice-details.php?agent=$row[users_id]'><div style='float:right;'>". $row1[0]."</div></a>";
		
        $sql111="select sum(interest_amount) from interest_invoice where interest_payout_status='N' and pr_no in (select pr_no from invoice where  created_by_id = '$row[users_id]' and created_by = 'ggmt' ) and interest_date between '".$initial_date2."' AND '".$final_date2."'";
		 $result11 = mysqli_query($connection, $sql111);
		 $row11 = mysqli_fetch_row($result11);
		 
        $nestedData['unpaid_interest'] = "<a href='agent-invoice-details1.php?agent=$row[users_id]''><div style='float:right;'>". $row11[0]."</div></a>";
        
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