<?php include("admin-session-header.php"); ?>
<!doctype html>
<html lang="en" dir="ltr">

<?php include("header.php"); ?>

<body class="app sidebar-mini ltr light-mode">


    <!-- GLOBAL-LOADER -->
    <div id="global-loader">
        <img src="../assets/images/loader.svg" class="loader-img" alt="Loader">
    </div>
    <!-- /GLOBAL-LOADER -->

    <!-- PAGE -->
    <div class="page">
        <div class="page-main">
		
	 <!-- app-Header -->
    <?php include("topbar.php"); ?>
	 <!-- /app-Header -->
	
     <!-- APP-SIDEBAR -->
    <?php include("sidebar.php"); ?>
	 <!-- /APP-SIDEBAR -->      

            <!--app-content open-->
<div class="main-content app-content ">
<div class="side-app">

		<!-- CONTAINER -->
<div class="main-container container-fluid">

	<!--Alert Messege start -->
	<div class="col-md-12">
	<?php if (isset($_GET['status'])) { ?>
		<div class="alert alert-success" role="alert">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
            <i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! <?php echo $_GET['status']; ?>
        </div>
		<?php } unset($_GET['status']); ?>
	</div>		  
	<!--Alert Messege End -->
	<!--Alert Messege End -->	
	
	<!--Deactivate function start -->
	<?php
	if(isset($_REQUEST["delete"]))
	{
		$delete = $_REQUEST["delete"];
				
		$sql_dlt = "update agent set active_sts='N' where md5(agent_id)='$delete'";
		$db_class->updatequery($sql_dlt); 	//Update the query using updatequery() function
	?>	
	<!--Deactivated Alert Messege Start -->
	<div class="alert alert-danger" role="alert">
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
		<i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Agent User Deactivated
	</div>
	<!--Deactivated Alert Messege End -->
	<?php } 
	?>
	
	<?php
	if(isset($_REQUEST["act"]))
	{
		$act = $_REQUEST["act"];
				
		$sql_dlt = "update agent set active_sts='Y' where md5(agent_id)='$act'";
		$db_class->updatequery($sql_dlt); 	//Update the query using updatequery() function
	?>	
	<!--Deactivated Alert Messege Start -->
	<div class="alert alert-success" role="alert">
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
		<i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Agent User Activated
	</div>
	<!--Deactivated Alert Messege End -->
	<?php } ?>
	
	<!--- Deactivate Function Close --->
	
		<!-- ROW-4 -->
    <div class="row">
    <div class="col-12 col-sm-12">
    <div class="card">
    <div class="card-header">
	<div class="col-6 p-0">
		<h3 class="card-title mb-0 " style="float:left;">  <?php echo $_REQUEST["request_type"]; ?>  Details</h3>
	</div>	
	<div class="col-6">
		
	</div>
	</div>
    
<div class="card-body pt-4">
	<div class="table-responsive">
    <table id="example" class="table table-hover table-striped table-bordered dataTable">
    <thead class="table-primary">
		<tr>
		<th class="bg-transparent border-bottom-0 text-center" >Branch Name</th>
		<th class="bg-transparent border-bottom-0 text-center" >Loan Id</th>
		<th class="bg-transparent border-bottom-0 text-center" >Agent Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Customer Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Paid Date</th>
		<th class="bg-transparent border-bottom-0 text-center">Fine Days</th>
		<th class="bg-transparent border-bottom-0 text-center">Fine Amount</th>
		<th class="bg-transparent border-bottom-0 text-center">Total Amount</th>
		
		
		
		</tr>
    </thead>
	<tbody>
	
<?php
$cip= $_SERVER['REMOTE_ADDR'];
		$timezone = new DateTimeZone("Asia/Kolkata" );
		$date = new DateTime();
		$date->setTimezone($timezone );
		$t = $date->format( 'H:i:s A');
		$d = $date->format( "Y-m-d");
		$dateL15  = date('Y/m/d', strtotime('-15 day', strtotime($d)));


