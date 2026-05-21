<?php
session_start();
include '../db_connect.php';

// Security Check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

$message = '';

// --- 1. HANDLE COURSE DELETION ---
if (isset($_POST['delete_course'])) {
    $del_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("i", $del_id);
    if ($stmt->execute()) {
        $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:20px; font-weight:bold;'>✅ Course deleted successfully!</div>";
    }
    $stmt->close();
}

// --- 2. HANDLE COURSE CREATION ---
if (isset($_POST['add_course'])) {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $price = floatval($_POST['price']);
    $duration = $_POST['duration'];
    $instructor_id = intval($_POST['instructor_id']);
    $description = $_POST['description'];
    
    // Default Thumbnail
    $db_path = "assets/images/courses/default_course.jpg"; 
    
    $upload_ok = true;
    if (!empty($_FILES["thumbnail"]["name"])) {
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES["thumbnail"]["name"], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_exts)) {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Invalid thumbnail image format! Allowed: JPG, JPEG, PNG, GIF.</div>";
            $upload_ok = false;
        } else {
            $target_dir = "../assets/images/courses/";
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
            
            $safe_orig_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES["thumbnail"]["name"]));
            $file_name = time() . "_" . $safe_orig_name;
            $target_file = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES["thumbnail"]["tmp_name"], $target_file)) {
                $db_path = "assets/images/courses/" . $file_name;
            } else {
                $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Error uploading thumbnail.</div>";
                $upload_ok = false;
            }
        }
    }

    if ($upload_ok) {
        $stmt = $conn->prepare("INSERT INTO courses (instructor_id, title, category, price, duration, thumbnail_path, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdsss", $instructor_id, $title, $category, $price, $duration, $db_path, $description);
        
        if ($stmt->execute()) {
            $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:20px; font-weight:bold;'>✅ Course created successfully!</div>";
        } else {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}

// --- 3. HANDLE COURSE UPDATE ---
if (isset($_POST['edit_course'])) {
    $course_id = intval($_POST['course_id']);
    $title = $_POST['title'];
    $category = $_POST['category'];
    $price = floatval($_POST['price']);
    $duration = $_POST['duration'];
    $instructor_id = intval($_POST['instructor_id']);
    $description = $_POST['description'];
    
    // Keep current thumbnail path as default
    $db_path = $_POST['current_thumbnail']; 
    
    $upload_ok = true;
    if (!empty($_FILES["thumbnail"]["name"])) {
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES["thumbnail"]["name"], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_exts)) {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Invalid thumbnail image format! Allowed: JPG, JPEG, PNG, GIF.</div>";
            $upload_ok = false;
        } else {
            $target_dir = "../assets/images/courses/";
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
            
            $safe_orig_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES["thumbnail"]["name"]));
            $file_name = time() . "_" . $safe_orig_name;
            $target_file = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES["thumbnail"]["tmp_name"], $target_file)) {
                $db_path = "assets/images/courses/" . $file_name;
            } else {
                $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Error uploading thumbnail.</div>";
                $upload_ok = false;
            }
        }
    }

    if ($upload_ok) {
        $stmt = $conn->prepare("UPDATE courses SET instructor_id = ?, title = ?, category = ?, price = ?, duration = ?, thumbnail_path = ?, description = ? WHERE id = ?");
        $stmt->bind_param("issdsssi", $instructor_id, $title, $category, $price, $duration, $db_path, $description, $course_id);
        
        if ($stmt->execute()) {
            $message = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:20px; font-weight:bold;'>✅ Course updated successfully!</div>";
        } else {
            $message = "<div style='color:red; padding:10px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}

// Fetch instructors & courses
$instructors = $conn->query("SELECT id, full_name FROM instructors ORDER BY full_name ASC");
$courses = $conn->query("SELECT c.*, i.full_name as instructor_name FROM courses c LEFT JOIN instructors i ON c.instructor_id = i.id ORDER BY c.id DESC");

// Fetch course for editing
$edit_course = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_course = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Courses | Admin</title>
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

        .form-section { background-color: var(--bg-white); padding: 30px; border-radius: var(--border-radius); box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); margin-bottom: 40px; display: none; }
        .form-section.active { display: block; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full-width { grid-column: span 2; }
        .form-control { padding: 12px 15px; border: 1.5px solid #E2E8F0; border-radius: var(--border-radius-sm); outline: none; transition: var(--transition); }
        .form-control:focus { border-color: var(--primary-blue); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15); }
        
        .table-section { background-color: var(--bg-white); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background-color: #F8FAFC; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid #E2E8F0; font-size: 13.5px; font-weight: 700; text-transform: uppercase; }
        td { padding: 18px 20px; border-bottom: 1px solid #F1F5F9; font-size: 14.5px; }
        tr:hover td { background-color: #FCFDFE; }
        .table-thumb { width: 60px; height: 40px; border-radius: 6px; background-color: #e2e8f0; background-size: cover; background-position: center; box-shadow: var(--shadow-sm); }
        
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
                <li><a href="admin_courses.php" class="active">📚 <span>Courses</span></a></li>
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
                <h2 style="font-family: 'Poppins'; font-size: 22px; color: var(--primary-dark); font-weight: 700;">Manage Courses</h2>
                <div class="admin-profile-badge">
                    <div class="avatar-circle">A</div>
                    <span class="user-role-label">System Admin</span>
                </div>
            </div>
            
            <?php echo $message; ?>

            <div style="margin-bottom: 20px; text-align: right;">
                <button class="btn btn-primary" onclick="toggleForm()">+ Add New Course</button>
            </div>
            
            <?php if ($edit_course): ?>
            <div class="form-section active" id="editCourseForm">
                <h3 style="font-family:'Poppins'; margin-bottom: 20px; color: var(--primary-blue);">📝 Edit Course: <?php echo htmlspecialchars($edit_course['title']); ?></h3>
                <form method="POST" action="admin_courses.php" enctype="multipart/form-data">
                    <input type="hidden" name="course_id" value="<?php echo $edit_course['id']; ?>">
                    <input type="hidden" name="current_thumbnail" value="<?php echo htmlspecialchars($edit_course['thumbnail_path']); ?>">
                    <div class="form-grid">
                        <div class="form-group"><label>Course Title</label><input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($edit_course['title']); ?>" required></div>
                        <div class="form-group">
                            <label>Category</label>
                            <input list="categories" name="category" class="form-control" value="<?php echo htmlspecialchars($edit_course['category']); ?>" required>
                            <datalist id="categories">
                                <option value="Web Development">
                                <option value="App Development">
                                <option value="Graphic Design">
                                <option value="Data Science">
                                <option value="Digital Marketing">
                            </datalist>
                        </div>
                        <div class="form-group"><label>Price in PKR</label><input type="number" name="price" class="form-control" value="<?php echo htmlspecialchars($edit_course['price']); ?>" required></div>
                        <div class="form-group"><label>Duration</label><input type="text" name="duration" class="form-control" value="<?php echo htmlspecialchars($edit_course['duration']); ?>" required></div>
                        <div class="form-group">
                            <label>Assign Instructor</label>
                            <select name="instructor_id" class="form-control" required>
                                <option value="">-- Select an Instructor --</option>
                                <?php 
                                if ($instructors && $instructors->num_rows > 0) {
                                    $instructors->data_seek(0);
                                    while($inst = $instructors->fetch_assoc()) {
                                        $selected = ($inst['id'] == $edit_course['instructor_id']) ? 'selected' : '';
                                        echo "<option value='".$inst['id']."' $selected>".$inst['full_name']."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Course Thumbnail (Optional)</label>
                            <input type="file" name="thumbnail" class="form-control" accept="image/*">
                            <span style="font-size: 12px; color: var(--text-muted);">Current: <?php echo basename($edit_course['thumbnail_path']); ?></span>
                        </div>
                        <div class="form-group full-width"><label>Description</label><textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($edit_course['description']); ?></textarea></div>
                    </div>
                    <div style="text-align: right;">
                        <a href="admin_courses.php" class="btn btn-danger" style="text-decoration:none;">Cancel</a>
                        <button type="submit" name="edit_course" class="btn btn-success">Update Course</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <div class="form-section" id="addCourseForm">
                <h3 style="font-family:'Poppins'; margin-bottom: 20px;">Create a Course</h3>
                <form method="POST" action="admin_courses.php" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group"><label>Course Title</label><input type="text" name="title" class="form-control" required></div>
                        <div class="form-group">
                            <label>Category</label>
                            <input list="categories" name="category" class="form-control" placeholder="Select or type new..." required>
                            <datalist id="categories">
                                <option value="Web Development">
                                <option value="App Development">
                                <option value="Graphic Design">
                                <option value="Data Science">
                                <option value="Digital Marketing">
                            </datalist>
                        </div>
                        <div class="form-group"><label>Price in PKR</label><input type="number" name="price" class="form-control" required></div>
                        <div class="form-group"><label>Duration</label><input type="text" name="duration" class="form-control" placeholder="e.g. 6 Weeks" required></div>
                        <div class="form-group">
                            <label>Assign Instructor</label>
                            <select name="instructor_id" class="form-control" required>
                                <option value="">-- Select an Instructor --</option>
                                <?php 
                                if ($instructors && $instructors->num_rows > 0) {
                                    $instructors->data_seek(0);
                                    while($inst = $instructors->fetch_assoc()) {
                                        echo "<option value='".$inst['id']."'>".$inst['full_name']."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group"><label>Course Thumbnail (Optional)</label><input type="file" name="thumbnail" class="form-control" accept="image/*"></div>
                        <div class="form-group full-width"><label>Description</label><textarea name="description" class="form-control" rows="4" required></textarea></div>
                    </div>
                    <div style="text-align: right;">
                        <button type="button" class="btn btn-danger" onclick="toggleForm()">Cancel</button>
                        <button type="submit" name="add_course" class="btn btn-success">Save Course</button>
                    </div>
                </form>
            </div>

            <div style="margin-bottom: 25px; display: flex; gap: 16px; align-items: center; justify-content: flex-end;">
                <div style="position: relative; width: 100%; max-width: 360px;">
                    <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 16px;">🔍</span>
                    <input type="text" id="liveSearch" placeholder="Search courses in real-time..." style="width: 100%; padding: 12px 16px 12px 42px; border: 1.5px solid #E2E8F0; border-radius: var(--border-radius-sm); font-size: 14.5px; outline: none; transition: var(--transition); background-color: #FFFFFF;" onkeyup="filterTable()">
                </div>
            </div>

            <div class="table-section">
                <table>
                    <thead><tr><th>Image</th><th>Course Title</th><th>Instructor</th><th>Price</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php 
                        if ($courses && $courses->num_rows > 0) {
                            while($row = $courses->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td><div class='table-thumb' style='background-image: url(\"../" . htmlspecialchars($row['thumbnail_path']) . "\");'></div></td>";
                                echo "<td style='font-weight: 500; color: var(--primary-dark);'>" . htmlspecialchars($row['title']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['instructor_name'] ?? 'None') . "</td>";
                                echo "<td>PKR " . number_format($row['price']) . "</td>";
                                echo "<td>
                                        <a href='admin_courses.php?edit_id=" . $row['id'] . "' class='btn btn-sm btn-primary' style='margin-right: 5px;'>Edit</a>
                                        <form method='POST' style='display:inline;'>
                                            <input type='hidden' name='delete_id' value='" . $row['id'] . "'>
                                            <button type='submit' name='delete_course' class='btn btn-sm btn-danger' onclick='return confirm(\"Delete this course permanently?\")'>Delete</button>
                                        </form>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center;'>No courses yet. Create one above!</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script>
        function toggleForm() { document.getElementById('addCourseForm').classList.toggle('active'); window.scrollTo(0, 0); }

        function filterTable() {
            const input = document.getElementById("liveSearch");
            const filter = input.value.toLowerCase();
            const table = document.querySelector("table");
            const tr = table.getElementsByTagName("tr");

            for (let i = 1; i < tr.length; i++) {
                let showRow = false;
                const td = tr[i].getElementsByTagName("td");
                for (let j = 0; j < td.length; j++) {
                    if (td[j]) {
                        const txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toLowerCase().indexOf(filter) > -1) {
                            showRow = true;
                            break;
                        }
                    }
                }
                tr[i].style.display = showRow ? "" : "none";
            }
        }
    </script>
</body>
</html>