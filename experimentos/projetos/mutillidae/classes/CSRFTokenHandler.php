	<?php



if (!defined('__SITE_ROOT__')){
	define('__SITE_ROOT__', dirname(dirname(__FILE__)));
}

class CSRFTokenHandler{

	
	protected $mEncoder = null;

	
	protected $mEncodeOutput = false;
	protected $mSecurityLevel = 0;
	protected $mCSRFTokenStrength = "NONE";
	protected $mProtectAgainstCSRF = false;

	protected $mExpectedCSRFTokenForThisRequest = "";
	protected $mNewCSRFTokenForNextRequest = "";
	protected $mPageBeingProtected = "";
	protected $mPostedCSRFToken = "";
	protected $mTokenValid = "Validation not performed";

	protected $mRandomTokenBytes = 64;

	private function doSetSecurityLevel($pSecurityLevel){

		$this->mSecurityLevel = $pSecurityLevel;

		switch ($this->mSecurityLevel){
			case "0": 
				$this->mEncodeOutput = FALSE;
				$this->mCSRFTokenStrength = "NONE";
				$this->mProtectAgainstCSRF = FALSE;
				break;
			case "1": 
				$this->mEncodeOutput = FALSE;
				$this->mCSRFTokenStrength = "LOW";
				$this->mProtectAgainstCSRF = TRUE;
			break;

			case "2":
			case "3":
			case "4":
			case "5": 
				
				$this->mEncodeOutput = TRUE;
				$this->mCSRFTokenStrength = "HIGH";
				$this->mProtectAgainstCSRF = TRUE;
			break;
		}

	}

	public function __construct($pSecurityLevel, $pPageBeingProtected){

		$this->doSetSecurityLevel($pSecurityLevel);

		
		require_once (__SITE_ROOT__.'/classes/EncodingHandler.php');
		$this->mEncoder = new EncodingHandler();
		$this->mPageBeingProtected = $pPageBeingProtected;

		if (isset($_SESSION[$this->mPageBeingProtected]['csrf-token'])){
			$this->mExpectedCSRFTokenForThisRequest = $_SESSION[$this->mPageBeingProtected]['csrf-token'];
		}

	}

	public function setSecurityLevel($pSecurityLevel){
		$this->doSetSecurityLevel($pSecurityLevel);
	}

	private function doGenerateCSRFToken(){

		$lCurrentCSRFToken = 0;
		switch ($this->mCSRFTokenStrength){
			case "HIGH":
			    $lCSRFToken = base64_encode(random_bytes($this->mRandomTokenBytes));
			break;
			case "MEDIUM":
				$lCSRFToken = mt_rand();
			break;
			case "LOW":
				if (isset($_SESSION[$this->mPageBeingProtected]['csrf-token'])) {
					$lCurrentCSRFToken = $_SESSION[$this->mPageBeingProtected]['csrf-token'];
				}
				$lBase = 77;
				$lCSRFToken = ((int)$lBase + (int)$lCurrentCSRFToken);
			break;
			case "NONE":
				$lCSRFToken = "";
			break;
			default:break;
		}

		return $lCSRFToken;

	}

	public function generateCSRFToken(){

		$lCSRFToken = $_SESSION[$this->mPageBeingProtected]['csrf-token'] = $this->mNewCSRFTokenForNextRequest = $this->doGenerateCSRFToken();
		return $lCSRFToken;

	}

	public function validateCSRFToken($pPostedCSRFToken){
		$this->mPostedCSRFToken = $pPostedCSRFToken;
		if($this->mProtectAgainstCSRF){
			if ($pPostedCSRFToken == $this->mExpectedCSRFTokenForThisRequest){
				$this->mTokenValid = "Token is valid";
				return TRUE;
			}else{
				$this->mTokenValid = "Token is not valid";
				return FALSE;
			}
		}else{
			$this->mTokenValid = "Validation not performed";
			return TRUE;
		}
	}

	public function generateCSRFHTMLReport(){

		if($this->mEncodeOutput){
			$lPostedCSRFToken = $this->mEncoder->encodeForHTML($this->mPostedCSRFToken);
			$lExpectedCSRFTokenForThisRequest = $this->mEncoder->encodeForHTML($this->mExpectedCSRFTokenForThisRequest);
			$lNewCSRFTokenForNextRequest = $this->mEncoder->encodeForHTML($this->mNewCSRFTokenForNextRequest);
			$lTokenStoredInSession = $this->mEncoder->encodeForHTML($_SESSION[$this->mPageBeingProtected]['csrf-token']);
		}else{
			$lPostedCSRFToken = $this->mPostedCSRFToken;
			$lExpectedCSRFTokenForThisRequest = $this->mExpectedCSRFTokenForThisRequest;
			$lNewCSRFTokenForNextRequest = $this->mNewCSRFTokenForNextRequest;
			$lTokenStoredInSession = $_SESSION[$this->mPageBeingProtected]['csrf-token'];
		}

		return
			'<div>&nbsp;</div>'.PHP_EOL.
			'<div>&nbsp;</div>'.PHP_EOL.
			'<fieldset>'.PHP_EOL.
			'<legend>CSRF Protection Information</legend>'.PHP_EOL.
			'<table>'.PHP_EOL.
			'<tr><td></td></tr>'.PHP_EOL.
			'<tr><td class="report-header">Posted Token: '.$lPostedCSRFToken.'<br/>('.$this->mTokenValid.')</td></tr>'.PHP_EOL.
			'<tr><td>Expected Token For This Request: '.$lExpectedCSRFTokenForThisRequest.'</td></tr>'.PHP_EOL.
			'<tr><td>Token Passed By User For This Request: '.$lPostedCSRFToken.'</td></tr>'.PHP_EOL.
			'<tr><td>&nbsp;</td></tr>'.PHP_EOL.
			'<tr><td>New Token For Next Request: '.$lNewCSRFTokenForNextRequest.'</td></tr>'.PHP_EOL.
			'<tr><td>Token Stored in Session: '.$lTokenStoredInSession.'</td></tr>'.PHP_EOL.
			'<tr><td></td></tr>'.PHP_EOL.
			'</table>'.PHP_EOL.
			'</fieldset>'.PHP_EOL;
	}

}
?>