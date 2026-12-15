<?php
require_once '../backend/helpers.php';
startSession();
$_SESSION = [];
session_destroy();
redirect('login.php');
