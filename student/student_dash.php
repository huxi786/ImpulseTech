<?php
session_start();
include '../db_connect.php';

// Security Check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Fetch courses AND calculate completion progress dynamically
$query = "SELECT e.status as enrollment_status, c.id as course_id, c.title, c.thumbnail_path, i.full_name as instructor_name,
          (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
          (SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON lp.lesson_id = l.id WHERE l.course_id = c.id AND lp.student_id = $user_id) as completed_lessons
          FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          LEFT JOIN instructors i ON c.instructor_id = i.id 
          WHERE e.student_id = $user_id";
$enrolled_courses = $conn->query($query);

// Pre-process for beautiful metrics
$courses_list = [];
$active_count = 0;
$pending_count = 0;
$completed_courses_count = 0;
$total_lessons_sum = 0;
$completed_lessons_sum = 0;

if ($enrolled_courses && $enrolled_courses->num_rows > 0) {
    while ($row = $enrolled_courses->fetch_assoc()) {
        $courses_list[] = $row;
        if ($row['enrollment_status'] === 'active') {
            $active_count++;
            $total = intval($row['total_lessons']);
            $completed = intval($row['completed_lessons']);
            $total_lessons_sum += $total;
            $completed_lessons_sum += $completed;
            if ($total > 0 && $completed === $total) {
                $completed_courses_count++;
            }
        } else {
            $pending_count++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard | Impulse Tech</title>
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
        ul { list-style: none; }
        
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
            transition: var(--transition);
        }
        .btn-primary { 
            background: linear-gradient(135deg, var(--primary-blue) 0%, #4338CA 100%); 
            color: white; 
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.3);
        }
        .btn-success { 
            background: linear-gradient(135deg, #10B981 0%, #059669 100%); 
            color: white; 
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.3);
        }
        .btn-outline { 
            border: 2px solid var(--primary-blue); 
            color: var(--primary-blue); 
            background: transparent; 
            font-weight: 700;
        }
        .btn-outline:hover {
            background-color: var(--primary-blue);
            color: white;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
            transform: translateY(-2px);
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(245, 158, 11, 0); }
            100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }
        .btn-warning-pulse {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: white;
            animation: pulse 2s infinite;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            padding: 12px 20px;
            font-size: 14px;
            border: none;
            cursor: not-allowed;
            text-align: center;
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
        
        /* Top Bar & Profile Badge */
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
        .user-profile-badge {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(79, 70, 229, 0.05);
            padding: 8px 16px;
            border-radius: 50px;
            border: 1px solid rgba(79, 70, 229, 0.1);
        }
        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue) 0%, #818CF8 100%);
            color: #FFFFFF;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25);
        }
        .user-role-label {
            font-weight: 600;
            font-size: 13.5px;
            color: var(--primary-blue);
        }

        /* Stats Grid */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
            gap: 24px; 
            margin-bottom: 40px; 
        }
        .stat-card { 
            background-color: var(--bg-white); 
            padding: 24px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow-sm); 
            border: 1px solid rgba(226, 232, 240, 0.8);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: var(--transition);
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }
        .stat-title { 
            color: var(--text-muted); 
            font-size: 13px; 
            font-weight: 600; 
            text-transform: uppercase; 
            margin-bottom: 4px; 
            letter-spacing: 0.5px;
        }
        .stat-number { 
            font-size: 24px; 
            font-weight: 800; 
            color: var(--primary-dark); 
            font-family: 'Poppins'; 
        }

        /* Course Grid & Cards */
        .course-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 30px; }
        .course-card { 
            background-color: var(--bg-white); 
            border-radius: var(--border-radius); 
            padding: 24px; 
            box-shadow: var(--shadow-sm); 
            border: 1px solid rgba(226, 232, 240, 0.8); 
            display: flex; 
            flex-direction: column; 
            transition: var(--transition);
        }
        .course-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(79, 70, 229, 0.15);
        }
        .course-header { display: flex; gap: 20px; margin-bottom: 25px; }
        .course-thumb { 
            width: 90px; 
            height: 90px; 
            border-radius: 12px; 
            background-size: cover; 
            background-position: center; 
            background-color: #f1f5f9;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }
        .course-card:hover .course-thumb {
            transform: scale(1.05);
        }
        .course-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
            flex: 1;
        }
        .course-info h4 { 
            font-family: 'Poppins'; 
            color: var(--primary-dark); 
            font-size: 16.5px; 
            margin-bottom: 6px; 
            font-weight: 700;
            line-height: 1.3;
        }
        .progress-text { 
            display: flex; 
            justify-content: space-between; 
            font-size: 13px; 
            font-weight: 600; 
            margin-bottom: 8px; 
            color: var(--text-muted); 
        }
        .progress-bar { 
            width: 100%; 
            height: 8px; 
            background-color: #E2E8F0; 
            border-radius: 100px; 
            margin-bottom: 25px; 
            overflow: hidden; 
        }
        .progress-fill { 
            height: 100%; 
            background: linear-gradient(90deg, var(--primary-blue) 0%, #818CF8 100%); 
            border-radius: 100px;
            transition: width 0.8s ease-in-out;
        }
        .progress-fill.complete { 
            background: linear-gradient(90deg, #10B981 0%, #059669 100%); 
        }
        
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            background: var(--bg-white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        
        @media (max-width: 992px) {
            .sidebar { width: 80px; }
            .sidebar-header .logo span, .sidebar-nav li a span, .sidebar-footer a span { display: none; }
            .sidebar-nav li a { justify-content: center; padding: 15px; }
            .sidebar-footer a { padding: 12px; }
            .main-content { margin-left: 80px; padding: 30px; }
            .top-bar { padding: 20px; }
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
                <li><a href="student_dash.php" class="active">📊 <span>Dashboard</span></a></li>
                <li><a href="student_assignments.php">📝 <span>My Assignments</span></a></li>
                <li><a href="student_profile.php">👤 <span>My Profile</span></a></li>
                <li><a href="../courses.php">🔍 <span>Browse Courses</span></a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="../auth.php?logout=true">🚪 <span>Logout</span></a>
            </div>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <div>
                    <h2 style="font-family: 'Poppins'; color: var(--primary-dark); font-weight: 700;">Welcome back, <?php echo htmlspecialchars($user_name); ?>! 👋</h2>
                    <p style="color: var(--text-muted); font-size: 14.5px;">Ready to continue your learning journey today?</p>
                </div>
                <div class="user-profile-badge">
                    <div class="avatar-circle"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <span class="user-role-label">Student Portal</span>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(79, 70, 229, 0.08); color: var(--primary-blue);">📚</div>
                    <div>
                        <div class="stat-title">Active Courses</div>
                        <div class="stat-number"><?php echo $active_count; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.08); color: #10B981;">🎓</div>
                    <div>
                        <div class="stat-title">Completed</div>
                        <div class="stat-number"><?php echo $completed_courses_count; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.08); color: #F59E0B;">⏳</div>
                    <div>
                        <div class="stat-title">Pending Approval</div>
                        <div class="stat-number"><?php echo $pending_count; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(139, 92, 246, 0.08); color: #8B5CF6;">📈</div>
                    <div>
                        <div class="stat-title">Lessons Watched</div>
                        <div class="stat-number"><?php echo $completed_lessons_sum . '/' . $total_lessons_sum; ?></div>
                    </div>
                </div>
            </div>

            <h3 style="font-family: 'Poppins'; margin-bottom: 25px; color: var(--primary-dark); font-size: 22px; font-weight: 700;">My Enrolled Courses</h3>
            
            <div class="course-grid">
                <?php 
                if (!empty($courses_list)) {
                    foreach ($courses_list as $course) {
                        // Calculate Math for Progress Bar
                        $total = intval($course['total_lessons']);
                        $completed = intval($course['completed_lessons']);
                        $progress_percent = ($total > 0) ? round(($completed / $total) * 100) : 0;
                        $is_finished = ($total > 0 && $completed === $total);
                        ?>
                        <div class="course-card">
                            <div class="course-header">
                                <?php 
                                $course_thumb = $course['thumbnail_path'];
                                if (empty($course_thumb) || !file_exists("../" . $course_thumb)) {
                                    $course_thumb = 'assets/images/courses/default_course.jpg';
                                }
                                ?>
                                <div class="course-thumb" style="background-image: url('../<?php echo htmlspecialchars($course_thumb); ?>');"></div>
                                <div class="course-info">
                                    <h4><?php echo htmlspecialchars($course['title']); ?></h4>
                                    <p style="font-size: 13px; color: var(--text-muted); font-weight: 500;">Instructor: <?php echo htmlspecialchars($course['instructor_name'] ?? 'TBA'); ?></p>
                                </div>
                            </div>
                            
                            <div class="progress-text">
                                <span><?php echo $is_finished ? '🎉 Completed!' : 'Course Progress'; ?></span>
                                <span style="color: <?php echo $is_finished ? '#10B981' : 'var(--primary-blue)'; ?>;"><?php echo $progress_percent; ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $is_finished ? 'complete' : ''; ?>" style="width: <?php echo $progress_percent; ?>%;"></div>
                            </div>
                            
                            <div style="margin-top: auto;">
                                <?php if ($course['enrollment_status'] === 'active'): ?>
                                    <?php if ($is_finished): ?>
                                        <div style="display: flex; gap: 12px;">
                                            <a href="certificate.php?course_id=<?php echo $course['course_id']; ?>" target="_blank" class="btn btn-success" style="flex:1;">Certificate</a>
                                            <a href="course_play.php?id=<?php echo $course['course_id']; ?>" class="btn btn-outline" style="flex:1;">Rewatch</a>
                                        </div>
                                    <?php else: ?>
                                        <a href="course_play.php?id=<?php echo $course['course_id']; ?>" class="btn btn-primary" style="display: flex; width: 100%;">Watch Lessons &rarr;</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn btn-warning-pulse" style="width: 100%;" disabled>⏳ Payment Pending Approval</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="empty-state">
                        <span style="font-size: 48px; display: block; margin-bottom: 15px;">📚</span>
                        <h4 style="font-family: 'Poppins'; font-size: 18px; color: var(--primary-dark); margin-bottom: 10px;">No Enrolled Courses</h4>
                        <p style="color: var(--text-muted); margin-bottom: 20px;">You haven't enrolled in any courses yet. Start your journey today!</p>
                        <a href="../courses.php" class="btn btn-primary">Browse Premium Courses</a>
                    </div>
                    <?php
                }
                ?>
            </div>
        </main>
    </div>
</body>
</html>