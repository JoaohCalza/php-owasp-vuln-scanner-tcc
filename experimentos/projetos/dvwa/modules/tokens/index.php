<?php

define( 'DVWA_WEB_PAGE_TO_ROOT', '../../' );
require_once DVWA_WEB_PAGE_TO_ROOT . 'dvwa/includes/dvwaPage.inc.php';

dvwaPageStartup( array( 'authenticated' ) );

$page = dvwaPageNewGrab();
$page[ 'title' ]   = 'Tokens' . $page[ 'title_separator' ].$page[ 'title' ];
$page[ 'page_id' ] = 'tokens';
$page[ 'help_button' ]   = 'tokens';
$page[ 'source_button' ] = 'tokens';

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

require_once DVWA_WEB_PAGE_TO_ROOT . "modules/tokens/source/{$variantFile}";

$page[ 'body' ] .= "<div class=\"body_padded\">
	<h1>Tokens</h1>

	<div class=\"content_area\">
";

$page[ 'body' ] .= "
		{$html}
	</div>
















</div>\n";

dvwaHtmlEcho( $page );

?>

