<?php
	session_start();	
require_once("../library/databaseclass.php");
require_once("../library/auth_scope.php");
$db_class=new DatabaseClass();				//Call DatabaseClass
$validation_class=new DataValidation_Class();				//Call Data Validation class
$privilege_class=new User_privilege();					//User Privilege checkdate

	
	if(isset($_SESSION['partner_session']))
	{
		$uid = $_SESSION['partner_session'];
		$utype = "partner";
	}
		
	else
	{
		header("Location: index.php");
		exit();
	}
?>