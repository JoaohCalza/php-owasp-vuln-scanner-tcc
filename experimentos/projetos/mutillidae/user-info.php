<?php 
    $lHTMLControls = 'minlength="1" maxlength="20" required="required"';

	try{
    	switch ($_SESSION["security-level"]){
			default: 
    		case "0": 
				$lEnableHTMLControls = false;
    			$lFormMethod = "GET";
				$lEnableJavaScriptValidation = false;
				$lProtectAgainstMethodTampering = false;
				$lEncodeOutput = false;
				$lProtectAgainstPasswordLeakage = false;
				break;
    		
    		case "1": 
				$lEnableHTMLControls = true;
    			$lFormMethod = "GET";
				$lEnableJavaScriptValidation = true;
				$lProtectAgainstMethodTampering = false;
				$lEncodeOutput = false;
				$lProtectAgainstPasswordLeakage = false;
			break;
    		
			case "2":
			case "3":
			case "4":
    		case "5": 
				$lEnableHTMLControls = true;
    			$lFormMethod = "POST";
				$lEnableJavaScriptValidation = true;
				$lProtectAgainstMethodTampering = true;
				$lEncodeOutput = true;
				$lProtectAgainstPasswordLeakage = true;
			break;
    	}

    	$lFormSubmitted = false;
		if (isset($_POST["user-info-php-submit-button"]) || isset($_REQUEST["user-info-php-submit-button"])) {
			$lFormSubmitted = true;
		}
		
		if ($lFormSubmitted){
    		if ($lProtectAgainstMethodTampering) {
   				$lUserInfoSubmitButton = $_POST["user-info-php-submit-button"];
				$lUsername = $_POST["username"];
				$lPassword = $_POST["password"];
    		}else{
    			$lUserInfoSubmitButton = $_REQUEST["user-info-php-submit-button"];
				$lUsername = $_REQUEST["username"];
				$lPassword = $_REQUEST["password"];
    		}
		}

   	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, $lQueryString);
   	}
?>

<script type="text/javascript">
	<?php 
	if($lEnableJavaScriptValidation){
		echo "var lValidateInput = \"TRUE\"" . PHP_EOL;
	}else{
		echo "var lValidateInput = \"FALSE\"" . PHP_EOL;
	}
	?>
			
	function onSubmitOfForm(/*HTMLFormElement*/ theForm){
		try{
			var lInvalidCharacters = /[\W]/g;

			if(lValidateInput == "TRUE"){
				if (theForm.username.value.length > 15){
						alert('Username too long.');
						return false;
				}// end if
		
				if (theForm.username.value.search(lInvalidCharacters) > -1){
						alert('Invalid characters detected.');
						return false;
				}// end if
			}// end if(lValidateInput)
			
			return true;
		}catch(e){
			alert("Error: " + e.message);
		}// end catch
	}// end function onSubmitOfForm(/*HTMLFormElement*/ theForm)
	
</script>

<div class="page-title">User Lookup</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<span>
	<a style="text-decoration: none; cursor: pointer;" href="./webservices/soap/ws-user-account.php">
		<img style="vertical-align: middle;" src="./images/ajax_logo-75-79.jpg" height="75px" width="78px" alt="AJAX Logo" />
		<span style="font-weight:bold;">Switch to SOAP Web Service version</span>
	</a>
</span>
&nbsp;&nbsp;&nbsp;
<span>
	<a href="index.php?page=user-info-xpath.php">
		<img src="./images/xml-logo-64-64.png" alt="XML Logo" />
		<span class="label">Switch to XPath version</span>
	</a>
</span>

<form 	action="./index.php?page=user-info.php"
		method="<?php echo $lFormMethod; ?>" 
		enctype="application/x-www-form-urlencoded"
		onsubmit="return onSubmitOfForm(this);"
