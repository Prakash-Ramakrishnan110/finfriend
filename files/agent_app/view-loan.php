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
		
		<!-- Nav tabs -->
<ul class="nav nav-tabs" style="padding:0 10px;">
  <li class="nav-item" style="width:25%;">
    <a class="nav-link active" data-bs-toggle="tab" href="#loan" style="padding:8px; display:block;"><center>Current Loan</center></a>
  </li>
  <li class="nav-item" style="width:25%;">
    <a class="nav-link" data-bs-toggle="tab" href="#previous" style="padding:8px; display:block;">Previous Loan</a>
  </li>
</ul>
	
<div class="tab-content" style="background-color:white; position:initial;">
  
  <div class="tab-pane container  active" id="loan">
  <?php 
  $cid = $_REQUEST["cid"];
  $sql = "select * from loan_disbursed where status = 'disbursed' and customer_id = '$cid'";
	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
  
  if($resultset_count != 0)
  {
	  $ldid = $resultset_query[0][0];
  ?>
  
<br>

	<table class="table table-striped">
	<tbody>
		<tr>
			<th>Loan Id</th>
			<td><?php echo $resultset_query[0][2]; ?></th>
		</tr>
		<tr>
			<th>Amount</th>
			<td>Rs.5,000</th>
		</tr>
		<tr>
			<th>Requested By</th>
			<td><?php echo $resultset_query[0][4]; ?></th>
		</tr>
		<tr>
			<th>Requested Name</th>
			<td><?php 
			
			if($resultset_query[0][4] == 'agent') 
			{
				$aid = $resultset_query[0][5];
				
			$sql = "select name from agent where  agent_id = '$aid' ";
$resultset_query1=$db_class->fetchdata_array($sql);

			echo $resultset_query1[0][0]; 
			}
			
			?></th>
		</tr>
		<tr>
			<th>Disbursed Date</th>
			<td><?php echo date("d-m-Y",strtotime($resultset_query[0][6])); ?></th>
		</tr>
		<tr>
			<th>Disbursed Time</th>
			<td><?php echo date("H:i",strtotime($resultset_query[0][7])); ?></th>
		</tr>
		
		<tr>
			<th>Disbursed Type</th>
			<td><?php echo $resultset_query[0][13]; ?></th>
		</tr>
		
		<tr>
			<th>Reference Number (if any)</th>
			<td><?php echo $resultset_query[0][14]; ?></th>
		</tr>
	</table>
	
	<br>
	<h4> Payment Details </h4>
	
	<table class="table table-striped">
	<thead>
	<tr>
		<th>Due Date</th>
		<th>Amount</th>
		<th>Fine Amount </th>
		<th>Total Amount </th>
		<th>Paid Date </th>
	</tr>
	</thead>
	<tbody>
	
<?php 
	$sql = "select * from loan_schedule where loan_disbursed_id = '$ldid'";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		if($resultset_query[$i][9]=="pending")
		{
			
			$ldd = $resultset_query[$i][7];
			$lda = $resultset_query[$i][8];	
			$lfd = $resultset_query[$i][11];	
			$lfa = $resultset_query[$i][12];	
			$lta = $resultset_query[$i][13];	
			$lpd = $resultset_query[$i][14];	
			
	$cip= $_SERVER['REMOTE_ADDR'];
	$timezone = new DateTimeZone("Asia/Kolkata" );
	$date = new DateTime();
	$date->setTimezone($timezone );
	$t = $date->format( 'H:i:s A');
	$d = $date->format( "Y/m/d");
	
$date1=date_create($d);
$date2=date_create($ldd);
$diff=date_diff($date2,$date1);
$fine_days = $diff->format("%a");

if($diff->format("%R")=="-")
	$fine_days = $fine_days * -1;

	if($fine_days >0)
	{
		
		$fine_amount = $fine_days * 30;
		$total_amount = 2500 + $fine_amount;
	}
	else 
	{
		$fine_days = 0;
		$fine_amount = 0;
		$total_amount = 2500;
	}
			
			echo "<tr>";
			echo "<td>".date("d-m-Y",strtotime($ldd))."</td>";
			echo "<td style='text-align:right;'>$lda</td>";
			echo "<td style='text-align:right;'>$fine_amount ($fine_days)</td>";
			echo "<td style='text-align:right;'>$total_amount</td>";
			echo "<td>-</td>";
			echo "</tr>";
		}
		else 
		{
			echo "<tr>";
			echo "<td>".date("d-m-Y",strtotime($ldd))."</td>";
			echo "<td style='text-align:right;'>$lda</td>";
			echo "<td style='text-align:right;'>$lfa ($lfd) </td>";
			echo "<td style='text-align:right;'>$lta</td>";
			echo "<td>".date("d-m-Y",strtotime($lpd))."</td>";
			echo "</tr>";
		}			
		
		
	}
}
?>
		
	
	</tbody>
	</table>
		
		
  <?php } else { echo "NO CURRENT LOAN"; } ?>
	<br>