$request_type = $_REQUEST["request_type"];
if($request_type == "Collection Amount")
{
	$rt = " ";
}
if($request_type == "Today Collection")
{
	$rt = " and loan_paid_date = '$d' ";
}
if($request_type == "Last 15 Days Collection")
{
	$rt = "  and loan_paid_date >=  '$dateL15' and loan_paid_date < '$d' ";
}
if($request_type == "Above 15 Days Collection")
{
	$rt = "  and loan_paid_date <  '$dateL15' ";
}

$sql = "select * from loan_collection where loan_payment_status='Paid' $rt order by loan_collection_id desc ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$loan_id = $resultset_query[$i][2];
		$customer_id = $resultset_query[$i][3];
		$paid_date = $resultset_query[$i][12];
		$fine_days = $resultset_query[$i][9];
		$fine_amount = $resultset_query[$i][10];
		$total_amount = $resultset_query[$i][11];
		$branch_id =  $resultset_query[$i][22]; 
				$sql = "select name from branch where branch_id = '$branch_id'";
				$row=$db_class->fetchdata_row($sql);
				$bname = $row[0];
		
		$date1=date_create($d);
		$date2=date_create($due_date);
		$diff=date_diff($date2,$date1);
		$due_days = $diff->format("%a");
		
				
		$sql = "select name, agent_id from customer where customer_id = '$customer_id'";
		$resultset_query1 =$db_class->fetchdata_array($sql);
		$customer_name = $resultset_query1[0][0];
		$agent_id = $resultset_query1[0][1];
			
			
		$sql = "select name from agent where agent_id = '$agent_id'";
		$resultset_query1 =$db_class->fetchdata_array($sql);
		$agent_name = $resultset_query1[0][0];

		

?>	
	
    <tr class="border-bottom">
	
	<td ><center><?php echo $bname;?></td>
	<td ><center><?php echo $loan_id;?></td>
	<td ><?php echo $agent_name;?></td>
	<td ><?php echo $customer_name;?></td>
	<td ><center><?php echo date("d-m-Y",strtotime($paid_date));?></td>
	<td ><?php echo $fine_days;?></td>
	<td style="text-align:right;"><?php echo $fine_amount;?></td>
	<td style="text-align:right;"><?php echo $total_amount;?></td>
	
	
	
    
	</tr>
 
 
<?php } } else{ ?>
		
		<tr><td colspan=7>There is no Loan Collection Amount .</td></tr>
					
<?php } ?>
 
</tbody>
<tfoot>
<tr>
		<!--<th class="bg-transparent border-bottom-0" style="width: 5%;">Id</th>-->
		<th class="bg-transparent border-bottom-0 text-center" >Branch Name</th>
		<th class="bg-transparent border-bottom-0 text-center" >Loan Id</th>
		<th class="bg-transparent border-bottom-0 text-center" >Agent Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Customer Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Paid Date</th>
		<th class="bg-transparent border-bottom-0 text-center">Fine Days</th>
		<th class="bg-transparent border-bottom-0 text-center">Fine Amount</th>
		<th class="bg-transparent border-bottom-0 text-center">Total Amount</th>
		
		</tr>
</tfoot>
</table>
</div>

<script>
function delete_entry(del)
{
	if(confirm("Are you sure to Deactivate ?"))
    {
		window.location="agent.php?delete="+del;
    }
}

function active_entry(del)
{
	if(confirm("Are you sure to Activate ?"))
    {
		window.location="agent.php?act="+del;
    }
}
</script>

</div>
</div>
</div>
</div>
<!-- ROW-4 END -->
</div>
<!-- CONTAINER END -->
</div>
</div>
<!--app-content close-->

</div>
</div>

     

<?php include("footer.php"); ?>

<script>



$(document).ready(function () {
    // Setup - add a text input to each footer cell
    $('#example tfoot th').each(function () {
        var title = $(this).text();
        $(this).html('<input type="text" class="form-control" placeholder="Search ' + title + '" />');
    });
 
    // DataTable
    var table = $('#example').DataTable({
		 "order": [],
        initComplete: function () {
            // Apply the search
            this.api()
                .columns()
                .every(function () {
                    var that = this;
 
                    $('input', this.footer()).on('keyup change clear', function () {
                        if (that.search() !== this.value) {
                            that.search(this.value).draw();
                        }
                    });
                });
        },
    });
});
</script>
     
</body>
</html>