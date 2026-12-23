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
<div class="main-content app-content mt-0">
<div class="side-app">

		<!-- CONTAINER -->
<div class="main-container container-fluid">

	<!--Alert Messege start -->
	<div class="">
	<div class="col-md-12">
	<?php if (isset($_GET['status'])) { ?>
	<div class="alert alert-success" role="alert">
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
		<i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! <?php echo $_GET['status']; ?>
	</div>
	<?php } unset($_GET['status']); ?>
	</div>		  
	</div>
	<!--Alert Messege End -->	
	
	<!--Deactivate function start -->
	<?php
	if(isset($_REQUEST["delete"]))
	{
		$delete = $_REQUEST["delete"];
				
		$sql_dlt = "update clients set clients_status='N' where md5(clients_id)='$delete'";
		$db_class->updatequery($sql_dlt); 	//Update the query using updatequery() function
	?>	
	<!--Deactivated Alert Messege Start -->
	<div class="alert alert-danger" role="alert">
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
		<i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Successfully Record Deactivated.
	</div>
	<!--Deactivated Alert Messege End -->
	<?php } ?>
	
	<!--- Deactivate Function Close --->
	
		<!-- ROW-4 -->
    <div class="row">
    <div class="col-12 col-sm-12">
    <div class="card">
    <div class="card-header">
	<div class="col-6">
		<h3 class="card-title mb-0" >Sales Book Details</h3>
		
		<br>
		<?php
		$sql1="select  sales_booking_id  from sales_booking where active_status='Y'";
		$tot1=$db_class->fetch_numof_rows($sql1);
		$sql1="select  sales_booking_id  from sales_booking where active_status='Y' and overall_status	= 'Confirmation Pending'";
		$tot2=$db_class->fetch_numof_rows($sql1);
		$sql1="select  sales_booking_id  from sales_booking where active_status='Y' and overall_status	= 'Confirmed'";
		$tot3=$db_class->fetch_numof_rows($sql1);
		?>
		
		<a href="salesbook.php" class="btn btn-sm btn-primary">All - <?php echo $tot1; ?></a> 
		<a href="salesbook-pending.php" class="btn btn-sm btn-primary-light">Pending - <?php echo $tot2; ?></a> 
		<a href="salesbook-confirmed.php" class="btn btn-sm btn-primary-light">Confirmed - <?php echo $tot3; ?></a>
	</div>	
	<div class="col-6">
		<a href="add-salesbook.php" class="btn btn-primary text-right" style="float:right;"> Create</a>
	</div>
	</div>
    
<div class="card-body pt-4">
    <div class="table-responsive">
    <table id="basic-datatable" class="table table-bordered text-nowrap mb-0">
    <thead class="border-top">
		<tr>
		<!--<th class="bg-transparent border-bottom-0" style="width: 5%;">S.no.</th>-->
		<th class="bg-transparent border-bottom-0" style="width: 5%;">Booking Id</th>
		<th class="bg-transparent border-bottom-0">Booking Date</th>
		<th class="bg-transparent border-bottom-0">Client Name</th>
		<th class="bg-transparent border-bottom-0">Total Weight</th>
		<th class="bg-transparent border-bottom-0">Total Amount</th>
		<th class="bg-transparent border-bottom-0">Revisions</th>
		<th class="bg-transparent border-bottom-0">Confirm Status</th>
		<th class="bg-transparent border-bottom-0">Action</th>
		</tr>
    </thead>
	<tbody>
	
