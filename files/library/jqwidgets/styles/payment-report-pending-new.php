<?php include_once("../library/admin_session_header.php"); ?>
<!DOCTYPE html>
<!--
This is a starter template page. Use this page to start your new project from
scratch. This page gets rid of all links and provides the needed markup only.
-->
<html>
<head>

	<?php require_once("../library/header.php"); ?>
	
	
	<link rel="stylesheet" href="../library/jqwidgets/styles/jqx.base.css" type="text/css" />
	
    <script type="text/javascript" src="../library/scripts/jquery-1.11.1.min.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxcore.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxbuttons.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxscrollbar.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxmenu.js"></script>
    <script type="text/javascript" src="../library//jqwidgets/jqxgrid.js"></script>
    <script type="text/javascript" src="../library/jqwidgets/jqxgrid.selection.js"></script>	
	<script type="text/javascript" src="../library/jqwidgets/jqxgrid.filter.js"></script>	
	<script type="text/javascript" src="../library/jqwidgets/jqxgrid.sort.js"></script>		
    <script type="text/javascript" src="../library/jqwidgets/jqxdata.js"></script>	
	<script type="text/javascript" src="../library/jqwidgets/jqxlistbox.js"></script>	
	<script type="text/javascript" src="../library/jqwidgets/jqxgrid.pager.js"></script>		
	<script type="text/javascript" src="../library/jqwidgets/jqxdropdownlist.js"></script>	
 	<script type="text/javascript" src="../library/scripts/demos.js"></script>
    <script type="text/javascript">
	$(document).ready(function () {
		// prepare the data
		
      
		var source =
		{
			datatype: "json",
			datafields: [
			{ name: 'raised_date', type: 'string' },
			{ name: 'batch_name', type: 'string' },
			{ name: 'customer_name', type: 'string' },
			{ name: 'mobile_number', type: 'string' },
			{ name: 'description', type: 'string' },
			{ name: 'payment_mode', type: 'string' },
			{ name: 'payment_type', type: 'string' },
			{ name: 'amount', type: 'string' },
			{ name: 'payment_amount', type: 'string' },
			{ name: 'cash_back_amount', type: 'string' },
			{ name: 'payment_start_date', type: 'string' },
			{ name: 'payment_start_time', type: 'string' },
			{ name: 'payment_completed_date', type: 'string' },
			{ name: 'payment_completed_time', type: 'string' },
			{ name: 'payment_status', type: 'string' }
			
		],
		cache: false,
		url: 'payment-report-pending-search.php',
		filter: function()
		{
			// update the grid and send a request to the server.
			$("#jqxgrid").jqxGrid('updatebounddata', 'filter');
		},
		sort: function()
		{
			// update the grid and send a request to the server.
			$("#jqxgrid").jqxGrid('updatebounddata', 'sort');
		},
		root: 'Rows',
		beforeprocessing: function(data)
		{		
			if (data != null)
			{
				source.totalrecords = data[0].TotalRows;					
			}
		}
		};		
		var dataadapter = new $.jqx.dataAdapter(source, {
			loadError: function(xhr, status, error)
			{
				alert(error);
			}
		}
		);
	
		// initialize jqxGrid
		$("#jqxgrid").jqxGrid(
		{		
			source: dataadapter,
			
			filterable: true,
			sortable: true,
			autoheight: true,
			pageable: true,
			virtualmode: true,
			rendergridrows: function(obj)
			{
				return obj.data;    
			},
			columns: [
				{ text: 'Date', datafield: 'raised_date', width: 180 },
				{ text: 'Batch', datafield: 'batch_name', width: 100 },
				{ text: 'Customer Name', datafield: 'customer_name'},
				{ text: 'Mobile Number', datafield: 'mobile_number'},
				{ text: 'Description', datafield: 'description'},
				{ text: 'Payment Mode', datafield: 'payment_mode'},
				{ text: 'Payment Type', datafield: 'payment_type'},
				{ text: 'Bill Amount', datafield: 'bill_amount'},
				{ text: 'Payment Amount', datafield: 'payment_amount'},
				{ text: 'Cash Back(%)', datafield: 'cash_back_amount'},
				{ text: 'Payment Start Date', datafield: 'payment_start_date'},
				{ text: 'Payment Start Time', datafield: 'payment_start_time'},
				{ text: 'Payment Completed Date', datafield: 'payment_completed_date'},
				{ text: 'Payment Completed Time', datafield: 'payment_completed_time'},
				{ text: 'Status', datafield: 'payment_status'}
				
			]
		});
	});
    </script>
	

