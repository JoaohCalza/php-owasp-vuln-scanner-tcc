<?php
class Input{
  public function getInput(){
    return $_GET['UserData'] ;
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

$query = "find / size '". $value . "'";

$ret = system($query);
?>
