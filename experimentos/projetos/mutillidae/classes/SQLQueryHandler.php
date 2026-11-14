<?php



if (!defined('__SITE_ROOT__')){if (!defined('__SITE_ROOT__')){define('__SITE_ROOT__', dirname(dirname(__FILE__)));}}

class SQLQueryHandler {
	protected $encodeOutput = false;
	protected $escapeInput = false;
	protected $mLimitOutput = false;
	protected $mSecurityLevel = 0;

	
	protected $mMySQLHandler = null;
	protected $mEncoder = null;

	private function doSetSecurityLevel($pSecurityLevel){
		$this->mSecurityLevel = $pSecurityLevel;

		switch ($this->mSecurityLevel){
			default: 
	   		case "0": 
			case "1": 
				$this->encodeOutput = false;
				$this->escapeInput = false;
				$this->mLimitOutput = false;
	   		break;

			case "2":
			case "3":
			case "4":
	   		case "5": 
	  			
	   			$this->encodeOutput = true;
	   			$this->escapeInput = true;
	   			$this->mLimitOutput = true;
	   		break;
	   	}
	}

	private function generateClientID($length = 16 ){
		
		
		
		
		return bin2hex(random_bytes($length));
	}
	
	private function generateClientSecret($length = 32 ){
		
		
		
		
		return bin2hex(random_bytes($length));
	}

	public function __construct($pSecurityLevel = 0) {

		$this->doSetSecurityLevel($pSecurityLevel);

		
		require_once __SITE_ROOT__.'/classes/EncodingHandler.php';
		$this->mEncoder = new EncodingHandler();

		
		require_once 'MySQLHandler.php';
		$this->mMySQLHandler = new MySQLHandler($pSecurityLevel);
		$this->mMySQLHandler->connectToDefaultDatabase();

	}

	public function setSecurityLevel($pSecurityLevel){
		$this->doSetSecurityLevel($pSecurityLevel);
		$this->mMySQLHandler->setSecurityLevel($pSecurityLevel);
	}

	public function getSecurityLevel(){
		return $this->mSecurityLevel;
	}

	public function affected_rows(){
		return $this->mMySQLHandler->affected_rows();
	}

	


	public function escapeDangerousCharacters($pData){
	    return $this->mMySQLHandler->escapeDangerousCharacters($pData);
	}

	public function getSecurityLevelFromDB() {
		
		$lQueryString = "SELECT level FROM security_level WHERE id = 1";
	
		
		$lQueryResult = $this->mMySQLHandler->executeQuery($lQueryString);

		
		if ($lQueryResult && $lQueryResult->num_rows > 0) {
			$lRow = $lQueryResult->fetch_assoc();
			return (int) $lRow['level'];  
		} else {
			return null;  
		}
	} 

	







	public function setSecurityLevelInDB($pSecurityLevel) {
		
		if ($pSecurityLevel < 0 || $pSecurityLevel > 5) {
			throw new InvalidArgumentException("Security level must be between 0 and 5.");
		}

		
		$lLevel = (int) $pSecurityLevel;

		
		$lQueryString = "UPDATE security_level SET level = {$lLevel} WHERE id = 1";

		
		$lQueryResult = $this->mMySQLHandler->executeQuery($lQueryString);

		
		$this->mMySQLHandler->commit();

		
		return $lQueryResult !== false;
	} 

