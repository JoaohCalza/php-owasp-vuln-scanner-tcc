<!DOCTYPE html>
<html>
<head/>
<body>
<div>
<?php
$value = $_GET['UserData'];

$value = preg_replace('/\'/', '', $value);

echo $value ;
?>
</div>
<h1>Hello World!</h1>
</body>
</html>
