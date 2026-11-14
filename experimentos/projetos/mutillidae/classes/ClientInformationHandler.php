<?php
	



class ClientInformationHandler {

	function __construct() {
		
	}
	
    public function getOperatingSystem(){
    	if (isset($_SERVER['HTTP_USER_AGENT'])){
    		
	    	$ua = $_SERVER["HTTP_USER_AGENT"];
			$lOperatingSystem = "";
			
		 	$android = strpos($ua, 'Android') ? $lOperatingSystem = "Android": false;
			$blackberry = strpos($ua, 'BlackBerry') ? $lOperatingSystem = "BlackBerry" : false;
			$iphone = strpos($ua, 'iOS') ? $lOperatingSystem = "iOS" : false;
			$palm = strpos($ua, 'Palm') ? $lOperatingSystem = "Palm" : false;
			$linux = strpos($ua, 'Linux') ? $lOperatingSystem = "Linux" : false;
			$mac = strpos($ua, 'Macintosh') ? $lOperatingSystem = "Macintosh" : false;
			$win = strpos($ua, 'Windows') ? $lOperatingSystem = "Windows" : false;
			$chrome = strpos($ua, 'Chrome') ? $lOperatingSystem = "Chrome" : false;

			return $lOperatingSystem;
    	}
    }
    
    


    public function getBrowser(){
    	if (isset($_SERVER['HTTP_USER_AGENT'])){
		    $browserarray=explode("; ",$_SERVER['HTTP_USER_AGENT']);
		    if ($browserarray[1]=="U"){
			    $browser = $browserarray[4];
		    }else{
			    $browser = $browserarray[1];
		    }
	
	    	return $browser;
    	}
    }
    
    public function getClientIP(){
    	if (isset($_SERVER['REMOTE_ADDR'])){
    		return ($_SERVER['REMOTE_ADDR']);
    	}
    }
    
    public function getClientUserAgentString(){
    	if (isset($_SERVER['HTTP_USER_AGENT'])){
    		return ($_SERVER['HTTP_USER_AGENT']);
    	}
    }
    
    public function getClientReferrer(){
    	if (isset($_SERVER['HTTP_REFERER'])){
    		return ($_SERVER['HTTP_REFERER']);
    	}
    }
    
    public function getClientPort(){
    	if (isset($_SERVER['REMOTE_PORT'])){
    		return ($_SERVER['REMOTE_PORT']);
    	}
    }
    
    public function getClientHostname(){
    	if (isset($_SERVER['REMOTE_ADDR'])){
    		



    		
    		return $_SERVER['REMOTE_ADDR'];
       	}
    }
    
    public function whoIsClient(){
       	if (isset($_SERVER['REMOTE_ADDR'])){
	    	return $this->doWhoIs($_SERVER['REMOTE_ADDR']);
       	}
    }
	
    public function whoIs($domain){
    	return $this->doWhoIs($domain);
    }
    
    private	static function doHandleError($errno, $errstr, $errfile, $errline, array $errcontext){
		restore_error_handler();
		restore_exception_handler();
	}

	private static function doHandleException($exception){
		restore_error_handler();
		restore_exception_handler();
	}
			
	private function doWhoIs($domain) {
 		
 		
	 	
		try {
			
		    
		    $domain = strtolower(trim($domain));
		    $domain = preg_replace('/^http:\/\//i', '', $domain);
		    $domain = preg_replace('/^www\./i', '', $domain);
		    $domain = explode('/', $domain);
		    $domain = trim($domain[0]);
		 
		    
		    $_domain = explode('.', $domain);
		    $lst = count($_domain)-1;
		    $ext = $_domain[$lst];
		 
		    
		    
		    
		    
		    
		    $servers = array(
		        "biz" => "whois.neulevel.biz",
		        "com" => "whois.internic.net",
		        "us" => "whois.nic.us",
		        "coop" => "whois.nic.coop",
		        "info" => "whois.nic.info",
		        "name" => "whois.nic.name",
		        "net" => "whois.internic.net",
		        "gov" => "whois.nic.gov",
		        "edu" => "whois.internic.net",
		        "mil" => "rs.internic.net",
		        "int" => "whois.iana.org",
		        "ac" => "whois.nic.ac",
		        "ae" => "whois.uaenic.ae",
		        "at" => "whois.ripe.net",
		        "au" => "whois.aunic.net",
		        "be" => "whois.dns.be",
		        "bg" => "whois.ripe.net",
		        "br" => "whois.registro.br",
		        "bz" => "whois.belizenic.bz",
		        "ca" => "whois.cira.ca",
		        "cc" => "whois.nic.cc",
		        "ch" => "whois.nic.ch",
		        "cl" => "whois.nic.cl",
		        "cn" => "whois.cnnic.net.cn",
		        "cz" => "whois.nic.cz",
		        "de" => "whois.nic.de",
		        "fr" => "whois.nic.fr",
		        "hu" => "whois.nic.hu",
		        "ie" => "whois.domainregistry.ie",
		        "il" => "whois.isoc.org.il",
		        "in" => "whois.ncst.ernet.in",
		        "ir" => "whois.nic.ir",
		        "mc" => "whois.ripe.net",
		        "to" => "whois.tonic.to",
		        "tv" => "whois.tv",
		        "ru" => "whois.ripn.net",
		        "org" => "whois.pir.org",
		        "aero" => "whois.information.aero",
		        "nl" => "whois.domain-registry.nl"
		    );
		 
		    if (isset($servers[$ext])){
		    	$nic_server = $servers[$ext];
		    }else{
		    	$nic_server = "whois.arin.net";
		    }
		 
		    $output = '';
		 
		    
		    try{
				set_error_handler('self::doHandleError', E_ALL & ~E_NOTICE);
				set_exception_handler('self::doHandleException');
			    $lWhoisConnection = fsockopen ($nic_server, 43);
				restore_error_handler();
				restore_exception_handler();
			} catch (Exception $e) {
		    	$lWhoisConnection = "";
			}
		    
		    if ($lWhoisConnection) {
		        fputs($lWhoisConnection, $domain."\r\n");
		        while(!feof($lWhoisConnection)){
		            $output .= fgets($lWhoisConnection,128);
		        }
		        fclose($lWhoisConnection);
		    }else{ 
		    	$output = "Could not connect to whois server " . $nic_server; 
		    }
		 
		    return $output;

		} catch (Exception $e) {
			return "Could not obtain Whois information. Perhaps we are offline.";
		}
	
	}

}

?>