<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Handle Profile Picture and Name Update
if (isset($_POST['update_profile'])) {
    $name = trim($_POST['full_name']);
    $stmt = $conn->prepare("UPDATE students SET full_name = ? WHERE id = ?");
    $stmt->bind_param("si", $name, $user_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['user_name'] = htmlspecialchars($name); 
    
    // Check if a file was uploaded
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['profile_pic']['name'];
        $file_tmp = $_FILES['profile_pic']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_exts = array("jpg", "jpeg", "png", "webp");
        if (in_array($file_ext, $allowed_exts)) {
            // Ensure uploads directory exists
            $upload_dir = '../assets/uploads/students/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Unique filename to prevent overwrites
            $new_filename = 'student_' . $user_id . '_' . time() . '.' . $file_ext;
            $target_file = $upload_dir . $new_filename;
            
            if (move_uploaded_file($file_tmp, $target_file)) {
                // Delete old profile picture if exists
                $old_pic_query = $conn->query("SELECT profile_picture FROM students WHERE id = $user_id");
                $old_pic = $old_pic_query->fetch_assoc();
                if ($old_pic && !empty($old_pic['profile_picture'])) {
                    $old_file = $upload_dir . $old_pic['profile_picture'];
                    if (file_exists($old_file)) {
                        @unlink($old_file);
                    }
                }
                
                // Update in DB
                $conn->query("UPDATE students SET profile_picture = '$new_filename' WHERE id = $user_id");
                $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:15px; font-weight:bold;'>Profile updated successfully with picture!</div>";
            } else {
                $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px; font-weight:bold;'>Error uploading profile picture!</div>";
            }
        } else {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px; font-weight:bold;'>Invalid file format! Allowed: JPG, JPEG, PNG, WEBP.</div>";
        }
    } else {
        $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:15px; font-weight:bold;'>Profile name updated successfully!</div>";
    }
}

