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
            <i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Loan Requested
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

<h3> Loan - <?php echo strtoupper($_REQUEST["type"]); ?> </h3>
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
if($type1 == "Requested" || $type1 == "Approved" || $type1 == "Rejected")
{
$sql = "select customer_id, request_status from loan_request where requested_by_id = '$uid' and requested_by ='agent' and request_status = '$type1'   order by loan_request_id desc ";
}
else 
{
	$sql = "select customer_id, request_status from loan_request where loan_request_id in (select loan_request_id from loan_disbursed where requested_by_id = '$uid' and requested_by ='agent' and status = 'disbursed')   order by loan_request_id desc ";
}

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$cid = $resultset_query[$i][0];
		$rs = $resultset_query[$i][1];
		
		
	$sql = "select name, mobileno, aadhar_card_no from customer where customer_id = '$cid'";
	$resultset_query1 =$db_class->fetchdata_array($sql);
	$name = $resultset_query1[0][0];
	$mobileno = $resultset_query1[0][1];
	$aadhar_card_no = $resultset_query1[0][2];

		
		
?>

	
    <tr class="border-bottom">
	
	
	<td ><center>
	
	
	<?php 
		echo $rs;
	?>
	</center></td>
	<td ><?php echo $name;?></td>
	<td ><?php echo $mobileno;?></td>
	<td ><?php echo $aadhar_card_no;?></td>
	
	
	<td> <div class="g-2">
	
	<a class="btn text-primary btn-sm" href="view-loan.php?cid=<?php echo $cid; ?>" ><span class="fe fe-eye fs-14"></span></a>
	
	
	
	</div> 
	</td>
    
	</tr>
 
 
<?php } } else{ ?>
		
		<tr><td colspan=6>There is no loan.</td></tr>
					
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
	
	<!--
	<!-- ROW-4 --
	<div class="row">
	<div class="col-12 col-sm-12">
	<div class="card">
		<div class="card-header">
		<h3 class="card-title mb-0">Product Sales</h3>
		</div>
	<div class="card-body pt-4">
	<div class="grid-margin">
	<div class="">
	<div class="panel panel-primary">
	<div class="panel-body tabs-menu-body border-0 pt-0">
	<div class="tab-content">
	<div class="tab-pane active" id="tab5">
	<div class="table-responsive">
	
	<table id="data-table" class="table table-bordered text-nowrap mb-0">
	<thead class="border-top">
	<tr>
    <th class="bg-transparent border-bottom-0" style="width: 5%;">Tracking Id</th>
    <th class="bg-transparent border-bottom-0"> Product</th>
    <th class="bg-transparent border-bottom-0"> Customer</th>
    <th class="bg-transparent border-bottom-0"> Date</th>
    <th class="bg-transparent border-bottom-0"> Amount</th>
    <th class="bg-transparent border-bottom-0"> Payment Mode</th>
    <th class="bg-transparent border-bottom-0" style="width: 10%;">Status</th>
    <th class="bg-transparent border-bottom-0" style="width: 5%;">Action</th>
    </tr>
    </thead>
    
	<tbody>
    <tr class="border-bottom">
    <td class="text-center">
	<div class="mt-0 mt-sm-2 d-block">								
		<h6 class="mb-0 fs-14 fw-semibold">#98765490</h6>
	</div>
    </td>
							
    <td>
	<div class="d-flex">
		<span class="avatar bradius" style="background-image: url(../assets/images/orders/10.jpg)"></span>
																						<div class="ms-3 mt-0 mt-sm-2 d-block">
		<h6 class="mb-0 fs-14 fw-semibold">Headsets</h6>
	</div>
    </div>
    </td>
                            
	<td>
    <div class="d-flex">
    <div class="mt-0 mt-sm-3 d-block">
		<h6 class="mb-0 fs-14 fw-semibold">Cherry Blossom</h6>
	</div>
	</div>
    </td>
																						<td>
		<span class="mt-sm-2 d-block">30 Aug 2021</span>
	</td>
																						<td>
		<span class="fw-semibold mt-sm-2 d-block">$6.721.5</span>
	</td>
	
	<td>
	<div class="d-flex">
		<div class="mt-0 mt-sm-3 d-block">
			<h6 class="mb-0 fs-14 fw-semibold">Online Payment</h6>
		</div>
	</div>
	</td>

	<td>
	<div class="mt-sm-1 d-block">
	<span class="badge bg-success-transparent rounded-pill text-success p-2 px-3">Shipped</span>
	</div>
	</td>

	<td>
	<div class="g-2">
	<a class="btn text-primary btn-sm" data-bs-toggle="tooltip" data-bs-original-title="Edit"><span class="fe fe-edit fs-14"></span></a>
																						<a class="btn text-danger btn-sm" data-bs-toggle="tooltip" data-bs-original-title		="Delete"><span class="fe fe-trash-2 fs-14"></span></a>
	</div>
	</td>
	
	</tr>
	</tbody>
	</table>
	</div>
	
	</div>
	</div>
	</div>
	</div>
	</div>
	</div>
	</div>
	</div>
	</div>
	</div>
	<!-- ROW-4 END --
	-->
		</div>
		<!-- CONTAINER END -->
	</div>
	</div>
	<!--app-content close-->



        <!-- Country-selector modal-->
        <div class="modal fade" id="country-selector">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content country-select-modal">
                    <div class="modal-header">
                        <h6 class="modal-title">Choose Country</h6><button aria-label="Close" class="btn-close"
                            data-bs-dismiss="modal" type="button"><span aria-hidden="true">×</span></button>
                    </div>
                    <div class="modal-body">
                        <ul class="row p-3">
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block active">
                                    <span class="country-selector"><img alt="" src="../assets/images/flags-img/us_flag.jpg"
                                            class="me-3 language"></span>USA
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt=""
                                        src="../assets/images/flags-img/italy_flag.jpg"
                                        class="me-3 language"></span>Italy
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt=""
                                        src="../assets/images/flags-img/spain_flag.jpg"
                                        class="me-3 language"></span>Spain
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt=""
                                        src="../assets/images/flags-img/india_flag.jpg"
                                        class="me-3 language"></span>India
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt=""
                                        src="../assets/images/flags-img/french_flag.jpg"
                                        class="me-3 language"></span>French
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt=""
                                        src="../assets/images/flags-img/russia_flag.jpg"
                                        class="me-3 language"></span>Russia
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt=""
                                        src="../assets/images/flags-img/germany_flag.jpg"
                                        class="me-3 language"></span>Germany
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt=""
                                        src="../assets/images/flags-img/argentina.jpg"
                                        class="me-3 language"></span>ABC
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt="" src="../assets/images/flags-img/malaysia.jpg"
                                        class="me-3 language"></span>Malaysia
                                </a>
                            </li>
                            <li class="col-lg-6 mb-2">
                                <a href="javascript:void(0)" class="btn btn-country btn-lg btn-block">
                                    <span class="country-selector"><img alt="" src="../assets/images/flags-img/turkey.jpg"
                                        class="me-3 language"></span>Turkey
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Country-selector modal-->

<?php include("footer.php"); ?>


     
     
</body>
</html>

<script>
$(document).ready(function () {
    // Setup - add a text input to each footer cell
    $('#example tfoot th').each(function () {
        var title = $(this).text();
        $(this).html('<input type="text" class="form-control" placeholder="Search ' + title + '" />');
    });
 
    // DataTable
    var table = $('#example').DataTable({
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
