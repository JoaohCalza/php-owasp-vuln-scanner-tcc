<?php
	




	switch ($_SESSION["security-level"]){
		default: 
   		case "0": 
   		case "1": 
   			
			$lEncodeOutput = false;
			$lLimitOutput = false;
		break;
	    		
   		case "2":
   		case "3":
   		case "4":
   		case "5": 
  			











   			
   			
			$lEncodeOutput = true;
			$lLimitOutput = true;
   		break;
   	}

   	if(isset($_GET["deleteLogs"])){
   		$lQueryResult = $SQLQueryHandler->truncateHitLog();
	}

	$lQueryResult = $SQLQueryHandler->getHitLogEntries();
?>

<div class="page-title">Log</div>

<?php include_once __SITE_ROOT__.'/includes/back-button.inc';?>
<?php include_once __SITE_ROOT__.'/includes/hints/hints-menu-wrapper.inc'; ?>

<style>
	#idLogRecords tr td{
		border: 1px solid black;
	}
	#idLogRecords{
		width: 100%;
	}
	img{
		vertical-align:middle;
	}
</style>
<table class="results-table" id="idLogRecords">
<tr class="report-header">
	<td colspan="10">
		<span>
			<img width="32px" height="32px" src="./images/information-icon-64-64.png" alt="Information Icon" />
			<?php echo $lQueryResult->num_rows; ?> log records found
		</span>
		<span title="Click to refresh log file" onclick="document.location.href=document.location.href.replace('&deleteLogs=deleteLogs','').replace('&popUpNotificationCode=LFD1','').concat('&popUpNotificationCode=LFR1');" style="cursor: pointer;margin-left:35px;margin-right:35px;white-space:nowrap;font-weight:bold;">
			<img width="32px" height="32px" src="./images/refresh-button-48px-by-48px.png" />
			Refresh Logs
		</span>
		<span title="Click to delete log file" onclick="document.location='./index.php?page=show-log.php&deleteLogs=deleteLogs&popUpNotificationCode=LFD1';" style="cursor: pointer;white-space:nowrap;font-weight:bold;">
			<img width="32px" height="32px" src="./images/delete-icon-48-48.png" />
			Delete Logs
		</span>
	</td>
</tr>
<tr class="report-header">
    <td style="font-weight:bold;">Hostname</td>
    <td style="font-weight:bold;">IP</td>
    <td style="font-weight:bold;">Browser Agent</td>
    <td style="font-weight:bold;">Message</td>
    <td style="font-weight:bold;">Date/Time</td>
</tr>

<?php
	try{

	    if ($lLimitOutput){
	    	echo '<tr><td class="error-header" colspan="10">Note: DOS defenses enabled. Rows limited to last 20.</td></tr>';
	    }

	    if($lQueryResult->num_rows > 0){
		    $lRowNumber = 0;
		    while($row = $lQueryResult->fetch_object()){
		    	$lRowNumber++;
				
				if(!$lEncodeOutput){
					$lHostname = $row->hostname;
					$lClientIPAddress = $row->ip;
					$lBrowser = $row->browser;
					$lReferer = $row->referer;
					$lDate = $row->date;
				}else{
					$lHostname = $Encoder->encodeForHTML($row->hostname);
					$lClientIPAddress = $Encoder->encodeForHTML($row->ip);
					$lBrowser = $Encoder->encodeForHTML($row->browser);
					$lReferer = $Encoder->encodeForHTML($row->referer);
					$lDate = $Encoder->encodeForHTML($row->date);
				}
				
				echo "<tr>
						<td>{$lHostname}</td>
						<td>{$lClientIPAddress}</td>
						<td>{$lBrowser}</td>
						<td>{$lReferer}</td>
						<td>{$lDate}</td>
					</tr>\n";
			}
	    }else{
	    	echo '<tr><td class="warning-message" colspan="10">No Records Found</td></tr>';
		}
					
	} catch (Exception $e) {
		echo $CustomErrorHandler->FormatError($e, "Error writing log table rows.".$lQueryString);
	}
?>
</table>