<?php

if( isset( $_GET[ 'Submit' ] ) ) {

	checkToken( $_REQUEST[ 'user_token' ], $_SESSION[ 'session_token' ], 'index.php' );


	$id = $_GET[ 'id' ];


	if(is_numeric( $id )) {
		$id = intval ($id);
		switch ($_DVWA['LOOKUP_DB']) {
			case MYSQL:

				$data = $db->prepare( 'SELECT first_name, last_name FROM users WHERE user_id = (:id) LIMIT 1;' );
				$data->bindParam( ':id', $id, PDO::PARAM_INT );
				$data->execute();
				$row = $data->fetch();


				if( $data->rowCount() == 1 ) {

					$first = $row[ 'first_name' ];
					$last  = $row[ 'last_name' ];


					$html .= "<pre>ID: {$id}<br />First name: {$first}<br />Surname: {$last}</pre>";
				}
				break;
			case SQLITE:
				global $sqlite_db_connection;

				$stmt = $sqlite_db_connection->prepare('SELECT first_name, last_name FROM users WHERE user_id = :id LIMIT 1;' );
				$stmt->bindValue(':id',$id,SQLITE3_INTEGER);
				$result = $stmt->execute();
				$result->finalize();
				if ($result !== false) {





					$num_columns = $result->numColumns();
					if ($num_columns == 2) {
						$row = $result->fetchArray();


						$first = $row[ 'first_name' ];
						$last  = $row[ 'last_name' ];


						$html .= "<pre>ID: {$id}<br />First name: {$first}<br />Surname: {$last}</pre>";
					}
				}

				break;
		}
	}
}


generateSessionToken();

?>
