<?php

    $lUserAgentString = "";
    if(isset($_SERVER['HTTP_USER_AGENT'])){
        $lUserAgentString = $_SERVER['HTTP_USER_AGENT'];
    }

	switch ($_SESSION["security-level"]){
		default: 
		case "0": 
		case "1": 
			
			$lPHPVersion = "PHP Version: " . phpversion();
   		break;

   		case "2":
   		case "3":
   		case "4":
   		case "5": 
   			
   			
   		    $lUserAgentString = $Encoder->encodeForHTML($lUserAgentString);
			$lPHPVersion = "PHP Version: Not Available (Secure mode doesn't reveal the server version)";
		break;
   	}
?>
				<!-- End Content -->
    			</td>
    		</tr>
    		<tr class="main-table-frame-dark">
    			<td colspan="2">
    				Browser: <?php echo $lUserAgentString; ?>
    				<br/>
    				<?php echo $lPHPVersion; ?>
    			</td>
    		</tr>
    	</table>
    </body>
</html>