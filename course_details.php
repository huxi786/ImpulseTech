<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

$is_logged_in = false;
$is_admin = false;
$user_name = '';
$user_pic = '';
$user_initials = '';

if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student') {
    $is_logged_in = true;
    $user_id = $_SESSION['user_id'];
    
    // Fetch fresh user data from DB
    $stmt = $conn->prepare("SELECT full_name, profile_picture FROM students WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($user_res) {
        $user_name = htmlspecialchars($user_res['full_name']);
        
        // Generate initials
        $words = explode(" ", $user_name);
        $user_initials = strtoupper(substr($words[0], 0, 1));
        if (count($words) > 1) {
            $user_initials .= strtoupper(substr($words[1], 0, 1));
        } else {
            $user_initials .= strtoupper(substr($user_name, 0, 1));
        }
        $user_initials = htmlspecialchars(substr($user_initials, 0, 2));
        
        if (!empty($user_res['profile_picture'])) {
            $user_pic = 'assets/uploads/students/' . $user_res['profile_picture'];
        }
    }
} elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $is_admin = true;
    $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');
    $words = explode(" ", $user_name);
    $user_initials = strtoupper(substr($words[0], 0, 1));
    if (count($words) > 1) {
        $user_initials .= strtoupper(substr($words[1], 0, 1));
    } else {
        $user_initials .= strtoupper(substr($user_name, 0, 1));
    }
    $user_initials = htmlspecialchars(substr($user_initials, 0, 2));
} 

// Get the Course ID from the URL safely
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch Course & Instructor info
$query = "SELECT c.*, i.full_name as instructor_name, i.bio as inst_bio 
          FROM courses c 
          LEFT JOIN instructors i ON c.instructor_id = i.id 
          WHERE c.id = $course_id";
$result = $conn->query($query);

// SAFETY CHECK
if (!$result || $result->num_rows === 0) {
    echo "<!DOCTYPE html><html lang='en'><head><title>Course Not Found</title><style>body{font-family:sans-serif; text-align:center; padding-top:100px; background:#f8fafc; color:#334155;} a{color:#4338ca; text-decoration:none; font-weight:bold;}</style></head><body><h2>Course Not Found</h2><p>This course may have been removed or does not exist.</p><br><a href='courses.php'>&larr; Return to Courses</a></body></html>";
    exit();
}

$course = $result->fetch_assoc();

