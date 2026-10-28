<?php




if( array_key_exists( "name", $_GET ) && $_GET[ 'name' ] != NULL ) {

	$html .= '<pre>Hello ' . $_GET[ 'name' ] . '</pre>';
}

?>
