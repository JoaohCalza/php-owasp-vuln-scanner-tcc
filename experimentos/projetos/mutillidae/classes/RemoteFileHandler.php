<?php
class RemoteFileHandler {

	
	private $mSecurityLevel = 0;

	
	protected $mRequiredSoftwareHandler = null;

	
	private function doSetSecurityLevel($pSecurityLevel){
		$this->mSecurityLevel = $pSecurityLevel;

		switch ($this->mSecurityLevel){
			case "0": 
			case "1": 
				break;

			case "2":
			case "3":
			case "4":
			case "5": 
				break;
		}
	}

	private function startsWith($haystack, $needle){
		$length = strlen($needle);
		return (substr($haystack, 0, $length) === $needle);
	}

	
	
	public function __construct($pSecurityLevel){
		$this->doSetSecurityLevel($pSecurityLevel);

		
		require_once ('RequiredSoftwareHandler.php');
		$this->mRequiredSoftwareHandler = new RequiredSoftwareHandler($pSecurityLevel);

	}

	public function setSecurityLevel($pSecurityLevel){
		$this->doSetSecurityLevel($pSecurityLevel);
		$this->mRequiredSoftwareHandler->setSecurityLevel($pSecurityLevel);
	}

	public function getSecurityLevel($pSecurityLevel){
		return $this->mSecurityLevel;
	}

	public function curlIsInstalled(){
		return $this->mRequiredSoftwareHandler->isPHPCurlIsInstalled();
	}

	public function remoteSiteIsReachable($pPage){
		try{
			if ($this->mRequiredSoftwareHandler->isPHPCurlIsInstalled()){
				$ch = curl_init($pPage);
				curl_setopt($ch, CURLOPT_NOBODY, true);
				
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
				$data = curl_exec($ch);
				$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
				
				return ($this->startsWith($httpCode, '2') || $this->startsWith($httpCode, '3') || $this->startsWith($httpCode, '1'));
			}
		} catch (Exception $e) {
			return false;
		}
	}

	public function getNoCurlAdviceBasedOnOperatingSystem(){
		return $this->mRequiredSoftwareHandler->getNoCurlAdviceBasedOnOperatingSystem();
	}

}
?>
