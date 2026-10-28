<?php
$value = $_POST['UserData'];

$query = "'echo $". $value . ";'";

$res = eval($query);
?>
