<?php include("admin-session-header.php");
	
?>
<!doctype html>
<html lang="en" dir="ltr">

<?php include("header.php"); ?>

<body class="app sidebar-mini ltr light-mode">


    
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
	<div id="alert_message_div" style="display:none;" >
	<div class="col-md-12">
	<div class="alert alert-success" role="alert">
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
		<i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Invoice Successfully Updated
	</div>
	</div>		  
	</div>
	
	<div id="alert_message_div1" style="display:none;" >
	<div class="col-md-12">
	<div class="alert alert-danger" role="alert">
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true">×</button>
		<i class="fa fa-check-circle-o me-2" aria-hidden="true"></i> Well done! Invoice Item Successfully Deleted
	</div>
	</div>		  
	</div>
	<!--Alert Messege End -->	

	<!-- ROW-4 -->
    <div class="row">
    <div class="col-12 col-sm-12">
    <div class="card" id="overall-details">
    <div class="card-header">
	<div class="col-6 p-0">
		<h3 class="card-title mb-0" style="float:left;">Outstanding Commission</h3>
	</div>	
	<div class="col-6">
		
	</div>	
	<!--
	<div class="col-6">
		<a href="add-clients.php" class="btn btn-primary text-right" style="float:right;">Add Clients</a>
	</div>
	-->
	</div>

<div class="card-body " id="overall-details1">

    <div class="table-responsive input-daterange">
	

	
	<br>
    <table id="fetch_users" class="table table-hover table-striped table-bordered dataTable">
    <thead class="table-primary"> 
		<tr>
		<th class="bg-transparent border-bottom-0 text-center">Commission Date </th>
		<th class="bg-transparent border-bottom-0 text-center">PR No. </th>
		<th class="bg-transparent border-bottom-0 text-center">Client Name / Id</th>
		<th class="bg-transparent border-bottom-0 text-center">BULLION BAR / GRAM	</th>
		<th class="bg-transparent border-bottom-0 text-center">Pieces</th>
		<th class="bg-transparent border-bottom-0 text-center">Weight</th>
		<th class="bg-transparent border-bottom-0 text-center">Rate</th>
		<th class="bg-transparent border-bottom-0 text-center">Total</th>
		<th class="bg-transparent border-bottom-0 text-center">Commission Amount</th>
		</tr>
    </thead>
	<tfoot>
	<tr>
		<th class="bg-transparent border-bottom-0 text-center">Commission Date </th>
		<th class="bg-transparent border-bottom-0 text-center">PR No. </th>
		<th class="bg-transparent border-bottom-0 text-center">Client Name / Id</th>
		<th class="bg-transparent border-bottom-0 text-center">BULLION BAR / GRAM	</th>
		<th class="bg-transparent border-bottom-0 text-center">Pieces</th>
		<th class="bg-transparent border-bottom-0 text-center">Weight</th>
		<th class="bg-transparent border-bottom-0 text-center">Rate</th>
		<th class="bg-transparent border-bottom-0 text-center">Total</th>
		<th class="bg-transparent border-bottom-0 text-center">Commission Amount</th>
		</tr>
	</tfoot>
	</table>

    </div>


</div>
</div>
</div>
</div>
<!-- ROW-4 END -->
</div>
<!-- CONTAINER END -->
</div>
</div>
<!--app-content close-->

</div>
</div>

<div id="model_edit_salesbook1"></div>

<div id="model_add_salesbook1"></div>
     

<?php include("footer.php"); ?>

