<?php
// Set the local XAMPP database details and build the PDO connection string.
$host = '127.0.0.1';
$db   = 'nexus_class';
$user = 'root';
$pass = ''; // XAMPP default is usually blank
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
// Use exceptions, named result columns, and native prepared statements.
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Connect PHP to MySQL and show setup guidance if the connection fails.
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit(
        '<h2>Database connection failed</h2>
         <p>Start MySQL in XAMPP, create/import the <b>nexus_class</b> database using <b>database.sql</b>,
         then check <b>config/database.php</b>.</p>'
    );
}
?>
