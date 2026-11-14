<?php

	function prettyPrintStringToHex($lString) {
		$lHexText = "";
		for($i=0;$i<strlen($lString);$i++){
			$lHexText .= "0X" . str_pad(dechex(ord($lString[$i])), 2, "0", STR_PAD_LEFT) . " ";
		}
		return $lHexText;
	}

   	function __xor($lHexString1, $lHexString2) {
		$lBlocksize = 16;
   		$lResult = "";
		for($i=0;$i<$lBlocksize*2;$i+=2){
			$lResult .= str_pad(dechex(hexdec(substr($lHexString1,$i,2)) ^ hexdec(substr($lHexString2,$i,2))), 2, "0", STR_PAD_LEFT);
		}
		return $lResult;
   	}

   	try {
   		if(!(isset($_REQUEST["iv"]) || isset($_GET["iv"]))){
   			
			echo "<meta http-equiv=\"refresh\" content=\"0;URL='index.php?page=view-user-privilege-level.php&iv=6bc24fc1ab650b25b4114e93a98f1eba'\">";
   		}
   	} catch (Exception $e) {
		
   	}

	try{
    	switch ($_SESSION["security-level"]){
			default: 
    		case "0": 
				$lEnableJavaScriptValidation = false;
				$lEnableBufferOverflowProtection = false;
				$lProtectAgainstMethodSwitching = false;
				$lShowRequestDump = true;
				$lLeakIVToBrowser = true;
				$lIgnoreUserInfluence = false;
    			$lUserID = "100";
				$lUserGroupID = "100";
			break;

    		case "1": 
				$lEnableJavaScriptValidation = true;
				$lEnableBufferOverflowProtection = false;
				$lProtectAgainstMethodSwitching = false;
				$lShowRequestDump = true;
				$lLeakIVToBrowser = true;
				$lIgnoreUserInfluence = false;
    			$lUserID = "174";
				$lUserGroupID = "235";
			break;

	   		case "2":
	   		case "3":
	   		case "4":
    		case "5": 
    			$lEnableJavaScriptValidation = true;
				$lEnableBufferOverflowProtection = true;
				$lProtectAgainstMethodSwitching = true;
				$lShowRequestDump = false;
				$lLeakIVToBrowser = false;
				$lIgnoreUserInfluence = true;
    			$lUserID = "999";
				$lUserGroupID = "999";
			break;
    	}

		
    	if(!$lProtectAgainstMethodSwitching){
	   		$lInitializationVector = $_REQUEST["iv"];
	   	}else{
	   		$lInitializationVector = $_GET["iv"];
	   	}

	   	$lApplicationID = "A1B2";
    	$lDefaultInitializationVector = "6bc24fc1ab650b25b4114e93a98f1eba";
    	$lCryptoKey = MD5("SecretSauce12345");
		$lPlaintext = $lApplicationID . $lUserID . $lUserGroupID . "000000";
		$lBlocksize = 16;

		
		if (strlen($lInitializationVector) != $lBlocksize*2){
	   		$lInitializationVector = $lDefaultInitializationVector;
	   	}

	   	
		if ($lIgnoreUserInfluence){
	   		$lInitializationVector = $lDefaultInitializationVector;
	   	}

		if ($lLeakIVToBrowser){
			$lInitializationVectorValue = $lInitializationVector;
		}else{
			$lInitializationVectorValue = "Undisclosed";
		}

	   	


		$lHexText = "";
		for($i=0;$i<$lBlocksize;$i++){
			$lHexText .= str_pad(dechex(ord($lPlaintext[$i])), 2, "0", STR_PAD_LEFT);
		}

	   	


		$lCiphertext = __xor($lHexText, $lCryptoKey);
		$lChainedCipherBlock = __xor($lDefaultInitializationVector, $lCiphertext);

	   	


		$lUnchainedCiphertext = __xor($lInitializationVector, $lChainedCipherBlock);
		$lUnchainedHexText = __xor($lUnchainedCiphertext, $lCryptoKey);

		


		$lUnchainedPlaintext = "";
		for($i=0;$i<$lBlocksize*2;$i+=2){
			$lUnchainedPlaintext .= chr(hexdec(substr($lUnchainedHexText,$i,2)));
		}

		$lApplicationIDValue = substr($lUnchainedPlaintext,0,4);
		$lUserIDValue = substr($lUnchainedPlaintext,4,3);
		$lUserGroupIDValue = substr($lUnchainedPlaintext,7,3);

		$lUserIsRoot = false;
		if ($lUserIDValue == "000" && $lUserGroupIDValue == "000"){
			$lUserIsRoot = true;
		}

	} catch(Exception $e){
		
		echo "<div class=\"error-message\">".$lErrorMessage."</div>";
		echo $CustomErrorHandler->FormatError($e, "Error attempting to repeat string.");
	}
?>

<div class="page-title">View User Privilege Level</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<?php
	if ($lShowRequestDump) {
		echo "<!-- Diagnostics: Request Parameters - ";
		echo var_dump($_REQUEST);
		echo "-->";
	}
?>

<div id="id-view-user-privilege-level-form-div" style="text-align:center;">
	<table>
		<tr id="id-user-privilege-message" style="display: none;">
			<td colspan="2" class="error-message">
				User is root!
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" class="form-header">User Privilege Level</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td class="label" style="text-align: left;">Application ID</td>
			<td style="text-align: left;"><?php echo $lApplicationIDValue; ?></td>
		</tr>
		<tr>
			<td class="label" style="text-align: left;">User ID</td>
			<td style="text-align: left;"><?php echo $lUserIDValue . " ( Hex: " . prettyPrintStringToHex($lUserIDValue) . ")"; ?></td>
		</tr>
		<tr>
			<td class="label" style="text-align: left;">Group ID</td>
			<td style="text-align: left;"><?php echo $lUserGroupIDValue . " ( Hex: " . prettyPrintStringToHex($lUserGroupIDValue) . ")"; ?></td>
		</tr>
		<tr><td></td></tr>
		<tr><td class="label" colspan="2">Note: UID/GID "000" is root.<br />You need to make User ID and Group ID equal to<br />"000" to become root user.</td></tr>
		<tr><td></td></tr>
		<tr><td class="label" colspan="2">Security level 1 requires three times more work<br />but is not any harder to solve.</td></tr>
	</table>
</div>

<div id="id-view-user-privilege-level-output-div" style="text-align: center; display: none;">
	<table>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" class="hint-header"><?php echo $lBuffer; ?></td>
		</tr>
		<tr><td></td></tr>
	</table>
</div>

<script type="text/javascript">
<?php
	if ($lUserIsRoot) {
		echo "var l_user_is_root = true;" . PHP_EOL;
	}else {
		echo "var l_user_is_root = false;" . PHP_EOL;
	}
?>
	if (l_user_is_root){
		document.getElementById("id-user-privilege-message").style.display="";
	}// end if l_user_is_root
</script>