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
		$delete = (string)$_REQUEST["delete"];
		$ag = $db_class->fetchOnePrepared("SELECT agent_id, branch_id FROM agent WHERE md5(agent_id) = ? LIMIT 1", [$delete]);
		if ($ag !== null && ($isSuperAdmin || (int)$ag['branch_id'] === $admin_branch_id)) {
			$db_class->prepareAndExecute("UPDATE agent SET active_sts = 'N' WHERE agent_id = ?", [(int)$ag['agent_id']]);
			ff_audit_log($db_class, $utype, $uid, 'agent_deactivated', 'agent', (int)$ag['agent_id'], []);
		}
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
		$act = (string)$_REQUEST["act"];
		$ag = $db_class->fetchOnePrepared("SELECT agent_id, branch_id FROM agent WHERE md5(agent_id) = ? LIMIT 1", [$act]);
		if ($ag !== null && ($isSuperAdmin || (int)$ag['branch_id'] === $admin_branch_id)) {
			$db_class->prepareAndExecute("UPDATE agent SET active_sts = 'Y' WHERE agent_id = ?", [(int)$ag['agent_id']]);
			ff_audit_log($db_class, $utype, $uid, 'agent_activated', 'agent', (int)$ag['agent_id'], []);
		}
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
		<h3 class="card-title mb-0 " style="float:left;">Loan <?php echo $_REQUEST["request_type"]; ?> Details</h3>
	</div>	
	<div class="col-6">
		
	</div>
	</div>
    
<div class="card-body pt-4">
	<div class="table-responsive">
    <table id="example" class="table table-hover table-striped table-bordered dataTable">
    <thead class="table-primary">
		<tr>
		<th class="bg-transparent border-bottom-0 text-center" style="width: 5%;">Requested Date</th>
		<th class="bg-transparent border-bottom-0 text-center">Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Mobile</th>
		<th class="bg-transparent border-bottom-0 text-center">Requested By</th>
		<th class="bg-transparent border-bottom-0 text-center">Request Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Amount </th>
		<th class="bg-transparent border-bottom-0 text-center">Status </th>
		<th class="bg-transparent border-bottom-0 text-center">Action</th>
		</tr>
    </thead>
	<tbody>
	
<?php

$fd = $_REQUEST["fd"];
$td = $_REQUEST["td"];

if($fd=="" || $td == "")
{
$fd = date ("Y-m-01");
$td = date ("Y-m-t");
}
else 
{
	$fd = date("Y-m-d",strtotime($fd));
	$td = date("Y-m-d",strtotime($td));
}


$request_type = $_REQUEST["request_type"];
if($request_type == "Rejected")
{
	$rt = " and request_status = 'Rejected' ";
}
if($request_type == "Requested")
{
	$rt = " and request_status = 'Requested' ";
}
if($request_type == "Approved")
{
	$rt = " and request_status = 'Approved' ";
}

$sql = "select `customer_id`, `requested_by`, `requested_by_id`, `requested_date`, `requested_time`, `request_status`, `loan_request_id`, loan_id from loan_request where  branch_id = '$admin_branch_id' and status_date between '$fd' and '$td'  $rt  order by loan_request_id desc ";


	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$cid = $resultset_query[$i][0];
		$rb = $resultset_query[$i][1];
		$rbid = $resultset_query[$i][2];
		$rd = $resultset_query[$i][3];
		$rt = $resultset_query[$i][4];
		$rs = $resultset_query[$i][5];
		$lrid = $resultset_query[$i][6];
		$loan_id = $resultset_query[$i][7];
		
		$row = $db_class->fetchdata_row("select amount from loan where loan_id = '$loan_id'");
		$loan_amount = $row[0];
		
		$sql = "select name, mobileno from customer where customer_id = '$cid'";
	$resultset_query1 =$db_class->fetchdata_array($sql);
	$name = $resultset_query1[0][0];
	$mn = $resultset_query1[0][1];
	
	
	$sql = "select name from agent where agent_id = '$rbid'";
	$resultset_query1 =$db_class->fetchdata_array($sql);
	$rname = $resultset_query1[0][0];
?>	
	
    <tr class="border-bottom">
	
	<!--<td class="text-center"><?php //echo $clientid;?></td> -->
	
	<td ><?php echo date("d-m-Y",strtotime($rd));?></td>
	<td ><?php echo $name;?></td>
	<td ><?php echo $mn;?></td>
	<td ><?php echo $rb;?></td>
	<td ><?php echo $rname;?></td>
	<td ><?php echo $loan_amount;?></td>
	<td ><?php echo $rs;?></td>
	
	
	
	<td> <div class="g-2">
	
	<a class="btn text-primary btn-sm" href="loan-request2.php?lrid=<?php echo md5($lrid); ?>" ><span class="fe fe-eye fs-14"></span></a>
	
	
	
	</div> </td>
    
	</tr>
 
 
<?php } } else{ ?>
		
		<tr><td colspan=6>There is no Agent Users.</td></tr>
					
<?php } ?>
 
</tbody>
<tfoot>
<tr>
		<th class="bg-transparent border-bottom-0 text-center" style="width: 5%;">Requested Date</th>
		<th class="bg-transparent border-bottom-0 text-center">Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Mobile</th>
		<th class="bg-transparent border-bottom-0 text-center">Requested By</th>
		<th class="bg-transparent border-bottom-0 text-center">Request Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Amount </th>
		<th class="bg-transparent border-bottom-0 text-center">Status </th>
		<th class="bg-transparent border-bottom-0 text-center">Action</th>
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

$(document).ready( function() {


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