	public function getPageHelpTexts($pPageName){

		if ($this->escapeInput){
			$pPageName = $this->mMySQLHandler->escapeDangerousCharacters($pPageName);
		}

		$lQueryString  = "
			SELECT CONCAT(
				'<div class=\"help-text\">
					<img src=\"./images/bullet_black.png\" style=\"vertical-align: middle;\" />',
				help_text,
				'</div>'
			) AS help_text
			FROM page_help
			INNER JOIN help_texts
			ON page_help.help_text_key = help_texts.help_text_key
			WHERE page_help.page_name = '" . $pPageName . "' " .
			"ORDER BY page_help.order_preference";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getPageLevelOneHelpIncludeFiles($pPageName){

		if ($this->escapeInput){
			$pPageName = $this->mMySQLHandler->escapeDangerousCharacters($pPageName);
		}

		$lQueryString  = "
			SELECT	level_1_help_include_files.level_1_help_include_file_key,
					level_1_help_include_files.level_1_help_include_file_description
			FROM page_help
			INNER JOIN level_1_help_include_files
			ON 	page_help.help_text_key =
				level_1_help_include_files.level_1_help_include_file_key
			WHERE page_help.page_name = '" . $pPageName . "' " .
			"ORDER BY page_help.order_preference";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getLevelOneHelpIncludeFile($pIncludeFileKey){

		if ($this->escapeInput){
			$pIncludeFileKey = $this->mMySQLHandler->escapeDangerousCharacters($pIncludeFileKey);
		}

		$lQueryString  = "
			SELECT	level_1_help_include_files.level_1_help_include_file,
					level_1_help_include_files.level_1_help_include_file_description
			FROM level_1_help_include_files
			WHERE level_1_help_include_files.level_1_help_include_file_key = " . $pIncludeFileKey;

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function deleteCapturedData(){
			$lQueryString = "TRUNCATE TABLE captured_data";
			return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getCapturedData(){
		$lQueryString = "
			SELECT ip_address, hostname, port, user_agent_string, referrer, data, capture_date
			FROM captured_data
			ORDER BY capture_date DESC";

		if ($this->mLimitOutput){
	    	$lQueryString .= " LIMIT 20";
	    }

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function insertVoteIntoUserPoll( $pToolName,  $pUserName){

		if ($this->escapeInput){
			$pToolName = $this->mMySQLHandler->escapeDangerousCharacters($pToolName);
			$pUserName = $this->mMySQLHandler->escapeDangerousCharacters($pUserName);
		}

		$lQueryString  = "
			INSERT INTO user_poll_results(tool_name, username, date) VALUES ('".
				$pToolName . "', '".
				$pUserName  . "', " .
				" now() );";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getUserPollVotes(){

		$lQueryString  = "
			SELECT tool_name, COUNT(tool_name) as tool_count
			FROM user_poll_results
			GROUP BY tool_name";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function insertBlogRecord($pBloggerName, $pBlogEntry){

		if ($this->escapeInput){
			$pBloggerName = $this->mMySQLHandler->escapeDangerousCharacters($pBloggerName);
			$pBlogEntry = $this->mMySQLHandler->escapeDangerousCharacters($pBlogEntry);
		}

		$lQueryString  = "
			INSERT INTO blogs_table(blogger_name, comment, date) VALUES ('".
				$pBloggerName . "', '".
				$pBlogEntry  . "', " .
				" now() )";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getBlogRecord($pBloggerName){

		if ($this->escapeInput){
			$pBloggerName = $this->mMySQLHandler->escapeDangerousCharacters($pBloggerName);
		}

		$lQueryString = "
			SELECT * FROM blogs_table
			WHERE blogger_name like '{$pBloggerName}%'
			ORDER BY date DESC
			LIMIT 0 , 100";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getPenTestTool($pPostedToolID){
   		



		if ($this->escapeInput){
			$pPostedToolID = $this->mMySQLHandler->escapeDangerousCharacters($pPostedToolID);
		}

		if ($pPostedToolID != "c84326e4-7487-41d3-91fd-88280828c756"){
			$lWhereClause = " WHERE tool_id = '".$pPostedToolID."';";
		}else{
			$lWhereClause = ";";
		}

		$lQueryString  = "
			SELECT	tool_id, tool_name, phase_to_use, tool_type, comment
			FROM 	pen_test_tools" .
			$lWhereClause;
		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getPenTestTools(){
		


		$lQueryString  = "SELECT tool_id, tool_name FROM pen_test_tools;";
		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getHitLogEntries(){
	


		$lLimitString = "";
		if ($this->mLimitOutput){
		$lLimitString .= " LIMIT 20";
	}

	$lQueryString  = "SELECT * FROM `hitlog` ORDER BY date DESC".$lLimitString.";";
	return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getYouTubeVideo($pRecordIdentifier){
	



	if ($this->escapeInput){
		$pRecordIdentifier = $this->mMySQLHandler->escapeDangerousCharacters($pRecordIdentifier);
	}

	$lQueryString  = "SELECT identificationToken, title FROM youTubeVideos WHERE recordIndetifier = " .	$pRecordIdentifier . ";";
	$lQueryResult = $this->mMySQLHandler->executeQuery($lQueryString);
	return $lQueryResult->fetch_object();
	}

	public function getUsernames(){

		$lQueryString  = "SELECT username FROM accounts;";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function accountExists($pUsername){

		if ($this->escapeInput){
			$pUsername = $this->mMySQLHandler->escapeDangerousCharacters($pUsername);
		}

		$lQueryString =
		"SELECT username FROM accounts WHERE username='".$pUsername."';";

		$lQueryResult = $this->mMySQLHandler->executeQuery($lQueryString);

		if (isset($lQueryResult->num_rows)){
			return $lQueryResult->num_rows > 0;
		}else{
			return false;
		}

	}

	public function authenticateAccount($pUsername, $pPassword){

		if ($this->escapeInput){
			$pUsername = $this->mMySQLHandler->escapeDangerousCharacters($pUsername);
			$pPassword = $this->mMySQLHandler->escapeDangerousCharacters($pPassword);
		}

		$lQueryString =
			"SELECT username ".
			"FROM accounts ".
			"WHERE username='".$pUsername."' ".
			"AND password='".$pPassword."';";

		$lQueryResult = $this->mMySQLHandler->executeQuery($lQueryString);

		if (isset($lQueryResult->num_rows)){
			return $lQueryResult->num_rows > 0;
		}else{
			return false;
		}

	}

	public function getNonSensitiveAccountInformation($pUsername){
		



		if ($this->escapeInput){
			$pUsername = $this->mMySQLHandler->escapeDangerousCharacters($pUsername);
		}

		$lQueryString =
		"SELECT username, firstname, lastname, mysignature
		 FROM accounts
		 WHERE username='".$pUsername."'";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getUserAccountByID($pUserID){

		if ($this->escapeInput){
			$pUserID = $this->mMySQLHandler->escapeDangerousCharacters($pUserID);
		}

		$lQueryString = "SELECT * FROM accounts WHERE cid='" . $pUserID . "'";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getUserAccount($pUsername, $pPassword){
   		




		if ($this->escapeInput){
			$pUsername = $this->mMySQLHandler->escapeDangerousCharacters($pUsername);
			$pPassword = $this->mMySQLHandler->escapeDangerousCharacters($pPassword);
		}

		$lQueryString =
			"SELECT * FROM accounts
			WHERE username='".$pUsername.
			"' AND password='".$pPassword."'";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	public function getAccountByClientId($pClientId){
		



		if ($this->escapeInput) {
			$pClientId = $this->mMySQLHandler->escapeDangerousCharacters($pClientId);
		}
	
		$lQueryString = "SELECT * FROM accounts WHERE client_id='" . $pClientId . "'";
		return $this->mMySQLHandler->executeQuery($lQueryString);
	}
	
	public function authenticateByClientCredentials($pClientId, $pClientSecret){
		



		if ($this->escapeInput) {
			$pClientId = $this->mMySQLHandler->escapeDangerousCharacters($pClientId);
			$pClientSecret = $this->mMySQLHandler->escapeDangerousCharacters($pClientSecret);
		}
	
		$lQueryString =
			"SELECT COUNT(*) AS count FROM accounts " .
			"WHERE client_id='" . $pClientId . "' " .
			"AND client_secret='" . $pClientSecret . "'";
		
		$result = $this->mMySQLHandler->executeQuery($lQueryString);
		$row = $result->fetch_assoc();
	
		return $row['count'] > 0;
	}
	
	


	public function insertNewUserAccount($pUsername, $pPassword, $pFirstName, $pLastName, $pSignature){
		



		if ($this->escapeInput){
			$pUsername = $this->mMySQLHandler->escapeDangerousCharacters($pUsername);
			$pPassword = $this->mMySQLHandler->escapeDangerousCharacters($pPassword);
			$pFirstName = $this->mMySQLHandler->escapeDangerousCharacters($pFirstName);
			$pLastName = $this->mMySQLHandler->escapeDangerousCharacters($pLastName);
			$pSignature = $this->mMySQLHandler->escapeDangerousCharacters($pSignature);
		}
	
		$lClientID = $this->generateClientID();
		$lClientSecret = $this->generateClientSecret();
			
		$lQueryString = "INSERT INTO accounts (username, password, firstname, lastname, mysignature, client_id, client_secret) VALUES ('" .
			$pUsername ."', '" .
			$pPassword . "', '" .
			$pFirstName . "', '" .
			$pLastName . "', '" .
			$pSignature . "', '" .
			$lClientID . "', '" .
			$lClientSecret .
			"')";
	
		if ($this->mMySQLHandler->executeQuery($lQueryString)){
			return $this->mMySQLHandler->affected_rows();
		}else{
			return 0;
		}
	}
	
	public function insertCapturedData(
		$pClientIP,
		$pClientHostname,
		$pClientPort,
		$pClientUserAgentString,
		$pClientReferrer,
		$pCapturedData
	){
		if ($this->escapeInput){
			$pClientIP = $this->mMySQLHandler->escapeDangerousCharacters($pClientIP);
			$pClientHostname = $this->mMySQLHandler->escapeDangerousCharacters($pClientHostname);
			$pClientPort = $this->mMySQLHandler->escapeDangerousCharacters($pClientPort);
			$pClientUserAgentString = $this->mMySQLHandler->escapeDangerousCharacters($pClientUserAgentString);
			$pClientReferrer = $this->mMySQLHandler->escapeDangerousCharacters($pClientReferrer);
		}

		
		$pCapturedData = $this->mMySQLHandler->escapeDangerousCharacters($pCapturedData);

		$lQueryString =
			"INSERT INTO captured_data(" .
				"ip_address, hostname, port, user_agent_string, referrer, data, capture_date" .
			") VALUES ('".
				$pClientIP . "', '".
				$pClientHostname . "', '".
				$pClientPort . "', '".
				$pClientUserAgentString . "', '".
				$pClientReferrer . "', '".
				$pCapturedData . "', ".
				" now()" .
			")";

		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

	


	public function updateUserAccount($pUsername, $pPassword, $pFirstName, $pLastName, $pSignature, $pUpdateClientID, $pUpdateClientSecret){
		



		if ($this->escapeInput){
			$pUsername = $this->mMySQLHandler->escapeDangerousCharacters($pUsername);
			$pPassword = $this->mMySQLHandler->escapeDangerousCharacters($pPassword);
			$pFirstName = $this->mMySQLHandler->escapeDangerousCharacters($pFirstName);
			$pLastName = $this->mMySQLHandler->escapeDangerousCharacters($pLastName);
			$pSignature = $this->mMySQLHandler->escapeDangerousCharacters($pSignature);
		}
	
		if ($pUpdateClientID){
			$lClientID = $this->generateClientID();
		} else {
			$lClientID = "";
		}
	
		if ($pUpdateClientSecret){
			$lClientSecret = $this->generateClientSecret();
		} else {
			$lClientSecret = "";
		}
	
		$lQueryString = 
			"UPDATE accounts
			SET
				username = '".$pUsername."',
				password = '".$pPassword."',
				firstname = '".$pFirstName."',
				lastname = '".$pLastName."',
				mysignature = '".$pSignature."'";
	
		if ($pUpdateClientID){
			$lQueryString .= "," .
				"client_id = '".$lClientID."'";
		}
	
		if ($pUpdateClientSecret){
			$lQueryString .= "," .
				"client_secret = '".$lClientSecret."'";
		}
	
		$lQueryString .= " WHERE username = '".$pUsername."';";
	
		if ($this->mMySQLHandler->executeQuery($lQueryString)){
			return $this->mMySQLHandler->affected_rows();
		} else {
			return 0;
		}
	}

	


	public function deleteUser($pUsername){
		if ($this->escapeInput){
			$pUsername = $this->mMySQLHandler->escapeDangerousCharacters($pUsername);
		}

		$lQueryString  = "DELETE FROM accounts WHERE username = '".$pUsername."';";
		if ($this->mMySQLHandler->executeQuery($lQueryString)){
			return $this->mMySQLHandler->affected_rows();
		}else{
			return 0;
		}
	}

	


	public function truncateHitLog(){
		
		$lQueryString  = "TRUNCATE TABLE hitlog;";
		return $this->mMySQLHandler->executeQuery($lQueryString);
	}

}