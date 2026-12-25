<?php
require_once("../library/config.php");
require_once("../library/security_helper.php");
session_start();

include("../library/databaseclass.php");	//DB Connection, Close function file include
$db_class=new DatabaseClass();				//Call DatabaseClass
$validation_class=new DataValidation_Class();				//Call String related class
		
//variable declare
$un=''; $pw=''; $err=''; $usernameerr=''; $passworderr='';

//Submit Form
if ($_SERVER["REQUEST_METHOD"] == "POST" ) 
{
			
	//User Name Validation
	if (empty($_POST["username"])) 
	{
		$usernameerr = "Enter the Username";
	}	 
	else 
	{
		$un = $validation_class->test_input($_POST["username"]);		
	}
			
	//Password Validation
	if (empty($_POST["password"])) 
	{
		$passworderr = "Enter the Password";
	}	 
	else 
	{
		$pw = $validation_class->test_input($_POST["password"]);
	}
	
//Final Validation
if(empty($usernameerr) && empty($passworderr))
{
	$limitErr = ff_check_login_rate_limit('agent', $un);
	if ($limitErr !== null) {
		$err = $limitErr;
	} else {
	$rawPw = (string)$_POST["password"];
	$row = $db_class->fetchOnePrepared(
		"SELECT agent_id, password, branch_id FROM agent WHERE active_sts = 'Y' AND (username = ? OR mobileno = ?) LIMIT 1",
		[$un, $un]
	);

	if ($row !== null && (DatabaseClass::verifyPassword($rawPw, $row['password']) || DatabaseClass::verifyPassword($pw, $row['password'])))
	{
		ff_clear_login_failures('agent', $un);
		session_regenerate_id(true);
		$_SESSION['agent_session'] = $row['agent_id'];
		$_SESSION['agent_branch_id'] = $row['branch_id'];
		$uid = $row['agent_id'];

		if (DatabaseClass::needsPasswordRehash($row['password'])) {
			$newHash = DatabaseClass::hashPassword($rawPw);
			$db_class->prepareAndExecute("UPDATE agent SET password = ? WHERE agent_id = ?", [$newHash, $uid]);
		}

		$timezone = new DateTimeZone("Asia/Kolkata");
		$date = new DateTime('now', $timezone);
		$t = $date->format('H:i:s');
		$d = $date->format('Y/m/d');

		$db_class->prepareAndExecute(
			"UPDATE agent SET last_login_date = ?, last_login_time = ? WHERE agent_id = ?",
			[$d, $t, $uid]
		);

		header("Location: userwelcome.php");
		exit();
	}
	else
	{
		ff_record_login_failure('agent', $un);
		$err = "Invalid Username or Password";
	}
	}
}
			
}//post end


require_once('../library/ui_components.php');
ff_render_auth_page('agent', [
    'username' => $un,
    'usernameErr' => $usernameerr,
    'passwordErr' => $passworderr,
    'err' => $err,
]);

