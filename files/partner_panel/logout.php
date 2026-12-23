<?php
	session_start();
	if(isset($_SESSION['partner_session']))
	{
	  $id = $_SESSION['partner_session'];
	  unset($_SESSION['partner_session']);
	}
	//successfully stored 
	header("Location: index.php");
	exit();	
	
?>