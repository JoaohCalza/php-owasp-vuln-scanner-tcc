<?php
class Input{
  private $input;

  public function getInput(){
    return $this->input;
  }

  public  function __construct(){
   $this->input = $_GET['UserData'] ;
  }
}
$temp = new Input();
$value =  $temp->getInput();

$legal_table = array("item1", "item2");
if (in_array($value, $legal_table, true)) {
  $value = $value;
} else {
  $value = $legal_table[0];
}

$var = include("'$value'.php");
?>
