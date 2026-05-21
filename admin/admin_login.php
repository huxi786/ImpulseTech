<?php
session_start();
include '../db_connect.php';

$error = '';

// Properly destroy session if admin clicked Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_login.php");
    exit();
}

if (isset($_POST['admin_login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Secure Prepared Statement to fetch admin
    $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        
        $login_success = false;
        
        // 1. Check secure hashed password
        if (password_verify($password, $admin['password'])) {
            $login_success = true;
        } 
        // 2. Plaintext fallback (legacy migration check)
        else if ($password === $admin['password']) {
            // Auto-migrate plaintext password to bcrypt hash
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $new_hash, $admin['id']);
            $update_stmt->execute();
            $update_stmt->close();
            $login_success = true;
        }
        
        if ($login_success) {
            // Secure session ID to prevent Session Fixation hijacking
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['user_name'] = $admin['full_name'];
            $_SESSION['user_role'] = 'admin';

            header("Location: admin_dash.php");
            exit();
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "Access Denied: Admin not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Admin Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --primary-dark: #0F172A; 
            --primary-blue: #4F46E5; 
            --accent-orange: #F97316; 
            --bg-light: #0B0F19; 
            --bg-white: #FFFFFF; 
            --text-main: #F8FAFC; 
            --text-muted: #94A3B8; 
            --border-radius: 16px;
            --border-radius-sm: 8px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.4);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { 
            background: radial-gradient(circle at top right, rgba(79, 70, 229, 0.12) 0%, transparent 40%),
                        radial-gradient(circle at bottom left, rgba(249, 115, 22, 0.08) 0%, transparent 40%),
                        var(--bg-light); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            min-height: 100vh; 
            margin: 0; 
            color: var(--text-main);
            overflow: hidden;
        }
        .login-card { 
            background: rgba(15, 23, 42, 0.6); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 50px 40px; 
            border-radius: var(--border-radius); 
            width: 100%; 
            max-width: 420px; 
            text-align: center; 
            box-shadow: var(--shadow-lg); 
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: var(--transition);
        }
        .login-card:hover {
            border-color: rgba(79, 70, 229, 0.3);
            box-shadow: 0 25px 50px rgba(79, 70, 229, 0.15);
        }
        .form-control { 
            width: 100%; 
            padding: 14px 16px; 
            margin-bottom: 22px; 
            border: 1.5px solid rgba(255, 255, 255, 0.1); 
            border-radius: var(--border-radius-sm); 
            outline: none; 
            background: rgba(255, 255, 255, 0.03);
            color: #FFFFFF;
            font-size: 14.5px;
            transition: var(--transition);
        }
        .form-control::placeholder {
            color: #64748B;
        }
        .form-control:focus { 
            border-color: var(--primary-blue); 
            background: rgba(255, 255, 255, 0.07);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.15);
        }
        .btn { 
            background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); 
            color: white; 
            border: none; 
            padding: 14px; 
            width: 100%; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            font-size: 16px;
            cursor: pointer; 
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
            transition: var(--transition);
        }
        .btn:hover { 
            background: linear-gradient(135deg, #4338CA 0%, #4F46E5 100%); 
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(79, 70, 229, 0.35);
        }
        .alert { 
            background: rgba(239, 68, 68, 0.1); 
            color: #FCA5A5; 
            padding: 12px; 
            border-radius: var(--border-radius-sm); 
            margin-bottom: 22px; 
            font-size: 14.5px; 
            border: 1px solid rgba(239, 68, 68, 0.2);
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h2 style="margin-top: 0; color: #FFFFFF; font-family: 'Poppins'; font-size: 30px; font-weight: 700; margin-bottom: 8px;">System Admin</h2>
        <p style="color: var(--text-muted); font-size: 14.5px; margin-bottom: 30px;">Restricted gateway. Authorized personnel only.</p>
        
        <?php if($error != '') echo "<div class='alert'>$error</div>"; ?>
        
        <form method="POST">
            <input type="email" name="email" class="form-control" placeholder="Admin Email Address" required>
            <input type="password" name="password" class="form-control" placeholder="Admin Password" required>
            <button type="submit" name="admin_login" class="btn">Secure Login</button>
        </form>
        <a href="../index.php" style="display:block; margin-top:25px; color:#818CF8; text-decoration:none; font-size:14.5px; font-weight: 500; transition: var(--transition);">&larr; Return to Public Site</a>
    </div>
</body>
</html>