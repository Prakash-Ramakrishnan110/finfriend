<?php include("admin-session-header.php");  

?>

<!doctype html>
<html lang="en" dir="ltr">

<?php include("header.php"); ?>

<body class="app sidebar-mini ltr light-mode">


    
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
            <div class="main-content app-content">
                <div class="side-app">

                    <!-- CONTAINER -->
                    <div class="main-container container-fluid">

<!-- ROW-1 -->
	<div class="row">
	
				        <div class="col-lg-12 col-md-12 col-sm-12 col-xl-12">
<div class="card">
	
	<div class="card-header" style="padding-bottom:2px;">
		<h3 class="card-title " style="margin-bottom:0px;">Loan Summary</h3> 
	
		
		
	</div>
	<div class="card-body">

<!-- Nav tabs -->
<ul class="nav nav-tabs" style="padding:0 10px;">
  <li class="nav-item" style="width:20%;">
    <a class="nav-link active" data-bs-toggle="tab" href="#loan" style="padding:8px; display:block;"><center>Loan</center></a>
  </li>
  <li class="nav-item" style="width:20%;">
    <a class="nav-link" data-bs-toggle="tab" href="#payment" style="padding:8px; display:block;">Payment</a>
  </li>
  
  
</ul>

<?php 
$cid = $_REQUEST["customer_id"];
$sql = "select * from customer where  customer_id = $cid ";
//echo $sql;
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);




?>

<!-- Tab panes -->
<div class="tab-content" style="background-color:white; position:initial;">
  
	<div class="tab-pane container  active" id="loan">
<br>
<div class="table-responsive">
  <table class="table table-striped">
	<thead>
		<tr>
			<th>Loan Id</th>
			<th>Request Details</th>
			<th>Agent</th>
			<th>Approve / Reject Details</th>
			<th>Status</th>
			<th>Pay</th>
		</tr>
	</thead>
	<tbody>
	<?php 
	$sql = "select * from loan_request where customer_id = $cid";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$loan_id = $resultset_query[$i][1];
		
		$req_by = $resultset_query[$i][3];
		$req_by_id = $resultset_query[$i][4];
		$req_date = date("d-m-Y",strtotime($resultset_query[$i][5]));
		$req_time = date("h:i a",strtotime($resultset_query[$i][6]));
		
		
		$req_sts_by = $resultset_query[$i][8];
		$req_sts_by_id = $resultset_query[$i][9];
		$req_sts_date = date("d-m-Y",strtotime($resultset_query[$i][10]));
		$req_sts_time = date("h:i a",strtotime($resultset_query[$i][11]));
		
		$reason = $resultset_query[$i][12];
		$status = $resultset_query[$i][7];
		
		$customer_id = $resultset_query[$i][2];
		
		echo "<tr>";
		echo "<td>$loan_id</td>";
		
		if($req_by == "agent")
		{
			$sql = "select name from agent where agent_id = '$req_by_id'";
			$resultset_query1 =$db_class->fetchdata_array($sql);
			$agent_name = $resultset_query1[0][0];
			
			echo "<td> $agent_name / $req_date / $req_time </td>";
		}
		elseif($req_by == "customer")
		{
			echo "<td> Customer / $req_date / $req_time </td>";
		}
		
		
		$sql = "select name, agent_id from customer where customer_id = '$customer_id'";
		$resultset_query1 =$db_class->fetchdata_array($sql);
		$customer_name = $resultset_query1[0][0];
		$agent_id = $resultset_query1[0][1];
			
			
		$sql = "select name from agent where agent_id = '$agent_id'";
		$resultset_query1 =$db_class->fetchdata_array($sql);
		$agent_name = $resultset_query1[0][0];
		
		echo "<td> $agent_name </td>";
		
		
		if($req_sts_by == "")
		{
			echo "<td>-</td>";
		}
		else
		{
		if($req_sts_by == "admin")
		{
			$sql = "select users_contact_name from admin where admin_id = '$req_sts_by_id'";
			
			
			$resultset_query1 =$db_class->fetchdata_array($sql);
			$admin_name = $resultset_query1[0][0];
			
			echo "<td> $admin_name / $req_sts_date / $req_sts_time / $reason </td>";
		}
		else 
			echo "<td>  $req_sts_by / $req_sts_date / $req_sts_time  / $reason  </td>";
		
		}

		
		echo "<td>  $status </td>";
		
		if($status == "Approved")
		{
			$sql = "select status from loan_disbursed where loan_id = '$loan_id'";
			$resultset_query1 =$db_class->fetchdata_array($sql);
			$app_status = $resultset_query1[0][0];
			if($app_status == "disbursed")
				echo "<td>Not Paid</td>";
			else 
				echo "<td>Paid</td>";
				
		}
		
		
		echo "</tr>";
	}
}else 
echo "<tr><td colspan=6><center> Loans not found </center></td></tr>";
	?>

	</tbody>
	</table>
	</div>
	</div>
	
	
	
	
	
	<div class="tab-pane container  active" id="payment">
