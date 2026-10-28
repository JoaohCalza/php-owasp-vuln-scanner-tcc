<?php
$value = $_POST['UserData'];

$query = "SELECT * FROM student where id='". $value . "'";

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
