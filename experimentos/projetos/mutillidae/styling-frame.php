<?php

	try{
		switch ($_SESSION["security-level"]){
			default: 
			case "0": 
			case "1": 
				$lProtectAgainstMethodTampering = false;
				$lEncodeOutput = false;
				break;
		   
			case "2":
			case "3":
			case "4":
			case "5": 
				$lProtectAgainstMethodTampering = true;
				$lEncodeOutput = true;
				break;
		};
	
		$lParameterSubmitted = false;
		if (isset($_GET["page-to-frame"]) || isset($_POST["page-to-frame"]) || isset($_REQUEST["page-to-frame"])) {
			$lParameterSubmitted = true;
		}
	
		$lPageToFrame = "styling.php?page-title=Styling+with+Mutillidae";
		if ($lParameterSubmitted){
			if ($lProtectAgainstMethodTampering) {
				$lPageToFrame = $_GET["page-to-frame"];
			}else{
				$lPageToFrame = $_REQUEST["page-to-frame"];
			};
	
			if($lEncodeOutput){
				$lPageToFrame = $Encoder->encodeForHTML($lPageToFrame);
			};
		};

		try {
			$LogHandler->writeToLog("Styling Frame: Framing URL " . $lPageToFrame . " based on user choice.");
		} catch (Exception $e) {
			
		}
		
	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, $lQueryString);
	};

?>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>
<!-- Note: To encourage IE into compatibility mode add the following
	meta tag into the HTML head section -->
<meta http-equiv="X-UA-Compatible" content="IE=EmulateIE7">
<iframe src="<?php echo $lPageToFrame; ?>"
		style="margin-left:auto; margin-right:auto; border:none; overflow:hidden;"

		width="100%" height="600px" 
		></iframe>