<?php
session_start();

require_once __DIR__ . '/../helpers/functions.php';

session_unset();
session_destroy();

redirect('/auth/login.php');