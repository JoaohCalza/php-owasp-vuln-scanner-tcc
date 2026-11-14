<?php 
	try {
    	switch ($_SESSION["security-level"]){
			default: 
    		case "0": 
    			$lUseStrictJSONParser = false;
    			$lUseJavaScriptValidation = false;
    			$lUseServerSideValidation = false;
   				$lEncodeOutput = false;
				$lProtectAgainstMethodTampering = false;
			break;

    		case "1": 
    			$lUseStrictJSONParser = false;
    			$lUseJavaScriptValidation = true;
    			$lUseServerSideValidation = false;
				$lEncodeOutput = false;
				$lProtectAgainstMethodTampering = false;
			break;

	   		case "2":
	   		case "3":
	   		case "4":
    		case "5": 
    			$lUseStrictJSONParser = true;
    			$lUseJavaScriptValidation = true;
    			$lUseServerSideValidation = true;
    			$lProtectAgainstMethodTampering = true;
	  			











	   			
	   			
				$lEncodeOutput = true;
    		break;
    	}
	}catch(Exception $e){
		echo $CustomErrorHandler->FormatError($e, "Error setting up configuration on page pentest-lookup-tool.php");
	}

	



	try{
		$qPenTestToolOptions = $SQLQueryHandler->getPenTestTools();

		$lPenTestToolsOptions = "";
		
		while($result = $qPenTestToolOptions->fetch_object()){

			if(!$lEncodeOutput){
				$lToolID = $result->tool_id;
				$lToolName = $result->tool_name;
			}else{
				$lToolID = $Encoder->encodeForHTML($result->tool_id);
				$lToolName = $Encoder->encodeForHTML($result->tool_name);
			}

		    
		    $lPenTestToolsOptions .= '<option value="' . $lToolID . '">' . $lToolName . '</option>' . PHP_EOL;
		}
		
	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, $lQueryString);
	}

	
	
	
	
	if (isset($_POST["pen-test-tool-lookup-php-submit-button"]) || isset($_REQUEST["pen-test-tool-lookup-php-submit-button"])){
		
		try {
			if ($lProtectAgainstMethodTampering) {
				$lPostedButton = $_POST["pen-test-tool-lookup-php-submit-button"];
				$lPostedToolID = $_POST["ToolID"];
			}else{
				$lPostedButton = $_REQUEST["pen-test-tool-lookup-php-submit-button"];
				$lPostedToolID = $_REQUEST["ToolID"];
			}
	
			if(!empty($lPostedButton)){
				
				$lErrorNoChoiceMade = false;
				
				if ($lPostedToolID == "0923ac83-8b50-4eda-ad81-f1aac6168c5c" || strlen($lPostedToolID) == 0){
					$lErrorNoChoiceMade = true;
				}else{
					$lErrorNoChoiceMade = false;

					$qPenTestToolResults = $SQLQueryHandler->getPenTestTool($lPostedToolID);
					$lPenTestToolsDetails = "";
					

					$lPenTestToolsJSON = 
						'{"query": {"toolIDRequested": "'.str_replace("'", "\'", $lPostedToolID).'", "penTestTools": [';
					if($qPenTestToolResults->num_rows > 0){
						while($row = $qPenTestToolResults->fetch_object()){
							$lPenTestToolsDetails .= json_encode($row) . ",";
						}
						$lPenTestToolsJSON .= substr($lPenTestToolsDetails, 0, strlen($lPenTestToolsDetails)-1);
					}
					$lPenTestToolsJSON .= ']}}';
				    
				}
				
			}
		} catch (Exception $e) {
			echo $CustomErrorHandler->FormatError($e, "Pen test tool lookup failed");
		}
	}
?>

