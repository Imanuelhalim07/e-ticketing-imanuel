<?php

session_start();

require_once __DIR__ . '/helpers/functions.php';

if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

if (isAdmin()) {
    redirect('/admin/dashboard.php');
}

if (isCustomer()) {
    redirect('/customer/dashboard.php');
}