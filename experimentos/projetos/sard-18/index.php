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

$query = "SELECT lastname, firstname FROM drivers, vehicles WHERE drivers.id = vehicles.ownerid AND vehicles.tag='". $value . "'";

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
