<?php 
date_default_timezone_set('Asia/Manila');
$server = "localhost";
$user = "lounkhoo_bridge_capstone";
$pass = "YWLB5bqJh7v3FudfGHRK";
$db = "lounkhoo_bridge_capstone";
date_default_timezone_set("Asia/Manila");

try {
	$con = new PDO("mysql:host=$server;dbname=$db", $user, $pass);
	$con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$con->exec("SET time_zone = '+08:00'");
} catch(PDOException $e) {
	echo "Connection failed: ".$e->getMessage();
}
?>