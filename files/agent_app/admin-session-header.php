<?php
	session_start();	
require_once("../library/databaseclass.php");
require_once("../library/auth_scope.php");
$db_class=new DatabaseClass();				//Call DatabaseClass
$validation_class=new DataValidation_Class();				//Call Data Validation class
$privilege_class=new User_privilege();					//User Privilege checkdate

	
	if(isset($_SESSION['agent_session']))
	{
		$uid = $_SESSION['agent_session'];
		$agent_branch_id = $_SESSION['agent_branch_id'];
		$utype = "agent";
	}
		
	else
	{
		header("Location: index.php");
		exit();
	}
	
	$agentRow = $db_class->fetchOnePrepared("SELECT agent_id FROM agent WHERE agent_id = ? AND active_sts = 'Y' LIMIT 1", [$uid]);
	if ($agentRow === null)
	{
		header("Location: logout.php");
		exit();
	}
	
	
	
?>