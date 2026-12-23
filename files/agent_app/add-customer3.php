<?php include("admin-session-header.php");  

//Variable Declare:
$clientname=''; $mobileno=''; $emailid=''; $address=''; $dob=''; 
$clientnameErr=''; $mobilenoErr=''; $emailidErr=''; $addressErr=''; $dobErr=''; 
	
		
    //Submit Form 
    if($_SERVER["REQUEST_METHOD"] == "POST") 
    {
		
	  $customer_id = $_REQUEST["customer_id"];
    	
	  //Client Name Validation
      if(empty($_POST ["clientname"])) 
      {
        $clientnameErr = "Enter the name";
      }  
      else 
      {
        $clientname = $validation_class->test_input(trim($_POST["clientname"]));

         if (!preg_match("/^[a-zA-Z-' ]*$/", $clientname))
          {
            $clientnameErr = "Only letters and white space allowed";
    
          } 
      } 
	  
	  //Mobile No. Validation
	  if(empty($_POST ["mobileno"])) 
      {
         $mobilenoErr = "Enter the mobile number";
      }  
      else 
      {
        $mobileno = $validation_class->test_input($_POST["mobileno"]);
		//Check Phone No. exist or not
        $sql_phone="select mobileno from customer where mobileno='$mobileno' and customer_id <> '$customer_id' ";
		$num_rows1 = $db_class->fetch_numof_rows($sql_phone); //Get Number of rows
		if($num_rows1 <> 0) 
		{
			$mobilenoErr = "Mobile Number already Exist"; 
		}
		
		if (strlen($mobileno)!=10)
			$mobilenoErr = "Mobile Number Must Have 10 Digits";
      } 
	  
	  
	  if(empty($_POST ["wano"])) 
      {
         $wanoErr = "Enter the whatsapp number";
      }  
      else 
      {
        $wano = $validation_class->test_input($_POST["wano"]);
		
		
		if (strlen($wano)!=10)
			$wanoErr = "Whats Mobile Number Must Have 10 Digits";
      } 
	  
	  if(empty($_POST ["amn"])) 
      {
         $amnErr = "";
      }  
      else 
      {
        $amn = $validation_class->test_input($_POST["amn"]);
		
		
		if (strlen($amn)!=10)
			$amnErr = "Alternative Mobile Number Must Have 10 Digits";
      } 
	  
	  
	  if(empty($_POST ["cibil"])) 
      {
         $cibilErr = "Enter Cibil Score";
      }  
      else 
      {
        $cibil = $validation_class->test_input($_POST["cibil"]);
      }
	  
	  
	  
     
     //Email Validation
      if(empty($_POST ["emailid"])) 
      {
        $emailidErr = "Enter the emailid";
      }  
      else 
      {
        $emailid = $validation_class->test_input(trim($_POST["emailid"]));
		
		//Check Phone No. exist or not
        $sql_phone="select email_id from customer where email_id='$emailid' and customer_id <> '$customer_id' ";
		$num_rows1 = $db_class->fetch_numof_rows($sql_phone); //Get Number of rows
		if($num_rows1 <> 0) 
		{
			$emailidErr = "Email Id already Exist"; 
		}
		
      } 
	  
	  //address Validation
      if(empty($_POST ["caddress"])) 
      {
        $caddressErr = "Enter the current address";
      }  
      else 
      {
        $caddress = $validation_class->test_input(trim($_POST["caddress"]));
      } 

      //address Validation
      if(empty($_POST ["address"])) 
      {
        $addressErr = "Enter the address";
      }  
      else 
      {
        $address = $validation_class->test_input(trim($_POST["address"]));
      } 
	  
	  
	  //work Validation
      if(empty($_POST ["work"])) 
      {
        $workErr = "Enter the Work";
      }  
      else 
      {
        $work = $validation_class->test_input(trim($_POST["work"]));
      } 
	  
	  //nominee Validation
      if(empty($_POST ["nominee"])) 
      {
        $nomineeErr = "Enter the Nominee";
      }  
      else 
      {
        $nominee = $validation_class->test_input(trim($_POST["nominee"]));
      }

      //Customer date of birth Validation
      if(empty($_POST ["pin"])) 
      {
        $pinErr = "Enter Pincode";
      }  
      else 
      {
        $pin = $validation_class->test_input(trim($_POST["pin"]));
		
		if (strlen($pin)!=6)
			$pinErr = "Pincode Must Have 6 Digits";
      }
	  
	  if(empty($_POST ["cpin"])) 
      {
        $cpinErr = "Enter Pincode";
      }  
      else 
      {
        $cpin = $validation_class->test_input(trim($_POST["cpin"]));
		
		if (strlen($cpin)!=6)
			$cpinErr = "Current Pincode Must Have 6 Digits";
      }

	  if(empty($_POST ["dob"])) 
      {
        $dobErr = "Enter DOB";
      }  
      else 
      {
		$dob = $_POST["dob"];
        $dob2 = date("Y-m-d",strtotime($dob));
      }	  
	  
	  
	   if(empty($_POST ["onlyfilename"])) 
      {
        $onlyfilenameErr = "Upload Profile Image";
      }  
      else 
      {
        $onlyfilename = $validation_class->test_input(trim($_POST["onlyfilename"]));
      } 
	  
	  
	   if(empty($_POST ["onlyfilename1"])) 
      {
        $onlyfilename1Err = "Upload Aadhar Image";
      }  
      else 
      {
        $onlyfilename1 = $validation_class->test_input(trim($_POST["onlyfilename1"]));
      } 
	  

	  //No Error in Validation			
      if( empty($cibilErr) AND empty($amnErr) AND empty($nomineeErr) AND empty($workErr) AND empty($mobilenoErr) AND empty($emailidErr) AND empty($addressErr) AND empty($dobErr) AND empty($pinErr) AND empty($onlyfilenameErr)  AND empty($onlyfilename1Err) AND empty($wanoErr) )
      {

			//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");
			
			
	//$otp = rand(9999,100000);
//include_once("../library/abc_functions.php");
//sendsms("You mobile verification code is $otp - Shri Shti Ganapathi", "$mobileno","");		
			
			
			//fetch row from kutty billing customer table
		    $sql_cus= " update customer set 
work = '".$validation_class->PrepSQL($work)."',
nominee = '".$validation_class->PrepSQL($nominee)."',
whatsapp_no = '".$validation_class->PrepSQL($wano)."',
email_id = '".$validation_class->PrepSQL($emailid)."',
dob = '$dob2',
address = '".$validation_class->PrepSQL($address)."',
pincode = '".$validation_class->PrepSQL($pin)."',
alternative_mn = '".$validation_class->PrepSQL($amn)."',
cibil_score = '".$validation_class->PrepSQL($cibil)."',
current_address = '".$validation_class->PrepSQL($caddress)."',
current_pincode = '".$validation_class->PrepSQL($cpin)."',

profile_photo = '".$validation_class->PrepSQL($onlyfilename)."',
nominee_aadhar_image = '".$validation_class->PrepSQL($onlyfilename1)."'
 where customer_id = '$customer_id'

";
			

			
			$db_class->updatequery($sql_cus);  //Insert  query using insertquery() function
			
			
			$db_class->dbclose();		  // Db Connection Close Function
			
			header("Location: add-customer4.php?customer_id=".$customer_id."&mn=".$mobileno);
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
	
		<div class="form-group">
			<div class="form-floating">
			<input type="tel" class="form-control" id="floatingInput" placeholder="Cibil Score" name="cibil" value="<?php echo $cibil;?>" >
			<label for="floatingInput">Cibil Score</label>
			</div>
			<span class="err"><?php echo $cibilErr; ?></span>
		</div>
	
		<div class="form-group">
			<div class="form-floating">
			<input type="tel" class="form-control" id="floatingInput" placeholder="Mobile Number" name="mobileno" readonly value="<?php echo $resultset_query[0][1]; ?>" >
			<label for="floatingInput">Mobile Number</label>
			</div>
			<span class="err"><?php echo $mobilenoErr; ?></span>
		</div>
		
		<div class="form-group">
			<div class="form-floating">
			<input type="tel" class="form-control" id="floatingInput" placeholder="Alternative Mobile Number" name="amn" value="<?php echo $amn;?>" >
			<label for="floatingInput">Alternative Mobile Number</label>
			</div>
			<span class="err"><?php echo $amnErr; ?></span>
		</div>
		
		
		<div class="form-group">
			<div class="form-floating">
			<input type="tel" class="form-control" id="floatingInput" placeholder="Whatsapp Number" name="wano" value="<?php echo $wano;?>" >
			<label for="floatingInput">Whatsapp Number</label>
			</div>
			<span class="err"><?php echo $wanoErr; ?></span>
		</div>
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="email"  class="form-control" id="floatingInput" placeholder="Email Id" name="emailid" value="<?php echo $emailid;?>" >
			<label for="floatingInput">Email Id</label>
			</div>
			<span class="err"><?php echo $emailidErr; ?></span>
		</div>
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="date"  class="form-control" id="floatingInput" placeholder="DOB" name="dob" value="<?php echo $dob;?>" >
			<label for="floatingInput">DOB</label>
			</div>
			<span class="err"><?php echo $dobErr; ?></span>
		</div>
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="text"  class="form-control" id="caddress" placeholder="Enter Address" name="caddress" value="<?php echo $caddress;?>" >
			<label for="floatingInput">Current Address</label>
			</div>
			<span class="err"><?php echo $caddressErr; ?></span>
		</div>
		
		

		<div class="form-group ">
			<div class="form-floating">
			<input type="number"  class="form-control" id="cpin" placeholder="Enter Pincode" name="cpin" value="<?php echo $cpin;?>" >
			<label for="floatingInput">Current Pincode</label>
			</div>
			<span class="err"><?php echo $cpinErr; ?></span>
		</div>
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="checkbox" id="copyAddressCheckbox"  style='margin-top:5px;' >
			Same as Current Address
			</div>
			<span class="err"><?php echo $cpinErr; ?></span>
		</div>
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="text"  class="form-control" id="address" placeholder="Enter Address" name="address" value="<?php echo $address;?>" >
			<label for="floatingInput">Address</label>
			</div>
			<span class="err"><?php echo $addressErr; ?></span>
		</div>
		
		

		<div class="form-group ">
			<div class="form-floating">
			<input type="number"  class="form-control" id="pin" placeholder="Enter Pincode" name="pin" value="<?php echo $pin;?>" >
			<label for="floatingInput">Pincode</label>
			</div>
			<span class="err"><?php echo $pinErr; ?></span>
		</div>
		
		<input type="hidden" name="onlyfilename" id="onlyfilename">
		<input type="hidden" name="onlyfilename1" id="onlyfilename1">
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="text"  class="form-control" id="floatingInput" placeholder="Enter Work" name="work" value="<?php echo $work;?>" >
			<label for="floatingInput">Work</label>
			</div>
			<span class="err"><?php echo $workErr; ?></span>
		</div>
		
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="text"  class="form-control" id="floatingInput" placeholder="Enter Nominee" name="nominee" value="<?php echo $nominee;?>" >
			<label for="floatingInput">Nominee</label>
			</div>
			<span class="err"><?php echo $nomineeErr; ?></span>
		</div>
		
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
				<label for="inputPassword4" style="color:<?php echo $primary_color; ?>;font-size: 16px;font-weight: 400;padding-top:10px;margin-bottom: 0px;"> Customer Photo</label>

			</center>
						<span class="err"><?php echo $onlyfilenameErr; ?></span>


		</label>
	</form>
</div>


		<!---script for image crop model box is added in footer.php -->
<div class="image_area" style="display:flex;justify-content: center;align-items: center;margin-top: 10px;">
	<form method="post">
		<label for="upload_image1">	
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
			<img alt="250x250" id="uploaded_image1" width="100px" height="100px" src="../profile/default.png" style="border-radius:5px;">
			<?php } ?>

			<input type="file" name="image" class="image" id="upload_image1" style="display:none" accept="image/*"/>
			<div > <img src="camera.png" style="float: right;margin-top: -35%;position: relative;color: black;background-color: #ffffff; padding: 0%;border-radius: 50%;width:30%;height:30%;text-align:center;"></div>	
			<center>
				<label for="inputPassword4" style="color:<?php echo $primary_color; ?>;font-size: 16px;font-weight: 400;padding-top:10px;margin-bottom: 0px;"> Nominee Aadhar Card</label>

			</center>
						<span class="err"><?php echo $onlyfilename1Err; ?></span>


		</label>
	</form>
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
     
	 
	 <script>
$(document).ready(function() {
    // When the checkbox is checked or unchecked
    $('#copyAddressCheckbox').change(function() {
        // If the checkbox is checked, copy the value from currentAddress to permanentAddress
        if ($(this).is(':checked')) {
			
            $('#address').val($('#caddress').val());
            $('#pin').val($('#cpin').val());
        } else {
            // If the checkbox is unchecked, clear the permanent address field
            $('#address').val('');
            $('#pin').val('');
        }
    });
});

</script>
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













<div class="modal fade" id="modal-profile1" tabindex="-1" role="dialog" aria-labelledby="modalLabel" aria-hidden="true">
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
					<img src="" id="sample_image1" style="display: block; max-width: 100%; " />
				</div>
				<div class="col-md-4">
					<div class="preview_profile"></div>
				</div>
			</div>
		</div>
	</div>
	<div class="modal-footer">
		<button type="button" id="crop1" class="btn btn-primary">Crop</button>
		<button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="call_clos1()">Cancel</button>
	</div>
</div>
</div>
</div>


<script>
function call_clos1()
{
	 $("#modal-profile1").modal('toggle');

}



$(document).ready(function(){
	var $modal = $('#modal-profile1');
	var image = document.getElementById('sample_image1');
	var cropper;

	$('#upload_image1').change(function(event){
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

	$('#crop1').click(function(){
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
					url:'nominee-upload.php',
					method:'POST',
					data:{image:base64data, memberid:'<?php echo $uid; ?>'},
					success:function(data)
					{
						$modal.modal('hide');
						$('#uploaded_image1').attr('src', data);
						document.getElementById("onlyfilename1").value = data;
					}
				});
			};
		});
	});
	
});
</script>

<!-- Profile Photo Crop Code END -->