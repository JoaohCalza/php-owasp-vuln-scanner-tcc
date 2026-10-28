<?php
$value = $_POST['UserData'];

$re = "/^.*$/";
if(preg_match($re, $value) == 1){
  $value = $value;
}
else{
  $value = "";
}

$query = "cat '". $value . "'";

$ret = system($query);
?>
