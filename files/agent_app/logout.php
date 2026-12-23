<?php
	session_start();
	if(isset($_SESSION['agent_session']))
	{
	  $id = $_SESSION['agent_session'];
	  unset($_SESSION['agent_session']);
	  setcookie("agent_uid", "", time() - 2 * 24 * 60 * 60, "/", "finfriend.co.in", "https"); 

	}
	//successfully stored 
	header("Location: index.php");
	exit();	
	
?>