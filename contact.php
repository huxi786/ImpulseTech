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

$msg = '';
if(isset($_POST['send_msg'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $subject = isset($_POST['subject']) ? mysqli_real_escape_string($conn, $_POST['subject']) : 'General Inquiry';
    $body = mysqli_real_escape_string($conn, $_POST['message']);
    
    $conn->query("INSERT INTO contact_messages (sender_name, email, subject, message_body) VALUES ('$name', '$email', '$subject', '$body')");
    $msg = "
    <div class='success-banner'>
        <div class='success-icon'>
            <svg viewBox='0 0 24 24' width='24' height='24'>
                <path fill='none' stroke='currentColor' stroke-width='3' stroke-linecap='round' stroke-linejoin='round' d='M5 13l4 4L19 7'/>
            </svg>
        </div>
        <div class='success-content'>
            <h4>Message Transmitted!</h4>
            <p>Your inquiry regarding <strong>" . htmlspecialchars($subject) . "</strong> has been logged. We will contact you soon.</p>
        </div>
    </div>";
}
?> 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Impulse Tech</title>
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
            filter: blur(120px);
            z-index: 1;
            pointer-events: none;
            opacity: 0.7;
        }
        .blob-1 {
            top: -10%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.14) 0%, rgba(79, 70, 229, 0) 70%);
            animation: drift 15s ease-in-out infinite alternate;
        }
        .blob-2 {
            top: 50%;
            right: -15%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(249, 115, 22, 0.09) 0%, rgba(249, 115, 22, 0) 70%);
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

        /* Entrance Animations */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .delay-1 { animation-delay: 0.1s; opacity: 0; }
        .delay-2 { animation-delay: 0.2s; opacity: 0; }
        .delay-3 { animation-delay: 0.3s; opacity: 0; }

        /* Buttons */
        .btn { 
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            padding: 14px 28px; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            cursor: pointer; 
            border: none; 
            transition: var(--transition); 
            text-align: center; 
            font-size: 15px; 
            position: relative; 
            overflow: hidden; 
            gap: 8px; 
            z-index: 2; 
        }
        .btn-primary { 
            background: linear-gradient(135deg, var(--primary-blue) 0%, #4338CA 100%); 
            color: white; 
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2); 
        }
        .btn-primary:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.3); 
            background: linear-gradient(135deg, #4338CA 0%, var(--primary-blue) 100%);
        }

        /* Sticky Header */
        header { 
            background-color: rgba(255, 255, 255, 0.8); 
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            position: sticky; 
            top: 0; 
            z-index: 100; 
            transition: var(--transition); 
        }
        header.scrolled { 
            background-color: rgba(255, 255, 255, 0.95); 
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); 
        }
        .navbar { display: flex; justify-content: space-between; align-items: center; height: 80px; }
        .logo { font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: 800; color: var(--primary-dark); letter-spacing: -0.5px; }
        .logo span { color: var(--primary-blue); position: relative; }
        .logo span::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: var(--accent-orange); border-radius: 2px; }
        .nav-links { display: flex; gap: 35px; }
        .nav-links a { color: var(--text-main); font-weight: 600; font-size: 15px; }
        .nav-links a:hover { color: var(--primary-blue); }

        /* Page Header Title */
        .page-header { 
            padding: 80px 0 40px 0; 
            text-align: center; 
            position: relative;
            z-index: 2;
        }
        .page-header h1 { 
            font-size: 42px; 
            font-weight: 800; 
            letter-spacing: -1px; 
            background: linear-gradient(135deg, var(--primary-dark) 30%, var(--primary-blue) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 12px;
            font-family: 'Poppins';
        }
        .page-header p { 
            font-size: 17px; 
            color: var(--text-muted); 
            max-width: 500px;
            margin: 0 auto;
            font-weight: 500;
        }

        /* Content Layout */
        .contact-wrapper { 
            display: grid; 
            grid-template-columns: 1fr 1.1fr; 
            gap: 48px; 
            margin: 20px 0 80px 0; 
            position: relative;
            z-index: 2;
            align-items: start; 
        }

        /* Glass Cards Styling */
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(25px) saturate(180%);
            -webkit-backdrop-filter: blur(25px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: var(--border-radius);
            padding: 40px;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }
        .glass-card:hover {
            transform: translateY(-4px);
            border-color: rgba(79, 70, 229, 0.2);
            box-shadow: var(--shadow-md);
        }

        /* Info items list */
        .contact-info-list {
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin-bottom: 35px;
        }
        .info-item-card {
            display: flex;
            align-items: center;
            gap: 20px;
            background: rgba(255, 255, 255, 0.65);
            border: 1px solid rgba(226, 232, 240, 0.6);
            padding: 20px 24px;
            border-radius: 14px;
            transition: var(--transition);
        }
        .info-item-card:hover {
            transform: scale(1.02);
            background: var(--bg-white);
            border-color: rgba(79, 70, 229, 0.15);
            box-shadow: var(--shadow-sm);
        }
        .icon-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.15);
        }
        .icon-location { background: linear-gradient(135deg, #4F46E5 0%, #3B82F6 100%); }
        .icon-phone { background: linear-gradient(135deg, #10B981 0%, #059669 100%); }
        .icon-email { background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); }

        .info-details h5 {
            font-size: 13.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 2px;
            font-weight: 700;
        }
        .info-details p {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-dark);
        }

        /* Map Embed Card */
        .map-card-wrapper {
            border-radius: var(--border-radius-sm);
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: var(--shadow-sm);
            height: 230px;
        }
        .map-card-wrapper iframe {
            width: 100%;
            height: 100%;
            border: none;
            filter: grayscale(0.2) contrast(1.05);
            transition: var(--transition);
        }
        .map-card-wrapper:hover iframe {
            filter: none;
        }

        /* High Fidelity Premium Form */
        .form-title-group {
            margin-bottom: 30px;
        }
        .form-title-group h3 {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-dark);
        }
        .form-title-group p {
            font-size: 14.5px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .form-group-custom {
            position: relative;
            margin-bottom: 24px;
        }
        .form-control-custom {
            width: 100%;
            padding: 15px 18px;
            background: rgba(248, 250, 252, 0.6);
            border: 1.5px solid rgba(226, 232, 240, 0.8);
            border-radius: var(--border-radius-sm);
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 500;
            color: var(--primary-dark);
            outline: none;
            transition: var(--transition);
        }
        .form-control-custom::placeholder {
            color: #94A3B8;
        }
        .form-control-custom:focus {
            background: var(--bg-white);
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }
        textarea.form-control-custom {
            min-height: 140px;
            resize: vertical;
        }

        /* Custom Dropdown Select */
        .select-wrapper {
            position: relative;
        }
        .select-wrapper::after {
            content: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748B' stroke-width='2.5'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            pointer-events: none;
            transition: var(--transition);
        }
        .form-control-custom.custom-select {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 48px;
            cursor: pointer;
        }
        .select-wrapper:focus-within::after {
            transform: translateY(-50%) rotate(180deg);
        }

        /* Success Banner Glassmorphic */
        .success-banner {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            background: rgba(16, 185, 129, 0.08);
            border: 1px solid rgba(16, 185, 129, 0.2);
            padding: 20px 24px;
            border-radius: var(--border-radius-sm);
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.05);
            animation: scaleIn 0.4s ease-out forwards;
        }
        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .success-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: #10B981;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
        }
        .success-content h4 {
            color: #047857;
            font-size: 15.5px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        .success-content p {
            color: #065F46;
            font-size: 14px;
            font-weight: 500;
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
            transition: var(--transition);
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

        /* Footer */
        footer { 
            background-color: var(--primary-dark); 
            color: var(--bg-white); 
            padding: 80px 0 30px 0; 
            margin-top: auto;
            position: relative;
            z-index: 2;
        }
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; margin-bottom: 40px; }
        .footer-col h4 { color: var(--bg-white); margin-bottom: 25px; font-size: 18px; font-weight: 700; font-family: 'Poppins'; }
        .footer-col ul li { margin-bottom: 12px; }
        .footer-col ul li a { color: #94a3b8; font-weight: 500; }
        .footer-col ul li a:hover { color: var(--bg-white); }
        .footer-bottom { text-align: center; border-top: 1px solid #1E293B; padding-top: 30px; color: #94a3b8; font-size: 14.5px; font-weight: 500; }

        @media (max-width: 992px) {
            .contact-wrapper { grid-template-columns: 1fr; gap: 40px; }
            .page-header h1 { font-size: 36px; }
        }
        @media (max-width: 768px) {
            .navbar { height: 70px; }
            .nav-links { display: none; } /* Could construct a mobile drawer if requested */
            .page-header { padding: 50px 0 20px 0; }
            .page-header h1 { font-size: 32px; }
            .glass-card { padding: 30px 20px; }
        }
    </style>
</head>
<body>
    <!-- Glow Background Elements -->
    <div class="glow-blob blob-1"></div>
    <div class="glow-blob blob-2"></div>
    <div class="tech-grid-overlay"></div>

    <header id="mainHeader">
        <div class="container navbar">
            <a href="index.php" class="logo">Impulse<span>Tech</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="courses.php">Courses</a></li>
                <li><a href="contact.php" style="color: var(--primary-blue);">Contact</a></li>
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
                            <p class="dropdown-user-role">Student Portal</p>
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

    <section class="page-header animate-fade-in">
        <h1>Get in Touch</h1>
        <p>Have questions about our academic programs or need student support? Send us a direct transmission.</p>
    </section>

    <main class="container">
        <div class="contact-wrapper">
            <!-- Left Info Panel -->
            <div class="glass-card animate-fade-in delay-1">
                <h3 style="font-family: 'Poppins'; margin-bottom: 25px; font-size: 22px; font-weight: 800; color: var(--primary-dark);">Contact Information</h3>
                
                <div class="contact-info-list">
                    <!-- Location -->
                    <div class="info-item-card">
                        <div class="icon-circle icon-location">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="info-details">
                            <h5>Main Campus</h5>
                            <p>University Plaza, Tech Building 01</p>
                        </div>
                    </div>

                    <!-- Phone -->
                    <div class="info-item-card">
                        <div class="icon-circle icon-phone">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <div class="info-details">
                            <h5>Call Inquiries</h5>
                            <p>+1 (234) 567-890</p>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="info-item-card">
                        <div class="icon-circle icon-email">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="info-details">
                            <h5>Email Address</h5>
                            <p>support@impulsetech.edu</p>
                        </div>
                    </div>
                </div>

                <!-- Google Maps Glass Frame -->
                <div class="map-card-wrapper">
                    <iframe 
                        src="https://maps.google.com/maps?q=Lahore,%20Pakistan&t=&z=15&ie=UTF8&iwloc=&output=embed" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
            
            <!-- Right Form Panel -->
            <div class="glass-card animate-fade-in delay-2">
                <div class="form-title-group">
                    <h3>Send us a Message</h3>
                    <p>Expect a comprehensive response within 24 hours.</p>
                </div>

                <?php echo $msg; ?>

                <form method="POST" style="position: relative; z-index: 3;">
                    <div class="form-group-custom">
                        <input type="text" name="name" class="form-control-custom" placeholder="Full Name" required>
                    </div>
                    <div class="form-group-custom">
                        <input type="email" name="email" class="form-control-custom" placeholder="Email Address" required>
                    </div>
                    <div class="form-group-custom select-wrapper">
                        <select name="subject" class="form-control-custom custom-select" required>
                            <option value="" disabled selected>Select Inquiry Subject</option>
                            <option value="General Inquiry">General Inquiry</option>
                            <option value="Admissions Query">Admissions Query</option>
                            <option value="Technical Support">Technical Support</option>
                            <option value="Feedback & Reviews">Feedback & Reviews</option>
                            <option value="Business Partnership">Business Partnership</option>
                        </select>
                    </div>
                    <div class="form-group-custom">
                        <textarea name="message" class="form-control-custom" placeholder="Your Message Content..." required></textarea>
                    </div>
                    <button type="submit" name="send_msg" class="btn btn-primary" style="width: 100%; height: 52px; font-weight: 700;">Transmit Message &rarr;</button>
                </form>
            </div>
        </div>
    </main>

    <footer>
        <div class="container footer-grid animate-fade-in delay-3">
            <div class="footer-col">
                <a href="index.php" class="logo" style="color: var(--bg-white);">Impulse<span style="color: var(--accent-orange);">Tech</span></a>
                <p style="margin-top: 20px; color: #94a3b8; font-weight: 500; font-size: 15px;">Empowering prospective students with state-of-the-art web development and coding methodologies.</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="courses.php">All Programs</a></li>
                    <li><a href="contact.php">Contact Support</a></li>
                    <li><a href="auth.php">Student Portal</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Impulse Tech Institute. Admin Panel: <a href="admin/admin_login.php" style="color:#94a3b8; text-decoration:underline;">Secure Portal</a></p>
        </div>
    </footer>

    <script>
        // Header scroll behavior
        window.addEventListener('scroll', () => {
            const header = document.getElementById('mainHeader');
            if (header) {
                if (window.scrollY > 50) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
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