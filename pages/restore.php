<?php
include '../db_connect.php';

$table = $_POST['table'];
$id = $_POST['id'];
$column = $_POST['column'];

$sql = "UPDATE $table SET archived = 0 WHERE $column = $id";
$conn->query($sql);

header("Location: archived_all.php");
exit();
?>
