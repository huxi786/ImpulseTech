<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

$message = '';

// --- Handle Approval / Rejection via POST or GET ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $enroll_id = intval($_POST['enroll_id']);
    if ($_POST['action'] === 'approve') {
        if ($conn->query("UPDATE enrollments SET status = 'active' WHERE id = $enroll_id")) {
            $message = "<div style='color:green; padding:12px 16px; background:#d1fae5; border-radius:8px; margin-bottom:20px; font-weight:600;'>✅ Enrollment #$enroll_id Approved! Student now has access.</div>";
        }
    } elseif ($_POST['action'] === 'reject') {
        if ($conn->query("UPDATE enrollments SET status = 'rejected' WHERE id = $enroll_id")) {
            $message = "<div style='color:#dc2626; padding:12px 16px; background:#fee2e2; border-radius:8px; margin-bottom:20px; font-weight:600;'>❌ Enrollment #$enroll_id Rejected.</div>";
        }
    }
} elseif (isset($_GET['approve'])) {
    $enroll_id = intval($_GET['approve']);
    if ($conn->query("UPDATE enrollments SET status = 'active' WHERE id = $enroll_id")) {
        $message = "<div style='color:green; padding:12px 16px; background:#d1fae5; border-radius:8px; margin-bottom:20px; font-weight:600;'>✅ Enrollment #$enroll_id Approved! Student now has access.</div>";
    }
} elseif (isset($_GET['reject'])) {
    $enroll_id = intval($_GET['reject']);
    if ($conn->query("UPDATE enrollments SET status = 'rejected' WHERE id = $enroll_id")) {
        $message = "<div style='color:#dc2626; padding:12px 16px; background:#fee2e2; border-radius:8px; margin-bottom:20px; font-weight:600;'>❌ Enrollment #$enroll_id Rejected.</div>";
    }
}

// Filter tab
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$allowed_filters = ['pending', 'active', 'rejected', 'all'];
if (!in_array($filter, $allowed_filters)) $filter = 'pending';

$where = $filter === 'all' ? '' : "WHERE e.status = '$filter'";

