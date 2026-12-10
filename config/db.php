<?php
$host = "sql307.infinityfree.com";
$user = "if0_43657122";
$pass = "EAAmPaxvEOsZaV3";
$db   = "if0_43657122_careerbyte_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>