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

// 1. Get Instructor ID from URL
$inst_id = isset($_GET['id']) ? intval($_GET['id']) : 1;

// 2. Fetch Instructor Details with prepared statement
$stmt = $conn->prepare("SELECT * FROM instructors WHERE id = ?");
$stmt->bind_param("i", $inst_id);
$stmt->execute();
$inst_res = $stmt->get_result();
$inst = $inst_res->fetch_assoc();
$stmt->close();

if (!$inst) {
    header("Location: courses.php");
    exit();
}

// 3. Fetch Courses with prepared statement
$stmt = $conn->prepare("SELECT * FROM courses WHERE instructor_id = ?");
$stmt->bind_param("i", $inst_id);
$stmt->execute();
$courses_query = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($inst['full_name']); ?> | Impulse Tech</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary-dark: #0F172A; --primary-blue: #4338CA; --accent-orange: #F97316; --bg-light: #F8FAFC; --bg-white: #FFFFFF; --text-main: #334155; --text-muted: #64748b; --border-radius: 8px; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-light); color: var(--text-main); line-height: 1.6; }
        a { text-decoration: none; color: var(--primary-blue); }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .btn-primary { background-color: var(--primary-blue); color: var(--bg-white); padding: 10px 24px; border-radius: var(--border-radius); font-weight: 600; }
        header { background-color: var(--bg-white); box-shadow: 0 4px 6px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; height: 80px; }
        .logo { font-family: 'Poppins'; font-size: 24px; font-weight: 700; color: var(--primary-dark); }
        .logo span { color: var(--primary-blue); }
        .instructor-header { background-color: var(--primary-dark); color: var(--bg-white); padding: 60px 0; }
        .instructor-profile-main { display: flex; gap: 30px; align-items: center; }
        .inst-avatar { width: 120px; height: 120px; border-radius: 50%; background-color: var(--primary-blue); color: white; display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: 700; border: 4px solid var(--bg-white); background-size: cover; background-position: center; }
        .section-title { font-family: 'Poppins'; font-size: 24px; color: var(--primary-dark); margin: 40px 0 20px 0; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
        .bio-box { background-color: var(--bg-white); padding: 30px; border-radius: var(--border-radius); box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .courses-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin-bottom: 60px; }
        .course-card { background-color: var(--bg-white); border-radius: var(--border-radius); overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); display: flex; flex-direction: column; }
        .course-img { height: 180px; background-color: #e2e8f0; background-size: cover; background-position: center; }
        .course-content { padding: 20px; flex-grow: 1; }
        .course-title { font-size: 18px; margin-bottom: 10px; font-family: 'Poppins'; color: var(--primary-dark); }
        .course-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0; padding: 15px 20px; background-color: #f8fafc; }
        
        header { background-color: var(--bg-white); box-shadow: 0 4px 6px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; transition: all 0.3s ease; }
        header.scrolled { background-color: rgba(255, 255, 255, 0.95); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05); }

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
            <ul class="nav-links" style="display: flex; gap: 30px; list-style: none;">
                <li><a href="index.php" style="color: var(--text-main); font-weight: 500;">Home</a></li>
                <li><a href="about.php" style="color: var(--text-main); font-weight: 500;">About</a></li>
                <li><a href="courses.php" style="color: var(--text-main); font-weight: 500;">Courses</a></li>
                <li><a href="contact.php" style="color: var(--text-main); font-weight: 500;">Contact</a></li>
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
                <a href="auth.php" class="btn-primary">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="instructor-header">
        <div class="container instructor-profile-main">
            <div class="inst-avatar" style="background-image: url('<?php echo htmlspecialchars($inst['image_path']); ?>');"></div>
            <div class="inst-info">
                <h1><?php echo htmlspecialchars($inst['full_name']); ?></h1>
                <h3><?php echo htmlspecialchars($inst['title']); ?></h3>
            </div>
        </div>
    </div>

    <main class="container">
        <h2 class="section-title">About Me</h2>
        <div class="bio-box">
            <p style="color: var(--text-muted);"><?php echo nl2br(htmlspecialchars($inst['bio'])); ?></p>
        </div>

        <h2 class="section-title">Courses by <?php echo htmlspecialchars($inst['full_name']); ?></h2>
        <div class="courses-grid">
            <?php 
            if ($courses_query && $courses_query->num_rows > 0) {
                while ($c = $courses_query->fetch_assoc()): ?>
                <div class="course-card">
                    <div class="course-img" style="background-image: url('<?php echo htmlspecialchars($c['thumbnail_path']); ?>');"></div>
                    <div class="course-content">
                        <h3 class="course-title"><?php echo htmlspecialchars($c['title']); ?></h3>
                    </div>
                    <div class="course-footer">
                        <span style="font-weight: 700; color: var(--primary-dark); font-size: 18px;">PKR <?php echo number_format($c['price']); ?></span>
                        <a href="course_details.php?id=<?php echo $c['id']; ?>" class="btn-primary" style="padding: 8px 16px;">View Course</a>
                    </div>
                </div>
                <?php endwhile; 
            } else {
                echo "<p>This instructor has no active courses yet.</p>";
            }
            ?>
        </div>
    </main>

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