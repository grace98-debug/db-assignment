<?php

$host = "127.0.0.1";
$user = "root";
$password = "Mutanyagwa1@";
$database = "ShopSystem";
$port= 3306;

$conn = new mysqli($host,$user,$password,$database,$port);

if(!$conn){
    die("Connection failed: " . mysqli_connect_error());
}

?>

