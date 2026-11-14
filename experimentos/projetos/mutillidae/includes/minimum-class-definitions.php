<?php

    if (session_status() == PHP_SESSION_NONE){
        session_start();
    }

    if(isset($_SESSION["security-level"])){
        $lSecurityLevel = $_SESSION["security-level"];
    }else{
        $lSecurityLevel = 0;
    }

    


    require_once __SITE_ROOT__.'/classes/EncodingHandler.php';
    if (!isset($Encoder)){
        $Encoder = new EncodingHandler();
    }

	


    require_once __SITE_ROOT__.'/classes/CustomErrorHandler.php';
	if (!isset($CustomErrorHandler)){
		$CustomErrorHandler =
		new CustomErrorHandler($lSecurityLevel);
	}

	


    require_once __SITE_ROOT__.'/classes/LogHandler.php';
    $LogHandler = new LogHandler($lSecurityLevel);

	


	require_once __SITE_ROOT__.'/classes/SQLQueryHandler.php';
	$SQLQueryHandler = new SQLQueryHandler($lSecurityLevel);
?>
