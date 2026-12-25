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
	$limitErr = ff_check_login_rate_limit('admin', $un);
	if ($limitErr !== null) {
		$err = $limitErr;
	} else {
	$rawPw = (string)$_POST["password"];
	$row = $db_class->fetchOnePrepared(
		"SELECT admin_id, users_login_password, branch_id, users_type FROM admin WHERE users_active_sts = 'Y' AND users_login_username = ? LIMIT 1",
		[$un]
	);

	if ($row !== null && (DatabaseClass::verifyPassword($rawPw, $row['users_login_password']) || DatabaseClass::verifyPassword($pw, $row['users_login_password'])))
	{
		ff_clear_login_failures('admin', $un);
		session_regenerate_id(true);
		$_SESSION['admin_session'] = $row['admin_id'];
		$_SESSION['admin_branch_id'] = $row['branch_id'];
		$_SESSION['admin_role'] = (string)$row['users_type'];
		$uid = $row['admin_id'];

		if (DatabaseClass::needsPasswordRehash($row['users_login_password'])) {
			$newHash = DatabaseClass::hashPassword($rawPw);
			$db_class->prepareAndExecute("UPDATE admin SET users_login_password = ? WHERE admin_id = ?", [$newHash, $uid]);
		}

		$timezone = new DateTimeZone("Asia/Kolkata");
		$date = new DateTime('now', $timezone);
		$t = $date->format('H:i:s');
		$d = $date->format('Y/m/d');

		$db_class->prepareAndExecute(
			"UPDATE admin SET users_last_login_date = ?, users_last_login_time = ? WHERE admin_id = ?",
			[$d, $t, $uid]
		);

		header("Location: userwelcome.php");
		exit();
	}
	else
	{
		ff_record_login_failure('admin', $un);
		$err = "Invalid Username or Password";
	}
	}
}
			
}//post end


require_once('../library/ui_components.php');
ff_render_auth_page('admin', [
    'username' => $un,
    'usernameErr' => $usernameerr,
    'passwordErr' => $passworderr,
    'err' => $err,
]);

