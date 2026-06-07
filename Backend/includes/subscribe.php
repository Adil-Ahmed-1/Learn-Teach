<?php
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    
    if ($email) {
        try {
            $stmt = $pdo->prepare("INSERT INTO subscribers (email) VALUES (?)");
            $stmt->execute([$email]);
            $_SESSION['subscribe_msg'] = "Thank you for subscribing!";
        } catch(PDOException $e) {
            $_SESSION['subscribe_msg'] = "You are already subscribed!";
        }
    } else {
        $_SESSION['subscribe_msg'] = "Invalid email address!";
    }
}

header("Location: index.php");
exit();
?>