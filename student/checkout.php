<?php
session_start();
include '../db_connect.php';

// Security Check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Get Course ID from URL safely with prepared statement
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0; 
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course_query = $stmt->get_result();
$stmt->close();

if (!$course_query || $course_query->num_rows === 0) {
    die("Invalid Course Selected. <a href='../courses.php'>Go back</a>");
}
$course = $course_query->fetch_assoc();

// Check if student is already enrolled (active or pending)
$stmt = $conn->prepare("SELECT status FROM enrollments WHERE student_id = ? AND course_id = ? AND status IN ('active', 'pending')");
$stmt->bind_param("ii", $user_id, $course_id);
$stmt->execute();
$enroll_check = $stmt->get_result();
$stmt->close();

$already_enrolled = false;
$enroll_status = '';
if ($enroll_check && $enroll_check->num_rows > 0) {
    $already_enrolled = true;
    $enroll_status = $enroll_check->fetch_assoc()['status'];
}

if (isset($_POST['submit_payment'])) {
    if ($already_enrolled) {
        die("You are already enrolled or have a pending request. <a href='student_dash.php'>Return to Dashboard</a>");
    }
    $promo_code = $_POST['promo_code']; // Prepared statement will sanitize this
    $amount_paid = $course['price']; 

    if (strtoupper($promo_code) === 'FRIEND20') {
        $amount_paid = $amount_paid * 0.8; // 20% discount
    }

    // Handle File Upload for Screenshot
    $db_path = "";
    $upload_ok = true;
    if (!empty($_FILES["payment_proof"]["name"])) {
        $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES["payment_proof"]["name"], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_exts)) {
            $message = "<div style='color:red; padding:15px; background:#fee2e2; border-radius:4px; margin-bottom:20px; font-weight:bold;'>Invalid proof file type! Only JPG, JPEG, PNG, and PDF screenshots are allowed.</div>";
            $upload_ok = false;
        } else {
            $target_dir = "../assets/payments/";
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
            
            // Sanitize file name to prevent RCE or directory traversal
            $safe_orig_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES["payment_proof"]["name"]));
            $file_name = time() . "_" . $safe_orig_name;
            $target_file = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES["payment_proof"]["tmp_name"], $target_file)) {
                $db_path = "assets/payments/" . $file_name; // Path stored in DB
            } else {
                $message = "<div style='color:red; padding:15px; background:#fee2e2; border-radius:4px; margin-bottom:20px; font-weight:bold;'>Error uploading payment proof. Please try again.</div>";
                $upload_ok = false;
            }
        }
    }

    if ($upload_ok) {
        // Insert into enrollments table using secure Prepared Statement
        $stmt = $conn->prepare("INSERT INTO enrollments (student_id, course_id, amount_paid, promo_code, payment_proof_path, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("iidss", $user_id, $course_id, $amount_paid, $promo_code, $db_path);
        
        if ($stmt->execute()) {
            $message = "<div style='color:green; padding:15px; background:#d1fae5; border-radius:4px; margin-bottom:20px; font-weight:bold;'>Enrollment requested! Waiting for admin to verify your payment.</div>";
        } else {
            $message = "<div style='color:red; padding:15px; background:#fee2e2; border-radius:4px; margin-bottom:20px;'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout | Impulse Tech</title>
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
            --border-radius: 16px; 
            --border-radius-sm: 8px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); 
            --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            --shadow-md: 0 10px 25px -5px rgba(79, 70, 229, 0.08), 0 8px 10px -6px rgba(79, 70, 229, 0.08);
            --shadow-lg: 0 20px 50px -12px rgba(15, 23, 42, 0.15);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-light); color: var(--text-main); line-height: 1.6; display: flex; flex-direction: column; min-height: 100vh; }
        
        header { 
            background-color: rgba(255, 255, 255, 0.8); 
            backdrop-filter: blur(12px); 
            border-bottom: 1px solid rgba(226, 232, 240, 0.8); 
            padding: 20px 0; 
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .container { max-width: 1100px; margin: 0 auto; padding: 0 24px; }
        .logo { font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: 800; color: var(--primary-dark); text-decoration: none; }
        .logo span { color: var(--primary-blue); position: relative; }
        .logo span::after { content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: var(--accent-orange); border-radius: 2px; }

        .main-container { margin: 50px auto; flex-grow: 1; width: 100%; }
        .checkout-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 40px; }
        
        .card { 
            background: var(--bg-white); 
            padding: 40px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--shadow-sm); 
            border: 1px solid rgba(226, 232, 240, 0.8);
            transition: var(--transition);
        }
        .card:hover {
            box-shadow: var(--shadow-md);
        }
        .form-group { margin-bottom: 25px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 14.5px; color: var(--primary-dark); }
        
        .form-control { 
            width: 100%; 
            padding: 12px 16px; 
            border: 1.5px solid #E2E8F0; 
            border-radius: var(--border-radius-sm); 
            font-size: 14.5px; 
            outline: none; 
            background-color: #FCFDFE;
            transition: var(--transition); 
        }
        .form-control:focus { 
            border-color: var(--primary-blue); 
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); 
            background-color: var(--bg-white);
        }
        
        .btn { 
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            padding: 12px 24px; 
            border-radius: var(--border-radius-sm); 
            font-weight: 600; 
            cursor: pointer; 
            border: none; 
            transition: var(--transition); 
            text-align: center;
            font-size: 15px;
        }
        .btn-success { 
            background: linear-gradient(135deg, #10B981 0%, #059669 100%); 
            color: white; 
            font-size: 16px; 
            margin-top: 15px; 
            width: 100%;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
        }
        .btn-success:hover { 
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35);
        }
        
        /* Bank Info Visualizer Block */
        .bank-visualizer { 
            background: linear-gradient(135deg, var(--primary-dark) 0%, #1E293B 100%); 
            color: var(--bg-white); 
            padding: 30px; 
            border-radius: var(--border-radius); 
            border: 1px solid rgba(255, 255, 255, 0.08); 
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }
        .bank-visualizer::before {
            content: '';
            position: absolute;
            bottom: -30%;
            right: -10%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.15) 0%, transparent 70%);
        }
        .bank-visualizer p { margin-bottom: 12px; font-size: 14.5px; opacity: 0.9; }
        .bank-title { font-family: 'Poppins'; font-size: 18px; font-weight: 700; color: #FFFFFF; border-bottom: 1px solid rgba(255, 255, 255, 0.1); padding-bottom: 12px; margin-bottom: 18px; }
        .bank-number { font-size: 20px; font-family: 'Poppins'; font-weight: 700; color: #818CF8; display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; background: rgba(255,255,255,0.05); border-radius: 8px; border: 1.5px dashed rgba(129, 140, 248, 0.4); margin: 15px 0; }
        .copy-btn { background: rgba(255,255,255,0.1); border: none; padding: 6px 12px; color: #FFF; font-size: 12px; border-radius: 6px; cursor: pointer; transition: var(--transition); }
        .copy-btn:hover { background: #818CF8; color: var(--primary-dark); font-weight: 600; }
        
        /* Premium File Upload Dropzone */
        .dropzone-container {
            border: 2.5px dashed #CBD5E1;
            padding: 30px;
            border-radius: var(--border-radius-sm);
            text-align: center;
            background-color: #F8FAFC;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }
        .dropzone-container:hover {
            border-color: var(--primary-blue);
            background-color: rgba(79, 70, 229, 0.02);
        }
        .dropzone-icon {
            font-size: 32px;
            color: var(--text-muted);
            margin-bottom: 10px;
            display: block;
        }
        .dropzone-text {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
        }
        .dropzone-hint {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 5px;
        }
        .dropzone-container input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .summary-row { display: flex; justify-content: space-between; margin-bottom: 18px; font-size: 15px; color: var(--text-main); font-weight: 500; }
        .summary-row span:last-child { font-weight: 700; color: var(--primary-dark); }
        .promo-box { display: flex; gap: 12px; margin-top: 10px; }
        
        @media (max-width: 768px) {
            .checkout-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header>
        <div class="container" style="display:flex; justify-content:space-between; align-items:center;">
            <a href="../index.php" class="logo">Impulse<span>Tech</span></a>
            <a href="student_dash.php" style="color:var(--text-main); font-weight:600; text-decoration:none; font-size:14.5px;">&larr; Dashboard</a>
        </div>
    </header>

    <div class="container main-container">
        <h2 style="font-family: 'Poppins'; margin-bottom: 35px; font-size: 32px; font-weight: 700; color: var(--primary-dark);">Secure Checkout</h2>
        
        <?php echo $message; ?>
 
        <?php if ($already_enrolled): ?>
            <div class="card" style="text-align: center; padding: 60px 40px; border: 1.5px solid rgba(79, 70, 229, 0.2); box-shadow: var(--shadow-md); max-width: 650px; margin: 0 auto;">
                <div style="font-size: 64px; margin-bottom: 24px;">🎓</div>
                <?php if ($enroll_status === 'active'): ?>
                    <h3 style="font-family: 'Poppins'; font-size: 24px; color: var(--primary-dark); margin-bottom: 12px; font-weight: 700;">You are already enrolled!</h3>
                    <p style="color: var(--text-muted); font-size: 15.5px; line-height: 1.6; margin-bottom: 30px;">
                        You are currently active in <strong><?php echo htmlspecialchars($course['title']); ?></strong>. You can access all lessons, assignments, and certificates right away!
                    </p>
                    <a href="course_play.php?id=<?php echo $course_id; ?>" class="btn" style="background: linear-gradient(135deg, var(--primary-blue) 0%, #6366F1 100%); color: white; border-radius: 8px; padding: 12px 28px; font-size: 15px; text-decoration:none; font-weight:600; box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3); display: inline-flex; align-items: center; gap: 8px;">
                        ▶ Go to Course Player
                    </a>
                <?php else: ?>
                    <h3 style="font-family: 'Poppins'; font-size: 24px; color: var(--primary-dark); margin-bottom: 12px; font-weight: 700;">Enrollment Request Pending</h3>
                    <p style="color: var(--text-muted); font-size: 15.5px; line-height: 1.6; margin-bottom: 30px;">
                        We have received your payment proof and enrollment request for <strong><?php echo htmlspecialchars($course['title']); ?></strong>. Our administrators are currently verifying the details. Please check back shortly!
                    </p>
                    <a href="student_dash.php" class="btn" style="background: var(--primary-dark); color: white; border-radius: 8px; padding: 12px 28px; font-size: 15px; text-decoration:none; font-weight:600; display: inline-flex; align-items: center; gap: 8px;">
                        &larr; Return to Dashboard
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="checkout-grid">
                <div class="card">
                    <h3 style="margin-bottom: 25px; border-bottom: 1.5px solid rgba(226,232,240,0.8); padding-bottom: 12px; font-family:'Poppins'; font-weight:700;">Payment Gateway</h3>
                    
                    <div class="bank-visualizer">
                        <div class="bank-title">Bank Transfer Guide</div>
                        <p style="font-weight: 600; margin-bottom: 15px; color:#FFFFFF;">Please transfer the final amount to our official institute account:</p>
                        <p><strong>Bank Name:</strong> Meezan Bank Ltd</p>
                        <p><strong>Account Title:</strong> Impulse Tech Institute</p>
                        <div class="bank-number">
                            <span id="accountNo">0102-3344556677</span>
                            <button type="button" class="copy-btn" onclick="copyAccount()">Copy</button>
                        </div>
                        <p style="margin-top: 15px; font-size: 13.5px; opacity: 0.85;">JazzCash / Easypaisa Mobile Account: <strong>0300-1234567</strong></p>
                    </div>
     
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="promo_code" id="hiddenPromoCode" value="">
                        
                        <div class="form-group">
                            <label>Upload Payment Receipt / Proof</label>
                            <div class="dropzone-container">
                                <span class="dropzone-icon">📁</span>
                                <span class="dropzone-text" id="fileNamePlaceholder">Drag & drop or click to select receipt screenshot</span>
                                <span class="dropzone-hint">Accepted Formats: JPG, JPEG, PNG, PDF (Max 5MB)</span>
                                <input type="file" name="payment_proof" id="paymentProofInput" accept="image/*,application/pdf" required onchange="displayFileName()">
                            </div>
                        </div>
                        
                        <button type="submit" name="submit_payment" class="btn btn-success">Submit Receipt for Approval</button>
                    </form>
                </div>
     
                <div class="card">
                    <h3 style="margin-bottom: 25px; border-bottom: 1.5px solid rgba(226,232,240,0.8); padding-bottom: 12px; font-family:'Poppins'; font-weight:700;">Order Summary</h3>
                    <div style="margin-bottom: 30px;">
                        <h4 style="color: var(--primary-dark); margin-bottom: 6px; font-size:18px; font-weight:700; font-family:'Poppins';"><?php echo htmlspecialchars($course['title']); ?></h4>
                        <span style="font-size: 12px; color: var(--primary-blue); font-weight: 700; text-transform: uppercase; background-color: rgba(79, 70, 229, 0.08); padding: 4px 8px; border-radius: 12px;">Lifetime Access</span>
                    </div>
                    <div style="border-top: 1px dashed #E2E8F0; padding-top: 25px; margin-bottom: 25px;">
                        <div class="summary-row"><span>Original Course Fee</span><span>PKR <?php echo number_format($course['price']); ?></span></div>
                        <div class="summary-row" id="discountRow" style="display: none; color: #10B981;"><span>Promo Discount (20%)</span><span>- PKR <?php echo number_format($course['price'] * 0.2); ?></span></div>
                        <div class="summary-row" style="font-weight: 800; font-size: 20px; color: var(--primary-dark); border-top: 1.5px solid #E2E8F0; padding-top: 20px; margin-top: 20px; font-family:'Poppins';">
                            <span>Total Due</span><span id="totalPrice">PKR <?php echo number_format($course['price']); ?></span>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Have a Promo Code?</label>
                        <div class="promo-box">
                            <input type="text" id="promoCodeInput" class="form-control" placeholder="Try: FRIEND20">
                            <button type="button" class="btn" style="background: var(--primary-dark); color: white; width:auto;" onclick="applyPromo()">Apply</button>
                        </div>
                        <p id="promoMsg" style="font-size: 13px; color: #10B981; font-weight: 600; margin-top: 10px; display: none;">✓ Code applied successfully!</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script>
        function applyPromo() {
            const code = document.getElementById('promoCodeInput').value;
            if(code.toUpperCase() === 'FRIEND20') {
                document.getElementById('discountRow').style.display = 'flex';
                document.getElementById('totalPrice').innerText = 'PKR <?php echo number_format($course['price'] * 0.8); ?>';
                document.getElementById('promoMsg').style.display = 'block';
                document.getElementById('hiddenPromoCode').value = code.toUpperCase();
            } else { alert("Invalid Promo Code"); }
        }
        function copyAccount() {
            navigator.clipboard.writeText("01023344556677");
            const btn = document.querySelector('.copy-btn');
            btn.innerText = "Copied!";
            setTimeout(() => btn.innerText = "Copy", 2000);
        }
        function displayFileName() {
            const input = document.getElementById('paymentProofInput');
            const placeholder = document.getElementById('fileNamePlaceholder');
            if (input.files && input.files.length > 0) {
                placeholder.innerText = "Selected File: " + input.files[0].name;
                placeholder.style.color = "var(--primary-blue)";
                placeholder.style.fontWeight = "600";
            }
        }
    </script>
</body>
</html>