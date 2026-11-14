<?php
class RequiredSoftwareHandler {

	
	private $mSecurityLevel = 0;
	private $mPHPCurlIsInstalled = false;
	private $mPHPJSONIsInstalled = false;
	private $mPHPXMLIsInstalled = false;

	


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

	private function doPHPXMLIsInstalled(){
		return function_exists("simplexml_load_file");
	}

	private function doPHPCurlIsInstalled(){
	    return function_exists("curl_init");
	}

	private function doPHPJSONIsInstalled(){
		return function_exists("json_encode");
	}

	



	
	public function __construct($pSecurityLevel){
		$this->doSetSecurityLevel($pSecurityLevel);
		$this->mPHPCurlIsInstalled = $this->doPHPCurlIsInstalled();
		$this->mPHPJSONIsInstalled = $this->doPHPJSONIsInstalled();
		$this->mPHPXMLIsInstalled = $this->doPHPXMLIsInstalled();
	}

	public function setSecurityLevel($pSecurityLevel){
		$this->doSetSecurityLevel($pSecurityLevel);
	}

	public function getSecurityLevel($pSecurityLevel){
		return $this->mSecurityLevel;
	}

	public function isPHPXMLIsInstalled(){
	    return $this->isPHPXMLIsInstalled;
	}

	public function isPHPCurlIsInstalled(){
	    return $this->mPHPCurlIsInstalled;
	}

	public function isPHPJSONIsInstalled(){
		return $this->mPHPJSONIsInstalled;
	}

	public function getNoXMLAdviceBasedOnOperatingSystem(){
	    $lOperatingSystemAdvice = "";
	    $lHTML = "";

	    switch (PHP_OS){
	        case "Linux":
	            $lOperatingSystemAdvice = "The server operating system seems to be Linux. You may be able to install with sudo apt-get install php5-xml";
	            break;
	        case "WIN32":
	        case "WINNT":
	        case "Windows":
	            $lOperatingSystemAdvice = "The server operating system seems to be Windows. Ensure the PHP-XML module is installed and activated.";
	            break;
	        default: $lOperatingSystemAdvice = ""; break;
	    }

	    $lHTML = '<br/><span style="background-color: #ffff99;">Warning: Detected PHP XML is not installed on the server. This will cause issues with pages and services that use the extention. '.$lOperatingSystemAdvice.'</span><br/><br/>';
	    return $lHTML;
	}

	public function getNoCurlAdviceBasedOnOperatingSystem(){
		$lOperatingSystemAdvice = "";
		$lHTML = "";

		switch (PHP_OS){
			case "Linux":
			    $lOperatingSystemAdvice = "The server operating system seems to be Linux. You may be able to install with sudo apt-get install php[verion]-curl where [version] is the version of PHP installed. For example, apt-get install php7.2-curl if PHP 7.2 is installed.";
			    break;
			case "WIN32":
			case "WINNT":
			case "Windows":
				$lOperatingSystemAdvice = "The server operating system seems to be Windows. You may be able to enable by uncommenting extension=php_curl.dll in the php.ini file and restarting apache server. Otherwise install php_curl.dll.";
				break;
			default: $lOperatingSystemAdvice = ""; break;
		}

		$lHTML = '<br/><span style="background-color: #ffff99;">Warning: Detected PHP Curl is not installed on the server. This may cause issues detecting or downloading remote files. '.$lOperatingSystemAdvice.'</span><br/><br/>';
		return $lHTML;
	}

	public function getNoJSONAdviceBasedOnOperatingSystem(){
		$lOperatingSystemAdvice = "";
		$lHTML = "";

		switch (PHP_OS){
			case "Linux":
				$lOperatingSystemAdvice = "The server operating system seems to be Linux. You may be able to install with sudo apt-get install php5-json";
				break;
			case "WIN32":
			case "WINNT":
			case "Windows":
				$lOperatingSystemAdvice = "The server operating system seems to be Windows. You may be able to enable by uncommenting extension=php_json.dll in the php.ini file and restarting apache server. Otherwise install php_json.dll.";
				break;
			default: $lOperatingSystemAdvice = ""; break;
		}

		$lHTML = '<br/><span style="background-color: #ffff99;">Warning: Detected PHP JSON is not installed on the server. This may cause issues with pages and services that parse JSON messages. '.$lOperatingSystemAdvice.'</span><br/><br/>';
		return $lHTML;
	}

}
?>
