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
		if (isset($_POST["target_host"]) || isset($_REQUEST["target_host"])) {
			$lFormSubmitted = true;
		}

		if ($lFormSubmitted){

			$lProtectAgainstMethodTampering?$lTargetHost = $_POST["target_host"]:$lTargetHost = $_REQUEST["target_host"];

	    	if ($lRestrictInput) {
				

    			$lTargetHostValidated = preg_match(IPV4_REGEX_PATTERN, $lTargetHost) || preg_match(DOMAIN_NAME_REGEX_PATTERN, $lTargetHost) || preg_match(IPV6_REGEX_PATTERN, $lTargetHost);
	    	}else{
    			$lTargetHostValidated = true; 			
	    	}

	    	if ($lEncodeText) {
    			
    			$lTargetHostText = $Encoder->encodeForHTML($lTargetHost);
	    	}else{
				$lTargetHostText = $lTargetHost; 		
	    	}

		}
	}catch(Exception $e){
	    echo $CustomErrorHandler->FormatError($e, "Error setting up configuration on page html5-storage.php");
	}
?>

<div class="page-title">DNS Lookup</div>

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

		if(theForm.target_host.value.search(lPattern1) > -1){
			alert("Invalid characters are not allowed.");
			return false;
		}else if(theForm.target_host.value.search(lPattern2) > -1){
			alert("Invalid characters are not allowed.");
			return false;
		}else{
			return true;
		}// end if
	};// end JavaScript function onSubmitOfForm()
</script>

<span>
	<a style="text-decoration: none; cursor: pointer;" href="./webservices/soap/ws-dns-lookup.php">
		<img style="vertical-align: middle;" src="./images/ajax_logo-75-79.jpg" height="75px" width="78px" alt="AJAX Logo" />
		<span style="font-weight:bold;">Switch to SOAP Web Service Version of this Page</span>
	</a>
</span>

<form 	action="index.php?page=dns-lookup.php"
			method="post"
			enctype="application/x-www-form-urlencoded"
			onsubmit="return onSubmitOfForm(this);"
			id="idDNSLookupForm">
	<table>
		<tr id="id-bad-cred-tr" style="display: none;">
			<td colspan="2" class="error-message">
				Error: Invalid Input
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td colspan="2" class="form-header">Enter IP or hostname</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td class="label">Hostname/IP</td>
			<td>
				<input 	type="text" id="idTargetHostInput" name="target_host" size="20"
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
				<input name="dns-lookup-php-submit-button" class="button" type="submit" value="Lookup DNS" />
			</td>
		</tr>
		<tr><td></td></tr>
		<tr><td></td></tr>
	</table>
</form>

<?php
    
    if ($lFormSubmitted){
	    try{
	    	if ($lTargetHostValidated){
	    		echo '<div class="report-header">Results for '.$lTargetHostText.'</div>';
	    		if ($lRestrictInput) {
	    		    $lResults = dns_get_record($lTargetHost, DNS_A);
	    		    echo '<pre class="output">';
	    		    foreach ($lResults as $lItem => $lArray) {
	    		        foreach ($lArray as $lRecord => $lValue) {
	    		            if ($lRecord == "host" || $lRecord == "ip") {
    	    		            echo $lRecord.': '.$lValue.'<br />';
    	    		        }
	    		        }
	    		        echo '<br />';
	    		    }
	    		    echo '</pre>';
	    		}else{
	    		    echo '<pre class="output">'.shell_exec("nslookup " . $lTargetHost).'</pre>';
	    		}
				$LogHandler->writeToLog("Executed operating system command: nslookup " . $lTargetHostText);
	    	}else{
	    		echo '<script>document.getElementById("id-bad-cred-tr").style.display=""</script>';
	    	}

    	}catch(Exception $e){
			echo $CustomErrorHandler->FormatError($e, "Input: " . $lTargetHost);
    	}

	}
?>
