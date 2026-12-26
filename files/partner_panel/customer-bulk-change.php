<?php include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'This page is not available for Partner accounts.');  

//Variable Declare:
$clientname=''; $mobileno=''; $emailid=''; $address=''; $dob=''; 
$clientnameErr=''; $mobilenoErr=''; $emailidErr=''; $addressErr=''; $dobErr=''; 
	
		
    //Submit Form 
    if($_SERVER["REQUEST_METHOD"] == "POST") 
    {
    	
	  //Client Name Validation
      if(empty($_POST ["agent"])) 
      {
        $agentErr = "Choose Agent";
      }  
      else 
      {
        $agent = $validation_class->test_input(trim($_POST["agent"]));
      } 
	  
	  

	  //No Error in Validation			
      if(empty($agentErr)  )
      {

			//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");
			$pwd2 = md5($pwd);

			
			
			header("Location: customer-bulk-change2.php?agent=".$agent);
			exit();
      }
   //---POST end---

}
   
?>

<!doctype html>
<html lang="en" dir="ltr">

<?php include("header.php"); ?>

<body class="app sidebar-mini ltr light-mode">


    <!-- GLOBAL-LOADER -->
    <div id="global-loader">
        <img src="../assets/images/loader.svg" class="loader-img" alt="Loader">
    </div>
    <!-- /GLOBAL-LOADER -->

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
					
						<!--Alert Messege start -->
	<div class="col-md-12">
	<?php if (isset($_GET['status'])) { ?>
		<div class="alert alert-success" role="alert">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
            <i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! <?php echo $_GET['status']; ?>
        </div>
		<?php } unset($_GET['status']); ?>
	</div>		  
	<!--Alert Messege End -->

<!-- ROW-1 -->
	<div class="row">
	<div class="col-md-12 col-xl-6">
	<div class="card">
	
	<div class="card-header">
		<h3 class="card-title">Agent Bulk Change</h3>
	</div>
<form class="form-login" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>">
	
	<div class="card-body">

		

		
		<div class="form-group ">
			<div class="form-floating">
			<select class="form-control" name="agent">
			<option value="">Choose From Agent</option>
			<?php 
				
				$sql = "select agent_id,name,mobileno, email_id, address, username, active_sts from agent where active_sts='Y'  order by agent_id desc ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{
		$agent_id1 = $resultset_query[$i][0];
		$agent_name = $resultset_query[$i][1];
		if($agent_id == $agent_id1)
			echo "<option selected value='$agent_id1'>$agent_name</option>";
		else 
			echo "<option value='$agent_id1'>$agent_name</option>";
	}
}
				?>
			
			</select>
			<label for="floatingInput">From Agent</label>
			</div>
			<span class="err"><?php echo $agent_Err; ?></span>
		</div>

		
	
		<div class="form-footer mt-2">
			<center><button type="submit" class="btn btn-primary">Next</button> &nbsp;&nbsp;&nbsp;
			<a href="userwelcome.php" class="btn btn-danger" >Cancel</a>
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

<script>
function loan_amount_val(amount)
{
	bal = amount % 4500;
	if(bal != 0)
	{
		document.getElementById("dep_amount").style.color = "red";
		document.getElementById("no_loan").value = "0";
	}
	else
	{
		document.getElementById("dep_amount").style.color= "#dedefd";
		document.getElementById("no_loan").value = amount / 4500;
	}

}
</script>


<?php include("footer.php"); ?>
     
</body>
</html>