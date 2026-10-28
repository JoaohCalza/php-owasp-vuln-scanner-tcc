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

$query = "SELECT Trim(a.FirstName) & ' ' & Trim(a.LastName) AS employee_name, a.city, a.street & (' ' +a.housenum) AS address FROM Employees AS a  WHERE a.supervisor='". $value . "'";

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
