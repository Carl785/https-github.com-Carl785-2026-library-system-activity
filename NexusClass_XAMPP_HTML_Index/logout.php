<?php
// Start session access, clear the stored user, and destroy the session.
require 'config/helpers.php';

$_SESSION = [];
session_destroy();

// Return the browser to the public sign-in page.
redirect('index.html');
?>
