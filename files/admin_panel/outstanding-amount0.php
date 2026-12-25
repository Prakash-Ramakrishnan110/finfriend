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
		<h3 class="card-title mb-0 " style="float:left;">Loan <?php echo $_REQUEST["request_type"]; ?>  Details</h3>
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

		<th class="bg-transparent border-bottom-0 text-center">Due Amount</th>

		
		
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
if($request_type == "Dues not paid before or on due date")
{
	$rt = " and loan_due_date >= '$d' ";
}
if($request_type == "Dues not paid within 15days of due date")
{
	$rt = " and loan_due_date >= '$dateL15' and loan_due_date <'$d' ";
}
if($request_type == "Dues not paid after 15days of due date")
{
	$rt = "  and loan_due_date < '$dateL15' ";
}

$sql = "select branch_id, sum(loan_due_amount)  from loan_schedule where loan_payment_status='pending' $rt group by branch_id order by loan_schedule_id desc ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
	$total = 0;					
if($resultset_count>0)
{
	
	for($i=0;$i<count($resultset_query);$i++)
	{

		$due_amount = $resultset_query[$i][1];

		$branch_id =  $resultset_query[$i][0]; 
				$sql = "select name from branch where branch_id = '$branch_id'";
				$row=$db_class->fetchdata_row($sql);
				$bname = $row[0];
?>	
	
    <tr class="border-bottom">
	<td ><?php echo strtoupper($bname);?></td>
	<td style="text-align:right;">
	
	<a href="outstanding-amount.php?request_type=<?php echo $_REQUEST["request_type"]; ?>&branch_id=<?php echo $branch_id; ?>">
	<?php echo $due_amount; $total += $due_amount; ?>
	</a>
		</td>
	</tr>
 
 
<?php } } else{ ?>
		
		<tr><td colspan=7>There is no Loan Due Amount .</td></tr>
					
<?php } ?>
 
</tbody>
<tfoot>
<tr>
		<!--<th class="bg-transparent border-bottom-0" style="width: 5%;">Id</th>-->

		<th class="bg-transparent border-bottom-0 "  >Total</th>
		<th class="bg-transparent border-bottom-0 text-right"> <?php echo $total; ?></th>
		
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