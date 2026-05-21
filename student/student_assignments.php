<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Handle Retake Deletion BEFORE showing the page
if (isset($_POST['retake_assignment'])) {
    $assign_to_retake = intval($_POST['assignment_id']);
    // Delete the bad grade so they can submit fresh using prepared statement
    $stmt = $conn->prepare("DELETE FROM submissions WHERE assignment_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $assign_to_retake, $user_id);
    $stmt->execute();
    $stmt->close();
    $message = "<div style='color:var(--primary-blue); padding:10px; background:#eff6ff; border-radius:4px; margin-bottom:20px;'>Previous submission cleared. Please upload your new assignment.</div>";
}

// Handle Homework Upload
if (isset($_POST['submit_assignment'])) {
    $assignment_id = intval($_POST['assignment_id']);
    $notes = $_POST['notes']; // Prepared statement will sanitize this
    
    $allowed_exts = ['pdf', 'doc', 'docx', 'txt', 'zip', 'rar', 'png', 'jpg', 'jpeg', 'gif'];
    $ext = strtolower(pathinfo($_FILES["solution_file"]["name"], PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed_exts)) {
        $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Invalid file type! Allowed types: PDF, DOC, DOCX, TXT, ZIP, RAR, PNG, JPG, JPEG, GIF.</div>";
    } else {
        $target_dir = "../assets/submissions/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        
        // Sanitize the original filename to block RCE/directory traversal payloads in filename
        $safe_orig_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES["solution_file"]["name"]));
        $file_name = time() . "_" . $safe_orig_name;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["solution_file"]["tmp_name"], $target_file)) {
            $db_path = "assets/submissions/" . $file_name;
            
            $stmt = $conn->prepare("INSERT INTO submissions (assignment_id, student_id, submission_file_path, student_notes, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->bind_param("iiss", $assignment_id, $user_id, $db_path, $notes);
            if ($stmt->execute()) {
                $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:20px;'>Assignment submitted successfully!</div>";
            }
            $stmt->close();
        } else {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Error moving the uploaded file. Please try again.</div>";
        }
    }
}

