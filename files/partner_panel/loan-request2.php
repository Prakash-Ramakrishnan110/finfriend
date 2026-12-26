<?php include("admin-session-header.php");
$lridCheck = trim((string)($_REQUEST['lrid'] ?? ''));
if ($lridCheck !== '') {
    $lrIdInt = $db_class->resolveHashedId('loan_request', 'loan_request_id', $lridCheck);
    $lrRow = $lrIdInt > 0 ? $db_class->fetchOnePrepared("SELECT loan_request_id, branch_id FROM loan_request WHERE loan_request_id = ? LIMIT 1", [$lrIdInt]) : null;
    if ($lrRow === null || !ff_can_access_branch($db_class, $utype, (int)$uid, 0, false, (int)$lrRow['branch_id'])) {
        ff_deny_access($db_class, $utype, (int)$uid, 'Loan request belongs to another Partner branch.', 'loan_request', $lrIdInt);
    }
}
?>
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

<style>
th {     text-transform: none !important; }
</style>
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

	</div>	
						</div>
						<!--Start-- Today Dashboard Result-->
    <div id="dash_result">
        <div class="row">
        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6">

                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">Customer Details</h3>
                                    </div>
<?php 

$lrid  = $_REQUEST["lrid"];

$sql = "select * from loan_request where  md5(loan_request_id) = '$lrid' ";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);
$cid = $resultset_query[0][2];

									
	$sql = " select 
	bank_verification_status,
	pan_verification_status,
	aadhar_card_verification_status, active_sts from customer
	where customer_id = '$cid'
	";
	
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);

$bv = $resultset_query[0][0];
$pv = $resultset_query[0][1];
$av = $resultset_query[0][2];
$as = $resultset_query[0][3];
	
if($bv == "Y" && $pv == "Y" && $av=="Y" && $as=="Y")
{
	?>
		<div class="card-alert alert alert-success mb-0">
                                        Verified
        </div>
	<?php 
}
if($bv == "N" || $pv == "N" || $av == "N")
{
?>
                <div class="card-alert alert alert-warning mb-0">
                                        Verification Pending
                                    </div>
<?php 
}
if($bv == "R" || $pv == "R" || $av=="R")
{
?>
                <div class="card-alert alert alert-danger mb-0">
                Some Proofs Rejected
                </div>
<?php 
}
?>


                                    <div class="card-body">
                                        

<!-- Nav tabs -->
<ul class="nav nav-tabs" style="padding:0 10px;">
  <li class="nav-item" style="width:20%;">
    <a class="nav-link active" data-bs-toggle="tab" href="#personal" style="padding:8px; display:block;"><center>Personal</center></a>
  </li>
  <li class="nav-item" style="width:20%;">
    <a class="nav-link" data-bs-toggle="tab" href="#aadhar" style="padding:8px; display:block;">Aadhar</a>
  </li>
  <li class="nav-item" style="width:20%;">
    <a class="nav-link" data-bs-toggle="tab" href="#bank" style="padding:8px; display:block;">Bank</a>
  </li>
  <li class="nav-item" style="width:20%;">
    <a class="nav-link" data-bs-toggle="tab" href="#pan" style="padding:8px; display:block;">Pan</a>
  </li>
  
    <li class="nav-item" style="width:20%;">
    <a class="nav-link" data-bs-toggle="tab" href="#location" style="padding:8px; display:block;">Location</a>
  </li>
  
</ul>

<?php 

$lrid  = $_REQUEST["lrid"];

$sql = "select * from loan_request where  md5(loan_request_id) = '$lrid' ";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);
$cid = $resultset_query[0][2];


$sql = "select * from customer where  customer_id = $cid ";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);

$cus_lat = $resultset_query[0][24];
$cus_lon = $resultset_query[0][25];


?>

<!-- Tab panes -->
<div class="tab-content" style="background-color:white; position:initial;">
  
  <div class="tab-pane container  active" id="personal">
<br>
  <table class="table table-striped">
	<tbody>
		<tr>
			<th>Branch Name</th>
			<td><?php $branch_id =  $resultset_query[0][49]; 
				$sql = "select name from branch where branch_id = '$branch_id'";
				$row=$db_class->fetchdata_row($sql);
				$bname = $row[0];
				echo $bname; 
			?></th>
		</tr>
		<tr>
			<th>Name</th>
			<td><?php echo $resultset_query[0][3]; ?></th>
		</tr>
		<tr>
			<th>Mobile Number</th>
			<td><?php echo $resultset_query[0][4]; ?></th>
		</tr>
		<tr>
			<th>Whatsapp Number</th>
			<td><?php echo $resultset_query[0][5]; ?></th>
		</tr>
		<tr>
			<th>Email Id</th>
			<td><?php echo $resultset_query[0][6]; ?></th>
		</tr>
		<tr>
			<th>Address</th>
			<td><?php echo $resultset_query[0][7]; ?></th>
		</tr>
		<tr>
			<th>Pincode</th>
			<td><?php echo $resultset_query[0][8]; ?></th>
		</tr>
		<tr>
			<th>DOB</th>
			<td><?php echo date("d-m-Y",strtotime($resultset_query[0][9])); ?></th>
		</tr>
		
		<tr>
			<th>Profile Image</th>
			<td></th>
		</tr>
		<tr>
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][11]; ?>" style="width:80%; ">
		</th>
		</tr>
	</tbody>
  </table>
  
  
  
  </div>
  
  
    <div class="tab-pane container fade" id="bank">
