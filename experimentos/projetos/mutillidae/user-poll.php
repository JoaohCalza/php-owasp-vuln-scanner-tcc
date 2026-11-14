
<?php
	








	class UserNotLoggedInException extends Exception {}

	require_once __SITE_ROOT__.'/classes/CSRFTokenHandler.php';
	
	$lCSRFTokenHandler = new CSRFTokenHandler($_SESSION["security-level"], "register-user");
		
	if (!isset($logged_in_user)) {
		throw new UserNotLoggedInException("$logged_in_user is not set. Page add-to-your-blog.php requires this variable.");
	}
	
	function isParameterPollutionDetected( $pQueryString){
		
		try {
			
			$lQueryString  = explode('&', $pQueryString);
			$lKeys = array();
			$lPair = array();
			$lParameter = "";
			$lCountUnique = 0;
			$lCountTotal = 0;
				
			foreach ($lQueryString as $lParameter){
				$lPair = explode('=', $lParameter);
				array_push($lKeys, $lPair[0]);
			}
			
			$lCountUnique = count(array_unique($lKeys));
			$lCountTotal = count($lKeys);
				
			return $lCountUnique < $lCountTotal;

		} catch (Exception $e) {
				return false;
		}
				
	}
	
	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   			$lEnableHTMLControls = false;
   			$lEncodeOutput = false;
   			$lProtectAgainstMethodTampering = false;
   			$lHTTPParameterPollutionDetected = false;
   			$lLoggedInUser = $logged_in_user;
   		break;
   			   			
   		case "1": 
			$lEnableHTMLControls = true;
   			$lEncodeOutput = false;
			$lProtectAgainstMethodTampering = false;
			$lHTTPParameterPollutionDetected = false;
			$lLoggedInUser = $logged_in_user;
		break;
	    		
		case "2":
		case "3":
		case "4":
		case "5": 
			$lEnableHTMLControls = true;
			$lEncodeOutput = true;
			$lProtectAgainstMethodTampering = true;
			$lHTTPParameterPollutionDetected = isParameterPollutionDetected($_SERVER['QUERY_STRING']);
			$lLoggedInUser = $MySQLHandler->escapeDangerousCharacters($logged_in_user);
   		break;
   	}

   	if ($lEnableHTMLControls) {
   		$lHTMLControlAttributes='required="required"';
   	}else{
   		$lHTMLControlAttributes="";
   	}
   	   	
   	$lNewCSRFTokenForNextRequest = $lCSRFTokenHandler->generateCSRFToken();
   	   	
   	
   	$lUserChoiceMessage = "No choice selected";
   	$lUserInitials ="";

   	
   	if(!$lProtectAgainstMethodTampering){
		$lFormSubmitted = isset($_REQUEST["user-poll-php-submit-button"]);
   	}else{
		$lFormSubmitted = isset($_GET["user-poll-php-submit-button"]);
   	}

   	
   	if($lFormSubmitted){
   		try{
	   		
		   	if(!$lProtectAgainstMethodTampering){
		   		$lUserChoice = $_REQUEST["choice"];
		   		$lUserInitials = $_REQUEST["initials"];
				$lPostedCSRFToken = $_REQUEST["csrf-token"];
		   	}else{
		   		$lUserChoice = $_GET["choice"];
		   		$lUserInitials = $_GET["initials"];
		   		$lPostedCSRFToken = $_GET["csrf-token"];
		   	}

		   	if (!$lCSRFTokenHandler->validateCSRFToken($lPostedCSRFToken)){
				throw new Exception("Security Violation: Cross Site Request Forgery attempt detected.", 500);
		   	}

			
		   	if (!$lHTTPParameterPollutionDetected){
				$lUserChoiceMessage = "Your choice was {$lUserChoice}";
				$LogHandler->writeToLog("User voted for {$lUserChoice}");
		   	}

		   	
		   	if ($lEncodeOutput){
		   		$lUserInitials = $Encoder->encodeForHTML($lUserInitials);
		   		$lUserChoice = $Encoder->encodeForHTML($lUserChoice);
	   			$lUserChoiceMessage = $Encoder->encodeForHTML($lUserChoiceMessage);
		   	}
		   	
		   	
		   	try {
		   		$SQLQueryHandler->insertVoteIntoUserPoll($lUserChoice, $lLoggedInUser);
		   	} catch (Exception $e) {
		   		echo $CustomErrorHandler->FormatError($e, "Error inserting user vote for " . $lLoggedInUser);
		   	}

	   	} catch (Exception $e) {
	   		echo $CustomErrorHandler->FormatError($e, "Vote was not counted");
	   	}

   	}
