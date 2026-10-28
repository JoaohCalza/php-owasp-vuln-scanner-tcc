<!DOCTYPE html>
<html>
<head/>
<body>
<div>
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

$value = htmlspecialchars($value, ENT_QUOTES);

echo $value ;
?>
</div>
<h1>Hello World!</h1>
</body>
</html>
