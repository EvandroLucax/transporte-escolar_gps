<?php

class Database {
    public static function getConnection(): PDO {
        return new PDO('mysql:host=localhost;dbname=ads3db;charset=utf8', 'root', '');
    }
}