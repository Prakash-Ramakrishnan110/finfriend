<?php include("admin-session-header.php");  

//Variable Declare:
$clientname=''; $mobileno=''; $emailid=''; $address=''; $dob=''; 
$clientnameErr=''; $mobilenoErr=''; $emailidErr=''; $addressErr=''; $dobErr=''; 
	
		
    //Submit Form 
    if($_SERVER["REQUEST_METHOD"] == "POST") 
    {
    
	  $onlyfilename = $_POST ["onlyfilename"];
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
	  if(empty($_POST ["aadhar"])) 
      {
        $aadharErr = "Enter the aadhar number";
      }  
      else 
      {
        $aadhar = $validation_class->test_input($_POST["aadhar"]);
		
		if (strlen($aadhar)!=12)
			$aadharErr = "Aadhar Must Have 12 Digits";
      } 
	  
	  	  //Mobile No. Validation
	  if(empty($_POST ["otp"])) 
      {
        $otpErr = "Enter the OTP";
      }  
      else 
      {
        $otp = $validation_class->test_input($_POST["otp"]);
      } 
     
     

	  //No Error in Validation			
      if(empty($clientnameErr) AND empty($aadharErr) AND empty($otpErr) )
      {

			//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");
			$pwd2 = md5($pwd);
			
			

			$lat = $_COOKIE["lat"];
			$long = $_COOKIE["long"];
			
			//fetch row from customer table
		    $sql_cus= "INSERT INTO `customer`(`customer_id`,  `name`, `aadhar_card_no`, `aadhar_card_proof`,  `latitude`, `longitude`, `active_sts`, `created_date`, `created_time`, `created_by`, `created_by_id`,`agent_id`) VALUES ('NULL','".$validation_class->PrepSQL($clientname)."','".$validation_class->PrepSQL($aadhar)."','".$validation_class->PrepSQL($onlyfilename)."','".$validation_class->PrepSQL($lat)."',
			'".$validation_class->PrepSQL($long)."',
			'','$d','$t','$utype','$uid','$uid')";
			

			
			$db_class->insertquery($sql_cus);  //Insert  query using insertquery() function
			$lid = $db_class->connection->insert_id;
			
			$db_class->dbclose();		  // Db Connection Close Function
			
			//$status = "Admin Created  - $clientname  ";
			header("Location: add-customer3.php?customer_id=".$lid);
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
	
	<div class="card-header" style="padding-bottom:2px;">
		<h3 class="card-title " style="margin-bottom:0px;">Create Customer</h3> 
	
		
		
	</div>
		<form id="myForm1" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>" enctype="multipart/form-data">
	
	<div class="card-body" style="padding-top:8px;">
	
	<nav aria-label="breadcrumb" class="mt-0">
	<ol class="breadcrumb breadcrumb-style2 mb-2">
		<li class="breadcrumb-item1">
			<a href=""><b><u>Aadhar</u></b> </a> 
		</li>
		<li class="breadcrumb-item1">
			<a href="">Personal  </a>
		</li>
		<li class="breadcrumb-item1">
			<a href="">Bank  </a>
		</li>
		<li class="breadcrumb-item1">
			<a href="">Pan  </a>
		</li>
	</ol>
	</nav>
	
		<div class="form-group">
			<div class="form-floating">
			<input type="text" class="form-control" id="floatingInput" placeholder="Name" name="clientname" value="<?php echo $_REQUEST["clientname"]; ?>" readonly >
			<label for="floatingInput">Name</label>
			</div>
			<span class="err"><?php echo $clientnameErr; ?></span>
		</div>
		
		<div class="form-group ">
			<div class="form-floating">
			<input type="number"  class="form-control" id="floatingInput" placeholder="Aadhar Number" name="aadhar" value="<?php echo $_REQUEST["aadhar"];?>" readonly>
			<label for="floatingInput">Aadhar Number</label>
			</div>
			<span class="err"><?php echo $aadharErr; ?></span>
		</div>
		
		
		<input type="hidden" name="onlyfilename" value="<?php echo $_REQUEST["onlyfilename"];?>" readonly>

		
		<div class="form-group ">
			<div class="form-floating">
			<input type="number"  class="form-control" id="floatingInput" placeholder="Enter OTP" name="otp" value="<?php echo $otp;?>" >
			<label for="floatingInput">Enter OTP</label>
			</div>
			<span class="err"><?php echo $otpErr; ?></span>
		</div>
		
		
		
	
		<div class="form-footer mt-2">
			<center>
			<a href="customer.php" class="btn btn-danger" >Cancel</a>


			<button type="submit" class="btn btn-primary">Verify OTP</button> &nbsp;&nbsp;&nbsp;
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