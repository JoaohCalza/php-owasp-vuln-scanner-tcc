<?php
	



	function encodeForLDAP( $pString) {
		 $cBACKSLASH = "\\";
		 $lStrLen = strlen($pString);
		 $EncodedString = "";
		for ($i = 0; $i < $lStrLen; $i++){
			if (ctype_alnum($pString[$i])){
				$EncodedString.=$pString[$i];
			}else{
				$EncodedString.=$cBACKSLASH.strval(bin2hex($pString[$i]));
			}
		}
		return $EncodedString;
	}

	try {
    	switch ($_SESSION["security-level"]){
			default: 
    		case "0": 
				$lEnableJavaScriptValidation = false;
				$lEnableHTMLControls = false;
				$lProtectAgainstMethodTampering = false;
				$lEscapeFilter=false;
    		break;

    		case "1": 
				$lEnableJavaScriptValidation = true;
				$lEnableHTMLControls = true;
				$lProtectAgainstMethodTampering = false;
				$lEscapeFilter=false;
    		break;

	   		case "2":
	   		case "3":
	   		case "4":
    		case "5": 
    			$lEscapeFilter=true;
				$lEnableHTMLControls = true;
    			$lEnableJavaScriptValidation = true;
   				$lProtectAgainstMethodTampering = true;
    		break;
    	}

    	$lFormSubmitted = false;
		if (isset($_POST["default_room_common_name"]) || isset($_REQUEST["default_room_common_name"])) {
			$lFormSubmitted = true;
		}

		if ($lFormSubmitted){

			$lProtectAgainstMethodTampering?$lRoomCommonName = $_POST["default_room_common_name"]:$lRoomCommonName = $_REQUEST["default_room_common_name"];


	    	if ($lEscapeFilter) {
    			
    			$lRoomCommonNameText = encodeForLDAP($lRoomCommonName);
	    	}else{
			
			$lRoomCommonNameText = $lRoomCommonName;
	    	}

		}

	}catch(Exception $e){
		echo $CustomErrorHandler->FormatError($e, "Error setting up configuration on page conference-lookup.php");
	}
?>

<div class="page-title">Conference Room Lookup</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<!-- BEGIN HTML OUTPUT  -->
<script type="text/javascript">
	var onSubmitOfForm = function(/* HTMLForm */ theForm){

		<?php
		if($lEnableJavaScriptValidation){
			echo "var lPattern1 = /[;&\*]/;";
			echo "var lPattern2 = /[<>=()]/;";
		}else{
			echo "var lPattern1 = /[]/;";
			echo "var lPattern2 = /[]/;";
		}
		?>

		if(theForm.default_room_common_name.value.search(lPattern1) > -1){
			alert("Invalid characters are not allowed.");
			return false;
		}else if(theForm.default_room_common_name.value.search(lPattern2) > -1){
			alert("Invalid characters are not allowed.");
			return false;
		}else{
			return true;
		}// end if
	};// end JavaScript function onSubmitOfForm()
</script>

<form 	action="index.php?page=conference-room-lookup.php"
			method="post"
			enctype="application/x-www-form-urlencoded"
			onsubmit="return onSubmitOfForm(this);"
			id="idConferenceRoomLookupForm">
	<table>
		<tr id="id-bad-cred-tr" style="display: none;">
			<td colspan="2" class="error-message">
				Error: Invalid Input
			</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td class="form-header">Available Conference Room Lookup</td>
		</tr>
		<tr><td></td></tr>
		<tr>
			<td>
				<input 	type="hidden" id="idDefaultRoomCommonNameInput" name="default_room_common_name" value="1F104"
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
			<td style="text-align:center;">
				<input name="conference-lookup-php-submit-button" class="button" type="submit" value="Find Available Rooms" />
			</td>
		</tr>
		<tr><td></td></tr>
		<tr><td></td></tr>
	</table>
</form>

<?php

if ($lFormSubmitted){
	try{
		require_once __SITE_ROOT__.'/includes/ldap-config.inc';

		$ldapconn = ldap_connect("ldap://" . LDAP_HOST . ":" . LDAP_PORT);
		ldap_set_option($ldapconn, LDAP_OPT_PROTOCOL_VERSION, 3);
		ldap_bind($ldapconn, LDAP_BIND_DN, LDAP_BIND_PASSWORD);

		$filter="(|(cn=2F204)(cn=".$lRoomCommonNameText."))";
		$sr=ldap_search($ldapconn, LDAP_BASE_DN, $filter);
		$info = ldap_get_entries($ldapconn, $sr);
		$entries = ldap_get_entries($ldapconn, $sr);

		echo '<table><tr><th>These rooms are available</th></tr>';
		foreach ($entries as $key) {
			if ( is_array($key) && isset($key['cn']) ){
			    echo '<tr colspan="1"><td>';
			    echo $key['cn'][0];
			    echo '</td></tr>';
			} 
		} 
		echo '</table></div>';

		$LogHandler->writeToLog("Executed LDAP search on: " . $lRoomCommonNameText);

	}catch(Exception $e){
        echo $CustomErrorHandler->FormatError($e, "Input: " . $lRoomCommonNameText);
	}

}
?>
