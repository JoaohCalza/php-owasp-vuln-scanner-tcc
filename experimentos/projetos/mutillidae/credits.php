<?php 
   	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   		case "1": 
   			












			$lOWASPURLReference = "http://www.owasp.org";
			$lKYISSAURLReference = "http://www.issa-kentuckiana.org";
			$lOWASPLouisvilleURLReference = "http://www.owasp.org/index.php/Louisville";
			$lMutillidaeFirefoxAddOnsURLReference = "https://addons.mozilla.org/en-US/firefox/collections/jdruin/pro-web-developer-qa-pack/";
   		break;
    		
   		case "2":
   		case "3":
   		case "4":
   		case "5": 
			$lOWASPURLReference = "2";
			$lKYISSAURLReference = "3";
			$lOWASPLouisvilleURLReference = "4";
			$lMutillidaeFirefoxAddOnsURLReference = "10";
  		break;
   	}
?>

<div class="page-title">Credits</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<div class="label">Developed by <a href="https://twitter.com/webpwnized" target="_blank">Jeremy "webpwnized" Druin</a>. Based on Mutillidae 1.0 from Adrian &quot;<a href="http://www.irongeek.com" target="_blank">Irongeek</a>&quot; Crenshaw.</div>
<div>&nbsp;</div>
<div class="label"><a href="index.php?page=redirectandlog.php&forwardurl=<?php echo $lOWASPURLReference; ?>">OWASP</a></div>
<div class="label"><a href="index.php?page=redirectandlog.php&forwardurl=<?php echo $lKYISSAURLReference; ?>">ISSA Kentuckiana</a></div>
<div class="label"><a href="index.php?page=redirectandlog.php&forwardurl=<?php echo $lOWASPLouisvilleURLReference; ?>">OWASP Louisville</a></div>
<div class="label"><a href="index.php?page=redirectandlog.php&forwardurl=<?php echo $lMutillidaeFirefoxAddOnsURLReference; ?>">Helpful Firefox Add-Ons</a></div>