?>

<div class="page-title">User Poll</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<fieldset>
	<legend>User Poll</legend>
	<form 	action="index.php" 
			method="GET"
			enctype="application/x-www-form-urlencoded" 
			id="idPollForm">
		<input type="hidden" name="page" value="user-poll.php" />
		<input name="csrf-token" type="hidden" value="<?php echo $lNewCSRFTokenForNextRequest; ?>" />
		<table>
			<tr id="id-bad-vote-tr" style="display: none;">
				<td class="error-message">
					Validation Error: HTTP Parameter Pollution Detected. Vote cannot be trusted.
				</td>
			</tr>
			<tr><td></td></tr>
			<tr>
				<td id="id-poll-form-header-td" class="form-header">Choose Your Favorite Security Tool</td>
			</tr>
			<tr><td></td></tr>
			<tr><th class="label">Initial your choice to make your vote count</th></tr>
			<tr><td></td></tr>
			<tr>
				<td>
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="nmap" checked="checked" />&nbsp;&nbsp;nmap<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="wireshark" />&nbsp;&nbsp;wireshark<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="tcpdump" />&nbsp;&nbsp;tcpdump<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="netcat" />&nbsp;&nbsp;netcat<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="metasploit" />&nbsp;&nbsp;metasploit<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="kismet" />&nbsp;&nbsp;kismet<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="Cain" />&nbsp;&nbsp;Cain<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="Ettercap" />&nbsp;&nbsp;Ettercap<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="Paros" />&nbsp;&nbsp;Paros<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="Burp Suite" />&nbsp;&nbsp;Burp Suite<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="Sysinternals" />&nbsp;&nbsp;Sysinternals<br />
					<input name="choice" id="id_choice" type="radio" <?php echo $lHTMLControlAttributes ?> value="inSIDDer" />&nbsp;&nbsp;inSIDDer
				</td>
			</tr>
			<tr>
				<td class="label">
					Your Initials:<input type="text" name="initials" <?php echo $lHTMLControlAttributes ?> value="<?php echo $lUserInitials; ?>"/>
				</td>
			</tr>
			<tr><td></td></tr>
			<tr>
				<td style="text-align:center;">
					<input name="user-poll-php-submit-button" class="button" type="submit" value="Submit Vote" />
				</td>
			</tr>
			<tr><td></td></tr>
			<tr><td></td></tr>
			<tr>
				<td class="report-header">
				<?php echo $lUserChoiceMessage; ?>
				</td>
			</tr>
		</table>
	</form>
</fieldset>

<?php
	try{
		
		try {
			$lQueryResult = $SQLQueryHandler->getUserPollVotes();
		} catch (Exception $e) {
			echo $CustomErrorHandler->FormatError($e, "Error getting user votes");
		}
		
		if($lQueryResult->num_rows > 0){

			
			echo '<br/>';
			echo '<fieldset>';
			echo '<legend>Poll Results</legend>';
			echo '<table style="width:50%;" class="results-table">';
			echo '<tr class="report-header"><th class="report-label" colspan="2">'.$lQueryResult->num_rows.' Records Found</th></tr>';
		    echo '<tr class="report-header">
				    <th class="report-label">Tool</td>
				    <th class="report-label">Votes</td>
			    </tr>';
	
		    $lRowNumber = 0;
		    while($row = $lQueryResult->fetch_object()){
		    	$lRowNumber++;
			
				if(!$lEncodeOutput){
					$lToolName = $row->tool_name;
					$lToolCount = $row->tool_count;
				}else{
					$lToolName = $Encoder->encodeForHTML($row->tool_name);
					$lToolCount = $Encoder->encodeForHTML($row->tool_count);
				}
								
				echo "<tr>
						<th class=\"report-label\">{$lToolName}</th>
						<td class=\"report-data\">{$lToolCount}</td>
					</tr>\n";
			}
			echo '</table>';
			echo '</fieldset>';
		}
		
	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, "Error writing rows.");
	}
?>

<script type="text/javascript">
	try{
		document.getElementById("id_choice").focus();
	}catch(e){
		alert('Error trying to set focus on field choice: ' + e.message);
	}// end try
</script>

<?php
	if ($lHTTPParameterPollutionDetected) {
		echo '<script>document.getElementById("id-bad-vote-tr").style.display="";</script>'; 
	}
?>

<?php
	if ($lFormSubmitted) {
		echo $lCSRFTokenHandler->generateCSRFHTMLReport();
	}
?>