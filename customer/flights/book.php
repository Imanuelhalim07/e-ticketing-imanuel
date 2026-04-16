<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../helpers/functions.php';

if (!isCustomer()) {
    redirect('/index.php');
}

$flightId = $_GET['id'] ?? null;
if (!$flightId) {
    redirect('/customer/dashboard.php');
}

// Redirect to select.php which handles the booking flow
redirect('/customer/flights/select.php?flight_id=' . $flightId);