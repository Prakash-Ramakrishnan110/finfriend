<?php
	session_start();	
include("../library/databaseclass.php");	//DB Connection, Close function file include
$db_class=new DatabaseClass();				//Call DatabaseClass
$validation_class=new DataValidation_Class();				//Call Data Validation class
$privilege_class=new User_privilege();					//User Privilege checkdate

	
	if(isset($_SESSION['admin_session']))
	{
		$uid = $_SESSION['admin_session'];
		$utype = "admin";
		$admin_branch_id = $_SESSION['admin_branch_id'];
	}
		
	else
	{
		header("Location: index.php");
		exit();
	}
?>