<br>
  <table class="table table-striped">
	<tbody>
		<tr>
			<th>Bank Name</th>
			<td><?php echo $resultset_query[0][12]; $bn = $resultset_query[0][12]; ?></th>
		</tr>
		<tr>
			<th>Account Number</th>
			<td><?php echo $resultset_query[0][13]; $ano = $resultset_query[0][13]; ?></th>
		</tr>
		<tr>
			<th>IFSC Code</th>
			<td><?php echo $resultset_query[0][14]; $ifsc = $resultset_query[0][14]; ?></th>
		</tr>
		<tr>
			<th>UPI Id</th>
			<td><?php echo $resultset_query[0][15]; $upi = $resultset_query[0][15]; ?></th>
		</tr>
		
		<tr>
			<th>Bank Passbook Image</th>
			<td></th>
		</tr>
		<tr>
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][16]; $bank_proof = $resultset_query[0][16]; ?>" style="width:80%; ">
		</th>
		</tr>
		
		<tr>
		<th colspan=2>
		<center>
		<?php if($resultset_query[0][17]=="N") { ?>
			<a href="#" data-bs-toggle="modal" data-bs-target="#myModal2" class="btn btn-danger" >Verify Now</a>
		<?php } 
		
		elseif($resultset_query[0][17]=="R") echo "<span style='color:red;'>REJECTED</span>"; 
		
		elseif($resultset_query[0][17]=="Y") echo "<span style='color:success;'>Approved</span>"; 	
		
		?>
		<center>
		</th>
		</tr>
	</tbody>
  </table>
  
  
  
  </div>
  
  
  
  <div class="tab-pane container fade" id="aadhar">

<br>
  <table class="table table-striped" style="width:100%;">
	<tbody >
		<tr>
			<th>Aadhar Card Number</th>
			<td><?php echo $resultset_query[0][21]; $aadhar = $resultset_query[0][21]; ?></th>
		</tr>
		
		<tr>
			<th>Aadhar Image</th>
			<td></th>
		</tr>
		<tr>
		
		
		
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][22]; $aadhar_proof = $resultset_query[0][22]; ?>" style="width:80%; ">
		</th>
		</tr>
		
		<tr>
		<th colspan=2>
		<center>
		<?php if($resultset_query[0][23]=="N") { ?>
			<a href="#" data-bs-toggle="modal" data-bs-target="#myModal1" class="btn btn-danger" >Verify Now</a>
		<?php } 
		elseif($resultset_query[0][23]=="R") echo "<span style='color:red;'>REJECTED</span>"; 
		
		elseif($resultset_query[0][23]=="Y") echo "<span style='color:success;'>Approved</span>"; 		
		
		?>
		<center>
		</th>
		</tr>
		
		
	</tbody>
  </table>  

</div>  

    <div class="tab-pane container fade" id="pan">

<br>
  <table class="table table-striped">
	<tbody>
		<tr>
			<th>Pan Card Number</th>
			<td><?php echo $resultset_query[0][18]; $pan = $resultset_query[0][18]; ?></th>
		</tr>
		
		<tr>
			<th>Pan Image</th>
			<td></th>
		</tr>
		<tr>
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][19]; $pan_proof = $resultset_query[0][19]; ?>" style="width:80%; ">
		</th>
		</tr>
		
		<th colspan=2>
		<center>
		<?php if($resultset_query[0][20]=="N") { ?>
		<a href="#" data-bs-toggle="modal" data-bs-target="#myModal3" class="btn btn-danger" >Verify Now</a>
		<?php } 
		
		elseif($resultset_query[0][20]=="R") echo "<span style='color:red;'>REJECTED</span>"; 
		
		elseif($resultset_query[0][20]=="Y") echo "<span style='color:success;'>Approved</span>"; 	
		
		?>
		
		<center>
		</th>
		</tr>
		
	</tbody>
  </table>  

  
  
  </div>
  
  
  
      <div class="tab-pane container fade" id="location">
	  
	  <h3 class="mt-2">Customer Created Location</h3>
	  <div id="map" style="width:100%;height:400px;"></div>


