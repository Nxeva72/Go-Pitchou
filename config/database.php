<?php

function connexionBase(): PDO
{
    return new PDO(
        'mysql:host=localhost;dbname=go_pitchou_demo;charset=utf8mb4',
        'pitchou_app',
        getenv('PITCHOU_DB_PASSWORD'),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}