// Advanced Join: Gets the Assignment AND the Student's specific submission (if it exists)
$assignments = $conn->query("
    SELECT a.*, c.title as course_title, 
           s.id as sub_id, s.status as sub_status, s.score, s.admin_feedback 
    FROM assignments a 
    JOIN enrollments e ON a.course_id = e.course_id 
    JOIN courses c ON a.course_id = c.id
    LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = $user_id
    WHERE e.student_id = $user_id AND e.status = 'active'
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Assignments | Impulse Tech</title>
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
            padding: 8px 16px; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            cursor: pointer; 
            border: none; 
            text-align: center; 
            font-size: 13px;
            font-family: 'Inter';
            transition: var(--transition);
        }
        .btn-success { background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2); } 
        .btn-success:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(16, 185, 129, 0.3); }
        .btn-warning { background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); color: white; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2); }
        .btn-warning:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(245, 158, 11, 0.3); }
        .btn-outline { background-color: transparent; border: 2px solid var(--primary-blue); color: var(--primary-blue); }
        .btn-outline:hover { background-color: var(--primary-blue); color: white; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2); transform: translateY(-2px); }
        .btn-disabled { background-color: #e2e8f0; color: #64748b; cursor: not-allowed; }
        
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
        .top-bar { margin-bottom: 30px; border-bottom: 1px solid #e2e8f0; padding-bottom: 20px; }
        .assignment-card { background: var(--bg-white); padding: 24px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); border-left: 4px solid var(--primary-blue); border-top: 1px solid rgba(226, 232, 240, 0.8); border-right: 1px solid rgba(226, 232, 240, 0.8); border-bottom: 1px solid rgba(226, 232, 240, 0.8); margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-start; transition: var(--transition); }
        .assignment-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
        .feedback-box { background: #f8fafc; border: 1px dashed #cbd5e1; padding: 15px; border-radius: 8px; margin-top: 15px; font-size: 13px; width: 100%;}
        .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: var(--border-radius); width: 100%; max-width: 500px; box-shadow: var(--shadow-lg); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 15px; }
        .close-btn { background: none; border: none; font-size: 24px; cursor: pointer; color: var(--text-muted); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--primary-dark); }
        .form-control { width: 100%; padding: 12px 16px; border: 1.5px solid #cbd5e1; border-radius: var(--border-radius-sm); font-family: 'Inter'; outline: none; transition: var(--transition); }
        .form-control:focus { border-color: var(--primary-blue); box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        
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
                <li><a href="student_dash.php">📊 <span>Dashboard</span></a></li>
                <li><a href="student_assignments.php" class="active">📝 <span>My Assignments</span></a></li>
                <li><a href="student_profile.php">👤 <span>My Profile</span></a></li>
                <li><a href="../courses.php">🔍 <span>Browse Courses</span></a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="../auth.php?logout=true">🚪 <span>Logout</span></a>
            </div>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h2 style="font-family: 'Poppins'; color: var(--primary-dark);">Course Assignments</h2>
                <p style="color: var(--text-muted);">Download tasks, complete them, and view your grades.</p>
            </div>

            <?php echo $message; ?>

            <div>
                <?php 
                if ($assignments && $assignments->num_rows > 0) {
                    while ($task = $assignments->fetch_assoc()) {
                        ?>
                        <div class="assignment-card">
                            <div style="flex-grow: 1; padding-right: 20px;">
                                <div style="font-size: 12px; color: var(--primary-blue); font-weight: 600; margin-bottom: 5px;"><?php echo htmlspecialchars($task['course_title']); ?></div>
                                <h4 style="font-family: 'Poppins'; color: var(--primary-dark); font-size: 16px; margin-bottom: 10px;"><?php echo htmlspecialchars($task['title']); ?></h4>
                                
                                <?php if ($task['sub_status'] === 'graded'): ?>
                                    <div style="display: inline-block; background: #e0e7ff; color: #3730a3; padding: 4px 10px; border-radius: 4px; font-size: 13px; font-weight: bold;">
                                        Score: <?php echo $task['score']; ?> / 10
                                    </div>
                                    <div class="feedback-box">
                                        <strong style="color: var(--primary-dark);">Admin Remarks:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($task['admin_feedback'])); ?>
                                    </div>
                                <?php elseif ($task['sub_status'] === 'pending'): ?>
                                    <p style="font-size: 13px; color: #b45309; background: #fef3c7; display: inline-block; padding: 4px 8px; border-radius: 4px;">Status: Under Review by Instructor</p>
                                <?php endif; ?>
                            </div>
                            
                            <div style="display: flex; gap: 10px; align-items: flex-start;">
                                <a href="../<?php echo htmlspecialchars($task['file_path']); ?>" download class="btn btn-outline">Prompt PDF</a>
                                
                                <?php if (!$task['sub_status']): ?>
                                    <button class="btn btn-success" onclick="openUploadModal('<?php echo htmlspecialchars($task['title']); ?>', <?php echo $task['id']; ?>)">Submit Work</button>
                                <?php elseif ($task['sub_status'] === 'pending'): ?>
                                    <button class="btn btn-disabled" disabled>Submitted</button>
                                <?php elseif ($task['sub_status'] === 'graded' && $task['score'] <= 5): ?>
                                    <form method="POST">
                                        <input type="hidden" name="assignment_id" value="<?php echo $task['id']; ?>">
                                        <button type="submit" name="retake_assignment" class="btn btn-warning" onclick="return confirm('Clear previous grade and submit a new file?')">Retake (Low Grade)</button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-disabled" disabled>Passed!</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo "<p style='color: var(--text-muted);'>No assignments currently available to complete.</p>";
                }
                ?>
            </div>
        </main>
    </div>

    <div class="modal" id="uploadModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 style="font-family: 'Poppins';">Submit Assignment</h3>
                <button class="close-btn" onclick="closeUploadModal()">&times;</button>
            </div>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 15px;">Uploading solution for: <strong id="modalTaskName"></strong></p>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="assignment_id" id="hiddenAssignId" value="">
                
                <div class="form-group">
                    <label>Upload File (.zip, .pdf)</label>
                    <input type="file" name="solution_file" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Notes for Admin (Optional)</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>
                <div style="text-align: right; margin-top: 20px;">
                    <button type="button" class="btn btn-outline" onclick="closeUploadModal()">Cancel</button>
                    <button type="submit" name="submit_assignment" class="btn btn-success">Submit</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openUploadModal(taskName, assignId) { 
            document.getElementById('modalTaskName').textContent = taskName; 
            document.getElementById('hiddenAssignId').value = assignId;
            document.getElementById('uploadModal').classList.add('active'); 
        }
        function closeUploadModal() { document.getElementById('uploadModal').classList.remove('active'); }
    </script>
</body>
</html>