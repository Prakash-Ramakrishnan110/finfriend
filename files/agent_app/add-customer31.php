<?php include("admin-session-header.php");  

//Variable Declare:
$clientname=''; $mobileno=''; $emailid=''; $address=''; $dob=''; 
$clientnameErr=''; $mobilenoErr=''; $emailidErr=''; $addressErr=''; $dobErr=''; 
	
		
    //Submit Form 
    if($_SERVER["REQUEST_METHOD"] == "POST") 
    {
		
	  $customer_id = $_REQUEST["customer_id"];
	  $mn = $_REQUEST["mn"];
    	
	  //Client Name Validation
      if(empty($_POST ["otp"])) 
      {
        $otperr = "Enter the Verification Code";
      }  
      else 
      {
        $otp = $validation_class->test_input(trim($_POST["otp"]));
      } 
	  

        $sql_phone="select mobileno from customer where otp='$otp' and customer_id = '$customer_id' ";
		$num_rows1 = $db_class->fetch_numof_rows($sql_phone); //Get Number of rows
		if($num_rows1 == 0) 
		{
			$otperr = "Invalid OTP"; 
		}
		
		
	  

	  //No Error in Validation			
      if( empty($otperr)  )
      {

			//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");
			

			
			//fetch row from kutty billing customer table
		    $sql_cus= " update customer set 
mobileno = '".$validation_class->PrepSQL($mn)."',
otp = 'verified'
where customer_id = '$customer_id' ";
			

			
			$db_class->updatequery($sql_cus);  //Insert  query using insertquery() function
			
			
			$db_class->dbclose();		  // Db Connection Close Function
			
			header("Location: add-customer3.php?customer_id=".$customer_id);
			exit();
      }
   //---POST end---

}
   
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
	<div class="col-md-12 col-xl-6">
	
	
	<div class="card">
	<?php
$customer_id = $_REQUEST["customer_id"];
	
	$sql = "select name, mobileno from customer where customer_id = '$customer_id'  ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
	$mobileno=	$resultset_query[0][1];
		?>
	<div class="card-header" style="padding-bottom:2px;">
		<h3 class="card-title " style="margin-bottom:0px;">Details for <?php echo $resultset_query[0][0]; ?></h3> 
	
		
		
	</div>
		<form id="myForm1" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>" enctype="multipart/form-data">
	
	<div class="card-body" style="padding-top:8px;">
	
	<nav aria-label="breadcrumb" class="mt-0">
	<ol class="breadcrumb breadcrumb-style2 mb-2">
		<li class="breadcrumb-item1">
			<a href="#">Aadhar </a> 
		</li>
		<li class="breadcrumb-item1">
			<a href="#"><b><u>Personal</u></b>  </a>
		</li>
		<li class="breadcrumb-item1">
			<a href="#">Bank  </a>
		</li>
		<li class="breadcrumb-item1">
			<a href="#">Pan  </a>
		</li>
	</ol>
	</nav>
	
	<input type="hidden" name="customer_id" value="<?php echo $_REQUEST["customer_id"]; ?>">
	<input type="hidden" name="mn" value="<?php echo $_REQUEST["mn"]; ?>">
	
		<div class="form-group mt-5">
			
			<label for="floatingInput">Mobile Number</label> - 
			<?php echo $_REQUEST["mn"]; ?>
			
		</div>
		
		
		<div class="form-group">
			<div class="form-floating">
			<input type="number" class="form-control" id="floatingInput" placeholder="Enter Verification Code sent to your Mobile Number" name="otp" value="<?php echo $otp;?>" >
			<label for="floatingInput">Verification Code</label>
			</div>
			<span class="err"><?php echo $otperr; ?></span>
		</div>
		
		
		<div class="form-footer mt-2">
			<center>
				<div id="some_div"></div>
			</center>
		</div>
		
		
	
		<div class="form-footer mt-2">
			<center>
			<button type="submit" class="btn btn-primary">NEXT </button> &nbsp;&nbsp;&nbsp;
			</center>
		</div>
	</div>
</form>
	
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


<?php 

	$sql = "select  otp from customer where customer_id = '$customer_id'  ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
	
	$otp=	$resultset_query[0][0];
	
?>

<script>
var timeLeft = 30;
var elem = document.getElementById('some_div');
var timerId = setInterval(countdown, 1000);

function countdown() {
    if (timeLeft == -1) {
        clearTimeout(timerId);
        doSomething();
    } else {
        elem.innerHTML = timeLeft + ' seconds remaining to resend code';
        timeLeft--;
    }
}

function doSomething() {
    elem.innerHTML = "<a onclick='resend_otp(\"<?php echo $otp; ?>\", \"<?php echo $_REQUEST["mn"]; ?>\")' value='Resend OTP' class='btn btn-sm btn-secondary'>Resend OTP </a>";
}

function resend_otp(code,mn)
{
	$.ajax({
                url: 'resend-code.php',
                type: 'POST',
                data: {code: code, mn:mn},
                success: function (result) {
                    document.getElementById('some_div').innerHTML="OTP Sent";
                }
            });
}
</script>