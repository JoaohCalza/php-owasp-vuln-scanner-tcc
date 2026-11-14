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
    echo $CustomErrorHandler->FormatError($e, "Error setting up configuration on page content-security-policy.php");
}
?>

<script src="javascript/on-page-scripts/content-security-policy.js"></script>
<div class="page-title">Content Security Policy (CSP)</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<a href="index.php?page=echo.php">
    <img src="images/malware-icon-75-75.png" alt="Malware Icon" />
    <span class="label">Switch to Echo</span>
</a>
<span class="buffer"></span>
<a href="index.php?page=cors.php">
    <img src="images/cors-icon-75-75.png" alt="CORS Icon" />
    <span class="label">Switch to Cross-Origin Resource Sharing (CORS)</span>
</a>

<form action="index.php?page=content-security-policy.php"
	  method="post"
	  enctype="application/x-www-form-urlencoded"
	  id="idCSPForm">
	<table>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" class="form-header">Enter a message</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td class="label">Message</td>
			<td>
				<input 	type="text" id="idMessageInput" name="message" size="20" autofocus="autofocus"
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
				<input name="content-security-policy-php-submit-button" class="button" type="submit" value="Submit" />
			</td>
		</tr>
	</table>
</form>

<?php

if ($lFormSubmitted){
    try{
        echo '<div>&nbsp;</div>';
        echo '<div class="report-header">Results for '.$lMessageText.'</div>';

        if ($lRestrictInput) {
            echo '<pre class="output">'.$lMessageText.'</pre>';
            $LogHandler->writeToLog("Executed PHP command: echo " . $lMessageText);
        }else{
            echo '<pre class="output">'.shell_exec("echo -n " . $lMessage).'</pre>';
            $LogHandler->writeToLog("Executed operating system command: echo " . $lMessageText);
        }

	}catch(Exception $e){
		echo $CustomErrorHandler->FormatError($e, "Input: " . $lMessage);
	}

}
?>

<br/>
<fieldset>
    <legend>Current Content Security Policy (CSP) Report To Endpoints</legend>
    <?php echo $lReportToHeader ?>
</fieldset>
<br/>
<fieldset>
    <legend>Current Content Security Policy (CSP)</legend>
    <?php
        $l_string = str_replace(";", ";<br />", $lCSP);
        $l_string = str_replace(": ", ": <br />", $l_string);
        echo $l_string;
    ?>
</fieldset>
<br />

<script nonce="<?php echo $CSPNonce; ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('idCSPForm').addEventListener('submit',
            function(event){
                <?php
                    if($lEnableJavaScriptValidation){
            	         echo "if(!onSubmitOfForm(this)){event.preventDefault()}";
                    }else{
                         echo "return true;";
                    }
            	?>
    		});
	});
</script>