>
	<input type="hidden" name="page" value="user-info.php" />
	<table>
		<tr id="id-bad-cred-tr" style="display: none;">
			<td colspan="2" class="error-message">
				Authentication Error: Bad user name or password
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" class="form-header">Please enter username and password<br/> to view account details</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td class="label">Username</td>
			<td>
				<input type="text" name="username" size="20" autofocus="autofocus"
					<?php if ($lEnableHTMLControls) { echo $lHTMLControls; } ?>
				/>
			</td>
		</tr>
		<tr>
			<td class="label">Password</td>
			<td>
				<input type="password" name="password" size="20"
					<?php if ($lEnableHTMLControls) { echo $lHTMLControls; } ?>
				/>
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" style="text-align:center;">
				<input name="user-info-php-submit-button" class="button" type="submit" value="View Account Details" />
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" style="text-align:center; font-style: italic;">
				Dont have an account? <a href="?page=register.php">Please register here</a>
			</td>
		</tr>
	</table>
</form>

<?php
	if ($lFormSubmitted){
		try {
			try {
				$LogHandler->writeToLog("Recieved request to display user information for: " . $lUsername);                    
			} catch (Exception $e) {
				
			}
    			
			$lQueryResult = $SQLQueryHandler->getUserAccount($lUsername, $lPassword);
    		
   			$lResultsFound = false;
   			$lRecordsFound = 0;
			if (isset($lQueryResult->num_rows) && $lQueryResult->num_rows > 0) {
				$lResultsFound = true;
				$lRecordsFound = $lQueryResult->num_rows;
			}

    		
			if($lEncodeOutput){
				$lUsername = $Encoder->encodeForHTML($lUsername);
			}

			echo '<div class="report-header">
					Results for &quot;<span style="color:#770000;">'
					.$lUsername.
					'</span>&quot;. '.$lRecordsFound.' records found.
				</div>';

    		
			if ($lResultsFound){
			    while($row = $lQueryResult->fetch_object()){
			    	try {
						$LogHandler->writeToLog("user-info.php: Displayed user-information for: " . $row->username);
			    	} catch (Exception $e) {
			    		
			    	}

					if (!$lEncodeOutput) {
						$lUsername = $row->username;
						$lPassword = !$lProtectAgainstPasswordLeakage ? $row->password : '';
						$lSignature = $row->mysignature;
						$lFirstName = $row->firstname;
						$lLastName = $row->lastname;
						$lClientSecret = $row->client_secret;
						$lClientID = $row->client_id;
					} else {
						$lUsername = $Encoder->encodeForHTML($row->username);
						$lPassword = !$lProtectAgainstPasswordLeakage ? $Encoder->encodeForHTML($row->password) : '';
						$lSignature = $Encoder->encodeForHTML($row->mysignature);
						$lFirstName = $Encoder->encodeForHTML($row->firstname);
						$lLastName = $Encoder->encodeForHTML($row->lastname);
						$lClientSecret = $Encoder->encodeForHTML($row->client_secret);
						$lClientID = $Encoder->encodeForHTML($row->client_id);
					}
					
					echo "<br/>";
					echo "<span class=\"label\">First Name:&nbsp;</span><span>{$lFirstName}</span><br/>";
					echo "<span class=\"label\">Last Name:&nbsp;</span><span>{$lLastName}</span><br/>";
					echo "<span class=\"label\">Username:&nbsp;</span><span>{$lUsername}</span><br/>";
					echo "<span class=\"label\">Password:&nbsp;</span><span>{$lPassword}</span><br/>";
					echo "<span class=\"label\">Signature:&nbsp;</span><span>{$lSignature}</span><br/>";
					echo "<span class=\"label\">Client ID:&nbsp;</span><span>{$lClientID}</span><br/>";
					echo "<span class=\"label\">Client Secret:&nbsp;</span><span>{$lClientSecret}</span><br/>";
					echo "<br/>";
				}
	
			} else {
				echo '<script>document.getElementById("id-bad-cred-tr").style.display=""</script>';
			}
    	} catch (Exception $e) {
			echo $CustomErrorHandler->FormatError($e, "Error attempting to display user information");
       	}
		
	}
?>
