<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
$conn = new mysqli("localhost", "root", "", "estacionamento_db");
if ($conn->connect_error) die("Falha na conexão: " . $conn->connect_error);
?>