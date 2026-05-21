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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Impulse Tech</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary-dark: #0F172A; --primary-blue: #4338CA; --accent-orange: #F97316; --bg-light: #F8FAFC; --bg-white: #FFFFFF; --text-main: #334155; --text-muted: #64748b; --border-radius: 8px; --transition: all 0.3s ease; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-light); color: var(--text-main); display: flex; flex-direction: column; min-height: 100vh; line-height: 1.6;}
        a { text-decoration: none; color: var(--primary-blue); }
        ul { list-style: none; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .btn { display: inline-block; padding: 10px 24px; border-radius: var(--border-radius); font-weight: 600; cursor: pointer; border: none; text-align: center; }
        .btn-primary { background-color: var(--primary-blue); color: var(--bg-white); }
        header { background-color: var(--bg-white); box-shadow: 0 4px 6px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; height: 80px; }
        .logo { font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: 700; color: var(--primary-dark); }
        .logo span { color: var(--primary-blue); }
        .nav-links { display: flex; gap: 30px; align-items: center; }
        .nav-links a { color: var(--text-main); font-weight: 500; }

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
        .page-header { background-color: var(--primary-dark); color: white; padding: 80px 0; text-align: center; font-family: 'Poppins'; }
        .about-content { background: var(--bg-white); padding: 50px; border-radius: var(--border-radius); box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-top: -40px; margin-bottom: 60px; position: relative; z-index: 10;}
        .about-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center; }
        .about-text h2 { font-family: 'Poppins'; color: var(--primary-dark); margin-bottom: 20px; font-size: 28px; }
        .about-text p { margin-bottom: 15px; color: var(--text-muted); }
        .about-image { background-image: url('assets/images/about_campus.jpg'); background-size: cover; background-position: center; height: 350px; border-radius: var(--border-radius); }
        footer { background-color: var(--primary-dark); color: var(--bg-white); padding: 60px 0 20px 0; margin-top: auto;}
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; margin-bottom: 40px; }
        .footer-col h4 { color: var(--bg-white); margin-bottom: 20px; font-size: 18px; }
        .footer-col ul li { margin-bottom: 10px; }
        .footer-col ul li a { color: #94a3b8; }
        .footer-col ul li a:hover { color: var(--bg-white); }
        .footer-bottom { text-align: center; border-top: 1px solid #334155; padding-top: 20px; color: #94a3b8; font-size: 14px; }
    </style>
</head>
<body>
    <header>
        <div class="container navbar">
            <a href="index.php" class="logo">Impulse<span>Tech</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="courses.php">Courses</a></li>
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

    <section class="page-header">
        <div class="container">
            <h1 style="font-size: 42px; margin-bottom: 10px;">About Impulse Tech</h1>
            <p style="color: #cbd5e1; font-size: 18px; font-family: 'Inter';">Shaping the future of digital education.</p>
        </div>
    </section>

    <main class="container">
        <div class="about-content">
            <div class="about-grid">
                <div class="about-text">
                    <h2>Our Mission</h2>
                    <p>At Impulse Tech Institute, we believe that high-quality technology education should be accessible, practical, and directly tied to industry needs. Founded by passionate software engineers, our goal is to bridge the gap between traditional learning and modern tech careers.</p>
                    <p>Whether you are learning Full-Stack Web Development, Data Science, or UI/UX Design, our curriculum is constantly updated to reflect the latest market trends. We focus heavily on project-based learning, ensuring you graduate with a robust portfolio.</p>
                    <div style="margin-top: 30px;">
                        <a href="courses.php" class="btn btn-primary">View Our Courses</a>
                    </div>
                </div>
                <div class="about-image"></div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container footer-grid">
            <div class="footer-col">
                <a href="index.php" class="logo" style="color: var(--bg-white);">Impulse<span style="color: var(--accent-orange);">Tech</span></a>
                <p style="margin-top: 15px; color: #94a3b8;">Empowering students with practical web development skills.</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="courses.php">All Courses</a></li>
                    <li><a href="contact.php">Contact Support</a></li>
                    <li><a href="auth.php">Student Login</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom"><p>&copy; 2026 Impulse Tech Institute.</p></div>
    </footer>
    <script>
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