<script> 
      function initMap() { 
        var test= {lat: <?php echo $lat; ?>, lng: <?php echo $lon; ?>}; 
        var map = new google.maps.Map(document.getElementById('map'), { 
          zoom: 18, 
          center: test 
        }); 
        var marker = new google.maps.Marker({ 
          position: test, 
          map: map 
        }); 
      } 
    </script> 
    <script async defer 
    src= 
"https://maps.googleapis.com/maps/api/js?key=AIzaSyDk7zrl661gs-igzdONLPbJJSAZg1j46DI&callback=initMap"> 
    </script> 
</div>
  
  
  
</div>



                                    </div>
                                </div>


	
        </div>
		
		
		<div class="col-lg-6 col-md-6 col-sm-12 col-xl-6">

                                                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">Loan Details</h3>
                                    </div>



                                    <div class="card-body">
                                        

<!-- Nav tabs -->
<ul class="nav nav-tabs" style="padding:0 10px;">
  <li class="nav-item" style="width:20%;">
    <a class="nav-link active" data-bs-toggle="tab" href="#loan" style="padding:8px; display:block;"><center>Loan </center></a>
  </li>

  </li>
  
    <li class="nav-item" style="width:20%;">
    <a class="nav-link" data-bs-toggle="tab" href="#location1" style="padding:8px; display:block;">Location</a>
  </li>
  
</ul>


<?php 

$lrid  = $_REQUEST["lrid"];

$sql = "select * from loan_request where  md5(loan_request_id) = '$lrid' ";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);
$cid = $resultset_query[0][2];
$lat = $resultset_query[0][13];
$lon = $resultset_query[0][14];





?>

<!-- Tab panes -->
<div class="tab-content" style="background-color:white; position:initial;">
  
  <div class="tab-pane container  active" id="loan">
<br>
  <table class="table table-striped">
	<tbody>
		<tr>
			<th>Loan Id</th>
			<td><?php echo $resultset_query[0][1]; ?></th>
		</tr>
		<tr>
			<th>Amount</th>
			<td>Rs.4,500</th>
		</tr>
		<tr>
			<th>Requested By</th>
			<td><?php echo $resultset_query[0][3]; ?></th>
		</tr>
		<tr>
			<th>Requested Name</th>
			<td><?php 
			
			if($resultset_query[0][3] == 'agent') 
			{
				$aid = $resultset_query[0][4];
				
			$sql = "select name from agent where  agent_id = '$aid' ";
$resultset_query1=$db_class->fetchdata_array($sql);

			echo $resultset_query1[0][0]; 
			}
			
			?></th>
		</tr>
		<tr>
			<th>Requested Date</th>
			<td><?php echo date("d-m-Y",strtotime($resultset_query[0][5])); ?></th>
		</tr>
		<tr>
			<th>Requested Time</th>
			<td><?php echo date("H:i",strtotime($resultset_query[0][6])); ?></th>
		</tr>
		
		<tr>
		<th colspan=2>
		
			
			<?php 

$lrid  = $_REQUEST["lrid"];

$sql = "select customer_id, request_status, reason from loan_request where  md5(loan_request_id) = '$lrid' ";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);
$cid = $resultset_query[0][0];
$rs = $resultset_query[0][1];
$reason = $resultset_query[0][2];

									
	$sql = " select 
	bank_verification_status,
	pan_verification_status,
	aadhar_card_verification_status, active_sts from customer
	where customer_id = '$cid'
	";
	
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);

$bv = $resultset_query[0][0];
$pv = $resultset_query[0][1];
$av = $resultset_query[0][2];
$as = $resultset_query[0][3];
	
if($bv == "Y" && $pv == "Y" && $av=="Y" && $as == "Y")
{
	
	if($rs == "Requested")
	{
	?>
		<center>
        <a href='reject-loan.php?lrid=<?php echo $lrid; ?>' class="btn btn-danger" onclick="return confirm('Are you sure to Reject?')" >Reject </a>
        <a href='approve-loan.php?lrid=<?php echo $lrid; ?>' class="btn btn-success" onclick="return confirm('Are you sure to Approve?')" >Approve </a>
        </center>
	<?php
	}elseif($rs == "Approved")
	{
		?>
	<center>
	<span style="color:green;">Loan Approved</span></center>
	<?php 
	}
else 
{
	?>
	<center>
	<span style="color:red;">Loan Rejected -  <?php echo $reason; ?> </span></center>
	<?php 
}	
}
if($bv == "N" || $pv == "N" || $av=="N")
{
?>
                <div class="card-alert alert alert-warning mb-0">
                                        Verification Pending
                                    </div>
<?php 
}
if($bv == "R" || $pv == "R" || $av=="R")
{
?>
                <div class="card-alert alert alert-danger mb-0">
                Some Proofs Rejected
                </div>
<?php 
}
?>
			
			
			
		</th>
		</tr>
	</tbody>
  </table>
  
  
  
  </div>
  
  
   <div class="tab-pane container fade" id="location1">
	  
	  <h3 class="mt-2">Loan Created Location</h3>
	  <div id="map1" style="width:100%;height:400px;"></div>


