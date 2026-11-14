<?php
	


	include_once '../includes/constants.php';

	


	require_once __SITE_ROOT__.'/classes/CustomErrorHandler.php';
	require_once __SITE_ROOT__.'/classes/LogHandler.php';
	require_once __SITE_ROOT__.'/classes/SQLQueryHandler.php';
	require_once __SITE_ROOT__.'/classes/JWT.php';

   


	if (session_status() == PHP_SESSION_NONE){
	    session_start();
	}

	
	if(!isset($_SESSION["uid"]) || !is_numeric($_SESSION["uid"])) {
		echo '<p>Not logged in. Please <a href="index.php?page=login.php">login/register</a> first...</p>';
		return;
	}

	


	$CustomErrorHandler = new CustomErrorHandler($_SESSION["security-level"]);

	


	$LogHandler = new LogHandler($_SESSION["security-level"]);

	


	$SQLQueryHandler = new SQLQueryHandler($_SESSION["security-level"]);

	try {
    	switch ($_SESSION["security-level"]){
			default:
    		case "0": 
				$lEnableSignatureValidation = false;
				$lKey = 'snowman';
				$lObfuscatePassword = false;
				break;
    		case "1": 
				$lEnableSignatureValidation = true;
				$lKey = 'snowman';
				$lObfuscatePassword = false;
				break;
   		case "2":
   		case "3":
   		case "4":
    		case "5": 
				$lEnableSignatureValidation = true;
				$lKey = 'MIIBPAIBAAJBANBs46xCKgSt8vSgpGlDH0C8znhqhtOZQQjFCaQzcseGCVlrbI';
				$lObfuscatePassword = true;
			break;
    	}
	}catch(Exception $e){
		$lErrorMessage = "Error setting up configuration on page ajax/jwt.php";"Error setting up configuration on page ajax/jwt.php";
		echo $CustomErrorHandler->getExceptionMessage($e, $lErrorMessage);
	}

	if($_SERVER["REQUEST_METHOD"] == "POST") {
		$token = $_SERVER['HTTP_AUTHTOKEN'];
		
		if(strlen(trim($token)) == 0) {
			echo "<p>Error: Expecting JWT in AuthToken header, but none received.";
		}

		try {
			$decoded = JWT::decode($token, $lKey, $lEnableSignatureValidation);
		}catch(Exception $e){
			echo ($CustomErrorHandler->getExceptionMessage($e, 'Error decoding/validating token on page ajax/jwt.php'));
			return;
		}

		
		$userInfo = $SQLQueryHandler->getUserAccountByID($decoded->userid);
		$lUserDetailsJSON = "";
		while($row = $userInfo->fetch_object()) {
			if($lObfuscatePassword) { $row->password = "********"; }
			$lUserDetailsJSON .= json_encode($row);
		}
		header('Cache-Control: no-cache, must-revalidate');
		header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
		header('Content-type: application/json');
		echo $lUserDetailsJSON;
	}
?>
