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
