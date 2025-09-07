<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";

$servername = "localhost";
$username = "u168814827_user_gigi"; //u168814827_user_gigi
$password = "TonyWinoPraktekGigiSkripsi123";//TonyWinoPraktekGigiSkripsi123
$dbname = "u168814827_praktek_gigi";//u168814827_praktek_gigi


$conn = new mysqli($servername, $username, $password, $dbname);


if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>