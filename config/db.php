<?php
// Configures
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shopping";

//Make a Conn. 
$conn = mysqli_connect(
	$db_server,
	$db_user,
	$db_pass,
	$db_name
);


/*
It is only for to Create Database
if(empty($db_name)){
	$db_name = mysqli_execute_query($conn, "CREATE DATABASE shopping");
	echo "Done";
}else{
	echo "Database Yet to Create"; 
}
	*/


//Check The Connnection
if (!$conn) {
	die("Connection Failed" . mysqli_connect_error());
}

?>