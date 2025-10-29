<?php
session_start();
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];

    $sql = "
        SELECT u.id, e.nama_lengkap, u.username, u.password, u.role 
        FROM users u 
        JOIN employees e ON u.id = e.user_id 
        WHERE u.username = ?
    ";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $username);
        
        if ($stmt->execute()) {
            $stmt->store_result();
            
            if ($stmt->num_rows == 1) {
                $stmt->bind_result($id, $nama_lengkap, $db_username, $hashed_password, $role);
                if ($stmt->fetch()) {
                    if (password_verify($password, $hashed_password)) {
                        session_regenerate_id();
                        $_SESSION["loggedin"] = true;
                        $_SESSION["id"] = $id;
                        $_SESSION["username"] = $db_username;
                        $_SESSION["nama_lengkap"] = $nama_lengkap; 
                        $_SESSION["role"] = $role;
                        
                        header("location: dashboard.php");
                        exit();
                    }
                }
            }
        }
        $stmt->close();
    }
    $conn->close();
}

header("location: login.php?error=1");
exit();
?>