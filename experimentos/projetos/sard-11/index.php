<?php
class Input{
  public function getInput(){
    return $_GET['UserData'] ;
  }
}

$temp = new Input();
$value =  $temp->getInput();

$value = intval($value);

$query = "SELECT * FROM COURSE c WHERE c.id IN (SELECT idcourse FROM REGISTRATION WHERE idstudent=' $value ')";

$conn = mysqli_connect('localhost', 'mysql_user', 'mysql_password');
mysqli_select_db($conn, 'dbname') ;
echo "query : ". $query ."<br /><br />" ;

$res = mysqli_query($conn, $query);

while($data =mysqli_fetch_array($res)){
print_r($data) ;
echo "<br />" ;
}
mysqli_close($conn);
?>
