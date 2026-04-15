<?php
require 'includes/config.php';

// The new password you want to use
$plain_password = "admin123";

// Encrypt the password properly
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
$email = "admin@pcrs.edu";

// Update the database
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $hashed_password, $email);

if ($stmt->execute()) {
    echo "<h3>Success!</h3>";
    echo "Admin password for <b>$email</b> has been reset to: <b>$plain_password</b><br><br>";
    echo "<a href='login.php'>Click here to login</a>";
} else {
    echo "Error updating record: " . $conn->error;
}
?>