<?php
$sql = "select sales_booking_id,clients_id,weight_total,total_amount,active_status, overall_status,booking_date from sales_booking where active_status='Y' order by sales_booking_id desc";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
$i=1;					
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$sales_bookingid = $resultset_query[$i][0];
		$clients_id1 = $resultset_query[$i][1];
		$weight_total1 = $resultset_query[$i][2];
		$total_amount1 = $resultset_query[$i][3];
		$active_status1 = $resultset_query[$i][4];
		$overall_status = $resultset_query[$i][5];
		$booking_dt = $resultset_query[$i][6];
		

		$sql = "select sales_booking_id from sales_booking_edit where sb_edit_active_status='Y' and sales_booking_id = $sales_bookingid";

		$no_rev=$db_class->fetch_numof_rows($sql);
		
		if($overall_status == "Confirmation Pending"){ $ovrsts_clr="red"; }
	else{ $ovrsts_clr="green"; }	
		
		$sql1="select clients_id,clients_name,clients_mobileno,clients_emailid,clients_address,clients_dob,clients_status from clients where clients_status='Y' and clients_id='$clients_id1' order by clients_id desc ";
		$row=$db_class->fetchdata_row($sql1);

		$clients_name=$row[1];
?>	
	
    <tr class="border-bottom">
	
	<!--<td class="text-center"><?php echo $j++;?></td>-->
	<td class="text-center"><?php echo $sales_bookingid;?></td>
	<td class="text-center"><?php echo date('d-m-Y', strtotime($booking_dt));?></td>
	<td class="text-center"><?php echo $clients_name;?></td>
	<td class="text-center"><?php echo $weight_total1;?></td>
	<td style="text-align:right;"><?php echo number_format($total_amount1,2);?></td>
	
	<td style="text-align:right;"><?php echo $no_rev;?></td>
	<td style="color:<?php echo $ovrsts_clr;?>;"><?php echo $overall_status;?></td>
	
	<td><div class="g-2">
	<?php if($overall_status == "Confirmation Pending") { ?>
		<a class="btn text-primary btn-sm" href="edit-salesbook.php?sales_bookingid=<?php echo md5($sales_bookingid); ?>" ><span class="fe fe-edit fs-14"></span></a>
	<?php } else{ ?>
		<a class="btn text-primary btn-sm" href="edit-salesbook.php?sales_bookingid=<?php echo md5($sales_bookingid); ?>" ><span class="fe fe-eye fs-14"></span></a>
	<?php }  ?>
    </div> 
	
	<div class="g-2">
	<?php if($overall_status == "Confirmation Pending"){ ?>
	<a class="btn text-primary btn-sm" href="salesbook-confirmation-approve.php?sales_bookingid=<?php echo md5($sales_bookingid); ?>" ><span class="fe fe-check-circle fs-18"></span></a>
	<?php }  ?>
	
	</div> 
	
	
	</td>
	
	</tr>
 
 
<?php } } else{ ?>
		
		<tr><td colspan=4>There are no sales book.</td></tr>
					
<?php } ?>
 
</tbody>
</table>
</div>

<script>
function delete_entry(del)
{
	if(confirm("Are you sure to Delete ?"))
    {
		window.location="salesbook.php?delete="+del;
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


	<link rel="stylesheet" href="../library/jqwidgets/styles/jqx.base.css" type="text/css" />

    <script type="text/javascript" src="../library/jqwidgets/jqxcore.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxbuttons.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxscrollbar.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxmenu.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.selection.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.columnsresize.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxdata.js"></script> 
	
	<script type="text/javascript" src="../library/jqwidgets/jqxexport.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxdata.export.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.export.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.pager.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.filter.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.grouping.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.sort.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.aggregates.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxdropdownlist.js"></script> 
    <script type="text/javascript" src="../library/jqwidgets/jqxlistbox.js"></script> 
	
	<script type="text/javascript" src="../library/scripts/demos.js"></script>
	<script type="text/javascript" src="../library/scripts/jszip.min.js"></script>
	
	<script type="text/javascript" src="../library/jqwidgets/jqxscrollbar.js"></script>
	
	<script src="../library/datepicker/jquery-ui.js"></script>
	<link rel="stylesheet" href="../library/datepicker/jquery-ui.css">
     
</body>
</html> 