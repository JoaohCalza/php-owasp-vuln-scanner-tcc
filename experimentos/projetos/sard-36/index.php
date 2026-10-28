<?php
$value = $_GET['UserData'];

$re = "/^.*$/";
if(preg_match($re, $value) == 1){
  $value = $value;
}
else{
  $value = "";
}

$query = "'echo $". $value . ";'";

$res = eval($query);
?>
