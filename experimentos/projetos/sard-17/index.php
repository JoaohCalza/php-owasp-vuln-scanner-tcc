<?php
$value = $_GET['UserData'];

$query = sprintf("ls '%s'", $value);

$ret = system($query);
?>