$pending_query = $conn->query("
    SELECT e.*, s.full_name as student_name, c.title as course_title 
    FROM enrollments e 
    JOIN students s ON e.student_id = s.id 
    JOIN courses c ON e.course_id = c.id
    $where
    ORDER BY e.id DESC
");

// Count per tab
$counts = [];
foreach (['pending','active','rejected','all'] as $f) {
    $w = $f === 'all' ? '' : "WHERE status = '$f'";
    $counts[$f] = $conn->query("SELECT COUNT(*) as c FROM enrollments $w")->fetch_assoc()['c'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Verifications | Admin</title>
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
        .btn-success { 
            background: linear-gradient(135deg, var(--success-green) 0%, #059669 100%); 
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.3);
        }
        .btn-danger { 
            background: linear-gradient(135deg, var(--danger-red) 0%, #DC2626 100%); 
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3);
        }
        .btn-outline { 
            background-color: transparent; 
            border: 1px solid var(--primary-blue); 
            color: var(--primary-blue); 
        }
        .btn-outline:hover {
            background-color: rgba(79, 70, 229, 0.05);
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
        
        .table-section { background-color: var(--bg-white); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--shadow-sm); border: 1px solid rgba(226, 232, 240, 0.8); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background-color: #F8FAFC; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid #E2E8F0; font-size: 13.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 18px 20px; border-bottom: 1px solid #F1F5F9; font-size: 14.5px; color: var(--text-main); vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background-color: #FCFDFE; }
        
        .modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: var(--bg-white); padding: 30px; border-radius: var(--border-radius); max-width: 500px; text-align: center; box-shadow: var(--shadow-lg); border: 1px solid rgba(226, 232, 240, 0.8); }
        .modal-content img { max-width: 100%; height: auto; border-radius: 8px; margin-bottom: 20px; max-height: 65vh; border: 1px solid #E2E8F0; }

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
                <li><a href="admin_payments.php" class="active">💰 <span>Payments</span></a></li>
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
                    <h2 style="font-family: 'Poppins'; font-size: 22px; color: var(--primary-dark); font-weight: 700;">Enrollment & Payments</h2>
                    <p style="color: var(--text-muted); font-size: 14.5px;">Verify bank transfer deposit slips and approve student course admissions.</p>
                </div>
                <div class="admin-profile-badge">
                    <div class="avatar-circle"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?></div>
                    <span class="user-role-label"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div style="display:flex; gap:10px; margin-bottom:24px; flex-wrap:wrap;">
                <?php 
                $tabs = ['pending'=>'⏳ Pending','active'=>'✅ Approved','rejected'=>'❌ Rejected','all'=>'📋 All'];
                foreach ($tabs as $key => $label):
                    $active_style = $filter === $key ? 'background:var(--primary-blue); color:white; border-color:var(--primary-blue);' : 'background:white; color:var(--text-main); border-color:#E2E8F0;';
                ?>
                <a href="?filter=<?php echo $key; ?>" style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;font-size:13.5px;font-weight:600;border:1.5px solid;transition:all 0.3s;text-decoration:none;<?php echo $active_style; ?>">
                    <?php echo $label; ?> <span style="background:rgba(0,0,0,0.1);padding:1px 7px;border-radius:10px;font-size:11px;"><?php echo $counts[$key]; ?></span>
                </a>
                <?php endforeach; ?>
            </div>

            <?php echo $message; ?>

            <div style="margin-bottom: 25px; display: flex; gap: 16px; align-items: center; justify-content: flex-end;">
                <div style="position: relative; width: 100%; max-width: 360px;">
                    <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 16px;">🔍</span>
                    <input type="text" id="liveSearch" placeholder="Search payments in real-time..." style="width: 100%; padding: 12px 16px 12px 42px; border: 1.5px solid #E2E8F0; border-radius: var(--border-radius-sm); font-size: 14.5px; outline: none; transition: var(--transition); background-color: #FFFFFF;" onkeyup="filterTable()">
                </div>
            </div>

            <div class="table-section">
                <table>
                    <thead><tr><th>Student Name</th><th>Course</th><th>Amount Paid</th><th>Promo</th><th>Proof</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php 
                        if ($pending_query && $pending_query->num_rows > 0) {
                            while($row = $pending_query->fetch_assoc()) {
                                // Corrects path to point outside of the admin folder
                                $image_url = "../" . htmlspecialchars($row['payment_proof_path']);
                                
                                echo "<tr>";
                                echo "<td><strong>" . htmlspecialchars($row['student_name']) . "</strong></td>";
                                echo "<td>" . htmlspecialchars($row['course_title']) . "</td>";
                                echo "<td>PKR " . number_format($row['amount_paid']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['promo_code'] ?? 'None') . "</td>";
                                echo "<td><button class='btn btn-outline btn-sm' onclick='openModal(\"$image_url\")'>View Receipt</button></td>";
                                echo "<td>
                                        <a href='admin_payments.php?approve=" . $row['id'] . "' class='btn btn-success btn-sm'>Approve</a> 
                                        <a href='admin_payments.php?reject=" . $row['id'] . "' class='btn btn-danger btn-sm' onclick='return confirm(\"Are you sure you want to reject this?\")'>Reject</a>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align:center;'>No pending payments to verify.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <div class="modal" id="imgModal">
        <div class="modal-content">
            <h3 style="margin-bottom: 15px; font-family: 'Poppins';">Payment Receipt</h3>
            <img id="receiptImg" src="" alt="Receipt"><br>
            <button class="btn btn-danger" onclick="closeModal()">Close Window</button>
        </div>
    </div>
    <script>
        function openModal(src) { document.getElementById('receiptImg').src = src; document.getElementById('imgModal').classList.add('active'); }
        function closeModal() { document.getElementById('imgModal').classList.remove('active'); }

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