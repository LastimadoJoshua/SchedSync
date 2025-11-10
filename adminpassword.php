<?php
$password = "@admin01"; // change this to your desired admin password
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
