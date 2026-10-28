<?php




if( array_key_exists( "name", $_GET ) && $_GET[ 'name' ] != NULL ) {

	$name = str_replace( '<script>', '', $_GET[ 'name' ] );


	$html .= "<pre>Hello {$name}</pre>";
}

?>
