<?php

define( 'DVWA_WEB_PAGE_TO_ROOT', '../../' );
require_once DVWA_WEB_PAGE_TO_ROOT . 'dvwa/includes/dvwaPage.inc.php';

dvwaPageStartup( array( 'authenticated' ) );

$page = dvwaPageNewGrab();
$page[ 'title' ]   = 'Greeting' . $page[ 'title_separator' ].$page[ 'title' ];
$page[ 'page_id' ] = 'greeting';
$page[ 'help_button' ]   = 'greeting';
$page[ 'source_button' ] = 'greeting';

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

require_once DVWA_WEB_PAGE_TO_ROOT . "modules/greeting/source/{$variantFile}";

$page[ 'body' ] .= "
<div class=\"body_padded\">
	<h1>Greeting</h1>

	<div class=\"content_area\">
		<form name=\"greeting\" action=\"#\" method=\"GET\">
			<p>
				What's your name?
				<input type=\"text\" name=\"name\">
				<input type=\"submit\" value=\"Submit\">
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
