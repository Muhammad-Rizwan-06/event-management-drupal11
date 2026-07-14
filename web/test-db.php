<?php

try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3307;dbname=drupal11",
        "root",
        "root"
    );

    echo "Connected successfully";
} catch (Exception $e) {
    echo $e->getMessage();
}
