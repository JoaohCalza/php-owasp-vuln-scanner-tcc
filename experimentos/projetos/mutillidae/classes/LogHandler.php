<?php



if (!defined('__SITE_ROOT__')){if (!defined('__SITE_ROOT__')){define('__SITE_ROOT__', dirname(dirname(__FILE__)));}}

class LogHandler {
	
	protected $encodeOutput = false;
	protected $escapeInput = false;
	protected $mSecurityLevel = 0;
	protected $mEncoder = null;
	protected $mMySQLHandler = null;

	private function doSetSecurityLevel($pSecurityLevel){
		$this->mSecurityLevel = $pSecurityLevel;

		switch ($this->mSecurityLevel){
			default: 
	   		case "0": 
			case "1": 
				$this->encodeOutput = false;

				






				$this->escapeInput = true;
	   		break;

			case "2":
			case "3":
			case "4":
	   		case "5": 
	  			
	   			$this->encodeOutput = true;
				$this->escapeInput = true;
	   		break;
	   	}
	}

	public function __construct($pSecurityLevel){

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

	public function getSecurityLevel($pSecurityLevel){
		return $this->mSecurityLevel;
	}

	public function writeToLog($TransactionDescription){

	    $lUserAgent = "";
	    if(isset($_SERVER['HTTP_USER_AGENT'])){
	        $lUserAgent = $_SERVER['HTTP_USER_AGENT'];
	    }

		if ($this->encodeOutput){
			
   			
   			
		    $lUserAgent = $this->mEncoder->encodeForHTML($lUserAgent);
		}

		





		if (!$this->escapeInput) {
			


			
			$lClientName = $_SERVER['REMOTE_ADDR'];
			$lClientIP = $_SERVER['REMOTE_ADDR'];
			
			
		}else{
			
			$lClientName = $this->mMySQLHandler->escapeDangerousCharacters($_SERVER['REMOTE_ADDR']);
			$lClientIP = $this->mMySQLHandler->escapeDangerousCharacters($_SERVER['REMOTE_ADDR']);
			$lUserAgent = $this->mMySQLHandler->escapeDangerousCharacters($lUserAgent);
			$TransactionDescription = $this->mMySQLHandler->escapeDangerousCharacters($TransactionDescription);
		}

		$lQuery = "INSERT INTO hitlog(hostname, ip, browser, referer, date) VALUES ('".
			$lClientName . "', '".
			$lClientIP . "', '".
			$lUserAgent . "', '".
			$TransactionDescription . "', ".
			" now() )";

		try{
    		$lResult = $this->mMySQLHandler->executeQuery($lQuery);
		} catch (Exception $e) {
			throw(new Exception("Error attempting to write to log table: ".$e->getMessage(), $e->getCode(), $e));
		}

	}

}