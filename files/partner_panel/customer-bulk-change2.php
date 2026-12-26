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
	  
	  
	  //Client Name Validation
      if(empty($_POST ["to_agent"])) 
      {
        $to_agent_Err = "Choose To Agent";
      }  
      else 
      {
        $to_agent = $validation_class->test_input(trim($_POST["to_agent"]));
      } 
	  
	  
	  $checkErr = "Choose any one Customer";
	  $cus = $_POST['cus'];

		foreach($_POST['cus'] as $selected){
$checkErr="";
}


	  
	  

	  //No Error in Validation			
      if(empty($agentErr) AND empty($checkErr) AND empty($to_agent_Err) )
      {

			//Get Current time and date
			$cip= $_SERVER['REMOTE_ADDR'];
			$timezone = new DateTimeZone("Asia/Kolkata" );
			$date = new DateTime();
			$date->setTimezone($timezone );
			$t = $date->format( 'H:i:s A');
			$d = $date->format( "Y/m/d");
			
			
			   foreach($_POST['cus'] as $customer_id){
					 
					 
					 $sql_cus= " update customer set 
agent_id = '".$validation_class->PrepSQL($to_agent)."' where customer_id = '$customer_id'
";
			

			
			$db_class->updatequery($sql_cus);  //Insert  query using insertquery() function
			
			
			
				}

			
			$db_class->dbclose();		  // Db Connection Close Function
			
			header("Location: customer-bulk-change.php?status=Successfully Changed ");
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

<!-- ROW-1 -->
	<div class="row">
	
	
			<div class="col-md-12 col-xl-6">
	<div class="card">
	
	<div class="card-header">
		<h3 class="card-title">Agent Bulk Change</h3>
	</div>
<form class="form-login" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]);?>">
	
	<div class="card-body">
<?php 				$agent = $_REQUEST["agent"]; ?> 
		<input type='hidden' name='agent' value='<?php echo $agent; ?>'>

		
		<div class="form-group ">
			<div class="form-floating">
					<h3 class="card-title">Customer of 

			<?php 
				$sql = "select agent_id,name,mobileno, email_id, address, username, active_sts from agent where agent_id = '$agent' and active_sts='Y'  order by agent_id desc ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
	
	
	echo $resultset_query[0][1];
?> (Agent) </h3>

<span style="color:red;"><?php echo $checkErr; ?></span>
			</div>
			<span class="err"></span>
		</div>

		
		<div class="table-responsive">
    <table id="example" class="table table-hover table-striped table-bordered dataTable">
    <thead class="table-primary">
		<tr>
		
		<th class="bg-transparent border-bottom-0 " style="padding:5px 0px;"> <center>
		<input type="checkbox" name="all" id="checkall"  onClick="check_uncheck_checkbox(this.checked);"> </center> </th>
		<th class="bg-transparent border-bottom-0 ">Name</th>
		<th class="bg-transparent border-bottom-0 ">Mobile</th>
		<th class="bg-transparent border-bottom-0 ">Aadhar</th>
	
		</tr>
    </thead>
	<tbody>
	
<?php
$sql = "select name, mobileno, aadhar_card_no, bank_verification_status, pan_verification_status, aadhar_card_verification_status, active_sts, customer_id, email_id, agent_id, bank_ac_no, pan_card_no, customer_id from customer where agent_id = '$agent'  order by name asc ";

	$resultset_count=$db_class->fetch_numof_rows($sql);
	$resultset_query=$db_class->fetchdata_array($sql);
$j=1;
						
if($resultset_count>0)
{
	for($i=0;$i<count($resultset_query);$i++)
	{

		
		
		$customer_id = $resultset_query[$i][12];
		$name = $resultset_query[$i][0];
		$mobileno = $resultset_query[$i][1];
		$aadhar_card_no = $resultset_query[$i][2];
		$bv = $resultset_query[$i][3];
		$pv = $resultset_query[$i][4];
		$av = $resultset_query[$i][5];
		$as = $resultset_query[$i][6];
		$cid = $resultset_query[$i][7];
		$email = $resultset_query[$i][8];
		$agent_id = $resultset_query[$i][9];
		$ban = $resultset_query[$i][10];
		$pan = $resultset_query[$i][11];
		
		
		$sql = "select name from agent where agent_id = '$agent_id' ";
		$resultset_query1=$db_class->fetchdata_array($sql);
		$agent_name = $resultset_query1[0][0];
?>	
	
    <tr class="border-bottom">
	
	
	
	<td ><center>
	<input type="checkbox" name="cus[]" value="<?php echo $customer_id; ?>" >
	</center></td>
	<td ><?php echo $name;?></td>
	<td ><?php echo $mobileno;?></td>
	<td ><?php echo $aadhar_card_no;?></td>
	
	</tr>
<?php 
	} 
} ?>
</tbody>
<tfoot>
<tr>
		<th class="bg-transparent border-bottom-0 "></th>
		<th class="bg-transparent border-bottom-0 ">Name</th>
		<th class="bg-transparent border-bottom-0 ">Mobile</th>
		<th class="bg-transparent border-bottom-0 ">Aadhar</th>
		</tr>
</tfoot>
	</table>
	
	
	
	<script>
function check_uncheck_checkbox(isChecked) {
	if(isChecked) {
		$('input[name="cus[]"]').each(function() { 
			this.checked = true; 
		});
	} else {
		$('input[name="cus[]"]').each(function() {
			this.checked = false;
		});
	}
}
	</script>
	</div>
	
		
	</div>
	
	</div>
	</div>
	
	
	
	
	
	<div class="col-md-12 col-xl-6">
	<div class="card">
	
	<div class="card-header">
		<h3 class="card-title">To Agent Details</h3>
	</div>
	
	<div class="card-body">

		

		
		<div class="form-group ">
			<div class="form-floating">
			<select class="form-control" name="to_agent">
			<option value="">Choose To Agent</option>
			<?php 
				
				$sql = "select agent_id,name,mobileno, email_id, address, username, active_sts from agent where agent_id <> '$agent' and active_sts='Y'  order by agent_id desc ";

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
			<label for="floatingInput">To Agent</label>
			</div>
			<span class="err"><?php echo $to_agent_Err; ?></span>
		</div>

		
	
		<div class="form-footer mt-2">
			<center><button type="submit" class="btn btn-primary">Save</button> &nbsp;&nbsp;&nbsp;
			<a href="userwelcome.php" class="btn btn-danger" >Cancel</a>
			</center>
		</div>
	</div>

	
	</div>
	</div>
	
</form>	
	
	

	
	
	
	
	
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

<script>
$(document).ready(function () {
    // Setup - add a text input to each footer cell
    $('#example tfoot th').each(function () {
        var title = $(this).text();
        $(this).html('<input type="text" class="form-control" placeholder="Search ' + title + '" />');
    });
 
    // DataTable
    var table = $('#example').DataTable({
		"bPaginate": false,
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