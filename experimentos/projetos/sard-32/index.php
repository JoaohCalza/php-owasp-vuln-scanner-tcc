<?php
$value = $_GET['UserData'];

$legal_table = array("item1", "item2");
if (in_array($value, $legal_table, true)) {
  $value = $value;
} else {
  $value = $legal_table[0];
}

$query = "SELECT * FROM student where id= $value ";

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
