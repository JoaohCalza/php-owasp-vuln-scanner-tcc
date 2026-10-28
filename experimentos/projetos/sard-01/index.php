<?php
class Input{
  public function getInput(){
    return $_GET['UserData'] ;
  }
}

$temp = new Input();
$value =  $temp->getInput();

$query = "'echo $". $value . ";'";

$res = eval($query);
?>
