<?php
	try {
		switch ($_SESSION["security-level"]){
			default: 
	   		case "0": 
	   		case "1": 
	   			












	   			
	   			








	   			$forwardurl=$_REQUEST["forwardurl"];
				$LogHandler->writeToLog("Redirected user to: " . $forwardurl);
				echo '<meta http-equiv="refresh" content="0;url='.$forwardurl.'">';
				
				exit; 
	   		break;
	    		
	   		case "2":
	   		case "3":
	   		case "4":
	   		case "5": 
	   			




	   			$forwardurl=$_GET["forwardurl"];
	
	   			


	
	   			$isDigits = (preg_match("/\d{1,2}/", $forwardurl) == 1);
	   			if ($isDigits && $forwardurl > 0 && $forwardurl < 11){
					$lURL = "";
					











 
	   				switch($forwardurl){
						default: $lURL = "http://www.irongeek.com/";break;
	   					case 1: $lURL = "http://www.irongeek.com/";break;
	   					case 2: $lURL = "http://www.owasp.org";break;
	   					case 3: $lURL = "http://www.issa-kentuckiana.org/";break;
	   					case 4: $lURL = "http://www.owasp.org/index.php/Louisville";break;
	   					case 5: $lURL = "http://www.pocodoy.com/blog/";break;
	   					case 6: $lURL = "http://www.room362.com/";break;
	   					case 7: $lURL = "http://www.isd-podcast.com/";break;
	   					case 8: $lURL = "http://pauldotcom.com/";break;
	   					case 9: $lURL = "http://www.php.net/";break;
	   					case 10:$lURL = "https://addons.mozilla.org/en-US/firefox/collections/jdruin/pro-web-developer-qa-pack/";break;
	   				}

					$LogHandler->writeToLog("Redirected user to: " . $lURL);
	   				echo '<meta http-equiv="refresh" content="0;url='.$lURL.'">';
					
					exit; 
	   			}else{
	   				throw(new Exception("Expected integer input. Cannot process request. Support team alerted."));
	   			}
	   		break;
	   	}

	}catch(Exception $e){
		echo $CustomErrorHandler->FormatError($e, "Error in redirector. Cannot forward URL.");
	}
?>
