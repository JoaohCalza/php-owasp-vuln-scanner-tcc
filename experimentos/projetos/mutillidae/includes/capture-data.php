<?php
	 









    if(isset($_SESSION["security-level"])){
        $lSecurityLevel = $_SESSION["security-level"];
    }else{
        $lSecurityLevel = 0;
    }

	


    require_once dirname(__FILE__).'/constants.php';
	require_once __SITE_ROOT__.'/includes/minimum-class-definitions.php';

	


	require_once __SITE_ROOT__.'/classes/ClientInformationHandler.php';
	$lClientInformationHandler = new ClientInformationHandler();

	try {
	    switch ($lSecurityLevel){
			default: 
	   		case "0": 
	   		case "1": 
				$lEscapeInput = false;
	   		break;

	   		case "2":
	   		case "3":
	   		case "4":
	   		case "5": 
				$lEscapeInput = true;
	   		break;
	   	}

	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, $lQueryString);
	}

	try {
		


		$lClientHostname = $lClientInformationHandler->getClientHostname();
		$lClientIP = $lClientInformationHandler->getClientIP();
		$lClientUserAgentString = $lClientInformationHandler->getClientUserAgentString();
		$lClientReferrer = $lClientInformationHandler->getClientReferrer();
		$lClientPort = $lClientInformationHandler->getClientPort();

		if ($lEscapeInput) {
		    $lClientHostname = $SQLQueryHandler->escapeDangerousCharacters($lClientHostname);
		    $lClientUserAgentString = $SQLQueryHandler->escapeDangerousCharacters($lClientUserAgentString);
		    $lClientReferrer = $SQLQueryHandler->escapeDangerousCharacters($lClientReferrer);
		}

	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, $lQueryString);
	}

	$lCapturedData = "";

	try {
	   	

	   	
		foreach ( $_GET as $k => $v ) {
			$lCapturedData .= "$k = $v" . PHP_EOL;
		}

		
		foreach ( $_POST as $k => $v ) {
			$lCapturedData .= "$k = $v" . PHP_EOL;
		}

		
		foreach ( $_COOKIE as $k => $v ) {
			$lCapturedData .= "$k = $v" . PHP_EOL;
		}

	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, $lQueryString);
	}

	try {
	    
	    $lCapturedData .= file_get_contents('php://input');
	} catch (Exception $e) {
	    echo $CustomErrorHandler->FormatError($e, $lQueryString);
	}

	try {
	    if (!empty($lCapturedData)) {
	        $SQLQueryHandler->insertCapturedData($lClientIP, $lClientHostname, $lClientPort, $lClientUserAgentString, $lClientReferrer, $lCapturedData);
	    }
	} catch (Exception $e) {
	    echo $CustomErrorHandler->FormatError($e, $lQueryString);
	}

	$lFilename = "captured-data.txt";
	$lFilepath = sys_get_temp_dir().DIRECTORY_SEPARATOR.$lFilename;
	try{
		$lmDateTime = new DateTime();
		$lCurrentDateTimeArray = getdate();
		$lCurrentDateTime = date('m-d-Y H:i:s', mktime($lCurrentDateTimeArray['hours'], $lCurrentDateTimeArray['minutes'], $lCurrentDateTimeArray['seconds'], $lCurrentDateTimeArray['mon'], $lCurrentDateTimeArray['mday'], $lCurrentDateTimeArray['year']));
		$lFileHandle = fopen($lFilepath, "a");
		if($lFileHandle){
			fwrite($lFileHandle, PHP_EOL);
			fwrite($lFileHandle, "--------------------------------------------------".PHP_EOL);
			fwrite($lFileHandle, "Client IP: ".$lClientIP.PHP_EOL);
			fwrite($lFileHandle, "Timestamp: ".$lCurrentDateTime." GMT".PHP_EOL);
			fwrite($lFileHandle, "--------------------------------------------------".PHP_EOL);
			fwrite($lFileHandle, "Client Hostname: ".$lClientHostname.PHP_EOL);
			fwrite($lFileHandle, "Client User Agent: ".$lClientUserAgentString.PHP_EOL);
			fwrite($lFileHandle, "Client Referrer: ".$lClientReferrer.PHP_EOL);
			fwrite($lFileHandle, "Client Port: ".$lClientPort.PHP_EOL);
			fwrite($lFileHandle, "Captured Data: ".$lCapturedData);
			fwrite($lFileHandle, "--------------------------------------------------".PHP_EOL);
			fwrite($lFileHandle, PHP_EOL);
			fclose($lFileHandle);
		}else{
			throw new Exception("Error attempting to record captured data to file " . $lFilepath . ". " . print_r(error_get_last()));
		}
	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, "Error trying to save captured data from capture.php into file ");
	}

	try {
		$LogHandler->writeToLog("Captured User Data");
		$LogHandler->writeToLog("Captured Client IP: ".$lClientIP);
		$LogHandler->writeToLog("Captured Client Hostname: ".$lClientHostname);
		$LogHandler->writeToLog("Captured Client User Agent: ".$lClientUserAgentString);
		$LogHandler->writeToLog("Captured Client Referrer: ".$lClientReferrer);
		$LogHandler->writeToLog("Captured Client Port: ".$lClientPort);
		$LogHandler->writeToLog("Captured Data: ".$lCapturedData);
	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, $query);
	}

    


	include_once __SITE_ROOT__."/includes/log-visit.php";
?>
