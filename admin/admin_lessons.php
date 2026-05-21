<?php
session_start();
include '../db_connect.php';

// Security Check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

$message = '';

// --- 1. HANDLE LESSON DELETION ---
if (isset($_POST['delete_lesson'])) {
    $del_id = intval($_POST['delete_id']);
    if ($conn->query("DELETE FROM lessons WHERE id = $del_id")) {
        $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:20px;'>Lesson removed from curriculum!</div>";
    }
}

// --- 2. HANDLE LESSON CREATION ---
if (isset($_POST['add_lesson'])) {
    $course_id = intval($_POST['course_id']);
    $section_name = mysqli_real_escape_string($conn, $_POST['section_name']);
    $sequence_num = intval($_POST['sequence_num']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $video_url = mysqli_real_escape_string($conn, $_POST['video_url']);
    $summary = mysqli_real_escape_string($conn, $_POST['summary']);

    $sql = "INSERT INTO lessons (course_id, section_name, sequence_num, title, video_url, summary) 
            VALUES ('$course_id', '$section_name', '$sequence_num', '$title', '$video_url', '$summary')";
    
    if ($conn->query($sql) === TRUE) {
        $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:20px;'>Lesson added to curriculum successfully!</div>";
    } else {
        $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Error: " . $conn->error . "</div>";
    }
}

// Fetch available courses
$courses = $conn->query("SELECT id, title FROM courses ORDER BY title ASC");
// Fetch all lessons
$lessons = $conn->query("SELECT l.*, c.title as course_title FROM lessons l JOIN courses c ON l.course_id = c.id ORDER BY l.course_id ASC, l.sequence_num ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Lessons | Admin</title>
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
            --danger-red: #ef4444; 
            --success-green: #10b981; 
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
        
        .btn { 
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            cursor: pointer; 
            border: none; 
            color: white; 
            font-size: 14.5px;
            transition: var(--transition);
        }
        .btn-primary { 
            background: linear-gradient(135deg, var(--primary-blue) 0%, #4338CA 100%); 
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.3);
        }
        .btn-danger { 
            background: linear-gradient(135deg, var(--danger-red) 0%, #DC2626 100%); 
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3);
        }
        .btn-success { 
            background: linear-gradient(135deg, var(--success-green) 0%, #059669 100%); 
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.3);
        }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        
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

        .form-section { background-color: var(--bg-white); padding: 30px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); margin-bottom: 40px; display: none; border-top: 4px solid var(--primary-blue);}
        .form-section.active { display: block; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full-width { grid-column: span 2; }
        .form-control { padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: var(--border-radius-sm); outline: none; font-family: 'Inter'; }
        
        .table-section { background-color: var(--bg-white); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background-color: #F8FAFC; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid #E2E8F0; font-size: 13.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 18px 20px; border-bottom: 1px solid #F1F5F9; font-size: 14.5px; color: var(--text-main); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background-color: #FCFDFE; }

        .badge { padding: 6px 12px; border-radius: 50px; font-size: 12px; background: rgba(79, 70, 229, 0.08); color: var(--primary-blue); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid rgba(79, 70, 229, 0.15); }
        .order-badge { padding: 4px 10px; background-color: #F1F5F9; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; font-weight: bold;}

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
                <li><a href="admin_dash.php">📊 <span>Overview</span></a></li>
                <li><a href="admin_courses.php">📚 <span>Courses</span></a></li>
                <li><a href="admin_instructors.php">👨‍🏫 <span>Instructors</span></a></li>
                <li><a href="admin_lessons.php" class="active">🎥 <span>Lessons</span></a></li>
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
                    <h2 style="font-family: 'Poppins'; font-size: 22px; color: var(--primary-dark); font-weight: 700;">Course Curriculum Manager</h2>
                    <p style="color: var(--text-muted); font-size: 14.5px;">Manage video lessons and week outlines for the student curriculum.</p>
                </div>
                <div class="admin-profile-badge">
                    <div class="avatar-circle">A</div>
                    <span class="user-role-label">System Admin</span>
                </div>
            </div>
            
            <?php echo $message; ?>

            <div style="margin-bottom: 20px; text-align: right;">
                <button class="btn btn-primary" onclick="toggleForm()">+ Add New Video Lesson</button>
            </div>
            
            <div class="form-section" id="addLessonForm">
                <h3 style="font-family:'Poppins'; margin-bottom: 20px;">Upload a New Video Lesson</h3>
                <form method="POST" action="admin_lessons.php">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Select Course</label>
                            <select name="course_id" class="form-control" required>
                                <option value="">-- Choose a Course --</option>
                                <?php 
                                if ($courses && $courses->num_rows > 0) {
                                    while($c = $courses->fetch_assoc()) {
                                        echo "<option value='".$c['id']."'>".$c['title']."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group"><label>Section / Week Name</label><input type="text" name="section_name" class="form-control" placeholder="e.g. Week 1: Basics" required></div>
                        <div class="form-group"><label>Lesson Order (Sequence Number)</label><input type="number" name="sequence_num" class="form-control" required min="1"></div>
                        <div class="form-group full-width"><label>Lesson Title</label><input type="text" name="title" class="form-control" required></div>
                        <div class="form-group full-width"><label>Video Link (YouTube Embed)</label><input type="url" name="video_url" class="form-control" placeholder="https://youtube.com/..." required></div>
                        <div class="form-group full-width"><label>Lesson Summary</label><textarea name="summary" class="form-control" rows="3" required></textarea></div>
                    </div>
                    <div style="text-align: right;">
                        <button type="button" class="btn btn-danger" onclick="toggleForm()">Cancel</button>
                        <button type="submit" name="add_lesson" class="btn btn-success">Save to Curriculum</button>
                    </div>
                </form>
            </div>
            
            <div class="table-section">
                <table>
                    <thead><tr><th>Course</th><th>Week / Module</th><th>Order</th><th>Lesson Title</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php 
                        if ($lessons && $lessons->num_rows > 0) {
                            while($row = $lessons->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['course_title']) . "</td>";
                                echo "<td><span class='badge'>" . htmlspecialchars($row['section_name']) . "</span></td>";
                                echo "<td><span class='order-badge'>#" . $row['sequence_num'] . "</span></td>";
                                echo "<td style='font-weight: 500; color: var(--primary-dark);'>" . htmlspecialchars($row['title']) . "</td>";
                                echo "<td>
                                        <form method='POST' style='display:inline;'>
                                            <input type='hidden' name='delete_id' value='" . $row['id'] . "'>
                                            <button type='submit' name='delete_lesson' class='btn btn-sm btn-danger' onclick='return confirm(\"Remove video from curriculum?\")'>Delete</button>
                                        </form>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; color: var(--text-muted);'>No lessons created yet. Select a course and add one!</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script>function toggleForm() { document.getElementById('addLessonForm').classList.toggle('active'); window.scrollTo(0, 0); }</script>
</body>
</html>