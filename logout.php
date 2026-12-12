<?php
require_once __DIR__ . '/includes/functions.php';

logout_user();
set_flash('info', 'You have been safely signed out from the system.');
redirect('login.php');

