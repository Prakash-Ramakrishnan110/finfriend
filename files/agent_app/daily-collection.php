<?php include("admin-session-header.php"); ?>
<!doctype html>
<html lang="en" dir="ltr">

<?php include("header.php"); ?>
<style>

.tabs {
  position: relative;
  //margin: 2rem 0;
 // background: #1269db40;
  height: 14.75rem;
  border-top-left-radius: 10px;
    border-top-right-radius: 10px;
}
.tabs::before,
.tabs::after {
  content: "";
  display: table;
}
.tabs::after {
  clear: both;
}
.tab {
  float: left;
  width: 50%;
}
.tab-switch {
  display: none;
}
.tab-label {
  position: relative;
  display: block;
  line-height: 2.2em;
  height: 3em;
  padding: 0 1.618em;
 text-align: center;
  cursor: pointer;
 
  transition: all 0.25s;
  font-size:17px;
  background:#7584f287;	
}

.tab-content {
	width: 100%;
  position: absolute;
  top: 2.75em;
  left: 0;
  background: #1a1a3c;
  color: #2c3e50;
 // box-shadow: rgb(193 210 229) 0px 5px 15px;
}
.tab-switch:checked + .tab-label {
  background: #7584f2;
  color: #fff;
  border-bottom: 0;
  transition: all 0.35s;
  z-index: 1;
  top: -0.0625rem;
  box-shadow: rgba(0, 0, 0, 0.35) 0px 5px 15px;
}
.tab-switch:checked + label + .tab-content {
  z-index: 2;
  opacity: 1;
  transition: all 0.35s;
  border-bottom-left-radius: 10px;
    border-top: none;
    border-bottom-right-radius: 10px;
    padding: 3px 19px 2px 19px;
}
.div_class , .h6_class{
	color:#fff;
}
</style>

<body class="app sidebar-mini ltr light-mode" onload="display_dashboard('today');">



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
<div class="main-container container-fluid " >


                        <!-- ROW-1 -->
                        <div class="row">
						<div class="col-lg-12 col-md-12 col-sm-12">
						
						<div class="col-md-12">
	<?php 
	
	if ($_GET['r']==1) { ?>
		<div class="alert alert-success mb-1" role="alert">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
            <i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Customer Created
        </div>
		<?php } unset($_GET['status']); ?>
	</div>	

						<div class="col-md-12">
	<?php 
	
	if ($_GET['r']==2) { ?>
		<div class="alert alert-success mb-1" role="alert">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
            <i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Successfully Reuploaded
        </div>
		<?php } unset($_GET['status']); ?>
	</div>		

	</div>	
						</div>
						<!--Start-- Today Dashboard Result-->
    <div id="dash_result">
        <div class="row">
        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6">

<H3>Daily Collection - <?php echo strtoupper($_REQUEST["type"]); ?> </h3>


<div class="card">
<div class="card-body">
  	<div class="table-responsive">
    <table id="example" class="table table-hover table-striped table-bordered dataTable">
    <thead class="table-primary">
		<tr>
		<th class="bg-transparent border-bottom-0 text-center">Date / Time</th>
		<th class="bg-transparent border-bottom-0 text-center">Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Amount</th>
		</tr>
    </thead>
	<tbody>
	
<?php
$type1 = (string)($_REQUEST["type"] ?? '');
$rows = $db_class->fetchAllPrepared(
	"SELECT loan_paid_date, loan_paid_time, customer_id, total_amount FROM loan_collection WHERE loan_payment_type = ? AND collection_status = 'paid' AND loan_paid_by = ? AND loan_paid_by_id = ?",
	[$type1, $utype, $uid]
);
$resultset_query = array_map(fn($r) => [$r['loan_paid_date'], $r['loan_paid_time'], $r['customer_id'], $r['total_amount']], $rows);
$resultset_count = count($resultset_query);
$j=1;
						
if($resultset_count>0)
{
	$t1 = 0;
	for($i=0;$i<count($resultset_query);$i++)
	{
	$paid_date = date("d-m-Y",strtotime($resultset_query[$i][0]));
	$paid_time = date("h:i:s a",strtotime($resultset_query[$i][1]));
	$cid = $resultset_query[$i][2];
	$total_amount = $resultset_query[$i][3];
?>	
	
    <tr class="border-bottom">
	
	
	<td ><?php echo $paid_date;?> <br> <?php echo $paid_time;?></td>
	<td ><?php 
	
	$sql = "select name from customer where customer_id = '$cid' ";

	$resultset_query1=$db_class->fetchdata_array($sql);
	
	echo $resultset_query1[0][0];
	
	?></td>
	<td style="text-align:right;"><?php echo $total_amount; $t1 += $total_amount;?></td>
	
	
	</tr>
 
 
<?php } } else{ ?>
		
		<tr><td colspan=3>There is no collections.</td></tr>
					
<?php } ?>
 
</tbody>
<tfoot>
		<tr>
		<th class="bg-transparent border-bottom-0 text-center">Date / Time</th>
		<th class="bg-transparent border-bottom-0 text-center">Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Amount</th>
		</tr>
</tfoot>
</table>
</div>
</div>
</div>
  
  
 


	
        </div>
        
		
		</div>
		
	</div>
	


			
				
	<hr></hr>	
		

		</div>
		
		</div>
	
		</div>
		<!-- CONTAINER END -->
	</div>
	</div>
	<!--app-content close-->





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