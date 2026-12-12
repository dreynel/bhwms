<?php
/**
 * Official / Personnel Login Gateway - Redirects to Unified Login
 * BHWMS - Barangay Health Worker Management System
 */
require_once __DIR__ . '/includes/functions.php';

$query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
redirect('login.php' . $query);
