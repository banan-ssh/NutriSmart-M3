<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "nutrismart";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn) {
    #echo "connection success";
} else {
    echo " connection fails";
}
?>