<div class="page-title">Pen Test Tool Lookup</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<!-- BEGIN HTML OUTPUT  -->
<script type="text/javascript">
	
	<?php
		if ($lUseStrictJSONParser){
			echo "var gUseStrictJSONParser = \"TRUE\";".PHP_EOL;
		}else{
			echo "var gUseStrictJSONParser = \"FALSE\";".PHP_EOL;
		}
	
		if ($lUseJavaScriptValidation){
			echo "var gUseJavaScriptValidation = \"TRUE\";".PHP_EOL;
		}else{
			echo "var gUseJavaScriptValidation = \"FALSE\";".PHP_EOL;
		}

		if ($lErrorNoChoiceMade){
			echo "var gDisplayError = \"TRUE\";".PHP_EOL;
		}else{
			echo "var gDisplayError = \"FALSE\";".PHP_EOL;
		}
		
		echo "var gPenTestToolsJSONString = '" . $lPenTestToolsJSON . "'";
	?>

	var addRow = function(pRowOfData){
		try{
			var lDocRoot = window.document;
			var lTBody = lDocRoot.getElementById("idDisplayTableBody");
			var lTR = lDocRoot.createElement("tr");

			//tool_id, tool_name, phase_to_use, tool_type, comment

			var lToolIDTD = lDocRoot.createElement("td");
			var lToolNameTD = lDocRoot.createElement("td");
			var lPhaseTD = lDocRoot.createElement("td");
			var lToolTypeTD = lDocRoot.createElement("td");
			var lCommentTD = lDocRoot.createElement("td");

			//lKeyTD.addAttribute("class", "label");
			lToolIDTD.setAttribute("class","sub-body");
			lToolNameTD.setAttribute("class","sub-body");
			lToolNameTD.setAttribute("style","color:#770000");
			lPhaseTD.setAttribute("class","sub-body");
			lToolTypeTD.setAttribute("class","sub-body");
			lCommentTD.setAttribute("class","sub-body");
			lCommentTD.setAttribute("style","font-weight: normal");
			
			lToolIDTD.appendChild(lDocRoot.createTextNode(pRowOfData.tool_id));
			lToolNameTD.appendChild(lDocRoot.createTextNode(pRowOfData.tool_name));
			lPhaseTD.appendChild(lDocRoot.createTextNode(pRowOfData.phase_to_use));
			lToolTypeTD.appendChild(lDocRoot.createTextNode(pRowOfData.tool_type));
			lCommentTD.appendChild(lDocRoot.createTextNode(pRowOfData.comment));
			
			lTR.appendChild(lToolIDTD);
			lTR.appendChild(lToolNameTD);
			lTR.appendChild(lPhaseTD);
			lTR.appendChild(lToolTypeTD);
			lTR.appendChild(lCommentTD);
			
			lTBody.appendChild(lTR);
		}catch(/*Exception*/ e){
			alert("Error trying to add row in function addRow(): " + e.name + "-" + e.message);
		}// end try
	};//end JavaScript function addRow

	var displayError = function(){
		try{
			if(gDisplayError == "TRUE"){
				document.getElementById("id-invalid-input-tr").style.display="";
			}// end if
		}catch(/*Exception*/ e){
			alert("Error trying to display error: " + e.message);
		}// end try
	};// end function
	
	var displayPenTestTools = function(){

		try{
			var gPenTestToolsJSON = "";
			if (gPenTestToolsJSONString.length > 0){
				if (gUseStrictJSONParser == "TRUE"){
					gPenTestToolsJSON = JSON.parse(gPenTestToolsJSONString);
				}else{
					gPenTestToolsJSON = eval("(" + gPenTestToolsJSONString + ")");
				}// end if gUseStrictJSONParser
				//alert(gPenTestToolsJSON.query.penTestTools.length);

				var laTools = gPenTestToolsJSON.query.penTestTools;
				if(laTools && laTools.length > 0){
					document.getElementById("idDisplayTable").style.display="";
					for (var i=0; i<laTools.length; i++){
						addRow(laTools[i]);
					}//end for i
				}// end if
			}// end if gPenTestToolsJSONString.length > 0
		}catch(/*Exception*/ e){
			alert("Error trying to parse JSON: " + e.message);
		}// end try
	};// end function
</script>
<span>
	<a style="text-decoration: none; cursor: pointer;" href="./index.php?page=pen-test-tool-lookup-ajax.php">
		<img style="vertical-align: middle;" src="./images/ajax_logo-75-79.jpg" height="75px" width="78px" alt="AJAX Logo" />
		<span style="font-weight:bold;">Switch to AJAX Version of page</span>
	</a>
</span>
<fieldset style="width: 500px;">
	<legend>Pen Test Tools</legend>
	<form 	action="index.php?page=pen-test-tool-lookup.php"
			method="post"
			enctype="application/x-www-form-urlencoded"
			onsubmit=""
			id="idForm">
		<table>
			<tr id="id-invalid-input-tr" style="display: none;">
				<td class="error-message" colspan="2">
					Error: Invalid Input - Please choose a tool to lookup.
				</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
			<tr>
				<td class="form-header" colspan="2">Select Pen Test Tool</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
			<tr>
				<td class="label" style="text-align: right;">Pen Test Tool</td>
				<td>
					<select id="idToolSelect" name="ToolID" autofocus="autofocus">
						<option value="0923ac83-8b50-4eda-ad81-f1aac6168c5c" selected="selected">Please Choose Tool</option>
						<option value="c84326e4-7487-41d3-91fd-88280828c756">Show All</option>
						<?php echo $lPenTestToolsOptions; ?>
					</select>
				</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
			<tr>
				<td colspan="2" style="text-align: center;">
					<input name="pen-test-tool-lookup-php-submit-button" type="submit" value="Lookup Tool" class="button" />
				</td>
			</tr>
		</table>
	</form>
</fieldset>

<table id="idDisplayTable" style="display:none;">
	<tr><td>&nbsp;</td></tr>
	<tr>
		<td class="sub-header" colspan="5">Pen Testing Tools</td>
		<td>&nbsp;</td>
	</tr>
	<tr>
		<td class="sub-header">Tool ID</td>
		<td class="sub-header">Tool Name</td>
		<td class="sub-header">Tool Type</td>
		<td class="sub-header">Phase Used</td>
		<td class="sub-header">Comments</td>
	</tr>
	<tbody id="idDisplayTableBody" style="font-weight:bold;"></tbody>
	<tr><td>&nbsp;</td></tr>
</table>

<script type="text/javascript">
<!--
	displayError();
	displayPenTestTools();
//-->
</script>