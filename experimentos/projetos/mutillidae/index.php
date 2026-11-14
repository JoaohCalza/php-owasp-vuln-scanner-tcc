<?php

	


	require_once './includes/constants.php';

	


	require_once __SITE_ROOT__.'/classes/EncodingHandler.php';
	require_once __SITE_ROOT__.'/classes/MySQLHandler.php';
	require_once __SITE_ROOT__.'/classes/SQLQueryHandler.php';
	require_once __SITE_ROOT__.'/classes/CustomErrorHandler.php';
	require_once __SITE_ROOT__.'/classes/LogHandler.php';
	require_once __SITE_ROOT__.'/classes/RemoteFileHandler.php';
	require_once __SITE_ROOT__.'/classes/RequiredSoftwareHandler.php';

    


	if (session_status() == PHP_SESSION_NONE){
	    session_start();
	}

	if (!isset($_SESSION["security-level"])){
	    $_SESSION["security-level"] = 0;
	}

    






    if (!isset($_SESSION["EnforceSSL"])){
    	$_SESSION["EnforceSSL"] = "False";
    }

    switch ($_SESSION["security-level"]){
    	default: 
		case "0": 
    	case "1": 
		    if ($_SESSION["EnforceSSL"] == "True"){
		    	if(!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS']!="on"){
		    		$lSecureRedirect = "https://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
		    		header("Location: $lSecureRedirect");
		    		exit();
		    	}
		    }
   		break;

    	case "2":
    	case "3":
    	case "4":
    	case "5": 
		    if ($_SESSION["EnforceSSL"] == "True"){
		    	if(!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS']!="on"){
		    		require_once 'ssl-enforced.php';
		    		exit();
		    	}
		    }
   		break;
    }

    




    if (!isset($_SESSION["user_is_logged_in"])){
		$_SESSION["user_is_logged_in"] = false;
		$_SESSION["logged_in_user"] = '';
		$_SESSION["logged_in_user_signature"] = '';
		$_SESSION["uid"] = '';
		$_SESSION["is_admin"] = false;
    }

    




    if (!isset($_SESSION["UserOKWithDatabaseFailure"])) {
    	$_SESSION["UserOKWithDatabaseFailure"] = false;
    }

    







	if (isset($_COOKIE["showhints"])){
		$l_showhints = $_COOKIE["showhints"];
	}else{
		$l_showhints = 1;

		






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

	   	$l_cookie_options = array (
	   	    'expires' => 0,              
	   	    'path' => '/',               
	   	    
	   	    'secure' => false,           
	   	    'httponly' => false,         
	   	    'samesite' => 'Lax'          
	   	);

	   	if ($lProtectCookies){
	   	    


	   	    $l_cookie_options['samesite'] = 'Strict';
	   	}

	   	
	   	setcookie('showhints', $l_showhints, $l_cookie_options);
	}

	if (!isset($_SESSION["showhints"]) || ($_SESSION["showhints"] != $l_showhints)){
		
		$_SESSION["showhints"] = $l_showhints;
		$_SESSION["hints-enabled"] = ($l_showhints === 0) ? "Disabled" : "Enabled";
	}

	


	$Encoder = new EncodingHandler();

	



	function handleException(){
		restore_exception_handler();
		header("Location: database-offline.php", true, 302);
		exit();
	}

	if (!$_SESSION["UserOKWithDatabaseFailure"]) {
		set_exception_handler('handleException');
	    MySQLHandler::databaseAvailable();
		restore_exception_handler();
	}

	


	$CustomErrorHandler = new CustomErrorHandler($_SESSION["security-level"]);

	


	$LogHandler = new LogHandler($_SESSION["security-level"]);

	


	$MySQLHandler = new MySQLHandler($_SESSION["security-level"]);
	$MySQLHandler->connectToDefaultDatabase();

	


	$SQLQueryHandler = new SQLQueryHandler($_SESSION["security-level"]);

	


	$RemoteFileHandler = new RemoteFileHandler($_SESSION["security-level"]);

	


	$RequiredSoftwareHandler = new RequiredSoftwareHandler($_SESSION["security-level"]);

	


	if (isset($_GET["do"])){
		include_once __SITE_ROOT__.'/includes/process-commands.php';
	}

	


	if (isset($_POST["login-php-submit-button"])){
		include_once __SITE_ROOT__.'/includes/process-login-attempt.php';
	}

	


	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   		case "1": 
			






   			if (isset($_COOKIE['uid'])){

				try{
					$lQueryResult = $SQLQueryHandler->getUserAccountByID($_COOKIE['uid']);

				    
				    
				    
				    if ($lQueryResult->num_rows > 0) {
					    $row = $lQueryResult->fetch_object();
						$_SESSION["user_is_logged_in"] = true;
						$_SESSION["uid"] = $row->cid;
						$_SESSION["logged_in_user"] = $row->username;
						$_SESSION["logged_in_user_signature"] = $row->mysignature;
						$_SESSION["is_admin"] = $row->is_admin;
						header('Logged-In-User: '.$_SESSION["logged_in_user"], true);
					}

				} catch (Exception $e) {
			   		echo $CustomErrorHandler->FormatError($e, $lQueryString);
			   	}
   			}else{
	   			






   			    if (isset($_SESSION["logged_in_user"])){
   			        header('Logged-In-User: '.$_SESSION["logged_in_user"], true);
   			    }
   			}

   		break;

   		case "2":
   		case "3":
   		case "4":
   		case "5": 
  			







   		    if (isset($_SESSION["logged_in_user"])){
   		        header('Logged-In-User: '.$Encoder->encodeForHTML($_SESSION["logged_in_user"]), true);
   		    }
   		break;
   	}
	



   	


	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   		case "1":
			
			header("X-XSS-Protection: 0;", true);

			
			header("Strict-Transport-Security: max-age=0", true);

			
			header("Cache-Control: public", true);

			
			header("Referrer-Policy: unsafe-url", true);

			
			header("Cross-Origin-Opener-Policy: unsafe-none");
		    header_remove("Cross-Origin-Embedder-Policy");

			header_remove("Pragma");

			
			header_remove("X-Content-Type-Options");
   	    	break;

   		case "2":
   		case "3":
   		case "4":
   		case "5": 
			
			header("X-XSS-Protection: 1; mode=block;", true);

			

			

			
			header('Cache-Control: no-store, no-cache', true);

			
			header("Pragma: no-cache", true);

			
			header('X-FRAME-OPTIONS: DENY', true);
			header("Content-Security-Policy: frame-ancestors 'none';", true);

			
			header("X-Content-Type-Options: nosniff", true);

			
			header("Referrer-Policy: no-referrer", true);

			
			header("Cross-Origin-Opener-Policy: same-origin");
			header("Cross-Origin-Embedder-Policy: require-corp");

			
			header_remove("X-Powered-By");
			header_remove("Server");
   		break;
   	}
	



   	


   	header("Content-Type: text/html;charset=UTF-8", true);

	



   	


   	global $lPage;
   	$lPage = __SITE_ROOT__.'/home.php';
	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   		case "1": 
		    
		    if (isset($_REQUEST["page"])) {
		    	$lPage = $_REQUEST["page"];
		    }
   		break;

   		case "2":
   		case "3":
   		case "4":
   		case "5": 
  			




		    
		    
		    if (isset($_GET["page"])) {
		    	$lPage = $_GET["page"];
		    }

   			$lPageIsAllowed = (preg_match("/^[a-zA-Z0-9\.\-\/]+[\.php|\.html]$/", $lPage) == 1);
   			if (!$lPageIsAllowed){
		    	$lPage = __SITE_ROOT__.'/page-not-found.php';
   			}
   		break;
   	}
	



	


	switch ($lPage){
		case ".htaccess":
		case ".htaccess.php":
		case "secret.php":
   		case "admin.php":
		case "_adm.php":
		case "_admin.php":
		case "root.php":
		case "administrator.php":
		case "auth.php":
		case "hidden.php":
		case "console.php":
		case "conf.php":
		case "_private.php":
		case "private.php":
		case "access.php":
		case "control.php":
		case "control-panel.php":
		case "bash_history":
		case ".history":
		case ".htpasswd":
		case ".htpasswd.php":

   			switch ($_SESSION["security-level"]){
				default: 
		   		case "0": 
		   		case "1": 
	    			$lPage=__SITE_ROOT__.'/phpinfo.php';
		   		break;

		   		case "2":
		   		case "3":
		   		case "4":
		   		case "5": 
		  			


		   			$lUserAuthorized = false;
					if(isset($_SESSION["is_admin"]) && $_SESSION["is_admin"]){
						$lUserAuthorized = true;
					}

		   			if($lUserAuthorized){
		   				$lPage=__SITE_ROOT__.'/phpinfo.php';
		   			}else{
		   				$lPage=__SITE_ROOT__.'/authorization-required.php';
		   			}

		   		break;
		   	}

   		break;
   		default:break;
    }
	



	


	
	$lPagesRequiringAuthentication = [
		'add-to-your-blog.php',
		'captured-data.php',
		'conference-room-lookup.php',
		'dns-lookup.php',
		'echo.php',
		'edit-account-profile.php',
		'jwt.php',
		'repeater.php',
		'show-log.php',
		'source-viewer.php',
		'text-file-viewer.php',
		'upload-file.php',
		'user-info.php',
		'user-poll.php',
		'view-account-profile.php',
		'view-someones-blog.php',
		'view-user-privilege-level.php',
		'xml-validator.php'
	];
	
	if (in_array($lPage, $lPagesRequiringAuthentication) && !$_SESSION["user_is_logged_in"]){
		header ("Location: index.php?page=login.php&redirectPage=$lPage", true, 302);
		exit();
	}

	


    if ($lPage == "content-security-policy.php"){
        $lReportToHeader = 'Report-To: {"group": "csp-endpoint", "max_age": 10886400, "endpoints":[{"url": "includes/capture-data.php"}]}';

        $CSPNonce = bin2hex(openssl_random_pseudo_bytes(32));
		$lCSP = "Content-Security-Policy: " .
		"script-src 'self' 'nonce-{$CSPNonce}';" .
		"style-src 'unsafe-inline' 'self' fonts.googleapis.com;" .
		"img-src 'self' www.paypalobjects.com;" .
		"connect-src 'self' cors.mutillidae.localhost;" .
		"font-src fonts.googleapis.com fonts.gstatic.com;" .
		"frame-src 'self';" .
		"media-src 'none';" .
		"object-src 'none';" .
		"worker-src 'none';" .
		"child-src 'none';" .
		"manifest-src 'none';" .
		"form-action 'self';" .
		"frame-ancestors 'none';" .
		"base-uri 'none';" .
		"report-uri includes/capture-data.php;" .
		"report-to csp-endpoint;";

        header($lReportToHeader, true);
        header($lCSP, true);
    }else{
        $CSPNonce = "";
    }

    



	




	require_once __SITE_ROOT__."/includes/header.php";

	if (strlen($lPage)==0 || !isset($lPage)){
		
		require_once __SITE_ROOT__."/home.php";
	}else{
		
	    if (file_exists($lPage) || $RemoteFileHandler->remoteSiteIsReachable($lPage)){
			require_once ($lPage);
		}else{
			if(!$RemoteFileHandler->curlIsInstalled()){
				echo $RemoteFileHandler->getNoCurlAdviceBasedOnOperatingSystem();
			}
			require_once __SITE_ROOT__."/page-not-found.php";
		}

	}

	require_once __SITE_ROOT__."/includes/page-comment.php";
	require_once __SITE_ROOT__."/includes/footer.php";

   	


   	include_once __SITE_ROOT__."/includes/log-visit.php";

   	


   	$MySQLHandler->closeDatabaseConnection();

?>
