<?php
	







	$lHTMLControls = 'required="required"';
		
	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   			
			$lEncodeOutput = false;
			$lProtectAgainstMethodSwitching = false;
			$lHTTPParameterPollutionDetected = false;
			$lEnableHTMLControls = false;
		break;
		case "1": 
   			
			$lEncodeOutput = false;
			$lProtectAgainstMethodSwitching = false;
			$lHTTPParameterPollutionDetected = false;
			$lEnableHTMLControls = true;
		break;
	    		
		case "2":
		case "3":
		case "4":
		case "5": 
  			











   			
   			
			$lEncodeOutput = true;
			$lProtectAgainstMethodSwitching = true;
			$lEnableHTMLControls = true;
				
			
			$lQueryString  = explode('&', $_SERVER['QUERY_STRING']);
			$lKeys = array();
			$lPair = array();
			$lParameter = "";
			
			foreach ($lQueryString as $lParameter){
				$lPair = explode('=', $lParameter);
				array_push($lKeys, $lPair[0]);
			}

			$lCountUnique = count(array_unique($lKeys));
			$lCountTotal = count($lKeys);
			
			$lHTTPParameterPollutionDetected = ($lCountUnique < $lCountTotal);
			
   		break;
   	}
   	
   	
  	$lDocumentToBeFramedMessage="No choice selected";
   	$lDocumentChosen=(isset($_REQUEST["PathToDocument"]));
   	
   	if ($lDocumentChosen){
		
	   	if(!$lProtectAgainstMethodSwitching){
	   		$lDocumentToBeFramed = $_REQUEST["PathToDocument"];
	   	}else{
	   		$lDocumentToBeFramed = $_GET["PathToDocument"];
	   	}
   	}else{
   		$lDocumentToBeFramed="documentation/robots.php";
   	}

	
	if ($lEncodeOutput){
		$lDocumentToBeFramed = $Encoder->encodeForHTML($lDocumentToBeFramed);
	}
		   	
	
   	if (!$lHTTPParameterPollutionDetected){
		$lDocumentToBeFramedMessage = "Currently viewing document &quot;{$lDocumentToBeFramed}&quot;";
   	}
	   	   	
	$LogHandler->writeToLog("User chose to view document: " . $lDocumentToBeFramed);
?>

<div class="page-title">Document Viewer</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<fieldset style="text-align: center;">
	<legend>Document Viewer</legend>
	<form 	action="index.php"
			method="GET"
			enctype="application/x-www-form-urlencoded"
			id="idDocumentForm">
		<input type="hidden" name="page" value="document-viewer.php" />
		<table>
			<tr id="id-bad-path-to-document-tr" style="display: none;">
				<td class="error-message">
					Validation Error: HTTP Parameter Pollution Detected. Input cannot be trusted.
				</td>
			</tr>
			<tr><td></td></tr>
			<tr>
				<td id="id-document-viewer-form-header-td" class="form-header">Please Choose Document to View</td>
			</tr>
			<tr><td></td></tr>
			<tr>
				<td style="text-align:left;">
					<input	name="PathToDocument" id="id_path_to_document" type="radio" 
							value="robots.txt"
							checked="checked"
							autofocus="autofocus"
							<?php if ($lEnableHTMLControls) {echo $lHTMLControls;} ?>
					/>&nbsp;&nbsp;Robots.txt<br />
					<input	name="PathToDocument" id="id_path_to_document" type="radio"
							value="documentation/mutillidae-installation-on-xampp-win7.pdf" 
							<?php if ($lEnableHTMLControls) {echo $lHTMLControls;} ?>
					/>&nbsp;&nbsp;Installation Instructions: Windows (PDF)<br />
				</td>
			</tr>
			<tr><td></td></tr>
			<tr>
				<td style="text-align:center;">
					<input name="document-viewer-php-submit-button" class="button" type="submit" value="View Document" />
				</td>
			</tr>
		</table>
	</form>

	<div>&nbsp;</div>
	<div class="label">
	<?php 
		if (!$lEncodeOutput){
			echo $lDocumentToBeFramedMessage; 
		}else{
			echo $Encoder->encodeForHTML($lDocumentToBeFramedMessage);
		}
		$LogHandler->writeToLog("Framing document: " . $lDocumentToBeFramedMessage);
	?>
	</div>
	<div>&nbsp;</div>
	<iframe src="<?php echo $lDocumentToBeFramed; ?>" width="700px" height="500px"></iframe>
</fieldset>

<?php
	if ($lHTTPParameterPollutionDetected) {
		echo '<script>document.getElementById("id-bad-path-to-document-tr").style.display="";</script>';
	}
?>
