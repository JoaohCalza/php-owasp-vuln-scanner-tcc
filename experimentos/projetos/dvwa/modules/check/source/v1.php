<?php

if( isset( $_GET[ 'Submit' ] ) ) {

	checkToken( $_REQUEST[ 'user_token' ], $_SESSION[ 'session_token' ], 'index.php' );
	$exists = false;


	$id = $_GET[ 'id' ];


	if(is_numeric( $id )) {
		$id = intval ($id);
		switch ($_DVWA['LOOKUP_DB']) {
			case MYSQL:

				$data = $db->prepare( 'SELECT first_name, last_name FROM users WHERE user_id = (:id) LIMIT 1;' );
				$data->bindParam( ':id', $id, PDO::PARAM_INT );
				$data->execute();

				$exists = $data->rowCount();
				break;
			case SQLITE:
				global $sqlite_db_connection;

				$stmt = $sqlite_db_connection->prepare('SELECT COUNT(first_name) AS numrows FROM users WHERE user_id = :id LIMIT 1;' );
				$stmt->bindValue(':id',$id,SQLITE3_INTEGER);
				$result = $stmt->execute();
				$result->finalize();
				if ($result !== false) {





					$num_columns = $result->numColumns();
					if ($num_columns == 1) {
						$row = $result->fetchArray();

						$numrows = $row[ 'numrows' ];
						$exists = ($numrows == 1);
					}
				}
				break;
		}

	}


	if ($exists) {

		$html .= '<pre>User ID exists in the database.</pre>';
	} else {

		header( $_SERVER[ 'SERVER_PROTOCOL' ] . ' 404 Not Found' );


		$html .= '<pre>User ID is MISSING from the database.</pre>';
	}
}


generateSessionToken();

?>
