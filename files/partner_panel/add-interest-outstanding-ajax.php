<?php include("admin-session-header.php"); 
include '../library/data-table-dbconnection-new.php';
global $connection;

if($_REQUEST['action'] == 'fetch_users'){

    $requestData = $_REQUEST;
    $start = $_REQUEST['start'];

    $initial_date = $_REQUEST['initial_date'];
    $final_date = $_REQUEST['final_date'];

    if(!empty($initial_date) && !empty($final_date)){
		$initial_date2 = date("Y-m-d",strtotime($initial_date));
		$final_date2 = date("Y-m-d",strtotime($final_date));
        $date_range = " AND interest_date BETWEEN '".$initial_date2."' AND '".$final_date2."' ";
    }else{
        $date_range = "";
    }

    

    $columns = ' interest_date, pr_no, clients_id, bar, pieces, weight, rate, total, interest_amount ';
    $table = ' interest_invoice';
    $where = " WHERE pr_no !='' and interest_payout_status='N' ".$date_range;

    $columns_order = array(
        0 => 'interest_date',
        1 => 'pr_no',
        2 => 'clients_id',
        3 => 'bar',
        4 => 'pieces',
        5 => 'weight',
        6 => 'rate',
        7 => 'total',
        7 => 'interest_amount'
    );

    $sql = "SELECT ".$columns." FROM ".$table." ".$where;

    $result = mysqli_query($connection, $sql);
    $totalData = mysqli_num_rows($result);
    $totalFiltered = $totalData;

    if( !empty($requestData['search']['value']) ) {
        $sql.=" AND ( interest_date LIKE '%".$requestData['search']['value']."%' ";
        $sql.=" OR pr_no LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR clients_id LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR bar LIKE '".$requestData['search']['value']."'";
        $sql.=" OR pieces LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR weight LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR rate LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR total LIKE '%".$requestData['search']['value']."%'";
        $sql.=" OR interest_amount LIKE '%".$requestData['search']['value']."%' )";
    }



if(!empty($requestData['columns'][0]['search']['value']))
{
	$ddd = date("Y-m-d",strtotime($requestData['columns'][0]['search']['value']));
	$sql .= " AND interest_date LIKE '%".$ddd."%' ";
}
if(!empty($requestData['columns'][1]['search']['value']))
	$sql .= " AND pr_no LIKE '%".$requestData['columns'][1]['search']['value']."%' ";

if(!empty($requestData['columns'][2]['search']['value']))
	$sql .= " AND (clients_id LIKE '%".$requestData['columns'][2]['search']['value']."%' OR clients_id in (select clients_id from clients where clients_name LIKE '%".$requestData['columns'][2]['search']['value']."%')) ";
if(!empty($requestData['columns'][3]['search']['value']))
	$sql .= " AND bar LIKE '%".$requestData['columns'][3]['search']['value']."%' ";
if(!empty($requestData['columns'][4]['search']['value']))
	$sql .= " AND pieces LIKE '%".$requestData['columns'][4]['search']['value']."%' ";
if(!empty($requestData['columns'][5]['search']['value']))
	$sql .= " AND weight LIKE '%".$requestData['columns'][5]['search']['value']."%' ";
if(!empty($requestData['columns'][6]['search']['value']))
	$sql .= " AND rate LIKE '%".$requestData['columns'][6]['search']['value']."%' ";
if(!empty($requestData['columns'][7]['search']['value']))
	$sql .= " AND total LIKE '%".$requestData['columns'][7]['search']['value']."%' ";
if(!empty($requestData['columns'][8]['search']['value']))
	$sql .= " AND interest_amount LIKE '%".$requestData['columns'][8]['search']['value']."%' ";
	
	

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

        

// #convert the timestamp() date into friendly date
        $time = strtotime($row["interest_date"]);
        $nestedData['interest_date'] = date('d-m-Y', $time);       
		$nestedData['pr_no'] = $row["pr_no"];
		
		$sql1 = "select clients_name from clients where clients_id = '".$row["clients_id"]."' "; 
		$result1 = mysqli_query($connection, $sql1);
		$row1 = mysqli_fetch_row($result1);
		$cb_name = strtoupper($row1[0]);
		
		$nestedData['clients_name'] = $row["clients_id"]." / ".$cb_name;
		
		
        $nestedData['bar'] =  $row["bar"]; 
        $nestedData['pieces'] =  $row["pieces"];
        $nestedData['weight'] = "<div style='float:right;'>".$row["weight"]."</div>";
        $nestedData['rate'] = "<div style='float:right;'>".$row["rate"]."</div>";
        $nestedData['total'] = "<div style='float:right;'>".$row["total"]."</div>";
        $nestedData['interest'] = "<div style='float:right;'>".$row["interest_amount"]."</div>";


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