<br>
<div class="table-responsive">

  <table class="table table-striped">
	<thead>
		<tr>
			<th>Loan Id</th>
			<th>Due Date</th>
			<th>Status</th>
			<th>Payment Type</th>
			<th>Due Amount</th>
			<th>Fine Amount</th>
			<th>Total Amount </th>
			<th>Paid Details</th>
		</tr>
	</thead>
	<tbody>
	<?php 
	$sql = "select * from loan_schedule where customer_id = $cid order by loan_schedule_id desc";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$loan_id = $resultset_query[$i][1];
		$due_date = date("d-m-Y",strtotime($resultset_query[$i][7]));
		$loan_due_date = $resultset_query[$i][7];
		$status = $resultset_query[$i][9];
		$due_amount = $resultset_query[$i][8];
		
		
		if($status == "Paid")
		{
			$payment_type = $resultset_query[$i][10];
			$fine_days = $resultset_query[$i][11];
			$fine_amount = $resultset_query[$i][12];
			$total_amount = $resultset_query[$i][13];
			
			$pay_date = date("d-m-Y",strtotime($resultset_query[$i][14]));
			$pay_time = date("h:i a",strtotime($resultset_query[$i][15]));
			$pay_by = $resultset_query[$i][16];
			$pay_by_id = $resultset_query[$i][17];
			
			if($pay_by == "agent")
			{
				$sql = "select name from agent where agent_id = '$req_by_id'";
				$resultset_query1 =$db_class->fetchdata_array($sql);
				$pay_name = $resultset_query1[0][0];
			}
			else 
				$pay_name = "-";
		}
		else 
		{
			
			$payment_type = "-";
			
			
			
	$cip= $_SERVER['REMOTE_ADDR'];
	$timezone = new DateTimeZone("Asia/Kolkata" );
	$date = new DateTime();
	$date->setTimezone($timezone );
	$t = $date->format( 'H:i:s A');
	$d = $date->format( "Y-m-d");
	
$date1=date_create($d);
$date2=date_create($loan_due_date);
$diff=date_diff($date2,$date1);
$fine_days = $diff->format("%a");

if($diff->format("%R")=="-")
	$fine_days = $fine_days * -1;
	
	if($fine_days >0)
	{
		
		$fine_amount = number_format($fine_days * 70,2);
		$total_amount =number_format((2500 + $fine_amount),2);
	}
	else 
	{
		$fine_days = 0;
		$fine_amount = 0.00;
		$total_amount = 2500.00;
	}
			
			
			
			
	
			
			
			$pay_date = "-";
			$pay_time = "-";
			$pay_by = "-";
			$pay_by_id = "-";
			$pay_name = "-";
		}
		
	
		
		echo "<tr><td>$loan_id</td>";
		echo "<td>$due_date</td>";
		echo "<td>$status</td>";
		echo "<td>$payment_type</td>";
		echo "<td style='text-align:right;'> $due_amount </td>";
		echo "<td style='text-align:right;'>($fine_days) $fine_amount </td>";
		echo "<td style='text-align:right;'>$total_amount </td>";
		echo "<td > $pay_name / $pay_date / $pay_time </td>";
		echo "</tr>";
		
	}
}
?>
	</tbody>
	</table>
	</div>
	</div>
	
	
	
	
	</div>
	</div>
	</div>
	</div>
	
	
	
	
	        <div class="col-lg-6 col-md-6 col-sm-12 col-xl-6">
<div class="card">
	
	<div class="card-header" style="padding-bottom:2px;">
		<h3 class="card-title " style="margin-bottom:0px;">Customer Summary</h3> 
	
		
		
	</div>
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
$cid = $_REQUEST["customer_id"];
$sql = "select * from customer where  customer_id = $cid ";
$resultset_count=$db_class->fetch_numof_rows($sql);
$resultset_query=$db_class->fetchdata_array($sql);