<script> 
      function initMap() { 
        var test= {lat: <?php echo $lat; ?>, lng: <?php echo $lon; ?>}; 
        var map = new google.maps.Map(document.getElementById('map1'), { 
          zoom: 18, 
          center: test 
        }); 
        var marker = new google.maps.Marker({ 
          position: test, 
          map: map 
        }); 
      } 
    </script> 
    <script async defer 
    src= 
"https://maps.googleapis.com/maps/api/js?key=AIzaSyDk7zrl661gs-igzdONLPbJJSAZg1j46DI&callback=initMap"> 
    </script> 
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



<!-- The Modal -->
<div class="modal" id="myModal1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Aadhar Verification</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <!-- Modal body -->
      <div class="modal-body">
	  <center>
        <table style="width:100%;">
		<tr>
			<td style="font-size:24px; font-weight:bold; padding-bottom:20px;"><center>Aadhar Card Number - <?php echo $aadhar; ?> </td>
		</tr>
		<tr>
			<td>
			<div style="width:100%; height:350px;   overflow: scroll;">
			<img src="<?php echo $aadhar_proof; ?>" style="width:80%;"> 
			
			</td>
		</tr>
		
		
		</table>
		</center>
      </div>

      <!-- Modal footer -->
      <div class="modal-footer">
       
		<a href="customer-verify.php?card=aadhar&cid=<?php echo $cid; ?>&lrid=<?php echo $lrid; ?>&status=R" class="btn btn-danger" onclick="return confirm('Are you sure to Reject?')">Reject</a>

			<a href="customer-verify.php?card=aadhar&cid=<?php echo $cid; ?>&lrid=<?php echo $lrid; ?>&status=Y" class="btn btn-success" onclick="return confirm('Are you sure to Approve?')">Approve</a>
		
      </div>

    </div>
  </div>
</div>
</div>


<!-- The Modal -->
<div class="modal" id="myModal2">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Bank Verification</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <!-- Modal body -->
      <div class="modal-body">
	  <center>
        <table style="width:100%;">
		<tr>
			<td style="font-size:24px; font-weight:bold; padding-bottom:20px;"><center>Bank Name - <?php echo $bn; ?> IFSC Code - <?php echo $ifsc; ?> </td>
		</tr>
		
		<tr>
			<td style="font-size:24px; font-weight:bold; padding-bottom:20px;"><center>Account Number - <?php echo $ano; ?>  UPI Id - <?php echo $upi; ?></td>
		</tr>
		
		
		
		
		<tr>
			<td>
			<div style="width:100%; height:350px;   overflow: scroll;">
			<img src="<?php echo $bank_proof; ?>" style="width:80%;"> 
			
			</td>
		</tr>
		
		
		</table>
		</center>
      </div>

      <!-- Modal footer -->
      <div class="modal-footer">
       
		<a href="customer-verify.php?card=bank&cid=<?php echo $cid; ?>&lrid=<?php echo $lrid; ?>&status=R" class="btn btn-danger" onclick="return confirm('Are you sure to Reject?')">Reject</a>

			<a href="customer-verify.php?card=bank&cid=<?php echo $cid; ?>&lrid=<?php echo $lrid; ?>&status=Y" class="btn btn-success" onclick="return confirm('Are you sure to Approve?')">Approve</a>
		
      </div>

    </div>
  </div>
</div>
</div>




<!-- The Modal -->
<div class="modal" id="myModal3">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Pan Verification</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <!-- Modal body -->
      <div class="modal-body">
	  <center>
        <table style="width:100%;">
		<tr>
			<td style="font-size:24px; font-weight:bold; padding-bottom:20px;"><center>PAN Card Number - <?php echo $pan; ?>  </td>
		</tr>
		
		
		
		
		
		
		<tr>
			<td>
			<div style="width:100%; height:350px;   overflow: scroll;">
			<img src="<?php echo $pan_proof; ?>" style="width:80%;"> 
			
			</td>
		</tr>
		
		
		</table>
		</center>
      </div>

      <!-- Modal footer -->
      <div class="modal-footer">
       
		<a href="customer-verify.php?card=pan&cid=<?php echo $cid; ?>&lrid=<?php echo $lrid; ?>&status=R" class="btn btn-danger" onclick="return confirm('Are you sure to Reject?')">Reject</a>

			<a href="customer-verify.php?card=pan&cid=<?php echo $cid; ?>&lrid=<?php echo $lrid; ?>&status=Y" class="btn btn-success" onclick="return confirm('Are you sure to Approve?')">Approve</a>
		
      </div>

    </div>
  </div>
</div>
</div>