<?php

define( 'DVWA_WEB_PAGE_TO_ROOT', '../../' );
require_once DVWA_WEB_PAGE_TO_ROOT . 'dvwa/includes/dvwaPage.inc.php';

dvwaPageStartup( array( 'authenticated' ) );

$page = dvwaPageNewGrab();
$page[ 'title' ]   = 'User Lookup' . $page[ 'title_separator' ].$page[ 'title' ];
$page[ 'page_id' ] = 'lookup';
$page[ 'help_button' ]   = 'lookup';
$page[ 'source_button' ] = 'lookup';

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

require_once DVWA_WEB_PAGE_TO_ROOT . "modules/lookup/source/{$variantFile}";

$page[ 'body' ] .= "
<div class=\"body_padded\">
	<h1>User Lookup</h1>

	<div class=\"content_area\">";
if( $variantFile == 'v3.php' ) {
	$page[ 'body' ] .= "Click <a href=\"#\" onclick=\"javascript:popUp('session-input.php');return false;\">here to change your ID</a>.";
}
else {
	$page[ 'body' ] .= "
		<form action=\"#\" method=\"{$method}\">
			<p>
				User ID:";
	if( $variantFile == 'v2.php' ) {
		$page[ 'body' ] .= "\n				<select name=\"id\">";

		for( $i = 1; $i < $number_of_rows + 1 ; $i++ ) { $page[ 'body' ] .= "<option value=\"{$i}\">{$i}</option>"; }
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
