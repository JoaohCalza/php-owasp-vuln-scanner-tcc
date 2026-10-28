<!DOCTYPE html>
<html>
<head/>
<body>
<?php
class Input{
  public function getInput(){
    return $_GET['UserData'] ;
  }
}

$temp = new Input();
$value =  $temp->getInput();

$value = preg_replace('/\'/', '', $value);

echo $value ;
?>
<h1>Hello World!</h1>
</body>
</html>
