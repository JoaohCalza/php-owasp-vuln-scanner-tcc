<?php
	


	include_once '../includes/constants.php';

	


	require_once __SITE_ROOT__.'/classes/CustomErrorHandler.php';
	require_once __SITE_ROOT__.'/classes/LogHandler.php';
	require_once __SITE_ROOT__.'/classes/SQLQueryHandler.php';

    


	if (session_status() == PHP_SESSION_NONE){
	    session_start();
	}

	


	$CustomErrorHandler = new CustomErrorHandler($_SESSION["security-level"]);

	


	$LogHandler = new LogHandler($_SESSION["security-level"]);

	


	$SQLQueryHandler = new SQLQueryHandler($_SESSION["security-level"]);

	try {
    	switch ($_SESSION["security-level"]){
    		case "0": 
    			$lUseServerSideValidation = false;
   				$lEncodeOutput = false;
				$lTokenizeAllowedMarkup = false;
				$lEscapeInput = false;
				$lProtectAgainstMethodTampering = false;
				$lValidateInput = FALSE;
				break;

    		case "1": 
    			$lUseServerSideValidation = false;
				$lEncodeOutput = false;
				$lTokenizeAllowedMarkup = false;
				$lEscapeInput = false;
				$lProtectAgainstMethodTampering = false;
				$lValidateInput = FALSE;
			break;

	   		case "2":
	   		case "3":
	   		case "4":
    		case "5": 
    			$lUseServerSideValidation = true;
    			$lProtectAgainstMethodTampering = true;
	  			











	   			
	   			
				$lEncodeOutput = true;

				













				$lTokenizeAllowedMarkup = true;

				
				$lEscapeInput = true;

				
				$lValidateInput = TRUE;
			break;
    	}
	}catch(Exception $e){
		echo $CustomErrorHandler->getExceptionMessage($e, "Error setting up configuration on page pentest-lookup-tool.php");
	}

	
	
	

	if (isset($_POST["ToolID"]) || isset($_REQUEST["ToolID"])){

		try {
			
			$lPenTestToolsJSON = '{"query": {"toolIDRequested": "", "penTestTools": []}}';

			if ($lProtectAgainstMethodTampering) {
				$lPostedToolID = $_POST["ToolID"];
			}else{
				$lPostedToolID = $_REQUEST["ToolID"];
			}

			if(empty($lPostedToolID)){
				$lPostedToolID = -1;
			}

			if (!($lPostedToolID == "0923ac83-8b50-4eda-ad81-f1aac6168c5c" || strlen($lPostedToolID) == 0)){

				if ($lPostedToolID != "c84326e4-7487-41d3-91fd-88280828c756"){
					if ($lValidateInput && !is_numeric($lPostedToolID)){
						$lPostedToolID = -1;
					}
				}

				try {
					$qPenTestToolResults = $SQLQueryHandler->getPenTestTool($lPostedToolID);
					$lPenTestToolsDetails = "";
					

					$lPenTestToolsJSON =
					'{"query": {"toolIDRequested": "'.str_replace("'", "\'", $lPostedToolID).'", "penTestTools": [';
						if($qPenTestToolResults->num_rows > 0){
						while($row = $qPenTestToolResults->fetch_object()){
							$lPenTestToolsDetails .= json_encode($row) . ",";
						}
						$lPenTestToolsJSON .= substr($lPenTestToolsDetails, 0, strlen($lPenTestToolsDetails)-1);
					}
					$lPenTestToolsJSON .= ']}}';

				} catch (Exception $e) {
	   				throw (new Exception("Error working with query results"));
				}

			}

			header('Cache-Control: no-cache, must-revalidate');
			header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
			header('Content-type: application/json');
			echo $lPenTestToolsJSON;
		} catch (Exception $e) {
			echo $CustomErrorHandler->getExceptionMessage($e, $query);
		}

	}

    


	include_once ('../includes/log-visit.php');

?>