<?php include("admin-session-header.php");  

//Variable Declare:
$clientname=''; $mobileno=''; $emailid=''; $address=''; $dob=''; 
$clientnameErr=''; $mobilenoErr=''; $emailidErr=''; $addressErr=''; $dobErr=''; 
	
		
    //Submit Form 
    if($_SERVER["REQUEST_METHOD"] == "POST") 
    {
    	$customer_id = $_REQUEST["customer_id"];
	  //Client Name Validation
      if(empty($_POST ["pan"])) 
      {
        $panErr = "Enter the PAN Number";
      }  
      else 
      {
        $pan = $validation_class->test_input(trim($_POST["pan"]));
      } 
	  
	  if(empty($_POST ["onlyfilename"])) 
      {
        $onlyfilenameErr = "Upload Pan Card";
      }  
      else 
      {
        $onlyfilename = $validation_class->test_input(trim($_POST["onlyfilename"]));
      } 

	  //No Error in Validation			
      if(empty($panErr) AND empty($onlyfilenameErr) )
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
pan_card_no = '".$validation_class->PrepSQL($pan)."',
pan_proof = '".$validation_class->PrepSQL($onlyfilename)."',
bank_verification_status = 'N',
pan_verification_status = 'N',
aadhar_card_verification_status = 'N',
active_sts = 'N'

where customer_id = '$customer_id'

";
			

			
			$db_class->updatequery($sql_cus);  //Insert  query using insertquery() function
			
			
			$db_class->dbclose();		  // Db Connection Close Function
			
			header("Location: customer.php?r=1");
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

	$sql = "select name from customer where customer_id = '$customer_id'  ";
	

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
			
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
			<a href="#">Personal  </a>
		</li>
		<li class="breadcrumb-item1">
			<a href="#">Bank  </a>
		</li>
		<li class="breadcrumb-item1">
			<a href="#"><b><u>Pan </u></b> </a>
		</li>
	</ol>
	</nav>
	
		<div class="form-group">
			<div class="form-floating">
			<input type="text" class="form-control" id="floatingInput" placeholder="Pan Card Number" name="pan" value="<?php echo $pan;?>" style="text-transform:uppercase;">
			<label for="floatingInput">PAN Card Number</label>
			</div>
			<span class="err"><?php echo $panErr; ?></span>
		</div>
				<input type="hidden" name="onlyfilename" id="onlyfilename">

		<input type="hidden" name="customer_id" value="<?php echo $_REQUEST["customer_id"]; ?>">

		
		
		<!---script for image crop model box is added in footer.php -->
<div class="image_area" style="display:flex;justify-content: center;align-items: center;margin-top: 10px;">
	<form method="post">
		<label for="upload_image">	
			<?php 							
			if ($photo<>"")
			{
				?>						
           <img src="<?php echo $photo;?>"  class="avatar-img img-thumbnail" style="border-radius:50%;object-fit:contain;width:80px;height:80px; padding:0px;border: 1px solid gray; " />
			<?php 
			}
			else
			{
				?>
			<img alt="250x250" id="uploaded_image" width="100px" height="100px" src="../profile/default.png" style="border-radius:5px;">
			<?php } ?>

			<input type="file" name="image" class="image" id="upload_image" style="display:none" accept="image/*"/>
			<div > <img src="camera.png" style="float: right;margin-top: -35%;position: relative;color: black;background-color: #ffffff; padding: 0%;border-radius: 50%;width:30%;height:30%;text-align:center;"></div>	
			<center>
				<label for="inputPassword4" style="color:<?php echo $primary_color; ?>;font-size: 16px;font-weight: 400;padding-top:10px;margin-bottom: 0px;"> PAN Card </label>

			</center>


		</label>
	</form>
</div>

						<span class="err"><?php echo $onlyfilenameErr; ?></span>

		
		
	
		<div class="form-footer mt-2">
			<center>
			<a href="#" onclick="history.back()" class="btn btn-warning" >Back</a>
			<button type="submit" class="btn btn-primary">Save </button> &nbsp;&nbsp;&nbsp;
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
	 
	 
</body>
</html>