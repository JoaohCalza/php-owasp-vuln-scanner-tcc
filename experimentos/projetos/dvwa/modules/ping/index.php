<?php

define( 'DVWA_WEB_PAGE_TO_ROOT', '../../' );
require_once DVWA_WEB_PAGE_TO_ROOT . 'dvwa/includes/dvwaPage.inc.php';

dvwaPageStartup( array( 'authenticated' ) );

$page = dvwaPageNewGrab();
$page[ 'title' ]   = 'Ping' . $page[ 'title_separator' ].$page[ 'title' ];
$page[ 'page_id' ] = 'ping';
$page[ 'help_button' ]   = 'ping';
$page[ 'source_button' ] = 'ping';

dvwaDatabaseConnect();

$variantFile = '';
switch( dvwaSecurityLevelGet() ) {
	case 'v4':
		$variantFile = 'v4.php';
		break;
	case 'v2':
		$variantFile = 'v2.php';
		break;
	case 'v3':
		$variantFile = 'v3.php';
		break;
	default:
		$variantFile = 'v1.php';
		break;
}

require_once DVWA_WEB_PAGE_TO_ROOT . "modules/ping/source/{$variantFile}";

$page[ 'body' ] .= "
<div class=\"body_padded\">
	<h1>Ping</h1>

	<div class=\"content_area\">
		<h2>Ping a device</h2>

		<form name=\"ping\" action=\"#\" method=\"post\">
			<p>
				Enter an IP address:
				<input type=\"text\" name=\"ip\" size=\"30\">
				<input type=\"submit\" name=\"Submit\" value=\"Submit\">
			</p>\n";

if( $variantFile == 'v1.php' )
	$page[ 'body' ] .= "			" . tokenField();

$page[ 'body' ] .= "
		</form>
		{$html}
	</div>








</div>\n";

dvwaHtmlEcho( $page );

?>
