<?php
session_start();
include 'db_connect.php';

// If student is already logged in, redirect them back to dashboard
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student' && !isset($_GET['logout'])) {
    header("Location: student/student_dash.php");
    exit();
}

// Prevent browser caching of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$error = '';
$success = '';

// Properly destroy session if they clicked Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: auth.php");
    exit();
}

// --- 1. HANDLE REGISTRATION (Hashed & Prepared) ---
if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Check email using secure Prepared Statement
    $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $check_email = $stmt->get_result();
    $stmt->close();
    
    if ($check_email->num_rows > 0) {
        $error = "Email is already registered! Please login.";
    } else {
        // Securely hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert student using secure Prepared Statement
        $stmt = $conn->prepare("INSERT INTO students (full_name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $hashed_password);
        if ($stmt->execute() === TRUE) {
            $success = "Account created successfully! You can now login.";
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- 2. HANDLE LOGIN (Hashed, Migration Fallback & Session Secure) ---
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Fetch user using secure Prepared Statement
    $stmt = $conn->prepare("SELECT * FROM students WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if ($user['account_status'] === 'banned') {
            $error = "Your account has been banned. Please contact support.";
        } else {
            $login_success = false;
            
            // 1. First attempt verification using bcrypt hash
            if (password_verify($password, $user['password'])) {
                $login_success = true;
            } 
            // 2. Fallback to plaintext comparison (legacy account check)
            else if ($password === $user['password']) {
                // Auto-migrate plaintext password to a secure bcrypt hash
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE students SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hash, $user['id']);
                $update_stmt->execute();
                $update_stmt->close();
                $login_success = true;
            }
            
            if ($login_success) {
                // Secure session ID to prevent Session Fixation hijacking
                session_regenerate_id(true);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = 'student';

                header("Location: student/student_dash.php");
                exit();
            } else {
                $error = "Incorrect password!";
            }
        }
    } else {
        $error = "No student account found with this email.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Register | Impulse Tech</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --primary-dark: #0F172A; 
            --primary-blue: #4F46E5; 
            --accent-orange: #F97316; 
            --bg-light: #F8FAFC; 
            --bg-white: #FFFFFF; 
            --text-main: #334155; 
            --text-muted: #64748B; 
            --border-radius: 16px;
            --border-radius-sm: 8px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-md: 0 10px 30px rgba(15, 23, 42, 0.08);
            --shadow-lg: 0 20px 40px rgba(15, 23, 42, 0.12);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { 
            background: radial-gradient(circle at 10% 20%, rgba(79, 70, 229, 0.05) 0%, transparent 40%),
                        radial-gradient(circle at 90% 80%, rgba(249, 115, 22, 0.05) 0%, transparent 40%),
                        var(--bg-light); 
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a { text-decoration: none; color: var(--primary-blue); font-weight: 500; transition: var(--transition); }
        a:hover { color: #3730A3; }
        
        /* Header styling matching landing page */
        header { 
            background-color: rgba(255, 255, 255, 0.8); 
            backdrop-filter: blur(12px); 
            border-bottom: 1px solid rgba(226, 232, 240, 0.8); 
            padding: 20px 0; 
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
        .logo { font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: 800; color: var(--primary-dark); }
        .logo span { color: var(--primary-blue); position: relative; }
        .logo span::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: var(--accent-orange); border-radius: 2px; }

        /* Auth Layout */
        .auth-wrapper { flex-grow: 1; display: flex; align-items: center; justify-content: center; padding: 60px 20px; }
        .auth-container { 
            background-color: rgba(255, 255, 255, 0.75); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            width: 100%; 
            max-width: 900px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow-lg); 
            display: flex; 
            overflow: hidden; 
            border: 1px solid rgba(255, 255, 255, 0.4);
            transition: var(--transition);
        }
        
        .auth-sidebar { 
            background: linear-gradient(135deg, var(--primary-dark) 0%, #1E293B 100%); 
            color: var(--bg-white); 
            padding: 50px 40px; 
            width: 40%; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            position: relative;
            overflow: hidden;
        }
        .auth-sidebar::before {
            content: '';
            position: absolute;
            top: -20%;
            left: -20%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.2) 0%, transparent 60%);
        }
        .auth-sidebar h2 { font-family: 'Poppins'; font-size: 32px; font-weight: 700; margin-bottom: 15px; position: relative; z-index: 2; line-height: 1.2; }
        .auth-sidebar p { color: #94A3B8; font-size: 14.5px; margin-bottom: 35px; line-height: 1.6; position: relative; z-index: 2; }
        
        .toggle-btn { 
            background-color: transparent; 
            border: 2px solid rgba(255, 255, 255, 0.3); 
            color: var(--bg-white); 
            padding: 12px 24px; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            font-size: 15px;
            cursor: pointer; 
            transition: var(--transition); 
            position: relative;
            z-index: 2;
        }
        .toggle-btn:hover { background-color: var(--bg-white); color: var(--primary-dark); border-color: var(--bg-white); transform: translateY(-2px); }
        
        .auth-forms { padding: 50px; width: 60%; display: flex; flex-direction: column; justify-content: center; }
        .form-panel { display: none; }
        .form-panel.active { display: block; animation: fadeIn 0.4s ease-out; }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .auth-forms h2 { font-family: 'Poppins'; font-size: 28px; color: var(--primary-dark); margin-bottom: 25px; font-weight: 700; }
        .form-group { margin-bottom: 22px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 14px; color: var(--text-main); }
        .form-control { 
            width: 100%; 
            padding: 12px 16px; 
            border: 1.5px solid #E2E8F0; 
            border-radius: var(--border-radius-sm); 
            font-size: 14.5px; 
            outline: none; 
            background-color: rgba(255, 255, 255, 0.8);
            transition: var(--transition); 
        }
        .form-control:focus { 
            border-color: var(--primary-blue); 
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); 
            background-color: var(--bg-white);
        }
        
        .submit-btn { 
            width: 100%; 
            background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); 
            color: var(--bg-white); 
            padding: 14px; 
            border: none; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            font-size: 16px; 
            cursor: pointer; 
            margin-top: 15px; 
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
            transition: var(--transition);
        }
        .submit-btn:hover { 
            background: linear-gradient(135deg, #4338CA 0%, #4F46E5 100%); 
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(79, 70, 229, 0.35);
        }
        
        .alert { padding: 14px; border-radius: 8px; font-size: 14.5px; margin-bottom: 25px; text-align: center; font-weight: 600; }
        .alert-error { background-color: #FEE2E2; color: #B91C1C; border: 1px solid #FCA5A5; }
        .alert-success { background-color: #D1FAE5; color: #065F46; border: 1px solid #6EE7B7; }
        
        @media (max-width: 768px) { 
            .auth-container { flex-direction: column; } 
            .auth-sidebar, .auth-forms { width: 100%; } 
            .auth-sidebar { padding: 40px 30px; text-align: center; align-items: center; }
            .auth-forms { padding: 40px 30px; }
        }
    </style>
</head>
<body>
    <header>
        <div class="container navbar" style="display: flex; justify-content: space-between; align-items: center;">
            <a href="index.php" class="logo">Impulse<span>Tech</span></a>
            <div style="display: flex; gap: 20px;">
                <a href="index.php" style="color: var(--text-main); font-weight: 500;">Home</a>
                <a href="about.php" style="color: var(--text-main); font-weight: 500;">About</a>
                <a href="courses.php" style="color: var(--text-main); font-weight: 500;">Courses</a>
            </div>
        </div>
    </header>

    <div class="auth-wrapper">
        <div class="auth-container">
            <div class="auth-sidebar">
                <h2 id="sidebar-title">New Here?</h2>
                <p id="sidebar-desc">Sign up and discover a great amount of new opportunities to build your tech career.</p>
                <button class="toggle-btn" id="toggle-form-btn" onclick="toggleForm()">Sign Up</button>
            </div>
            
            <div class="auth-forms">
                <?php if($error != ''): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
                <?php if($success != ''): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

                <div class="form-panel active" id="login-form">
                    <h2>Student Sign In</h2>
                    <form method="POST" action="auth.php">
                        <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" placeholder="john@example.com" required></div>
                        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" placeholder="••••••••" required></div>
                        <button type="submit" name="login" class="submit-btn">Login</button>
                    </form>
                </div>

                <div class="form-panel" id="register-form">
                    <h2>Create an Account</h2>
                    <form method="POST" action="auth.php">
                        <div class="form-group"><label>Full Name</label><input type="text" name="name" class="form-control" placeholder="John Doe" required></div>
                        <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" placeholder="john@example.com" required></div>
                        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" placeholder="••••••••" required></div>
                        <button type="submit" name="register" class="submit-btn">Register Now</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let isLogin = true;
        <?php if(isset($_POST['register']) && $error != ''): ?> isLogin = false; <?php endif; ?>

        function updateUI() {
            if(isLogin) {
                document.getElementById('login-form').classList.add('active');
                document.getElementById('register-form').classList.remove('active');
                document.getElementById('sidebar-title').innerText = "New Here?";
                document.getElementById('sidebar-desc').innerText = "Sign up and discover a great amount of new opportunities to build your tech career.";
                document.getElementById('toggle-form-btn').innerText = "Sign Up";
            } else {
                document.getElementById('login-form').classList.remove('active');
                document.getElementById('register-form').classList.add('active');
                document.getElementById('sidebar-title').innerText = "Welcome Back!";
                document.getElementById('sidebar-desc').innerText = "To keep connected with us please login with your personal info.";
                document.getElementById('toggle-form-btn').innerText = "Sign In";
            }
        }
        function toggleForm() { isLogin = !isLogin; updateUI(); }
        updateUI();
    </script>
</body>
</html>