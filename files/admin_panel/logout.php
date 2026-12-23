<?php
	session_start();
	if(isset($_SESSION['admin_session']))
	{
	  $id = $_SESSION['admin_session'];
	  unset($_SESSION['admin_session']);
	}
	//successfully stored 
	header("Location: index.php");
	exit();	
	
?>