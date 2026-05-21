<?php
// courses.php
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

$query = "SELECT c.*, i.full_name as instructor_name, i.title as instructor_title, i.id as instructor_id 
          FROM courses c 
          LEFT JOIN instructors i ON c.instructor_id = i.id 
          ORDER BY c.id DESC";
$courses = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Tech Programs | Impulse Tech</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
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
            --transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1); 
            --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            --shadow-md: 0 10px 30px -5px rgba(79, 70, 229, 0.12), 0 8px 12px -6px rgba(79, 70, 229, 0.08);
            --shadow-lg: 0 25px 60px -15px rgba(15, 23, 42, 0.18);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-light); 
            color: var(--text-main); 
            line-height: 1.6; 
            overflow-x: hidden; 
            position: relative; 
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        h1, h2, h3, h4 { font-family: 'Poppins', sans-serif; color: var(--primary-dark); font-weight: 700; }
        a { text-decoration: none; color: var(--primary-blue); transition: var(--transition); }
        ul { list-style: none; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; position: relative; z-index: 2; }
        
        /* Background Glow Blobs */
        .glow-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            z-index: 1;
            pointer-events: none;
            opacity: 0.8;
        }
        .blob-1 {
            top: -10%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.12) 0%, rgba(79, 70, 229, 0) 70%);
            animation: drift 15s ease-in-out infinite alternate;
        }
        .blob-2 {
            top: 40%;
            right: -15%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(249, 115, 22, 0.08) 0%, rgba(249, 115, 22, 0) 70%);
            animation: drift 20s ease-in-out infinite alternate-reverse;
        }
        
        @keyframes drift {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(60px, -40px) scale(1.15); }
            100% { transform: translate(-30px, 50px) scale(0.9); }
        }

        /* Tech Grid Overlay */
        .tech-grid-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(79, 70, 229, 0.015) 1px, transparent 1px),
                linear-gradient(90deg, rgba(79, 70, 229, 0.015) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: 1;
            pointer-events: none;
        }

        /* Animations */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.96); }
            to { opacity: 1; transform: scale(1); }
        }

        /* Buttons */
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 12px 28px; border-radius: var(--border-radius); font-weight: 600; cursor: pointer; border: none; transition: var(--transition); text-align: center; font-size: 15px; position: relative; overflow: hidden; gap: 8px; z-index: 2; }
        .btn-primary { background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); color: var(--bg-white); box-shadow: 0 4px 14px rgba(79, 70, 229, 0.3); }
        .btn-primary::after { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); transition: 0.6s; }
        .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(79, 70, 229, 0.45); }
        .btn-primary:hover::after { left: 100%; }

        /* Header */
        header { background-color: rgba(255, 255, 255, 0.7); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border-bottom: 1px solid rgba(226, 232, 240, 0.6); position: sticky; top: 0; z-index: 100; transition: var(--transition); }
        header.scrolled { background-color: rgba(255, 255, 255, 0.9); box-shadow: var(--shadow-sm); }
        .navbar { display: flex; justify-content: space-between; align-items: center; height: 85px; }
        .logo { font-family: 'Poppins', sans-serif; font-size: 26px; font-weight: 800; color: var(--primary-dark); letter-spacing: -0.5px; display: flex; align-items: center; gap: 4px; }
        .logo span { color: var(--primary-blue); position: relative; }
        .logo span::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: var(--accent-orange); border-radius: 2px; }
        .nav-links { display: flex; gap: 40px; align-items: center; }
        .nav-links a { color: var(--text-main); font-weight: 600; font-size: 15px; position: relative; padding: 6px 0; }
        .nav-links a::after { content: ''; position: absolute; bottom: 0; left: 0; width: 0; height: 2.5px; background-color: var(--primary-blue); border-radius: 5px; transition: var(--transition); }
        .nav-links a:hover { color: var(--primary-blue); }
        .nav-links a:hover::after { width: 100%; }

        /* Page Hero Header */
        .page-hero { 
            background: linear-gradient(135deg, var(--primary-dark) 0%, #1E293B 100%); 
            color: white; 
            padding: 80px 0; 
            text-align: center; 
            position: relative; 
            overflow: hidden; 
            z-index: 2;
        }
        .page-hero::after { 
            content: ''; 
            position: absolute; 
            bottom: 0; 
            left: 0; 
            width: 100%; 
            height: 4px; 
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-orange)); 
        }
        .page-hero h1 { 
            font-size: 46px; 
            font-weight: 800; 
            margin-bottom: 15px; 
            letter-spacing: -1px;
            background: linear-gradient(135deg, #FFFFFF 0%, #E2E8F0 100%); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent;
            animation: fadeInUp 0.7s ease-out;
        }
        .page-hero p { 
            font-size: 18px; 
            color: #94A3B8; 
            max-width: 600px; 
            margin: 0 auto; 
            font-weight: 500;
            animation: fadeInUp 0.9s ease-out;
        }

        /* Filter System */
        .filter-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 50px;
            margin-bottom: 40px;
            flex-wrap: wrap;
            animation: fadeInUp 1.1s ease-out both;
        }
        .filter-btn {
            background-color: var(--bg-white);
            color: var(--text-main);
            border: 1px solid rgba(226, 232, 240, 0.8);
            padding: 10px 22px;
            border-radius: 50px;
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }
        .filter-btn:hover {
            border-color: var(--primary-blue);
            color: var(--primary-blue);
            transform: translateY(-2px);
        }
        .filter-btn.active {
            background: var(--primary-blue);
            color: var(--bg-white);
            border-color: var(--primary-blue);
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.25);
        }

        /* 3-Column Courses Grid */
        .courses-grid { 
            display: grid; 
            grid-template-columns: repeat(3, 1fr); 
            gap: 35px; 
            margin-bottom: 80px; 
            animation: scaleIn 0.8s ease-in-out both;
            flex-grow: 1;
        }

        /* Premium Course Cards */
        .course-card { 
            background-color: var(--bg-white); 
            border-radius: var(--border-radius); 
            overflow: hidden; 
            box-shadow: var(--shadow-sm); 
            display: flex; 
            flex-direction: column; 
            transition: var(--transition); 
            border: 1px solid rgba(226, 232, 240, 0.8); 
            position: relative;
        }
        .course-card:hover { 
            transform: translateY(-12px); 
            box-shadow: var(--shadow-md); 
            border-color: rgba(79, 70, 229, 0.25); 
        }
        
        .course-img { 
            height: 220px; 
            background-size: cover; 
            background-position: center; 
            background-color: #cbd5e1; 
            position: relative; 
            overflow: hidden; 
            transition: var(--transition); 
        }
        .course-card:hover .course-img { 
            transform: scale(1.04); 
        }
        .course-img::before { 
            content: ''; 
            position: absolute; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: linear-gradient(to bottom, transparent 50%, rgba(15, 23, 42, 0.55)); 
            z-index: 1; 
        }
        
        .course-content { 
            padding: 28px; 
            flex-grow: 1; 
            display: flex; 
            flex-direction: column; 
            position: relative; 
            z-index: 2; 
        }
        .course-category { 
            font-size: 11px; 
            color: var(--primary-blue); 
            font-weight: 700; 
            margin-bottom: 12px; 
            text-transform: uppercase; 
            letter-spacing: 1.5px; 
            background-color: rgba(79, 70, 229, 0.08); 
            padding: 5px 12px; 
            border-radius: 50px; 
            width: fit-content; 
            border: 1px solid rgba(79, 70, 229, 0.1); 
        }
        .course-title { 
            font-size: 20px; 
            margin-bottom: 12px; 
            font-weight: 700; 
            line-height: 1.4; 
            transition: var(--transition); 
            color: var(--primary-dark); 
        }
        .course-card:hover .course-title { 
            color: var(--primary-blue); 
        }
        .course-meta { 
            display: flex; 
            align-items: center; 
            gap: 15px; 
            font-size: 13.5px; 
            color: var(--text-muted); 
            margin-bottom: 22px; 
            font-weight: 500; 
        }
        
        .card-instructor { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            margin-top: auto; 
            padding-top: 18px; 
            border-top: 1px solid rgba(226, 232, 240, 0.8); 
        }
        .card-instructor-img { 
            width: 36px; 
            height: 36px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); 
            color: white; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 13px; 
            font-weight: 700; 
            box-shadow: 0 3px 8px rgba(79, 70, 229, 0.2); 
        }
        .card-instructor-info { 
            display: flex; 
            flex-direction: column; 
        }
        .card-instructor-info a { 
            font-size: 14px; 
            font-weight: 700; 
            color: var(--text-main); 
        }
        .card-instructor-info a:hover { 
            color: var(--primary-blue); 
        }
        .card-instructor-info span { 
            font-size: 11px; 
            color: var(--text-muted); 
        }
        
        .course-footer { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-top: 1px solid rgba(226, 232, 240, 0.8); 
            padding: 18px 28px; 
            background-color: #FCFDFE; 
        }
        .price { 
            font-size: 20px; 
            font-weight: 800; 
            color: var(--primary-dark); 
            font-family: 'Poppins'; 
            background: linear-gradient(135deg, var(--primary-dark) 0%, #475569 100%); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
        }
        
        /* Footer */
        footer { 
            background: linear-gradient(180deg, var(--primary-dark) 0%, #020617 100%); 
            color: #94A3B8; 
            padding: 80px 0 35px 0; 
            border-top: 1px solid #1E293B; 
            position: relative; 
            z-index: 3; 
            margin-top: auto;
        }
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 50px; margin-bottom: 50px; }
        .footer-col h4 { color: var(--bg-white); margin-bottom: 22px; font-size: 18px; font-weight: 600; position: relative; }
        .footer-col h4::after { content: ''; display: block; width: 35px; height: 3px; background: var(--primary-blue); margin-top: 8px; border-radius: 5px; }
        .footer-col p { line-height: 1.8; font-size: 14.5px; }
        .footer-col ul li { margin-bottom: 12px; }
        .footer-col ul li a { color: #94A3B8; font-size: 14.5px; font-weight: 500; transition: var(--transition); display: inline-block; }
        .footer-col ul li a:hover { color: var(--bg-white); transform: translateX(6px); }
        .footer-bottom { text-align: center; border-top: 1px solid #1E293B; padding-top: 30px; font-size: 14px; font-weight: 500; }
        
        /* Responsive adjustments */
        @media (max-width: 1024px) {
            .courses-grid { grid-template-columns: repeat(2, 1fr); gap: 30px; }
            .page-hero h1 { font-size: 38px; }
        }
        @media (max-width: 768px) {
            .courses-grid { grid-template-columns: 1fr; gap: 30px; }
            .navbar { height: 75px; }
            .logo { font-size: 22px; }
            .nav-links { display: none; } /* Simplified mobile view */
            .page-hero { padding: 60px 0; }
            .page-hero h1 { font-size: 32px; }
            .page-hero p { font-size: 15px; }
            .filter-container { margin-top: 35px; gap: 8px; }
            .filter-btn { padding: 8px 16px; font-size: 13px; }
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
    <div class="tech-grid-overlay"></div>
    <div class="glow-blob blob-1"></div>
    <div class="glow-blob blob-2"></div>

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

    <section class="page-hero">
        <div class="container">
            <h1>Premium Engineering Tracks</h1>
            <p>Elevate your technical proficiency with comprehensive modules built on real-world tech stacks.</p>
        </div>
    </section>

    <main class="container">
        <!-- Interactive Capsule Filter Buttons -->
        <div class="filter-container">
            <button class="filter-btn active" onclick="filterCourses('All')">All Specialities</button>
            <button class="filter-btn" onclick="filterCourses('Web Development')">Web Dev</button>
            <button class="filter-btn" onclick="filterCourses('Programming')">Programming</button>
            <button class="filter-btn" onclick="filterCourses('UI/UX Design')">UI/UX Design</button>
            <button class="filter-btn" onclick="filterCourses('Database')">Database Systems</button>
        </div>

        <div class="courses-grid" id="coursesGrid">
            <?php 
            if ($courses && $courses->num_rows > 0) {
                while ($row = $courses->fetch_assoc()) {
                    // Safety check for thumbnail
                    $course_thumb = $row['thumbnail_path'];
                    if (empty($course_thumb) || !file_exists($course_thumb)) {
                        $course_thumb = 'assets/images/courses/default_course.jpg';
                    }
                    ?>
                    <!-- Course Card with dynamic category attributes for live vanilla filtering -->
                    <div class="course-card" data-category="<?php echo htmlspecialchars($row['category']); ?>">
                        <div class="course-img" style="background-image: url('<?php echo htmlspecialchars($course_thumb); ?>');"></div>
                        <div class="course-content">
                            <div class="course-category"><?php echo htmlspecialchars($row['category']); ?></div>
                            <h3 class="course-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                            <div class="course-meta">
                                <span>⏱ <?php echo htmlspecialchars($row['duration']); ?></span>
                                <span>⭐ 4.9 (Vetted)</span>
                            </div>
                            <div class="card-instructor">
                                <div class="card-instructor-img"><?php echo strtoupper(substr($row['instructor_name'] ?? 'T', 0, 1)); ?></div>
                                <div class="card-instructor-info">
                                    <a href="instructor.php?id=<?php echo $row['instructor_id']; ?>"><?php echo htmlspecialchars($row['instructor_name'] ?? 'To Be Announced'); ?></a>
                                    <span><?php echo htmlspecialchars($row['instructor_title'] ?? 'Elite Instructor'); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="course-footer">
                            <?php if ($is_admin): ?>
                                <a href="admin/admin_courses.php?edit_id=<?php echo $row['id']; ?>" class="btn btn-primary" style="width: 100%; justify-content: center; background: linear-gradient(135deg, var(--accent-orange) 0%, #EA580C 100%); box-shadow: 0 4px 12px rgba(249, 115, 22, 0.2); padding: 10px 20px; font-size: 13.5px; border-radius: var(--border-radius-sm);">⚙️ Manage Course</a>
                            <?php else: ?>
                                <span class="price">PKR <?php echo number_format($row['price']); ?></span>
                                <a href="course_details.php?id=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding: 10px 20px; font-size: 13.5px; border-radius: var(--border-radius-sm);">View Details</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php 
                } 
            } else {
                ?>
                <p style="grid-column: 1 / -1; text-align: center; color: var(--text-muted); font-size: 18px; padding: 60px 0;">No active courses listed in the catalog currently.</p>
                <?php
            }
            ?>
        </div>
    </main>

    <footer>
        <div class="container footer-grid">
            <div class="footer-col">
                <a href="index.php" class="logo" style="color: var(--bg-white);">Impulse<span style="color: var(--accent-orange);">Tech</span></a>
                <p style="margin-top: 15px; color: #94a3b8; max-width: 320px;">Empowering ambitious students with world-class engineering curriculum, professional code reviews, and enterprise readiness.</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="courses.php">All Courses</a></li>
                    <li><a href="contact.php">Contact Support</a></li>
                    <li><a href="auth.php">Student Portal</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Connect with Us</h4>
                <p style="color: #94a3b8; margin-bottom: 15px;">Email: admissions@impulsetech.edu</p>
                <p style="color: #94a3b8;">Phone: +92 (300) 123-4567</p>
            </div>
        </div>
        <div class="footer-bottom"><p>&copy; 2026 Impulse Tech Institute. Crafted with Extreme Premium Aesthetics.</p></div>
    </footer>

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

        // Elite vanilla javascript filtering logic
        function filterCourses(category) {
            // Update active filter button
            const buttons = document.querySelectorAll('.filter-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            if(event) {
                event.target.classList.add('active');
            }

            const cards = document.querySelectorAll('.course-card');
            cards.forEach(card => {
                const cardCategory = card.getAttribute('data-category');
                
                // Reset card display styles with premium transition timings
                card.style.transition = 'all 0.4s cubic-bezier(0.16, 1, 0.3, 1)';
                
                if (category === 'All' || cardCategory === category) {
                    card.style.display = 'flex';
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'scale(1)';
                    }, 50);
                } else {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        card.style.display = 'none';
                    }, 400);
                }
            });
        }
    </script>
</body>
</html>