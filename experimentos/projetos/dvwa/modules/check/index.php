<?php

define( 'DVWA_WEB_PAGE_TO_ROOT', '../../' );
require_once DVWA_WEB_PAGE_TO_ROOT . 'dvwa/includes/dvwaPage.inc.php';

dvwaPageStartup( array( 'authenticated' ) );

$page = dvwaPageNewGrab();
$page[ 'title' ]   = 'User Check' . $page[ 'title_separator' ].$page[ 'title' ];
$page[ 'page_id' ] = 'check';
$page[ 'help_button' ]   = 'check';
$page[ 'source_button' ] = 'check';

dvwaDatabaseConnect();

$method            = 'GET';
$variantFile = '';
switch( dvwaSecurityLevelGet() ) {
	case 'v4':
		$variantFile = 'v4.php';
		break;
	case 'v2':
		$variantFile = 'v2.php';
		$method = 'POST';
		break;
	case 'v3':
		$variantFile = 'v3.php';
		break;
	default:
		$variantFile = 'v1.php';
		break;
}

require_once DVWA_WEB_PAGE_TO_ROOT . "modules/check/source/{$variantFile}";


$WarningHtml = '';








$page[ 'body' ] .= "
<div class=\"body_padded\">
	<h1>User Check</h1>

	{$WarningHtml}

	<div class=\"content_area\">";
if( $variantFile == 'v3.php' ) {
	$page[ 'body' ] .= "Click <a href=\"#\" onclick=\"javascript:popUp('cookie-input.php');return false;\">here to change your ID</a>.";
}
else {
	$page[ 'body' ] .= "
		<form action=\"#\" method=\"{$method}\">
			<p>
				User ID:";
	if( $variantFile == 'v2.php' ) {
		$page[ 'body' ] .= "\n				<select name=\"id\">";
		$query  = "SELECT COUNT(*) FROM users;";
		$result = mysqli_query($GLOBALS["___mysqli_ston"],  $query ) or die( '<pre>' . ((is_object($GLOBALS["___mysqli_ston"])) ? mysqli_error($GLOBALS["___mysqli_ston"]) : (($___mysqli_res = mysqli_connect_error()) ? $___mysqli_res : false)) . '</pre>' );
		$num    = mysqli_fetch_row( $result )[0];
		$i      = 0;
		while( $i < $num ) { $i++; $page[ 'body' ] .= "<option value=\"{$i}\">{$i}</option>"; }
		$page[ 'body' ] .= "</select>";
	}
	else
		$page[ 'body' ] .= "\n				<input type=\"text\" size=\"15\" name=\"id\">";

	$page[ 'body' ] .= "\n				<input type=\"submit\" name=\"Submit\" value=\"Submit\">
			</p>\n";

	if( $variantFile == 'v1.php' )
		$page[ 'body' ] .= "			" . tokenField();

	$page[ 'body' ] .= "
		</form>";
}
$page[ 'body' ] .= "
		{$html}
	</div>








</div>\n";

dvwaHtmlEcho( $page );

?>
