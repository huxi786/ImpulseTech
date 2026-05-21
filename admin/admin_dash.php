<?php
session_start();
include '../db_connect.php'; 

// Security Check: Redirects to the new secure admin login
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

// Fetch Real Statistics from NEW tables
$student_count = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$course_count = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$lesson_count = $conn->query("SELECT COUNT(*) as count FROM lessons")->fetch_assoc()['count'];
$enrollment_count = $conn->query("SELECT COUNT(*) as count FROM enrollments")->fetch_assoc()['count'];
$pending_count = $conn->query("SELECT COUNT(*) as count FROM enrollments WHERE status = 'pending'")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(amount_paid) as total FROM enrollments WHERE status = 'active'")->fetch_assoc()['total'] ?? 0;

// Fetch Recent Enrollments joining the NEW students table
$recent_enrollments = $conn->query("
    SELECT e.*, s.full_name as student_name, c.title as course_title 
    FROM enrollments e 
    JOIN students s ON e.student_id = s.id 
    JOIN courses c ON e.course_id = c.id 
    ORDER BY e.id DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Impulse Tech</title>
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
        a { text-decoration: none; }
        
        .dashboard-container { display: flex; min-height: 100vh; }
        
        /* Admin Sidebar Styling */
        .admin-sidebar { 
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
        
        .admin-badge { 
            display: inline-block; 
            background: linear-gradient(135deg, var(--accent-orange) 0%, #EA580C 100%); 
            color: white; 
            font-size: 11px; 
            padding: 4px 12px; 
            border-radius: 50px; 
            margin-top: 8px; 
            font-weight: 700; 
            letter-spacing: 1px;
            box-shadow: 0 4px 10px rgba(249, 115, 22, 0.2);
        }
        
        .sidebar-nav { padding: 25px 16px; flex-grow: 1; display: flex; flex-direction: column; gap: 4px; overflow-y: auto; list-style: none; }
        .sidebar-nav li a { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 12px 18px; 
            color: #94A3B8; 
            font-weight: 600; 
            font-size: 14px;
            border-radius: 10px; 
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
        
        /* Top Bar Styling */
        .top-bar { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 40px; 
            background: var(--bg-white); 
            padding: 24px 30px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow-sm); 
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        .admin-profile-badge {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(249, 115, 22, 0.05);
            padding: 8px 16px;
            border-radius: 50px;
            border: 1px solid rgba(249, 115, 22, 0.1);
        }
        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-orange) 0%, #EA580C 100%);
            color: #FFFFFF;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: 0 4px 10px rgba(249, 115, 22, 0.25);
        }
        .user-role-label {
            font-weight: 600;
            font-size: 13.5px;
            color: var(--accent-orange);
        }

        /* Stats Grid Styling */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
            gap: 24px; 
            margin-bottom: 40px; 
        }
        .stat-card { 
            background-color: var(--bg-white); 
            padding: 25px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow-sm); 
            border: 1px solid rgba(226, 232, 240, 0.8); 
            display: flex;
            align-items: center;
            gap: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }
        .stat-card.students::after { background: var(--primary-blue); }
        .stat-card.courses::after { background: #10B981; }
        .stat-card.lessons::after { background: var(--accent-orange); }
        .stat-card.enrollments::after { background: #8B5CF6; }
        .stat-card.revenue::after { background: #EC4899; }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }
        .stat-card.students .stat-icon { background: rgba(79, 70, 229, 0.08); color: var(--primary-blue); }
        .stat-card.courses .stat-icon { background: rgba(16, 185, 129, 0.08); color: #10B981; }
        .stat-card.lessons .stat-icon { background: rgba(249, 115, 22, 0.08); color: var(--accent-orange); }
        .stat-card.enrollments .stat-icon { background: rgba(139, 92, 246, 0.08); color: #8B5CF6; }
        .stat-card.revenue .stat-icon { background: rgba(236, 72, 153, 0.08); color: #EC4899; }

        .stat-title { 
            color: var(--text-muted); 
            font-size: 13px; 
            font-weight: 600; 
            text-transform: uppercase; 
            margin-bottom: 4px; 
            letter-spacing: 0.5px;
        }
        .stat-number { 
            font-size: 28px; 
            font-weight: 800; 
            color: var(--primary-dark); 
            font-family: 'Poppins'; 
        }

        /* Table Styling */
        .table-container { 
            background-color: var(--bg-white); 
            border-radius: var(--border-radius); 
            padding: 30px; 
            box-shadow: var(--shadow-sm); 
            border: 1px solid rgba(226, 232, 240, 0.8);
            overflow-x: auto; 
        }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { 
            background-color: #F8FAFC; 
            color: var(--text-muted); 
            padding: 16px 20px; 
            border-bottom: 2px solid #E2E8F0; 
            font-size: 13.5px; 
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        td { 
            padding: 18px 20px; 
            border-bottom: 1px solid #F1F5F9; 
            font-size: 14.5px; 
            color: var(--text-main);
        }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background-color: #FCFDFE; }
        
        .badge { 
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px; 
            border-radius: 50px; 
            font-size: 12px; 
            font-weight: 700; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-success { 
            background-color: rgba(16, 185, 129, 0.08); 
            color: #059669; 
            border: 1px solid rgba(16, 185, 129, 0.15);
        }
        .badge-pending { 
            background-color: rgba(245, 158, 11, 0.08); 
            color: #D97706; 
            border: 1px solid rgba(245, 158, 11, 0.15);
        }

        @media (max-width: 992px) {
            .admin-sidebar { width: 80px; }
            .sidebar-header .logo span, .sidebar-header .admin-badge, .sidebar-nav li a span, .sidebar-footer a span { display: none; }
            .sidebar-nav li a { justify-content: center; padding: 15px; }
            .sidebar-footer a { padding: 12px; }
            .main-content { margin-left: 80px; padding: 30px; }
            .top-bar { padding: 20px; }
        }
        @media (max-width: 768px) {
            .dashboard-container { flex-direction: column; }
            .admin-sidebar { width: 100%; height: auto; position: relative; }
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
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <a href="../index.php" class="logo">Impulse<span>Tech</span></a>
                <br>
                <span class="admin-badge">ADMINISTRATOR</span>
            </div>
            <ul class="sidebar-nav">
                <li><a href="../index.php">🏠 <span>← Back to Home</span></a></li>
                <li><a href="admin_dash.php" class="active">📊 <span>Overview</span></a></li>
                <li><a href="admin_courses.php">📚 <span>Courses</span></a></li>
                <li><a href="admin_instructors.php">👨‍🏫 <span>Instructors</span></a></li>
                <li><a href="admin_lessons.php">🎥 <span>Lessons</span></a></li>
                <li><a href="admin_assignments.php">📝 <span>Assignments</span></a></li>
                <li><a href="admin_payments.php">💰 <span>Payments</span></a></li>
                <li><a href="admin_students.php">👥 <span>Students</span></a></li>
                <li><a href="admin_messages.php">💬 <span>Messages</span></a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="admin_login.php?logout=true">🔒 <span>Secure Logout</span></a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="top-bar">
                <div>
                    <h2 style="font-family: 'Poppins'; font-size: 22px; color: var(--primary-dark); font-weight: 700;">Dashboard Overview</h2>
                    <p style="color: var(--text-muted); font-size: 14.5px;">Welcome to the Impulse Tech Control Panel.</p>
                </div>
                <div class="admin-profile-badge">
                    <div class="avatar-circle">A</div>
                    <span class="user-role-label">System Admin</span>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card students">
                    <div class="stat-icon">👥</div>
                    <div>
                        <div class="stat-title">Total Students</div>
                        <div class="stat-number"><?php echo $student_count; ?></div>
                    </div>
                </div>
                <div class="stat-card courses">
                    <div class="stat-icon">📚</div>
                    <div>
                        <div class="stat-title">Total Courses</div>
                        <div class="stat-number"><?php echo $course_count; ?></div>
                    </div>
                </div>
                <div class="stat-card lessons">
                    <div class="stat-icon">🎥</div>
                    <div>
                        <div class="stat-title">Video Lessons</div>
                        <div class="stat-number"><?php echo $lesson_count; ?></div>
                    </div>
                </div>
                <div class="stat-card enrollments">
                    <div class="stat-icon">📈</div>
                    <div>
                        <div class="stat-title">Enrollments</div>
                        <div class="stat-number"><?php echo $enrollment_count; ?></div>
                    </div>
                </div>
                <div class="stat-card revenue">
                    <div class="stat-icon">💰</div>
                    <div>
                        <div class="stat-title">Total Revenue</div>
                        <div class="stat-number" style="font-size: 20px; white-space: nowrap;">PKR <?php echo number_format($total_revenue); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="table-container">
                <h3 style="font-family: 'Poppins'; margin-bottom: 25px; color: var(--primary-dark); font-size: 18px; font-weight: 700;">Recent Student Enrollments</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Enrollment ID</th>
                            <th>Student Name</th>
                            <th>Course Enrolled</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($recent_enrollments && $recent_enrollments->num_rows > 0) {
                            while($row = $recent_enrollments->fetch_assoc()) {
                                $badge_class = ($row['status'] == 'active') ? 'badge-success' : 'badge-pending';
                                echo "<tr>";
                                echo "<td style='font-weight: 600; color: var(--text-muted);'>#ENR-00" . $row['id'] . "</td>";
                                echo "<td style='font-weight: 600; color: var(--primary-dark);'>" . htmlspecialchars($row['student_name']) . "</td>";
                                echo "<td style='font-weight: 500;'>" . htmlspecialchars($row['course_title']) . "</td>";
                                echo "<td><span class='badge " . $badge_class . "'>" . ucfirst($row['status']) . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align:center; color: var(--text-muted); padding: 30px;'>No recent enrollments found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>