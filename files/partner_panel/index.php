<?php 
//Start Session  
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
	$rawPw = (string)$_POST["password"];
	$row = $db_class->fetchOnePrepared(
		"SELECT partner_id, login_password FROM partner WHERE active_sts = 'Y' AND login_username = ? LIMIT 1",
		[$un]
	);

	if ($row !== null && (DatabaseClass::verifyPassword($rawPw, $row['login_password']) || DatabaseClass::verifyPassword($pw, $row['login_password'])))
	{
		session_regenerate_id(true);
		$_SESSION['partner_session'] = $row['partner_id'];
		$uid = $row['partner_id'];

		if (DatabaseClass::needsPasswordRehash($row['login_password'])) {
			$newHash = DatabaseClass::hashPassword($rawPw);
			$db_class->prepareAndExecute("UPDATE partner SET login_password = ? WHERE partner_id = ?", [$newHash, $uid]);
		}

		$timezone = new DateTimeZone("Asia/Kolkata");
		$date = new DateTime('now', $timezone);
		$t = $date->format('H:i:s');
		$d = $date->format('Y/m/d');

		$db_class->prepareAndExecute(
			"UPDATE partner SET last_login_date = ?, last_login_time = ? WHERE partner_id = ?",
			[$d, $t, $uid]
		);

		header("Location: userwelcome.php");
		exit();
	}
	else
	{
		$err = "Invalid Username or Password";
	}
}
			
}//post end


require_once('../library/ui_components.php');
ff_render_auth_page('partner', [
    'username' => $un,
    'usernameErr' => $usernameerr,
    'passwordErr' => $passworderr,
    'err' => $err,
]);

