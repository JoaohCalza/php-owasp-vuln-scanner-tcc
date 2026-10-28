<?php

if( isset( $_REQUEST[ 'Submit' ] ) ) {

	$id = $_REQUEST[ 'id' ];

	switch ($_DVWA['LOOKUP_DB']) {
		case MYSQL:

			$query  = "SELECT first_name, last_name FROM users WHERE user_id = '$id';";
			$result = mysqli_query($GLOBALS["___mysqli_ston"],  $query ) or die( '<pre>' . ((is_object($GLOBALS["___mysqli_ston"])) ? mysqli_error($GLOBALS["___mysqli_ston"]) : (($___mysqli_res = mysqli_connect_error()) ? $___mysqli_res : false)) . '</pre>' );


			while( $row = mysqli_fetch_assoc( $result ) ) {

				$first = $row["first_name"];
				$last  = $row["last_name"];


				$html .= "<pre>ID: {$id}<br />First name: {$first}<br />Surname: {$last}</pre>";
			}

			mysqli_close($GLOBALS["___mysqli_ston"]);
			break;
		case SQLITE:
			global $sqlite_db_connection;




			$query  = "SELECT first_name, last_name FROM users WHERE user_id = '$id';";

			try {
				$results = $sqlite_db_connection->query($query);
			} catch (Exception $e) {
				echo 'Caught exception: ' . $e->getMessage();
				exit();
			}

			if ($results) {
				while ($row = $results->fetchArray()) {

					$first = $row["first_name"];
					$last  = $row["last_name"];


					$html .= "<pre>ID: {$id}<br />First name: {$first}<br />Surname: {$last}</pre>";
				}
			} else {
				echo "Error in fetch ".$sqlite_db->lastErrorMsg();
			}
			break;
	} 
}

?>
