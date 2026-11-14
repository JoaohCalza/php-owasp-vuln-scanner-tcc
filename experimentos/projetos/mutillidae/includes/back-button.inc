<?php
    if(isset($_SESSION["security-level"])){
        $lSecurityLevel = $_SESSION["security-level"];
    }else{
        $lSecurityLevel = 0;
    }

    if(!isset($CSPNonce)){
        $CSPNonce = "";
    }

    switch ($lSecurityLevel){
   		case "0": 
   		case "1":
   			
			$lEncodeOutput = false;
		break;

		case "2":
		case "3":
		case "4":
		case "5": 
  			







			$lEncodeOutput = true;
   		break;
   	}

   	


   	if(isset($_SERVER['HTTP_REFERER'])){
   		 $lHTTPReferer = $_SERVER['HTTP_REFERER'];
   	}else{
   		$lHTTPReferer = "index.php?page=home.php";
   	}

   	
   	if ($lEncodeOutput) {
   		$lHTTPReferer = $Encoder->encodeForJavaScript($lHTTPReferer);
   	}
?>

<div style="margin: 5px;">
	<span style="font-weight: bold; margin-right: 50px;">
	<a id="back-button-anchor">
		<img	src="./images/back-button-64-64.png"
				alt="Go Back"
				align="middle"
		/>
		&nbsp;
		Back
	</a>
	</span>
	<?php include_once('./includes/help-button.inc');?>
</div>
<script nonce="<?php echo $CSPNonce; ?>">
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('back-button-anchor').addEventListener('click',
            function(){
                document.location.href='<?php echo $lHTTPReferer; ?>';
            });
    });
</script>