// Fetch Lessons
$lessons = $conn->query("SELECT * FROM lessons WHERE course_id = $course_id ORDER BY sequence_num ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> | Impulse Tech</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --primary-dark: #0F172A; 
            --primary-blue: #4F46E5; 
            --primary-glow: rgba(79, 70, 229, 0.15);
            --accent-orange: #F97316; 
            --bg-light: #F8FAFC; 
            --bg-white: #FFFFFF; 
            --text-main: #334155; 
            --text-muted: #64748B; 
            --border-radius-sm: 8px;
            --border-radius: 16px; 
            --border-radius-lg: 24px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); 
            --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            --shadow-md: 0 10px 25px -5px rgba(79, 70, 229, 0.08), 0 8px 10px -6px rgba(79, 70, 229, 0.08);
            --shadow-lg: 0 20px 50px -12px rgba(15, 23, 42, 0.15);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-light); color: var(--text-main); line-height: 1.6; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden; }
        a { text-decoration: none; color: var(--primary-blue); transition: var(--transition); }
        ul { list-style: none; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
        
        /* Buttons */
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 12px 28px; border-radius: var(--border-radius); font-weight: 600; cursor: pointer; border: none; transition: var(--transition); text-align: center; font-size: 15px; position: relative; overflow: hidden; gap: 8px; }
        .btn-primary { background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); color: var(--bg-white); box-shadow: 0 4px 14px rgba(79, 70, 229, 0.35); }
        .btn-primary::after { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); transition: 0.5s; }
        .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(79, 70, 229, 0.45); }
        .btn-primary:hover::after { left: 100%; }
        
        .btn-accent { 
            background: linear-gradient(135deg, var(--accent-orange) 0%, #FB923C 100%); 
            color: var(--bg-white); 
            box-shadow: 0 4px 14px rgba(249, 115, 22, 0.35); 
            width: 100%; 
            font-size: 16px; 
            padding: 14px; 
            border: none; 
            border-radius: var(--border-radius-sm); 
            cursor: pointer; 
            text-align: center; 
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            transition: var(--transition);
        }
        .btn-accent:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 8px 20px rgba(249, 115, 22, 0.45); 
        }

        /* Header */
        header { background-color: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(226, 232, 240, 0.8); position: sticky; top: 0; z-index: 100; transition: var(--transition); }
        .navbar { display: flex; justify-content: space-between; align-items: center; height: 80px; }
        .logo { font-family: 'Poppins', sans-serif; font-size: 26px; font-weight: 800; color: var(--primary-dark); letter-spacing: -0.5px; display: flex; align-items: center; gap: 4px; }
        .logo span { color: var(--primary-blue); position: relative; }
        .logo span::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: var(--accent-orange); border-radius: 2px; }
        .nav-links { display: flex; gap: 35px; align-items: center; }
        .nav-links a { color: var(--text-main); font-weight: 500; font-size: 15px; position: relative; padding: 6px 0; }
        .nav-links a::after { content: ''; position: absolute; bottom: 0; left: 0; width: 0; height: 2px; background-color: var(--primary-blue); transition: var(--transition); }
        .nav-links a:hover { color: var(--primary-blue); }
        .nav-links a:hover::after { width: 100%; }

        /* Course Header Banner */
        .course-header-banner { 
            background: linear-gradient(135deg, var(--primary-dark) 0%, #1E293B 100%); 
            color: var(--bg-white); 
            padding: 80px 0; 
            position: relative;
            overflow: hidden;
        }
        .course-header-banner::before {
            content: '';
            position: absolute;
            top: -20%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.12) 0%, transparent 70%);
        }
        .course-title { font-family: 'Poppins'; font-size: 42px; font-weight: 800; margin-bottom: 15px; color: var(--bg-white); line-height: 1.2; letter-spacing: -1px; }
        .course-header-banner p { color: #94A3B8; font-size: 16px; font-weight: 500; }
        
        /* Grid Layout */
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 50px; margin-top: 50px; margin-bottom: 80px; }
        
        .main-info h3 { font-size: 24px; font-weight: 700; margin-bottom: 18px; color: var(--primary-dark); font-family: 'Poppins'; }
        .main-info p { font-size: 16px; line-height: 1.8; color: var(--text-main); margin-bottom: 30px; }
        
        /* Curriculum Outline Boxes */
        .outline-box { 
            background-color: var(--bg-white); 
            border: 1px solid rgba(226, 232, 240, 0.8); 
            border-radius: var(--border-radius); 
            padding: 24px; 
            margin-bottom: 16px; 
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }
        .outline-box:hover {
            border-color: rgba(79, 70, 229, 0.2);
            box-shadow: var(--shadow-md);
            transform: translateX(4px);
        }
        .outline-box h4 { font-family: 'Poppins'; font-size: 17px; font-weight: 700; color: var(--primary-dark); margin-bottom: 6px; display: flex; align-items: center; gap: 8px; }
        .outline-box h4::before { content: '✓'; color: var(--primary-blue); font-weight: 900; background-color: rgba(79, 70, 229, 0.08); width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 12px; }
        
        /* Instructor Profile Card */
        .instructor-card { 
            display: flex; 
            gap: 25px; 
            background-color: var(--bg-white); 
            padding: 30px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow-sm); 
            border: 1px solid rgba(226, 232, 240, 0.8);
            margin-top: 30px;
            align-items: center;
        }
        .inst-img { 
            width: 80px; 
            height: 80px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); 
            color: white; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 32px; 
            font-weight: 700; 
            flex-shrink: 0;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25);
        }
        
        /* Sticky Purchase Sidebar Card */
        .pricing-card { 
            background-color: var(--bg-white); 
            padding: 35px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow-lg); 
            border: 1px solid rgba(226, 232, 240, 0.6);
            position: sticky; 
            top: 110px; 
            transition: var(--transition);
        }
        .pricing-card:hover {
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.12);
        }
        .price { 
            font-family: 'Poppins'; 
            font-size: 36px; 
            font-weight: 800; 
            color: var(--primary-dark); 
            margin-bottom: 25px; 
            border-bottom: 1.5px solid rgba(226, 232, 240, 0.8); 
            padding-bottom: 20px;
            letter-spacing: -0.5px;
        }
        .meta-list { list-style: none; margin-bottom: 30px; }
        .meta-list li { display: flex; justify-content: space-between; margin-bottom: 18px; font-size: 15px; font-weight: 500; color: var(--text-main); }
        .meta-list li span { font-weight: 700; color: var(--primary-dark); }
        
        @media (max-width: 991px) {
            .content-grid { grid-template-columns: 1fr; gap: 40px; }
            .pricing-card { position: static; }
        }

        /* User Profile Dropdown Styles */
        .user-profile-dropdown {
            position: relative;
            z-index: 150;
        }
        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(79, 70, 229, 0.05);
            border: 1px solid rgba(79, 70, 229, 0.15);
            padding: 6px 16px 6px 8px;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .profile-trigger:hover {
            background: rgba(79, 70, 229, 0.1);
            border-color: rgba(79, 70, 229, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.1);
        }
        .profile-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-blue);
        }
        .profile-avatar-initials {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.5px;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(79, 70, 229, 0.2);
        }
        .profile-name {
            font-size: 14.5px;
            font-weight: 600;
            color: var(--primary-dark);
        }
        .dropdown-chevron {
            color: var(--text-muted);
            transition: transform 0.3s ease;
        }
        .profile-trigger:hover .dropdown-chevron {
            color: var(--primary-blue);
        }

        .profile-dropdown-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 220px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1);
            padding: 12px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .profile-dropdown-menu.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .dropdown-header {
            padding: 8px 12px 10px 12px;
        }
        .dropdown-user-name {
            font-size: 15px;
            font-weight: 700;
            color: var(--primary-dark);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .dropdown-user-role {
            font-size: 12px;
            color: var(--primary-blue);
            font-weight: 600;
            margin-top: 2px;
        }
        .dropdown-divider {
            border: 0;
            border-top: 1px solid rgba(226, 232, 240, 0.8);
            margin: 8px 0;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            color: var(--text-main) !important;
            font-size: 14.5px;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease;
            text-decoration: none !important;
        }
        .dropdown-item:hover {
            background: rgba(79, 70, 229, 0.05);
            color: var(--primary-blue) !important;
        }
        .dropdown-icon {
            color: var(--text-muted);
            transition: color 0.2s ease;
        }
        .dropdown-item:hover .dropdown-icon {
            color: var(--primary-blue);
        }
        .logout-item {
            color: #ef4444 !important;
        }
        .logout-item:hover {
            background: rgba(239, 68, 68, 0.05);
            color: #ef4444 !important;
        }
        .logout-item:hover .dropdown-icon {
            color: #ef4444;
        }
    </style>
</head>
<body>
    <header id="mainHeader">
        <div class="container navbar">
            <a href="index.php" class="logo">Impulse<span>Tech</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="courses.php" style="color: var(--primary-blue);">Courses</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            
            <?php if ($is_logged_in): ?>
                <div class="user-profile-dropdown">
                    <button class="profile-trigger" id="profileDropdownBtn">
                        <?php if (!empty($user_pic) && file_exists($user_pic)): ?>
                            <img src="<?php echo htmlspecialchars($user_pic); ?>" alt="<?php echo $user_name; ?>" class="profile-avatar">
                        <?php else: ?>
                            <div class="profile-avatar-initials"><?php echo $user_initials; ?></div>
                        <?php endif; ?>
                        <span class="profile-name"><?php echo explode(' ', $user_name)[0]; ?></span>
                        <svg class="dropdown-chevron" viewBox="0 0 24 24" width="16" height="16">
                            <path fill="currentColor" d="M7 10l5 5 5-5H7z"/>
                        </svg>
                    </button>
                    <div class="profile-dropdown-menu" id="profileDropdownMenu">
                        <div class="dropdown-header">
                            <p class="dropdown-user-name"><?php echo $user_name; ?></p>
                            <p class="dropdown-user-role">Student</p>
                        </div>
                        <hr class="dropdown-divider">
                        <a href="student/student_dash.php" class="dropdown-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" width="18" height="18" style="margin-right: 8px;">
                                <path fill="none" stroke="currentColor" stroke-width="2" d="M3 3h7v9H3zm11 0h7v5h-7zm0 9h7v9h-7zm-11 4h7v5H3z"/>
                            </svg>
                            Dashboard
                        </a>
                        <a href="student/student_profile.php" class="dropdown-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" width="18" height="18" style="margin-right: 8px;">
                                <path fill="none" stroke="currentColor" stroke-width="2" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/>
                            </svg>
                            My Profile
                        </a>
                        <hr class="dropdown-divider">
                        <a href="auth.php?logout=true" class="dropdown-item logout-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" width="18" height="18" style="margin-right: 8px;">
                                <path fill="none" stroke="currentColor" stroke-width="2" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m4 16l8-8-8-8m8 8H9"/>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            <?php elseif ($is_admin): ?>
                <div class="user-profile-dropdown">
                    <button class="profile-trigger" id="profileDropdownBtn" style="background: rgba(249, 115, 22, 0.07); border-color: rgba(249, 115, 22, 0.2);">
                        <div class="profile-avatar-initials" style="background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); box-shadow: 0 2px 8px rgba(249,115,22,0.25);"><?php echo $user_initials; ?></div>
                        <span class="profile-name"><?php echo explode(' ', $user_name)[0]; ?></span>
                        <svg class="dropdown-chevron" viewBox="0 0 24 24" width="16" height="16">
                            <path fill="currentColor" d="M7 10l5 5 5-5H7z"/>
                        </svg>
                    </button>
                    <div class="profile-dropdown-menu" id="profileDropdownMenu">
                        <div class="dropdown-header">
                            <p class="dropdown-user-name"><?php echo $user_name; ?></p>
                            <p class="dropdown-user-role" style="color: #F97316;">Administrator</p>
                        </div>
                        <hr class="dropdown-divider">
                        <a href="admin/admin_dash.php" class="dropdown-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" width="18" height="18" style="margin-right: 8px;">
                                <path fill="none" stroke="currentColor" stroke-width="2" d="M3 3h7v9H3zm11 0h7v5h-7zm0 9h7v9h-7zm-11 4h7v5H3z"/>
                            </svg>
                            Admin Panel
                        </a>
                        <hr class="dropdown-divider">
                        <a href="admin/admin_login.php?logout=true" class="dropdown-item logout-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" width="18" height="18" style="margin-right: 8px;">
                                <path fill="none" stroke="currentColor" stroke-width="2" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m4 16l8-8-8-8m8 8H9"/>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="auth.php" class="btn btn-primary">Login / Register</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="course-header-banner">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center; gap: 40px; flex-wrap: wrap;">
            <div style="flex: 1.2; min-width: 280px;">
                <h1 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h1>
                <p>Instructor: <?php echo htmlspecialchars($course['instructor_name'] ?? 'To Be Announced'); ?></p>
            </div>
            <div style="flex: 0.8; min-width: 280px; display: flex; justify-content: md-flex-end; justify-content: center;">
                <?php 
                $course_thumb = $course['thumbnail_path'];
                if (empty($course_thumb) || !file_exists($course_thumb)) {
                    $course_thumb = 'assets/images/courses/default_course.jpg';
                }
                ?>
                <img src="<?php echo htmlspecialchars($course_thumb); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" style="width: 100%; max-width: 380px; height: 210px; object-fit: cover; border-radius: var(--border-radius); border: 4px solid rgba(255, 255, 255, 0.15); box-shadow: var(--shadow-lg); transition: var(--transition);" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
            </div>
        </div>
    </div>

    <div class="container content-grid">
        <div class="main-info">
            <h3>About This Course</h3>
            <p style="color: var(--text-muted);"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
            
            <h3 style="margin-top: 30px; margin-bottom: 15px;">Course Outline</h3>
            <?php 
            if ($lessons && $lessons->num_rows > 0) {
                while ($lesson = $lessons->fetch_assoc()): ?>
                    <div class="outline-box">
                        <h4><?php echo htmlspecialchars($lesson['sequence_num']); ?>. <?php echo htmlspecialchars($lesson['title']); ?></h4>
                        <p style="font-size: 14px; color: var(--text-muted);"><?php echo htmlspecialchars($lesson['summary']); ?></p>
                    </div>
                <?php endwhile; 
            } else {
                echo "<p style='color: var(--text-muted);'>Curriculum is currently being developed.</p>";
            }
            ?>

            <h3 style="margin-top: 30px;">Instructor Profile</h3>
            <div class="instructor-card">
                <div class="inst-img"><?php echo substr($course['instructor_name'] ?? 'T', 0, 1); ?></div>
                <div>
                    <h4 style="font-family: 'Poppins'; font-size: 18px; color: var(--primary-dark);"><?php echo htmlspecialchars($course['instructor_name'] ?? 'To Be Announced'); ?></h4>
                    <p style="color: var(--text-muted); font-size: 14px;"><?php echo htmlspecialchars($course['inst_bio'] ?? 'Bio coming soon.'); ?></p>
                </div>
            </div>
        </div>

        <div>
            <?php if ($is_admin): ?>
                <div class="pricing-card" style="border-top: 4px solid var(--accent-orange);">
                    <h4 style="font-family: 'Poppins'; font-size: 20px; color: var(--primary-dark); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">⚙️ Admin Controls</h4>
                    <p style="font-size: 13.5px; color: var(--text-muted); margin-bottom: 20px; line-height: 1.5;">You are viewing this course with full Administrator privileges.</p>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <a href="admin/admin_courses.php?edit_id=<?php echo $course_id; ?>" class="btn btn-primary" style="width: 100%; justify-content: center; background: linear-gradient(135deg, var(--primary-blue) 0%, #4338CA 100%);">📝 Edit Details</a>
                        <a href="admin/admin_lessons.php" class="btn btn-primary" style="width: 100%; justify-content: center; background: linear-gradient(135deg, #1E293B 0%, #0F172A 100%); border: 1px solid rgba(255,255,255,0.1);">🎥 Manage Lessons</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="pricing-card">
                    <div class="price">PKR <?php echo number_format($course['price']); ?></div>
                    <ul class="meta-list">
                        <li>Duration: <span><?php echo htmlspecialchars($course['duration']); ?></span></li>
                    </ul>
                    <a href="student/checkout.php?course_id=<?php echo $course_id; ?>" class="btn-accent">Enroll Now</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Header scroll behavior
        window.addEventListener('scroll', () => {
            const header = document.getElementById('mainHeader');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // User profile dropdown toggle
        document.addEventListener('DOMContentLoaded', function() {
            const trigger = document.getElementById('profileDropdownBtn');
            const menu = document.getElementById('profileDropdownMenu');
            
            if (trigger && menu) {
                trigger.addEventListener('click', function(e) {
                    e.stopPropagation();
                    menu.classList.toggle('active');
                    const chevron = trigger.querySelector('.dropdown-chevron');
                    if (chevron) {
                        chevron.style.transform = menu.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
                    }
                });
                
                document.addEventListener('click', function(e) {
                    if (!trigger.contains(e.target) && !menu.contains(e.target)) {
                        menu.classList.remove('active');
                        const chevron = trigger.querySelector('.dropdown-chevron');
                        if (chevron) {
                            chevron.style.transform = 'rotate(0deg)';
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>