<?php




if( array_key_exists( "name", $_GET ) && $_GET[ 'name' ] != NULL ) {

	$name = preg_replace( '/<(.*)s(.*)c(.*)r(.*)i(.*)p(.*)t/i', '', $_GET[ 'name' ] );


	$html .= "<pre>Hello {$name}</pre>";
}

?>
