<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

$message = '';

// --- 1. HANDLE CREATING AN ASSIGNMENT ---
if (isset($_POST['create_assignment'])) {
    $course_id = intval($_POST['course_id']);
    $title = $_POST['title'];

    if (!empty($_FILES["assignment_file"]["name"])) {
        $allowed_exts = ['pdf', 'doc', 'docx', 'txt', 'zip', 'rar', 'png', 'jpg', 'jpeg'];
        $ext = strtolower(pathinfo($_FILES["assignment_file"]["name"], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_exts)) {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px;'>Invalid file type! Allowed: PDF, DOC, DOCX, TXT, ZIP, RAR, PNG, JPG, JPEG.</div>";
        } else {
            $target_dir = "../assets/assignments/";
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
            
            $safe_orig_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES["assignment_file"]["name"]));
            $file_name = time() . "_" . $safe_orig_name;
            $target_file = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES["assignment_file"]["tmp_name"], $target_file)) {
                $db_path = "assets/assignments/" . $file_name;
                $stmt = $conn->prepare("INSERT INTO assignments (course_id, title, file_path) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $course_id, $title, $db_path);
                if ($stmt->execute()) {
                    $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:15px;'>Assignment published successfully!</div>";
                } else {
                    $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px;'>Error: " . $stmt->error . "</div>";
                }
                $stmt->close();
            } else {
                $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px;'>Error uploading file.</div>";
            }
        }
    }
}

// --- 2. HANDLE GRADING A SUBMISSION ---
if (isset($_POST['grade_submission'])) {
    $sub_id = intval($_POST['submission_id']);
    $score = intval($_POST['score']);
    $feedback = $_POST['feedback'];
    
    $stmt = $conn->prepare("UPDATE submissions SET score = ?, admin_feedback = ?, status = 'graded' WHERE id = ?");
    $stmt->bind_param("isi", $score, $feedback, $sub_id);
    if ($stmt->execute()) {
        $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:15px;'>Grade saved successfully!</div>";
    } else {
        $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:15px;'>Error: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

$courses = $conn->query("SELECT id, title FROM courses");
$submissions = $conn->query("
    SELECT s.*, a.title as assign_title, u.full_name as student_name 
    FROM submissions s 
    JOIN assignments a ON s.assignment_id = a.id 
    JOIN students u ON s.student_id = u.id 
    ORDER BY s.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Assignments | Admin</title>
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
            padding: 10px 20px; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            cursor: pointer; 
            border: none; 
            color: white; 
            font-size: 13.5px;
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

        .form-section { background: var(--bg-white); padding: 30px; border-radius: var(--border-radius); margin-bottom: 30px; display: none; box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); border-top: 4px solid var(--primary-blue); }
        .form-section.active { display: block; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: var(--border-radius-sm); margin-bottom: 15px; outline: none; font-family: 'Inter'; }
        
        .table-section { background-color: var(--bg-white); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background-color: #F8FAFC; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid #E2E8F0; font-size: 13.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 18px 20px; border-bottom: 1px solid #F1F5F9; font-size: 14.5px; color: var(--text-main); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background-color: #FCFDFE; }

        .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: var(--bg-white); padding: 30px; border-radius: var(--border-radius); width: 100%; max-width: 450px; box-shadow: var(--shadow-lg); border: 1px solid rgba(226, 232, 240, 0.8); }
        
        .badge { padding: 6px 12px; border-radius: 50px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid transparent; }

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
                <li><a href="admin_lessons.php">🎥 <span>Lessons</span></a></li>
                <li><a href="admin_assignments.php" class="active">📝 <span>Assignments</span></a></li>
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
                    <h2 style="font-family: 'Poppins'; font-size: 22px; color: var(--primary-dark); font-weight: 700;">Assignments & Grading</h2>
                    <p style="color: var(--text-muted); font-size: 14.5px;">Grade submissions and manage homework assignments for courses.</p>
                </div>
                <div style="display: flex; align-items: center; gap: 20px;">
                    <button class="btn btn-primary" onclick="document.getElementById('addForm').classList.toggle('active')">+ New Assignment</button>
                    <div class="admin-profile-badge">
                        <div class="avatar-circle">A</div>
                        <span class="user-role-label">System Admin</span>
                    </div>
                </div>
            </div>

            <?php echo $message; ?>

            <div class="form-section" id="addForm">
                <h3 style="margin-bottom: 15px;">Create a New Assignment</h3>
                <form method="POST" enctype="multipart/form-data">
                    <label>Select Course</label>
                    <select name="course_id" class="form-control" required>
                        <option value="">-- Choose Course --</option>
                        <?php while($c = $courses->fetch_assoc()) echo "<option value='{$c['id']}'>{$c['title']}</option>"; ?>
                    </select>
                    <label>Assignment Title</label>
                    <input type="text" name="title" class="form-control" required>
                    <label>Upload Prompt/Instructions File (.pdf, .zip)</label>
                    <input type="file" name="assignment_file" class="form-control" required>
                    <button type="submit" name="create_assignment" class="btn btn-success">Publish Assignment</button>
                </form>
            </div>

            <div class="table-section">
                <h3 style="margin-bottom: 15px;">Student Submissions</h3>
                <table>
                    <thead><tr><th>Student</th><th>Assignment</th><th>Status</th><th>Score</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php 
                        if ($submissions && $submissions->num_rows > 0) {
                            while($sub = $submissions->fetch_assoc()) {
                                $status_color = $sub['status'] == 'graded' ? 'background:#d1fae5; color:#047857;' : 'background:#fef3c7; color:#b45309;';
                                echo "<tr>";
                                echo "<td><b>{$sub['student_name']}</b></td>";
                                echo "<td>{$sub['assign_title']}</td>";
                                echo "<td><span class='badge' style='$status_color'>" . strtoupper($sub['status']) . "</span></td>";
                                echo "<td>" . ($sub['score'] !== null ? $sub['score']."/10" : "-") . "</td>";
                                echo "<td>
                                        <a href='../{$sub['submission_file_path']}' download class='btn btn-primary' style='background:#64748b;'>Download Work</a>
                                        <button class='btn btn-success' onclick='openGradeModal({$sub['id']}, \"".htmlspecialchars(addslashes($sub['student_name']))."\")'>Grade</button>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center;'>No submissions yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div class="modal" id="gradeModal">
        <div class="modal-content">
            <h3 style="margin-bottom: 15px;">Grade Submission</h3>
            <p style="font-size: 13px; margin-bottom: 15px;">Student: <strong id="modalStudentName"></strong></p>
            <form method="POST">
                <input type="hidden" name="submission_id" id="modalSubId" value="">
                <label>Score (Out of 10)</label>
                <input type="number" name="score" class="form-control" min="0" max="10" required>
                <label>Feedback for Student</label>
                <textarea name="feedback" class="form-control" rows="3" required></textarea>
                <div style="text-align: right;">
                    <button type="button" class="btn btn-danger" onclick="document.getElementById('gradeModal').classList.remove('active')">Cancel</button>
                    <button type="submit" name="grade_submission" class="btn btn-success">Save Grade</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function openGradeModal(id, studentName) {
            document.getElementById('modalSubId').value = id;
            document.getElementById('modalStudentName').textContent = studentName;
            document.getElementById('gradeModal').classList.add('active');
        }
    </script>
</body>
</html>