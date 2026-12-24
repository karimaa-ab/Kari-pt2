<?php 

function db(){
    $host = "localhost";
    $port = 3306;
    $dbname = "kari";
    $username = "root";
    $password = "";

    try{
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }catch(PDOException $e){
        error_log($e->getMessage());
        die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
    }
    return $pdo;
}

function redirect($url){
    header("Location: ". $url);
    exit;
}

function e($value){
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}


