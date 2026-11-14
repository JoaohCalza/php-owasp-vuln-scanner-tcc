<?php




















if (!defined('__SITE_ROOT__')){if (!defined('__SITE_ROOT__')){define('__SITE_ROOT__', dirname(dirname(__FILE__)));}}

class CustomErrorHandler{

	
	protected $encodeOutput = false;
	protected $mSecurityLevel = 0;
	protected $mEncoder = null;
	protected $supressErrorMessages = false;

	protected $mLine = "";
	protected $mCode = "";
	protected $mFile = "";
	protected $mMessage = "";
	protected $mTrace = "";
	protected $mDiagnosticInformation = "";

	private function doFormatErrorAsHTMLTable(Exception $e, $pDiagnosticInformation){

		$lSupressedMessage = "Sorry. An error occured. Support has been notified. Not allowed to give out errors at this security level.";

		$this->setErrorProperties($e, $pDiagnosticInformation);

		if($this->supressErrorMessages){
			$lHTML = '<tr><td class="error-label">Message</td><td class="error-detail">' . $lSupressedMessage . '</td></tr>';
		}else{
			$lHTML =
				'<tr><td class="error-label">Line</td><td class="error-detail">' . $this->mLine . '</td></tr>
				<tr><td class="error-label">Code</td><td class="error-detail">' . $this->mCode . '</td></tr>
				<tr><td class="error-label">File</td><td class="error-detail">' . $this->mFile . '</td></tr>
				<tr><td class="error-label">Message</td><td class="error-detail">' . $this->mMessage . '</td></tr>
				<tr><td class="error-label">Trace</td><td class="error-detail">' . $this->mTrace . '</td></tr>
				<tr><td class="error-label">Diagnotic Information</td><td class="error-detail">' . $this->mDiagnosticInformation . '</td></tr>';
		}

		return
		'<fieldset>
			<legend>Error Message</legend>
			<table>
				<tr><td colspan="2">&nbsp;</td></tr>
				<tr>
					<td colspan="2" class="error-header">Failure is always an option</td>
				</tr>
				'.$lHTML.'
				<tr>
					<td colspan="2" class="error-header" style="text-align: center;"><a href="set-up-database.php">Click here to reset the DB</a></td>
				</tr>
				<tr><td colspan="2">&nbsp;</td></tr>
			</table>
		</fieldset>';

	}

	private function doSetSecurityLevel($pSecurityLevel){
		$this->mSecurityLevel = $pSecurityLevel;

		switch ($this->mSecurityLevel){
			default:
	   		case "0": 
	   		case "1": 
				$this->encodeOutput = false;
				$this->supressErrorMessages = false;
	   		break;

	   		case "2":
			case "3":
			case "4":
	   		case "5": 
	  			
	   			$this->encodeOutput = true;
	   			$this->supressErrorMessages = true;
	   		break;
	   	}
	}

	private function formatExceptionMessage(Exception $e, $pDiagnosticInformation){
		return sprintf("%s on line %d: %s %s (%d) [%s] <br />\n", $e->getFile(), $e->getLine(), $e->getMessage(), $pDiagnosticInformation, $e->getCode(), get_class($e));
	}

	private function setErrorProperties(Exception $pException, $pDiagnosticInformation){

		if (!$this->encodeOutput){
			
			
			$this->mLine = $pException->getLine();
			$this->mCode = $pException->getCode();
			$this->mFile = $pException->getFile();
			$this->mMessage = $pException->getMessage();
			$this->mTrace = $pException->getTraceAsString();
			$this->mDiagnosticInformation = $pDiagnosticInformation;
		}else{
			
			$this->mLine = $this->mEncoder->encodeForHTML($pException->getLine());
			$this->mCode = $this->mEncoder->encodeForHTML($pException->getCode());
			$this->mFile = $this->mEncoder->encodeForHTML($pException->getFile());
			$this->mMessage = $this->mEncoder->encodeForHTML($pException->getMessage());
			$this->mTrace = $this->mEncoder->encodeForHTML($pException->getTraceAsString());
			$this->mDiagnosticInformation = $this->mEncoder->encodeForHTML($pDiagnosticInformation);
		}

	}

	public function __construct($pSecurityLevel){

		$this->doSetSecurityLevel($pSecurityLevel);

		
		require_once __SITE_ROOT__.'/classes/EncodingHandler.php';
		$this->mEncoder = new EncodingHandler();
	}

	public function setSecurityLevel($pSecurityLevel){
		$this->doSetSecurityLevel($pSecurityLevel);
	}

	public function getExceptionMessage(Exception $e, $pDiagnosticInformation){
		$lExceptionMessage = "";

		
		if (method_exists($e,"getPrevious")){
			do {
	        	$lExceptionMessage .= $this->formatExceptionMessage($e, $pDiagnosticInformation);
	    	} while($e = $e->getPrevious());
		}else{
			$lExceptionMessage = $this->formatExceptionMessage($e, $pDiagnosticInformation);
		}

    	return $lExceptionMessage;
	}

	public function FormatError(Exception $e, $pDiagnosticInformation){
		return $this->doFormatErrorAsHTMLTable($e, $pDiagnosticInformation);
	}

	private function doFormatErrorJSON(Exception $e, $pDiagnosticInformation){

		$lSupressedMessage = "Sorry. An error occured. Support has been notified. Not allowed to give out errors at this security level.";

		$this->setErrorProperties($e, $pDiagnosticInformation);

		if($this->supressErrorMessages){
			$lJSON =
			'{
				"Exception": [
				"Message": "'.$lSupressedMessage.'",
				"DiagnoticInformation": "'.$lSupressedMessage.'"
				]
			}';
		}else{
			$lJSON =
				'{
					"Exception": [
						"Line": "' . $this->mLine . '",
						"Code": "' . $this->mCode . '",
						"File": "' . $this->mFile . '",
						"Message": "' . $this->mMessage . '",
						"Trace": "' . $this->mTrace . '",
						"DiagnoticInformation": "' . $this->mDiagnosticInformation . '"
					]
				}';
		}

		return $lJSON;
	}

	private function doFormatErrorXML(Exception $e, $pDiagnosticInformation){
		$lXML = "";
		$lSupressedMessage = "Sorry. An error occured. Support has been notified. Not allowed to give out errors at this security level.";

		$this->setErrorProperties($e, $pDiagnosticInformation);

		if($this->supressErrorMessages){
			$lXML .= "<exception>";
			$lXML .= "<message>{$lSupressedMessage}</message>";
			$lXML .= "<diagnoticInformation>{$lSupressedMessage}</diagnoticInformation>";
			$lXML .= "</exception>";
		}else{
			$lXML .= "<exception>";
			$lXML .= "<line>{$this->mLine}</line>";
			$lXML .= "<code>{$this->mCode}</code>";
			$lXML .= "<file>{$this->mFile}</file>";
			$lXML .= "<message>{$this->mMessage}</message>";
			$lXML .= "<trace>{$this->mTrace}</trace>";
			$lXML .= "<diagnoticInformation>{$this->mDiagnosticInformation}</diagnoticInformation>";
			$lXML .= "</exception>";
		}

		return $lXML;
	}

	public function FormatErrorJSON(Exception $e, $pDiagnosticInformation){
		return $this->doFormatErrorJSON($e, $pDiagnosticInformation);
	}

	public function FormatErrorXML(Exception $e, $pDiagnosticInformation){
		return $this->doFormatErrorXML($e, $pDiagnosticInformation);
	}

}

?>