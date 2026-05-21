<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

$message_alert = '';

if (isset($_POST['delete_message'])) {
    $del_id = intval($_POST['delete_id']);
    if ($conn->query("DELETE FROM contact_messages WHERE id = $del_id")) {
        $message_alert = "<div style='color:green; padding:10px; background:#d1fae5; border-radius:4px; margin-bottom:20px;'>Message deleted successfully!</div>";
    }
}

$messages = $conn->query("SELECT * FROM contact_messages ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Messages | Admin</title>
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
        .btn-outline { 
            background-color: transparent; 
            border: 1px solid var(--primary-blue); 
            color: var(--primary-blue); 
        }
        .btn-outline:hover {
            background-color: rgba(79, 70, 229, 0.05);
            transform: translateY(-2px);
        }
        .btn-danger { 
            background: linear-gradient(135deg, var(--danger-red) 0%, #DC2626 100%); 
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3);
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
        
        .table-section { background-color: var(--bg-white); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background-color: #F8FAFC; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid #E2E8F0; font-size: 13.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 18px 20px; border-bottom: 1px solid #F1F5F9; font-size: 14.5px; color: var(--text-main); vertical-align: middle; }
        
        .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: var(--bg-white); padding: 30px; border-radius: var(--border-radius); width: 100%; max-width: 500px; box-shadow: var(--shadow-lg); border: 1px solid rgba(226, 232, 240, 0.8); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; }
        .close-btn { background: none; border: none; font-size: 24px; cursor: pointer; color: var(--text-muted); }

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
                <li><a href="admin_assignments.php">📝 <span>Assignments</span></a></li>
                <li><a href="admin_payments.php">💰 <span>Payments</span></a></li>
                <li><a href="admin_students.php">👥 <span>Students</span></a></li>
                <li><a href="admin_messages.php" class="active">💬 <span>Messages</span></a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="admin_login.php?logout=true">🔒 <span>Secure Logout</span></a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="top-bar">
                <div>
                    <h2 style="font-family: 'Poppins'; font-size: 22px; color: var(--primary-dark); font-weight: 700;">Student Support Messages</h2>
                    <p style="color: var(--text-muted); font-size: 14.5px;">Read and manage incoming inquiries from the contact us page.</p>
                </div>
                <div class="admin-profile-badge">
                    <div class="avatar-circle">A</div>
                    <span class="user-role-label">System Admin</span>
                </div>
            </div>
            
            <?php echo $message_alert; ?>

            <div style="margin-bottom: 25px; display: flex; gap: 16px; align-items: center; justify-content: flex-end; flex-wrap: wrap;">
                <div style="display: flex; gap: 12px; align-items: center; width: 100%; max-width: 600px; flex-wrap: wrap; justify-content: flex-end;">
                    <div style="position: relative; flex-grow: 1; min-width: 250px;">
                        <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 16px;">🔍</span>
                        <input type="text" id="liveSearch" placeholder="Search sender name, email, subject or body..." style="width: 100%; padding: 12px 16px 12px 42px; border: 1.5px solid #E2E8F0; border-radius: var(--border-radius-sm); font-size: 14.5px; outline: none; transition: var(--transition); background-color: #FFFFFF;" onkeyup="filterTable()">
                    </div>
                    <div style="position: relative; min-width: 200px;">
                        <select id="subjectFilter" style="width: 100%; padding: 12px 16px; border: 1.5px solid #E2E8F0; border-radius: var(--border-radius-sm); font-size: 14.5px; outline: none; transition: var(--transition); background-color: #FFFFFF; cursor: pointer; color: var(--text-main); font-weight: 500;" onchange="filterTable()">
                            <option value="all">📁 All Subjects</option>
                            <?php
                            $subjects_query = $conn->query("SELECT DISTINCT subject FROM contact_messages ORDER BY subject ASC");
                            if ($subjects_query && $subjects_query->num_rows > 0) {
                                while ($sub_row = $subjects_query->fetch_assoc()) {
                                    $subj = $sub_row['subject'];
                                    if (trim($subj) !== '') {
                                        echo '<option value="' . htmlspecialchars($subj) . '">' . htmlspecialchars($subj) . '</option>';
                                    }
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="table-section">
                <table>
                    <thead><tr><th>Date</th><th>Student Name</th><th>Subject</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php 
                        if ($messages && $messages->num_rows > 0) {
                            while($row = $messages->fetch_assoc()) {
                                $safe_name = htmlspecialchars(json_encode($row['sender_name']));
                                $safe_email = htmlspecialchars(json_encode($row['email']));
                                $safe_subj = htmlspecialchars(json_encode($row['subject']));
                                $safe_msg = htmlspecialchars(json_encode($row['message_body']));

                                echo "<tr>";
                                echo "<td style='color: var(--text-muted);'>" . date('M d, Y', strtotime($row['created_at'])) . "</td>";
                                echo "<td><strong>" . htmlspecialchars($row['sender_name']) . "</strong></td>";
                                echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                echo "<td>
                                        <button class='btn btn-outline' onclick='openModal($safe_name, $safe_email, $safe_subj, $safe_msg)'>Read</button>
                                        <form method='POST' style='display:inline;'>
                                            <input type='hidden' name='delete_id' value='" . $row['id'] . "'>
                                            <button type='submit' name='delete_message' class='btn btn-danger' onclick='return confirm(\"Delete this message?\")'>Delete</button>
                                        </form>
                                       </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align:center;'>No messages in your inbox.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div class="modal" id="messageModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 style="font-family:'Poppins';">Message Details</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div style="margin-bottom: 20px; font-size: 14px; color: var(--text-muted);">
                <p><strong>From:</strong> <span id="modalSender"></span> (<span id="modalEmail"></span>)</p>
                <p><strong>Subject:</strong> <span id="modalSubject"></span></p>
            </div>
            <div style="background: #f8fafc; padding: 15px; border: 1px solid #e2e8f0; border-radius: 4px; margin-bottom: 20px;" id="modalText"></div>
            <div style="text-align: right;"><button class="btn btn-outline" style="color:white; background:var(--primary-dark);" onclick="closeModal()">Close Window</button></div>
        </div>
    </div>
    
    <script>
        function openModal(name, email, subject, message) { 
            document.getElementById('modalSender').textContent = name; 
            document.getElementById('modalEmail').textContent = email; 
            document.getElementById('modalSubject').textContent = subject; 
            document.getElementById('modalText').textContent = message; 
            document.getElementById('messageModal').classList.add('active'); 
        }
        function closeModal() { document.getElementById('messageModal').classList.remove('active'); }

        function filterTable() {
            const input = document.getElementById("liveSearch");
            const filterText = input ? input.value.toLowerCase() : "";
            
            const subjectFilter = document.getElementById("subjectFilter");
            const filterSubject = subjectFilter ? subjectFilter.value : "";
            
            const table = document.querySelector("table");
            const tr = table.getElementsByTagName("tr");

            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName("td");
                if (td.length === 0) continue;
                
                // Subject is in the 3rd cell (index 2)
                const subjectText = td[2] ? (td[2].textContent || td[2].innerText).trim() : "";
                
                let matchText = false;
                let matchSubject = (filterSubject === "all" || filterSubject === "" || subjectText === filterSubject);
                
                for (let j = 0; j < td.length; j++) {
                    if (td[j]) {
                        const txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toLowerCase().indexOf(filterText) > -1) {
                            matchText = true;
                            break;
                        }
                    }
                }
                
                if (matchText && matchSubject) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    </script>
</body>
</html>