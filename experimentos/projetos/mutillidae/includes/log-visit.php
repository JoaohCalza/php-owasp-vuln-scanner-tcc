<?php 
	 








	try {
		if (empty($lPage)){
			$currentFile = $_SERVER["PHP_SELF"];
			$parts = Explode('/', $currentFile);
			$lPage = $parts[count($parts) - 1];;
		}
		$LogHandler->writeToLog("User visited: " . $lPage);	
	}catch (Exception $e){
		echo $CustomErrorHandler->FormatError($e, $query);
	}
?>