<script type="text/javascript">


  load_data(); // first load
  
  function update_total()
  {
	  document.getElementById("temp").value = 1;
	  document.getElementById("myFrom").submit();
  }

  function load_data(){
	  
	var initial_date = $("#lpdm").val();
    var final_date = $("#cpd").val(); 
	
    var ajax_url = "add-interest-outstanding-ajax.php";

    var table = $('#fetch_users').DataTable({
      "order": [[ 0, "desc" ]],
      dom: 'lfrtipB', // Add the Copy, Print and export to CSV, Excel and PDF buttons
      "processing": true,
      "serverSide": true,
      "lengthMenu": [ [10, 25, 50, 100, -1], [10, 25, 50, 100, "All"] ], // #Display all records in server-side dataTable
      "ajax" : {
        "url" : ajax_url,
        "dataType": "json",
        "type": "POST",
        "data" : { 
          "action" : "fetch_users", 
          "initial_date" : initial_date, 
          "final_date" : final_date
        },
        "dataSrc": "records"
      },
	   "columnDefs": [
            { "orderable": false, "targets": 7 }
        ],
      "columns": [
        { "data" : "interest_date" },
        { "data" : "pr_no" },
        { "data" : "clients_name" },
        { "data" : "bar" },
        { "data" : "pieces" },
        { "data" : "weight" },
        { "data" : "rate" },
        { "data" : "total" },
        { "data" : "interest" }
      ],
		"buttons": [
                        {
                            "extend": 'excel',
                            "text": 'Excel',
                            "titleAttr": 'Excel',
                            "action": newexportaction
                        }
                    ]
					
					
    }); 
	
$('#fetch_users tfoot th').each(function () {
            var title = $(this).text();
            $(this).html(title+' <br><input type="text" class="form-control" placeholder="' + title + '" />');
        });
        
        table.columns().every(function () {
            var table = this;
            $('input', this.footer()).on('keyup change', function () {
                if (table.search() !== this.value) {
                	   table.search(this.value).draw();
                }
            });
        });
  }  
  
  

  	
		

  $("#filter").click(function(){
    var initial_date = $("#initial_date").val();
    var final_date = $("#final_date").val();
    var gender = $("#gender").val();

    if(initial_date == '' && final_date == ''){
      $('#fetch_users').DataTable().destroy();
      load_data("", "", gender); // filter immortalize only
    }else{
      var date1 = new Date(initial_date);
      var date2 = new Date(final_date);
      var diffTime = Math.abs(date2 - date1);
      var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)); 

      if(initial_date == '' || final_date == ''){
          $("#error_log").html("Warning: You must select both (start and end) date.</span>");
      }else{
        if(date1 > date2){
            $("#error_log").html("Warning: End date should be greater then start date.");
        }else{
           $("#error_log").html(""); 
           $('#fetch_users').DataTable().destroy();
           load_data(initial_date, final_date, gender);
        }
      }
    }
  });


  
  
  
  
function newexportaction(e, dt, button, config) {
         var self = this;
         var oldStart = dt.settings()[0]._iDisplayStart;
         dt.one('preXhr', function (e, s, data) {
             // Just this once, load all data from the server...
             data.start = 0;
             data.length = 2147483647;
             dt.one('preDraw', function (e, settings) {
                 // Call the original action function
                 if (button[0].className.indexOf('buttons-copy') >= 0) {
                     $.fn.dataTable.ext.buttons.copyHtml5.action.call(self, e, dt, button, config);
                 } else if (button[0].className.indexOf('buttons-excel') >= 0) {
                     $.fn.dataTable.ext.buttons.excelHtml5.available(dt, config) ?
                         $.fn.dataTable.ext.buttons.excelHtml5.action.call(self, e, dt, button, config) :
                         $.fn.dataTable.ext.buttons.excelFlash.action.call(self, e, dt, button, config);
                 } else if (button[0].className.indexOf('buttons-csv') >= 0) {
                     $.fn.dataTable.ext.buttons.csvHtml5.available(dt, config) ?
                         $.fn.dataTable.ext.buttons.csvHtml5.action.call(self, e, dt, button, config) :
                         $.fn.dataTable.ext.buttons.csvFlash.action.call(self, e, dt, button, config);
                 } else if (button[0].className.indexOf('buttons-pdf') >= 0) {
                     $.fn.dataTable.ext.buttons.pdfHtml5.available(dt, config) ?
                         $.fn.dataTable.ext.buttons.pdfHtml5.action.call(self, e, dt, button, config) :
                         $.fn.dataTable.ext.buttons.pdfFlash.action.call(self, e, dt, button, config);
                 } else if (button[0].className.indexOf('buttons-print') >= 0) {
                     $.fn.dataTable.ext.buttons.print.action(e, dt, button, config);
                 }
                 dt.one('preXhr', function (e, s, data) {
                     // DataTables thinks the first item displayed is index 0, but we're not drawing that.
                     // Set the property to what it was before exporting.
                     settings._iDisplayStart = oldStart;
                     data.start = oldStart;
                 });
                 // Reload the grid with the original page. Otherwise, API functions like table.cell(this) don't work properly.
                 setTimeout(dt.ajax.reload, 0);
                 // Prevent rendering of the full data to the DOM
                 return false;
             });
         });
         // Requery the server with the new one-time export settings
         dt.ajax.reload();
     }   

</script>

<style>
.dt-buttons.btn-group {
    position: inherit!important;
}
.input-daterange input { 
text-align:left;
}
</style>

     
</body>
</html>