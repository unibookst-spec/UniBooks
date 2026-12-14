<?php
session_start();

$conn = new mysqli("localhost", "root", "", "unibooks");

if ($conn->connect_error) {
    die("Database connection failed.");
}

$conn->set_charset("utf8mb4");

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function redirect($page, $message) {
    $_SESSION["message"] = $message;
    header("Location: " . $page);
    exit;
}

function csrf_token() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function check_token() {
    if (!hash_equals(csrf_token(), $_POST["csrf"] ?? "")) {
        http_response_code(403);
        exit("Invalid request.");
    }
}