</head>
<!--
BODY TAG OPTIONS:
=================
Apply one or more of the following classes to get the
desired effect
|---------------------------------------------------------|
| SKINS         | skin-blue                               |
|               | skin-black                              |
|               | skin-purple                             |
|               | skin-yellow                             |
|               | skin-red                                |
|               | skin-green                              |
|---------------------------------------------------------|
|LAYOUT OPTIONS | fixed                                   |
|               | layout-boxed                            |
|               | layout-top-nav                          |
|               | sidebar-collapse                        |
|               | sidebar-mini                            |
|---------------------------------------------------------|
-->
<body class="hold-transition skin-purple sidebar-mini">
<script>
	function sub_form()
	{
		
		document.getElementById("temp").value="1";
		document.getElementById("abcblock").style.display = "block";
		document.getElementById("myForm").submit();
	}

	</script>
	<div id="abcblock" style="display:none; width:100%;
height:100%;
opacity:.3;
top:0;
left:0;
display:none;
position:fixed;
background-color:#ffffff;
z-index:1000000000;
overflow:auto">
		<h1><center><br><br><br><br><br><br><br><br><br><!--<font color=red size=10> Loading...</font>--><img src="../library/loading.gif" /></center></h1>
	</div>

<div class="wrapper">

  <!-- Main Header -->
  <header class="main-header">
	<?php require_once("../library/topbar.php"); ?>
  </header>
  <!-- Left side column. contains the logo and sidebar -->
  <aside class="main-sidebar">

    <!-- sidebar: style can be found in sidebar.less -->
	<?php require_once("../library/sidebar.php"); ?>
    <!-- /.sidebar -->
  </aside>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
	  
			
			Approve Bill Payments		

	  
        
        <small></small>
      </h1>
	
				  
       <br/>		
<button class="btn btn-success btn-xs">Approve</button>- Cashback & Interest will apply.
<br/>

				

<div class="clearfix"></div>
 <?php
	
				if(isset($_REQUEST["payinsid"])){
					$del=$_REQUEST["payinsid"];
					
			
			$sqldel="select billing_service_id,billing_batch_id,bill_amount,payment_amount from billing_payment where md5(payment_instance_id)='$del'";
			//echo $sqldel;
			$resultset1=$conn->query($sqldel);
			while($rowss=$resultset1->fetch_array())
			{
			$paid_amount=$rowss[3];
			$bsid=$rowss[0];
			
			$sqldelcount="select count(*) from billing_payment where billing_service_id='$bsid' and payment_status='Pending Verification'";
			//echo $sqldel;
			$resultsetcount=$conn->query($sqldelcount);
			$rowsscount=$resultsetcount->fetch_row();
			$pendverifycount=$rowsscount[0];
			
			
			$sqlbsid="select balance_amount,paid_amount,amount from billing_service where billing_service_id='$bsid'";
			$resultbsid=$conn->query($sqlbsid);
			$rowbsid=$resultbsid->fetch_row();
			$net_balaamt=$rowbsid[0];
			$net_paid=$rowbsid[1];
			$totbill=$rowbsid[2];
			
			$revised_balamt=$net_balaamt+$paid_amount;
			$revised_paidamt=$net_paid-$paid_amount;
			if($revised_balamt==$totbill) $pay_status='Outstanding';
			else{ 
			if($pendverifycount>1)
			$pay_status='Pending Verification';
			else $pay_status='Partial';
			}
	
			$sqlbsidup="update billing_service set payment_status='$pay_status',balance_amount='$revised_balamt',paid_amount='$revised_paidamt',payment_instance_id='0' where billing_service_id='$bsid'";
			$conn->query($sqlbsidup);
			
			
			
			if($pendverifycount>1){
			$sqllatestpayinsid="select payment_instance_id from billing_payment where billing_service_id='$bsid' and payment_status='Pending Verification' order by payment_instance_id desc limit 1";
			$resultlates_payinsid=$conn->query($sqllatestpayinsid);			
			$rowlatpayins=$resultlates_payinsid->fetch_row();
			$payins_latest=$rowlatpayins[0];
			$sqlbsidup2="update billing_service set payment_instance_id='$payins_latest' where billing_service_id='$bsid'";
			$conn->query($sqlbsidup2);
			}
			}
			
			$sqlpayup="delete  from billing_payment where md5(payment_instance_id)='$del'";
			$conn->query($sqlpayup);
			
				?>
				<div class="alert alert-success alert-dismissible fade in" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true"><i class="fa fa-close"></i></span></button>
                    <strong>Successfully Record Deactivated.</strong>
                  </div>
				<?php 
			
				}
				?>



				
    </section>

    <!-- Main content -->
    <section class="content container-fluid">

      <!--------------------------
        | Your Page Content Here |
        -------------------------->
  <div class="row">
           <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <!--<div class="x_title">
                    <h2>Projects</h2>
                    <ul class="nav navbar-right panel_toolbox">
                      <li><a class="collapse-link"><i class="fa fa-chevron-up"></i></a>
                      </li>
                      <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false"><i class="fa fa-wrench"></i></a>
                        <ul class="dropdown-menu" role="menu">
                          <li><a href="#">Settings 1</a>
                          </li>
                          <li><a href="#">Settings 2</a>
                          </li>
                        </ul>
                      </li>
                      <li><a class="close-link"><i class="fa fa-close"></i></a>
                      </li>
                    </ul>
                    <div class="clearfix"></div>
                  </div>-->
				  
                  <div class="x_content">
				  
		    <div id="jqxgrid"></div>
		  

   
 
					<script>
		function delete_entry1(payinsid,batchid)
		{	
		//alert('entered');
		//alert(payinsid);
			if(confirm("Are you sure to delete ?"))
			{
				window.location="payment-report-pending.php?payinsid="+payinsid+"&bid="+batchid;
			}
		}
		
