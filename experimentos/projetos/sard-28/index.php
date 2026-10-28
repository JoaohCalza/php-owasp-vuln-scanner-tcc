<?php
$value = $_POST['UserData'];

$re = "/^.*$/";
if(preg_match($re, $value) == 1){
  $value = $value;
}
else{
  $value = "";
}

$var = require(sprintf("'%s'.php", $value));
?>
