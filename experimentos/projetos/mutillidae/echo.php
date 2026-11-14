<?php
	




	try {
    	switch ($_SESSION["security-level"]){
			default: 
    		case "0": 
				$lEnableJavaScriptValidation = false;
				$lEnableHTMLControls = false;
				$lProtectAgainstMethodTampering = false;
				$lRestrictInput=false;
				$lEncodeText = false;
    		break;

    		case "1": 
				$lEnableJavaScriptValidation = true;
				$lEnableHTMLControls = true;
				$lProtectAgainstMethodTampering = false;
				$lRestrictInput=false;
				$lEncodeText = false;
    		break;

	   		case "2":
	   		case "3":
	   		case "4":
    		case "5": 
    			$lRestrictInput=true;
				$lEnableHTMLControls = true;
    			$lEnableJavaScriptValidation = true;
   				$lProtectAgainstMethodTampering = true;
   				$lEncodeText = true;
    		break;
    	}

    	$lFormSubmitted = false;
		if (isset($_POST["message"]) || isset($_REQUEST["message"])) {
			$lFormSubmitted = true;
		}

		if ($lFormSubmitted){

			$lProtectAgainstMethodTampering?$lMessage = $_POST["message"]:$lMessage = $_REQUEST["message"];

	    	if ($lEncodeText) {
    			
    			$lMessageText = $Encoder->encodeForHTML($lMessage);
	    	}else{
				$lMessageText = $lMessage; 		
	    	}

		}

	}catch(Exception $e){
        echo $CustomErrorHandler->FormatError($e, "Error setting up configuration on page echo.php");
    }
?>

<div class="page-title"><span style="font-size: 18pt;">Echo</span>, <span style="font-size: 16pt;">Echo</span>, <span style="font-size: 14pt;">Echo</span>...</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<!-- BEGIN HTML OUTPUT  -->
<script type="text/javascript">
	var onSubmitOfForm = function(/* HTMLForm */ theForm){

		<?php
		if($lEnableJavaScriptValidation){
			echo "var lPattern1 = /[;&|<>]/;";
			echo "var lPattern2 = /[<>=()]/;";
		}else{
			echo "var lPattern1 = /[]/;";
			echo "var lPattern2 = /[]/;";
		}
		?>

		if(theForm.message.value.search(lPattern1) > -1){
			alert("Invalid characters are not allowed.");
			return false;
		}else if(theForm.message.value.search(lPattern2) > -1){
			alert("Invalid characters are not allowed.");
			return false;
		}else{
			return true;
		}// end if
	};// end JavaScript function onSubmitOfForm()
</script>

<a href="index.php?page=content-security-policy.php">
	<img src="images/shield-icon-75-75.png" alt="Shield Icon" />
    <span class="label">Switch to Content Security Policy (CSP)</span>
</a>
<span class="buffer"></span>
<a href="index.php?page=cors.php">
	<img src="images/cors-icon-75-75.png" alt="CORS Icon" />
    <span class="label">Switch to Cross-Origin Resouce Sharing</span>
</a>

<form 	action="index.php?page=echo.php"
			method="post"
			enctype="application/x-www-form-urlencoded"
			onsubmit="return onSubmitOfForm(this);"
			id="idEchoForm">
	<table>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" class="form-header">Enter message to echo</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td class="label">Message</td>
			<td>
				<input 	type="text" id="idMessageInput" name="message" size="20"
						autofocus="autofocus"

						<?php
							if ($lEnableHTMLControls) {
								echo 'minlength="1" maxlength="20" required="required"';
							}
						?>
				/>
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" style="text-align:center;">
				<input name="echo-php-submit-button" class="button" type="submit" value="Echo Message" />
			</td>
		</tr>
		<tr><td></td></tr>
		<tr><td></td></tr>
	</table>
</form>

<?php

if ($lFormSubmitted){
	    try{
	        echo '<div class="report-header">Results for '.$lMessageText.'</div>';

	        if ($lRestrictInput) {
	            echo '<pre class="output">'.$lMessageText.'</pre>';
	            $LogHandler->writeToLog("Executed PHP command: echo " . $lMessageText);
	        }else{
	            echo '<pre class="output">'.shell_exec("echo " . $lMessage).'</pre>';
	            $LogHandler->writeToLog("Executed operating system command: echo " . $lMessageText);
	        }

    	}catch(Exception $e){
			echo $CustomErrorHandler->FormatError($e, "Input: " . $lMessageText);
    	}

	}
?>