<?php
include 'config.php';

$error = '';
$timeout_msg = '';

if (isset($_GET['timeout'])) {
    $timeout_msg = 'Your session has expired. Please login again.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request. Please try again.";
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            $error = "Username and password are required!";
        } else {
            $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                // Verify password (supports both hashed and plain text for migration)
                if (password_verify($password, $user['password']) || $password === $user['password']) {
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['LAST_ACTIVITY'] = time();
                    $_SESSION['CREATED'] = time();
                    
                    // If password is plain text, update it to hashed version
                    if ($password === $user['password']) {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $update_stmt->bind_param("si", $hashed, $user['id']);
                        $update_stmt->execute();
                    }
                    
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Invalid username or password!";
                }
            } else {
                $error = "Invalid username or password!";
            }
        }
    }
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Library Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>LIBRARY MANAGEMENT SYSTEM</h1><br><br>
        <h1>Library Login</h1>
        <div class="login-form">
            <h3 style="margin-top: 0;">Login</h3>
            <?php if ($timeout_msg): ?>
                <div class="alert alert-error"><?php echo sanitize($timeout_msg); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo sanitize($error); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="button-group">
                    <button type="submit">Login</button>
                    <button type="button" onclick="window.location.href='login.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