</div>


<div class="tab-pane container " id="previous">

<table class="table table-striped">
	<thead>
	<tr>
		<th>Due Date</th>
		<th>Amount</th>
		<th>Fine Amount </th>
		<th>Total Amount </th>
		<th>Paid Date </th>
	</tr>
	</thead>
	<tbody>

<?php 
$cid = $_REQUEST["cid"];
$sql = "select * from loan_schedule where loan_disbursed_id in (select loan_disbursed_id from loan_disbursed where status = 'Paid' and customer_id = '$cid') ";

$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{

		$ldd = $resultset_query[$i][7];
		$lda = $resultset_query[$i][8];	
		$lfd = $resultset_query[$i][11];	
		$lfa = $resultset_query[$i][12];	
		$lta = $resultset_query[$i][13];	
		$lpd = $resultset_query[$i][14];
		
		echo "<tr>";
		echo "<td>".date("d-m-Y",strtotime($ldd))."</td>";
		echo "<td style='text-align:right;'>$lda</td>";
		echo "<td style='text-align:right;'>$lfa ($lfd) </td>";
		echo "<td style='text-align:right;'>$lta</td>";
		echo "<td>".date("d-m-Y",strtotime($lpd))."</td>";
		echo "</tr>";
	}
	
	echo "</tbody></table>";
}
else 
{
	echo "NO Previous Loan";
}
?>			
<br>			

</div>

</div>	
		
		
		
		</div>
		
		
		
        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6">


<!-- Nav tabs -->
<ul class="nav nav-tabs" style="padding:0 10px;">
  <li class="nav-item" style="width:25%;">
    <a class="nav-link active" data-bs-toggle="tab" href="#personal" style="padding:8px; display:block;"><center>Personal</center></a>
  </li>
  <li class="nav-item" style="width:25%;">
    <a class="nav-link" data-bs-toggle="tab" href="#aadhar" style="padding:8px; display:block;">Aadhar</a>
  </li>
  <li class="nav-item" style="width:25%;">
    <a class="nav-link" data-bs-toggle="tab" href="#bank" style="padding:8px; display:block;">Bank</a>
  </li>
  <li class="nav-item" style="width:25%;">
    <a class="nav-link" data-bs-toggle="tab" href="#pan" style="padding:8px; display:block;">Pan</a>
  </li>
  
</ul>

<?php 
$cid = $_REQUEST["cid"];
$sql = "select * from customer where  customer_id = $cid ";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);




?>

<!-- Tab panes -->
<div class="tab-content" style="background-color:white; position:initial;">
  
  <div class="tab-pane container  active" id="personal">
<br>
  <table class="table table-striped">
	<tbody>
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
			<td><?php echo $resultset_query[0][12]; ?></th>
		</tr>
		<tr>
			<th>Account Number</th>
			<td><?php echo $resultset_query[0][13]; ?></th>
		</tr>
		<tr>
			<th>IFSC Code</th>
			<td><?php echo $resultset_query[0][14]; ?></th>
		</tr>
		<tr>
			<th>UPI Id</th>
			<td><?php echo $resultset_query[0][15]; ?></th>
		</tr>
		
		<tr>
			<th>Bank Passbook Image</th>
			<td></th>
		</tr>
		<tr>
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][16]; ?>" style="width:80%; ">
		</th>
		</tr>
	</tbody>
  </table>
  
  
  
  </div>
  
  
  
  <div class="tab-pane container fade" id="aadhar">

<br>
  <table class="table table-striped">
	<tbody>
		<tr>
			<th>Aadhar Card Number</th>
			<td><?php echo $resultset_query[0][21]; ?></th>
		</tr>
		
		<tr>
			<th>Aadhar Image</th>
			<td></th>
		</tr>
		<tr>
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][22]; ?>" style="width:80%; ">
		</th>
		</tr>
		
		
		<tr>
			<th>Nominee Aadhar Image</th>
			<td></th>
		</tr>
		<tr>
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][45]; ?>" style="width:80%; ">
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
			<td><?php echo $resultset_query[0][18]; ?></th>
		</tr>
		
		<tr>
			<th>Pan Image</th>
			<td></th>
		</tr>
		<tr>
		<th colspan=2>
			<img src="<?php echo $resultset_query[0][19]; ?>" style="width:80%; ">
		</th>
		</tr>
	</tbody>
  </table>  

  
  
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