<?php 
	 













	try {
		switch ($_SESSION["security-level"]){
			default: 
	   		case "0": 
	   			$lEnableHTMLControls = false;
	   			$lValidateAndTokenize = false;
	   			$lEncodeOutput = false;
	   		break;
	   			 
	   		case "1": 
				$lEnableHTMLControls = true;
	   			$lValidateAndTokenize = false;
				$lEncodeOutput = false;
	   		break;
	    		
			case "2":
			case "3":
			case "4":
	   		case "5": 
				$lEnableHTMLControls = true;
	   			$lValidateAndTokenize = true;
				$lEncodeOutput = true;
	   		break;
	   	}
	   	
	   	if ($lEnableHTMLControls) {
	   		$lHTMLControlAttributes='required="required"';
	   	}else{
	   		$lHTMLControlAttributes="";
	   	}

	}catch(Exception $e){
		echo $CustomErrorHandler->FormatError($e, "Error in text file viewer. Cannot load file.");
	}
	
	
    require_once 'classes/DirectoryIterationHandler.php';
	if (!isset($DirectoryIterationHandler)){
		$DirectoryIterator = new DirectoryIterationHandler(".");
	}
?>

<div class="page-title">Source Code Viewer</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<form 	action="index.php?page=source-viewer.php"
		method="post"
		enctype="application/x-www-form-urlencoded">
		
	<table>
		<tr id="id-bad-cred-tr" style="display: none;">
			<td colspan="2" class="error-message">
				Validation Error: Bad Selection
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" class="form-header">To see the source of the file, choose and click "View File".<br />Note that not all files are listed.</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td class="label">Source File Name</td>
			<td>
				<input type="hidden" name="page" value="<?php echo $_REQUEST['page']?>">
				<select name="phpfile" id="id_file_select" autofocus="autofocus" <?php echo $lHTMLControlAttributes ?>>
				<?php 
					$_SESSION['source-viewer-files-array'] = "";
					if(!$lValidateAndTokenize){
						
						foreach ($DirectoryIterator as $fileInfo) {
							$lPHPFileName = $fileInfo->getFilename();
							if ($fileInfo->GetExtension() == "php" && !$fileInfo->isDot()) {
						   		echo '<option value="' . $lPHPFileName . '">' . $lPHPFileName . "</option>";
							}
						}
					}else{
						
						$aAllowedPHPFiles = array();
						$lCounter = 0;
						foreach ($DirectoryIterator as $fileInfo) {
							$lPHPFileName = $fileInfo->getFilename();
							if ($fileInfo->GetExtension() == "php" && !$fileInfo->isDot()) {
						   		echo '<option value="' . $lCounter . '">' . $lPHPFileName . "</option>";
								$aAllowedPHPFiles[$lCounter]=$lPHPFileName;
								$lCounter += 1;
							}
						}
						$_SESSION['source-viewer-files-array'] = $aAllowedPHPFiles;
					}
				?>
				</select>
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" style="text-align:center;">
				<input name="source-file-viewer-php-submit-button" class="button" type="submit" value="View File" />
			</td>
		</tr>
		<tr><td></td></tr>
	</table>
</form>

<?php
	try {
		if (isset($_POST['source-file-viewer-php-submit-button'])){

			if (!$lValidateAndTokenize) {
	   			















	   			
	   			

















				
				$pPHPFile = $_REQUEST['phpfile'];
				
				
				$lFilename = $pPHPFile;

				$LogHandler->writeToLog("Page source-viewer.php loaded file: " . $lFilename);

			}elseif ($lValidateAndTokenize){
	   			




	   			$pPHPFile=$Encoder->encodeForHTML($_POST["phpfile"]);
	   			
	   			$laAllowedPHPFiles = $_SESSION['source-viewer-files-array'];
	   			$lArrayCount = count($laAllowedPHPFiles);
	   			
	   			if (!is_array($laAllowedPHPFiles)){
	   				throw new Exception('Validation Failed: Did not receive allowed values array.');
	   			}

				if ($lArrayCount <= 0){
	   				throw new Exception('Validation Failed: Array is empty.');
	   			}
	   			
	   			



	   			$isDigits = (preg_match("/\d{1,4}/", $pPHPFile) == 1);
	   			if (!($isDigits && $pPHPFile >= 0 && $pPHPFile < $lArrayCount)){
	   				throw(new Exception("Expected integer input. Cannot process request. Support team alerted."));
	   			}

	   			











 
				$lFilename = $laAllowedPHPFiles[$pPHPFile];

				$LogHandler->writeToLog("Page source-viewer.php loaded file: " . $lFilename);				
		   	}
		   	
		   	
		   	try {
	   			echo '<span class="label">File: '.$lFilename.'</span>';
	   			echo '<pre>';
				highlight_file($lFilename);
				echo '</pre>';
			}catch(Exception $e){
				echo $CustomErrorHandler->FormatError($e, "Error trying to print file. Cannot load file.");
			}
					   	
		}
	}catch(Exception $e){
		echo $CustomErrorHandler->FormatError($e, "Error in source file viewer. Cannot load file.");
	}
?>