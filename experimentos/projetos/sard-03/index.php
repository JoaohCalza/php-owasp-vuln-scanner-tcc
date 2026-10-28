<?php
class Input{
  public function getInput(){
    return $_GET['UserData'] ;
  }
}

$temp = new Input();
$value =  $temp->getInput();

$value = $value  == 'item1' ? 'item1' : 'item2';

$query = "'echo $". $value . ";'";

$res = eval($query);
?>
