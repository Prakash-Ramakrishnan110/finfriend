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
<div class="card">
<div class="card-body">

<h3><?php echo strtoupper($_REQUEST["type"]); ?>  Customer </h3>
  
  	<div class="table-responsive">
    <table id="example" class="table table-hover table-striped table-bordered dataTable">
    <thead class="table-primary">
		<tr>
		<th class="bg-transparent border-bottom-0 text-center" >Status</th>
		<th class="bg-transparent border-bottom-0 text-center">Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Mobile</th>
		<th class="bg-transparent border-bottom-0 text-center">Aadhar</th>
		<th class="bg-transparent border-bottom-0 text-center">#</th>
		</tr>
    </thead>
	<tbody>
	
<?php
$type1 = $_REQUEST["type"];

if($type1 == "pending")
{
	$sql = "select name, mobileno, aadhar_card_no, bank_verification_status, pan_verification_status, aadhar_card_verification_status, active_sts, customer_id from customer where created_by_id = '$uid' and created_by ='agent' and (active_sts = 'Y' or active_sts = 'N') and (customer_id in (select customer_id from loan_request where request_status = 'Requested') or customer_id in (select customer_id from loan_disbursed where status = 'disbursed' ))  order by name asc ";
}
else 
{
	
		$sql = "select name, mobileno, aadhar_card_no, bank_verification_status, pan_verification_status, aadhar_card_verification_status, active_sts, customer_id from customer where created_by_id = '$uid' and created_by ='agent' and (active_sts = 'Y' or active_sts = 'N') and (customer_id not in (select customer_id from loan_request where request_status = 'Requested') or customer_id not in (select customer_id from loan_disbursed where status = 'disbursed' ))  order by name asc ";
	
}


	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$name = $resultset_query[$i][0];
		$mobileno = $resultset_query[$i][1];
		$aadhar_card_no = $resultset_query[$i][2];
		$bv = $resultset_query[$i][3];
		$pv = $resultset_query[$i][4];
		$av = $resultset_query[$i][5];
		$as = $resultset_query[$i][6];
		$cid = $resultset_query[$i][7];
?>	
	
    <tr class="border-bottom">
	
	
	<td ><center><?php 
	
	
	if($as == "N" && $bv == "N" && $pv == "N" && $av == "N")
	{
		echo "Under Verification";
	}
	elseif($as == "N" && $bv == "Y" && $pv == "Y" && $av == "Y")
	{
		echo "Blocked";
	}
	elseif($as == "N" && ($bv == "R" || $pv == "R" || $av == "R"))
	{
		if($bv=="R")
			echo "<a href='bank-reupload.php?customer_id=$cid' class='btn btn-danger btn-sm'>Bank</a>";
		
		if($pv=="R")
			echo "<a href='pan-reupload.php?customer_id=$cid' class='btn btn-danger btn-sm'>Pan</a>";
		
		if($av=="R")
			echo "<a href='aadhar-reupload.php?customer_id=$cid' class='btn btn-danger btn-sm'>Aadhar</a>";
		
	}
	elseif($as == "Y" && $bv == "Y" && $pv == "Y" && $av == "Y")
	{
		echo "Approved";
	}


	?>
	
	
	</center></td>
	<td ><?php echo $name;?></td>
	<td ><?php echo $mobileno;?></td>
	<td ><?php echo $aadhar_card_no;?></td>
	
	
	<td> <div class="g-2">
	
	<a class="btn text-primary btn-sm" href="view-customer.php?cid=<?php echo $cid; ?>" ><span class="fe fe-eye fs-14"></span></a>
	
	
	
	</div> 
	</td>
    
	</tr>
 
 
<?php } } else{ ?>
		
		<tr><td colspan=6>There is no Customer.</td></tr>
					
<?php } ?>
 
</tbody>
<tfoot>
<tr>
		<th class="bg-transparent border-bottom-0 text-center" >Status</th>
		<th class="bg-transparent border-bottom-0 text-center">Name</th>
		<th class="bg-transparent border-bottom-0 text-center">Mobile</th>
		<th class="bg-transparent border-bottom-0 text-center">Aadhar</th>
		<th class="bg-transparent border-bottom-0 text-center">#</th>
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