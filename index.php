<?php
require_once 'config/db_connect.php';

if(isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
} else {
    header('Location: login.php');
    exit;
}