?>

<!-- Tab panes -->
<div class="tab-content" style="background-color:white; position:initial;">
  
  <div class="tab-pane container  active" id="personal">
<br>
<div class="table-responsive">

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
			<th>Work</th>
			<td><?php echo $resultset_query[0][41]; ?></th>
		</tr>
		
		<tr>
			<th>Nominee</th>
			<td><?php echo $resultset_query[0][42]; ?></th>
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
  </div>
  
  
    <div class="tab-pane container fade" id="bank">
<br>
<div class="table-responsive">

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
  </div>
  
  
  
  <div class="tab-pane container fade" id="aadhar">

<br>
<div class="table-responsive">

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
</div>  

    <div class="tab-pane container fade" id="pan">

<br>
<div class="table-responsive">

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
  
      <div class="tab-pane container fade" id="location">
	  
	  <br>
	  <div class="table-responsive">

  <table class="table table-striped">
	<tbody>
		<tr>
			<th>Location captured at registration</th>
		</tr>
		
		<tr>
			<td>
			
			<?php 
			$lat =  $resultset_query[0][24]; 
			$lon =  $resultset_query[0][25]; 
			
			?>
			
			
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
	<!-- ROW-1 END -->
	

</div>
<!-- CONTAINER END -->
</div>
</div>
<!--app-content close-->

</div>
</div>



<?php include("footer.php"); ?>
     
</body>
</html>


<!-- Profile Photo Crop Code Start -->

<style>
.preview_profile {
	overflow: hidden;
	width: 160px; 
	height: 160px;
	margin: 10px;
	border: 1px solid red;
}	
</style>

<link rel="stylesheet" href="crop/dropzone.css" />
<link href="crop/cropper.css" rel="stylesheet"/>
<script src="crop/dropzone.js"></script>
<script src="crop/cropper.js"></script>

<div class="modal fade" id="modal-profile" tabindex="-1" role="dialog" aria-labelledby="modalLabel" aria-hidden="true">
<div class="modal-dialog modal-lg" style="max-width: 1000px !important; " role="document">
<div class="modal-content">
	<div class="modal-header">
		<h5 class="modal-title">Crop Image Before Upload</h5>
		<button type="button" class="close" data-dismiss="modal" aria-label="Close">
		</button>
	</div>
	<div class="modal-body">
		<div class="img-container">
			<div class="row">
				<div class="col-md-8">
					<img src="" id="sample_image" style="display: block; max-width: 100%; " />
				</div>
				<div class="col-md-4">
					<div class="preview_profile"></div>
				</div>
			</div>
		</div>
	</div>
	<div class="modal-footer">
		<button type="button" id="crop" class="btn btn-primary">Crop</button>
		<button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="call_clos()">Cancel</button>
	</div>
</div>
</div>
</div>


<script>
function call_clos()
{
	 $("#modal-profile").modal('toggle');

}



$(document).ready(function(){
	var $modal = $('#modal-profile');
	var image = document.getElementById('sample_image');
	var cropper;

	$('#upload_image').change(function(event){
		var files = event.target.files;



		var done = function(url){
			image.src = url;
			$modal.modal('show');
		};

		if(files && files.length > 0)
		{
			reader = new FileReader();
			reader.onload = function(event)
			{
				done(reader.result);
			};
			reader.readAsDataURL(files[0]);
		}
	});

	$modal.on('shown.bs.modal', function() {
		cropper = new Cropper(image, {
			aspectRatio: 0,
			viewMode: 2,
			preview:'.preview_profile'
		});
	}).on('hidden.bs.modal', function(){
		cropper.destroy();
   		cropper = null;
	});

	$('#crop').click(function(){
		canvas = cropper.getCroppedCanvas({
			width:800,
			height:750
		});

		canvas.toBlob(function(blob){
			url = URL.createObjectURL(blob);
			var reader = new FileReader();
			reader.readAsDataURL(blob);
			reader.onloadend = function(){
				var base64data = reader.result;
				$.ajax({
					url:'profile-upload.php',
					method:'POST',
					data:{image:base64data, memberid:'<?php echo $uid; ?>'},
					success:function(data)
					{
						$modal.modal('hide');
						$('#uploaded_image').attr('src', data);
						document.getElementById("onlyfilename").value = data;
					}
				});
			};
		});
	});
	
});
</script>

<!-- Profile Photo Crop Code END -->


