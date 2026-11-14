<?php

    function logMessage($lMessage){
        try {
            global $LogHandler;
            $LogHandler->writeToLog($lMessage);
        } catch (Exception $e) {
            
        };
    } 

   	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   		case "1": 
			$lProtectCookies = false;
   		break;

		case "2":
		case "3":
		case "4":
   		case "5": 
			$lProtectCookies = true;
   		break;
   	} 

    
    switch ($_REQUEST["do"]) {

		case "toggle-enforce-ssl":
    		if ($_SESSION["EnforceSSL"] == "False"){
    			$_SESSION["EnforceSSL"] = "True";
    			$lhintsPopUpNotificationCode = "SSLE1";
    		}else{
    			
    			$_SESSION["EnforceSSL"] = "False";
       			$lhintsPopUpNotificationCode = "SSLO1";
    		}
		    header("Location: ".$_SERVER['SCRIPT_NAME'].'?popUpNotificationCode='.$lhintsPopUpNotificationCode.'&'.str_ireplace('do=toggle-enforce-ssl&', '', $_SERVER['QUERY_STRING']), true, 302);
			exit(0);
    	break;

    	case "logout":
    	    logMessage("Logout user: {$_SESSION["logged_in_user"]} ({$_SESSION["uid"]})");

			session_start();
			session_unset();
			session_destroy();

			
			$l_cookie_options = array (
			    'expires' => time()-3600,    
			    'path' => '/',               
			    
			    'secure' => FALSE,           
			    'httponly' => FALSE,         
			    'samesite' => 'Lax'          
			);
			setrawcookie("username", "deleted", $l_cookie_options);
			setrawcookie("uid", "deleted", $l_cookie_options);

			
			$l_cookie_options = array (
			    'expires' => time()-3600,    
			    'path' => '/',               
			    
			    'secure' => FALSE,           
			    'httponly' => TRUE,         
			    'samesite' => 'Strict'          
			);
			setcookie("uid", "deleted", $l_cookie_options);
			setcookie("username", "deleted", $l_cookie_options);

	    	header("Location: index.php?page=home.php&popUpNotificationCode=LOU1", TRUE, 302);
	    	exit(0);
	    break;

		case "toggle-hints":
			



			$l_showhints = $_COOKIE["showhints"];

			
			$l_showhints += 1;
			if ($l_showhints > $C_MAX_HINT_LEVEL){
				$l_showhints = 0;
			}

			






			$l_cookie_options = array (
			    'expires' => 0,              
			    'path' => '/',               
			    
			    'secure' => FALSE,           
			    'httponly' => FALSE,         
			    'samesite' => 'Lax'          
			);
			if ($lProtectCookies){
			    

			    
			    $l_cookie_options['samesite'] = 'Strict';
			}
			setcookie('showhints', $l_showhints, $l_cookie_options);

			
			

			
			switch ($l_showhints){
				case 0: $lhintsPopUpNotificationCode = "L1H0";break;
				case 1: $lhintsPopUpNotificationCode = "L1H1";break;
				case 2: $lhintsPopUpNotificationCode = "L1H2";break;
			}

			


		    header("Location: ".$_SERVER['SCRIPT_NAME'].'?popUpNotificationCode='.$lhintsPopUpNotificationCode.'&'.str_ireplace('do=toggle-hints&', '', $_SERVER['QUERY_STRING']), true, 302);
			exit(0);
		break;

		case "toggle-security":
			
			$lSecurityLevel = isset($_SESSION["security-level"])
				? (int)$_SESSION["security-level"]
				: 0;

			if ($lSecurityLevel === 0) {
				$lSecurityLevel = 1;
			} elseif ($lSecurityLevel === 1) {
				$lSecurityLevel = 5;
			} else {
				$lSecurityLevel = 0;
			}

		    

		    if ($lSecurityLevel == 0){
		    	$_SESSION["showhints"] = 1;
		    	$_SESSION["hints-enabled"] = "Enabled";

		    	$l_cookie_options = array (
		    	    'expires' => 0,              
		    	    'path' => '/',               
		    	    
		    	    'secure' => false,           
		    	    'httponly' => false,         
		    	    'samesite' => 'Lax'          
		    	);
		    	setcookie('showhints', "1", $l_cookie_options);

		    }

		    

			if ($lSecurityLevel > 1){
		    	$_SESSION["showhints"] = 0;
				$_SESSION["hints-enabled"] = "Disabled";

				$l_cookie_options = array (
				    'expires' => 0,              
				    'path' => '/',               
				    
				    'secure' => false,           
				    'httponly' => false,         

				    'samesite' => 'Strict'          
				);
				setcookie('showhints', "0", $l_cookie_options);
			}

			
		    $CustomErrorHandler->setSecurityLevel($lSecurityLevel);
		    $LogHandler->setSecurityLevel($lSecurityLevel);
		   	$MySQLHandler->setSecurityLevel($lSecurityLevel);
		   	$SQLQueryHandler->setSecurityLevel($lSecurityLevel);
		   	$RemoteFileHandler->setSecurityLevel($lSecurityLevel);
		   	$RequiredSoftwareHandler->setSecurityLevel($lSecurityLevel);

			
		    $_SESSION["security-level"] = $lSecurityLevel;

			
			$SQLQueryHandler->setSecurityLevelInDB($lSecurityLevel);

			switch ($lSecurityLevel){
				case 0: $lhintsPopUpNotificationCode = "SL0";break;
				case 1: $lhintsPopUpNotificationCode = "SL1";break;
				case 5: $lhintsPopUpNotificationCode = "SL5";break;
			}

		    header("Location: ".$_SERVER['SCRIPT_NAME'].'?popUpNotificationCode='.$lhintsPopUpNotificationCode.'&'.str_ireplace('do=toggle-security&', '', $_SERVER['QUERY_STRING']), true, 302);
		    exit(0);
		break;

		default: break;
    } 
?>