</script>

					</div>
					
					
					
								
					
	
	
                    <!-- end project list -->

                  </div>
                </div>
              </div>
            </div>
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

  <!-- Main Footer -->
	<?php require_once("../library/copyright.php"); ?>

  <!-- Control Sidebar -->
		<?php //require_once("../library/controls.php"); ?>
  <!-- /.control-sidebar -->
  <!-- Add the sidebar's background. This div must be placed
  immediately after the control sidebar -->
  <div class="control-sidebar-bg"></div>
</div>
<!-- ./wrapper -->

<!-- REQUIRED JS SCRIPTS -->
		<?php //require_once("../library/footer.php"); ?>

	<div class="modal fade" id="modalForm" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                    <span class="sr-only">Close</span>
                </button>
                <h4 class="modal-title" id="myModalLabel">Download Excel</h4>
            </div>
			 <div class="modal-body">
			 <form role="form" name="modalform2" id="modalform2">
			 <input type="hidden" name="batchid" id="batchid" value=<?php echo $batchid; ?> >		
                    <div class="form-group">
                        <label for="inputName">From Date</label>
                        <input type="date" class="form-control" name="fd1" id="fd1" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>"  placeholder="From Date" > 
                    </div>
					<div class="form-group">
                        <label for="inputName">To Date</label>
					<input type="date" class="form-control" name="td1" id="td1" value="<?php echo date('Y-m-d'); ?>"  placeholder="To Date" >
					 </div>
					 <div class="form-group" id="errrtxt" style='color:red;'>
					  </div>
				</form>
            </div>
			<div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary submitBtn" onclick="submitContactForm2()">SUBMIT</button>
            </div>
        </div>
    </div>
</div>
		


   <script>
 function submitContactForm2(){
	 var fd1=document.getElementById('fd1').value;
	 var td1=document.getElementById('td1').value;
	 var batchid=document.getElementById('batchid').value;
	 
	 var date1=new Date(fd1);
	 var date2=new Date(td1);
	 const diffTime =(date2 - date1);
	const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

	 if(fd1==""){
	document.getElementById('errrtxt').innerHTML="Please Choose From Date";
	 }else if(td1==""){
	document.getElementById('errrtxt').innerHTML="Please Choose To Date";
	 }else if(diffDays>31){
	document.getElementById('errrtxt').innerHTML="The difference between dates should be equal to or less than a month";
	 }else if(diffDays<0){
	document.getElementById('errrtxt').innerHTML="To Date should be greater than From Date";
	 }else{
	   //  alert(batchid);
	document.modalform2.action = "batch-pendingverify-csv.php?fd1="+fd1+"&td1="+td1+"&batchid="+batchid;
	 document.modalform2.submit();
	$("#modalForm").modal('hide');
	}
	
 }
 
 </script> 	


</body>
</html>

<?php 
function dateDiffInDays($date1, $date2)  
{ 
    // Calculating the difference in timestamps 
    $diff = strtotime($date2) - strtotime($date1); 
      
    // 1 day = 24 hours 
    // 24 * 60 * 60 = 86400 seconds 
    return abs(round($diff / 86400)); 
} 
?>