// Handle Password Update (Secure: bcrypt verify + hash)
if (isset($_POST['update_password'])) {
    $current_pw = $_POST['current_password'];
    $new_pw = $_POST['new_password'];
    
    $stmt = $conn->prepare("SELECT password FROM students WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $check = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($check && password_verify($current_pw, $check['password'])) {
        if (strlen($new_pw) < 6) {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px; font-weight:bold;'>New password must be at least 6 characters!</div>";
        } else {
            $hashed_new = password_hash($new_pw, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("UPDATE students SET password = ? WHERE id = ?");
            $stmt2->bind_param("si", $hashed_new, $user_id);
            $stmt2->execute();
            $stmt2->close();
            $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:15px; font-weight:bold;'>✅ Password updated successfully!</div>";
        }
    } else {
        $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px; font-weight:bold;'>❌ Incorrect current password!</div>";
    }
}

$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Impulse Tech</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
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
            --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            --shadow-md: 0 10px 25px -5px rgba(79, 70, 229, 0.08), 0 8px 10px -6px rgba(79, 70, 229, 0.08);
            --shadow-lg: 0 20px 50px -12px rgba(15, 23, 42, 0.15);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-light); color: var(--text-main); -webkit-font-smoothing: antialiased; }
        a { text-decoration: none; } ul { list-style: none; }
        
        .btn { 
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            cursor: pointer; 
            border: none; 
            text-align: center; 
            font-size: 14.5px;
            font-family: 'Inter';
            background: linear-gradient(135deg, var(--primary-blue) 0%, #4338CA 100%); 
            color: white; 
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
            transition: var(--transition);
            width: 100%;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.3);
        }
        
        .dashboard-container { display: flex; min-height: 100vh; }
        
        /* Sidebar Styling */
        .sidebar { 
            width: 280px; 
            background: linear-gradient(180deg, #0F172A 0%, #1E293B 100%); 
            display: flex; 
            flex-direction: column; 
            position: fixed; 
            height: 100vh; 
            top: 0; 
            left: 0; 
            box-shadow: 4px 0 25px rgba(15, 23, 42, 0.15);
            z-index: 100;
        }
        .sidebar-header { 
            padding: 30px 24px; 
            border-bottom: 1px solid rgba(255, 255, 255, 0.05); 
            text-align: center;
        }
        .logo { font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: 800; color: var(--bg-white); }
        .logo span { color: var(--primary-blue); position: relative; }
        .logo span::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: var(--accent-orange); border-radius: 2px; }
        
        .sidebar-nav { padding: 25px 16px; flex-grow: 1; display: flex; flex-direction: column; gap: 8px; }
        .sidebar-nav li a { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 14px 20px; 
            color: #94A3B8; 
            font-weight: 600; 
            font-size: 14.5px;
            border-radius: 12px; 
            transition: var(--transition);
        }
        .sidebar-nav li a:hover {
            color: #FFFFFF;
            background-color: rgba(255, 255, 255, 0.05);
            transform: translateX(4px);
        }
        .sidebar-nav li a.active { 
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.15) 0%, rgba(79, 70, 229, 0.05) 100%); 
            color: #818CF8; 
            border-left: 4px solid var(--primary-blue);
            transform: none;
        }
        .sidebar-footer { padding: 24px; border-top: 1px solid rgba(255, 255, 255, 0.05); }
        .sidebar-footer a { 
            color: #F87171; 
            background-color: rgba(239, 68, 68, 0.08); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            gap: 8px; 
            padding: 12px; 
            text-align: center; 
            border-radius: 10px; 
            font-weight: 600; 
            font-size: 14px;
            transition: var(--transition);
        }
        .sidebar-footer a:hover {
            background-color: rgba(239, 68, 68, 0.18); 
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.1);
        }
        
        .main-content { flex-grow: 1; margin-left: 280px; padding: 40px 50px; }
        .top-bar { margin-bottom: 35px; border-bottom: 1px solid #e2e8f0; padding-bottom: 20px; }
        .profile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 35px; align-items: start; }
        .profile-card { background-color: var(--bg-white); padding: 35px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); transition: var(--transition); }
        .profile-card:hover { box-shadow: var(--shadow-md); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; font-size: 13.5px; margin-bottom: 8px; color: var(--primary-dark);}
        .form-control { width: 100%; padding: 12px 16px; border: 1.5px solid #cbd5e1; border-radius: var(--border-radius-sm); font-size: 14px; outline: none; transition: var(--transition); }
        .form-control:focus { border-color: var(--primary-blue); box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        
        @media (max-width: 992px) {
            .sidebar { width: 80px; }
            .sidebar-header .logo span, .sidebar-nav li a span, .sidebar-footer a span { display: none; }
            .sidebar-nav li a { justify-content: center; padding: 15px; }
            .sidebar-footer a { padding: 12px; }
            .main-content { margin-left: 80px; padding: 30px; }
            .top-bar { padding: 20px; }
            .profile-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .dashboard-container { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: relative; }
            .sidebar-nav { flex-direction: row; overflow-x: auto; padding: 10px; }
            .sidebar-nav li a { padding: 10px 15px; }
            .sidebar-footer { display: none; }
            .main-content { margin-left: 0; padding: 20px; }
            .top-bar { flex-direction: column; gap: 15px; text-align: center; align-items: center; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="../index.php" class="logo">Impulse<span>Tech</span></a>
            </div>
            <ul class="sidebar-nav">
                <li><a href="../index.php">🏠 <span>← Back to Home</span></a></li>
                <li><a href="student_dash.php">📊 <span>Dashboard</span></a></li>
                <li><a href="student_assignments.php">📝 <span>My Assignments</span></a></li>
                <li><a href="student_profile.php" class="active">👤 <span>My Profile</span></a></li>
                <li><a href="../courses.php">🔍 <span>Browse Courses</span></a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="../auth.php?logout=true">🚪 <span>Logout</span></a>
            </div>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h3 style="font-family: 'Poppins'; color: var(--primary-dark);">Account Settings</h3>
            </div>
            
            <?php echo $message; ?>

            <div class="profile-grid">
                <div class="profile-card">
                    <h3 style="font-family: 'Poppins'; margin-bottom: 20px; font-size: 18px;">Update Profile</h3>
                    <form method="POST" action="student_profile.php" enctype="multipart/form-data">
                        <!-- Premium Profile Image Upload & Preview -->
                        <div class="form-group" style="text-align: center; margin-bottom: 25px; position: relative;">
                            <div style="display: inline-block; position: relative;">
                                <?php if (!empty($user['profile_picture']) && file_exists('../assets/uploads/students/' . $user['profile_picture'])): ?>
                                    <img src="../assets/uploads/students/<?php echo htmlspecialchars($user['profile_picture']); ?>" id="profile-preview" style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-blue); box-shadow: 0 4px 15px rgba(0,0,0,0.1); display: block; margin: 0 auto; transition: all 0.3s ease;">
                                <?php else: ?>
                                    <?php 
                                    // Generate initials
                                    $user_name = $user['full_name'];
                                    $words = explode(" ", $user_name);
                                    $user_initials = strtoupper(substr($words[0], 0, 1));
                                    if (count($words) > 1) {
                                        $user_initials .= strtoupper(substr($words[1], 0, 1));
                                    } else {
                                        $user_initials .= strtoupper(substr($user_name, 0, 1));
                                    }
                                    $user_initials = htmlspecialchars(substr($user_initials, 0, 2));
                                    ?>
                                    <div id="profile-preview-initials" style="width: 110px; height: 110px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 36px; border: 3px solid white; box-shadow: 0 4px 15px rgba(67, 56, 202, 0.2); margin: 0 auto; transition: all 0.3s ease;">
                                        <?php echo $user_initials; ?>
                                    </div>
                                    <img src="" id="profile-preview" style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-blue); box-shadow: 0 4px 15px rgba(0,0,0,0.1); display: none; margin: 0 auto; transition: all 0.3s ease;">
                                <?php endif; ?>
                                <label for="profile_pic" style="position: absolute; bottom: 0; right: 0; background: var(--accent-orange); color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.15); transition: all 0.2s ease;">
                                    📷
                                </label>
                                <input type="file" name="profile_pic" id="profile_pic" accept="image/*" style="display: none;" onchange="previewImage(this)">
                            </div>
                            <p style="font-size: 12px; color: var(--text-muted); margin-top: 10px;">Click the camera icon to upload a profile picture</p>
                        </div>

                        <div class="form-group">
                            <label>Student ID (Read-only)</label>
                            <input type="text" class="form-control" value="STU-00<?php echo htmlspecialchars($user['id']); ?>" readonly style="background:#f8fafc;">
                        </div>
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email (Cannot be changed)</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly style="background:#f8fafc;">
                        </div>
                        <button type="submit" name="update_profile" class="btn">Save Changes</button>
                    </form>
                </div>
                
                <div class="profile-card">
                    <h3 style="font-family: 'Poppins'; margin-bottom: 20px; font-size: 18px;">Change Password</h3>
                    <form method="POST" action="student_profile.php">
                        <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                        <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" required></div>
                        <button type="submit" name="update_password" class="btn" style="background: var(--primary-dark);">Update Password</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var preview = document.getElementById('profile-preview');
                var initials = document.getElementById('profile-preview-initials');
                
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (initials) {
                    initials.style.display = 'none';
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    </script>
</body>
</html>