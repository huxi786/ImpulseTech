<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Verify course exists — prepared statement
$stmt = $conn->prepare("SELECT title FROM courses WHERE id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course_res = $stmt->get_result();
$stmt->close();

if ($course_res->num_rows === 0) {
    header("Location: student_dash.php?error=invalid_course");
    exit();
}
$course_title = $course_res->fetch_assoc()['title'];

// Verify 100% completion — prepared statements
$stmt = $conn->prepare("SELECT COUNT(*) as c FROM lessons WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$total_lessons = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM lesson_progress lp JOIN lessons l ON lp.lesson_id = l.id WHERE l.course_id = ? AND lp.student_id = ?");
$stmt->bind_param("ii", $course_id, $user_id);
$stmt->execute();
$completed_lessons = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

if ($total_lessons == 0 || $completed_lessons < $total_lessons) {
    header("Location: course_play.php?id=$course_id&error=incomplete");
    exit();
}

// Record certificate and get/generate certificate ID
$stmt = $conn->prepare("INSERT IGNORE INTO certificates (student_id, course_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $course_id);
$stmt->execute();
$stmt->close();
$stmt = $conn->prepare("SELECT id, issued_at FROM certificates WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $user_id, $course_id);
$stmt->execute();
$cert = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Generate a padded certificate number like CERT-00042
$cert_number = 'ITI-' . str_pad($cert['id'], 5, '0', STR_PAD_LEFT);
$issue_date = date("F j, Y", strtotime($cert['issued_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion | <?php echo htmlspecialchars($course_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 40%, #0F172A 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            font-family: 'Inter', sans-serif;
        }

        /* Action Bar */
        .action-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 28px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px; border-radius: 8px;
            font-size: 14px; font-weight: 600;
            cursor: pointer; border: none;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        .btn-print {
            background: linear-gradient(135deg, #10B981, #059669);
            color: #fff;
            box-shadow: 0 4px 12px rgba(16,185,129,0.3);
        }
        .btn-print:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(16,185,129,0.4); }
        .btn-back {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            color: #CBD5E1;
        }
        .btn-back:hover { background: rgba(255,255,255,0.14); color: #fff; }

        /* Certificate Wrapper */
        .certificate-outer {
            position: relative;
            padding: 6px;
            border-radius: 4px;
            background: linear-gradient(135deg, #C9A84C, #F0D080, #C9A84C, #F0D080, #C9A84C);
            box-shadow: 0 30px 80px rgba(0,0,0,0.5), 0 0 40px rgba(201,168,76,0.2);
            max-width: 880px;
            width: 100%;
        }
        .certificate-wrapper {
            background: #FFFDF5;
            border-radius: 2px;
            padding: 52px 60px;
            position: relative;
            overflow: hidden;
        }

        /* Decorative corner ornaments */
        .corner { position: absolute; width: 80px; height: 80px; opacity: 0.15; }
        .corner-tl { top: 12px; left: 12px; border-top: 3px solid #C9A84C; border-left: 3px solid #C9A84C; }
        .corner-tr { top: 12px; right: 12px; border-top: 3px solid #C9A84C; border-right: 3px solid #C9A84C; }
        .corner-bl { bottom: 12px; left: 12px; border-bottom: 3px solid #C9A84C; border-left: 3px solid #C9A84C; }
        .corner-br { bottom: 12px; right: 12px; border-bottom: 3px solid #C9A84C; border-right: 3px solid #C9A84C; }

        /* Background Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-family: 'Poppins'; font-size: 100px; font-weight: 800;
            color: rgba(79,70,229,0.04);
            white-space: nowrap;
            pointer-events: none;
            user-select: none;
            letter-spacing: 8px;
        }

        /* Certificate Content */
        .cert-header { text-align: center; margin-bottom: 32px; }
        .cert-logo-mark {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: 'Poppins'; font-size: 18px; font-weight: 800;
            color: #0F172A;
            border-bottom: 2px solid rgba(201,168,76,0.4);
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .cert-logo-mark span { color: #4F46E5; }
        .cert-seal {
            width: 72px; height: 72px;
            background: linear-gradient(135deg, #4F46E5, #6366F1);
            border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 30px;
            border: 4px solid rgba(201,168,76,0.4);
            box-shadow: 0 4px 20px rgba(79,70,229,0.3), 0 0 0 2px rgba(201,168,76,0.2);
            margin-bottom: 16px;
        }
        .cert-heading {
            font-family: 'Poppins'; font-size: 34px; font-weight: 800;
            color: #0F172A;
            letter-spacing: 2px;
            text-transform: uppercase;
            line-height: 1.1;
        }
        .cert-sub {
            font-size: 13px; color: #64748B;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-top: 8px;
        }

        .divider {
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(201,168,76,0.5), transparent);
            margin: 28px 0;
        }

        .cert-body { text-align: center; }
        .cert-presented { font-size: 14px; color: #64748B; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 12px; }
        .student-name {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            font-style: italic;
            color: #4F46E5;
            font-weight: 600;
            display: inline-block;
            position: relative;
            padding: 0 10px 6px;
            margin-bottom: 8px;
        }
        .student-name::after {
            content: '';
            position: absolute;
            bottom: 0; left: 10%; right: 10%;
            height: 2px;
            background: linear-gradient(90deg, transparent, rgba(201,168,76,0.7), transparent);
        }
        .cert-for { font-size: 14px; color: #64748B; margin: 16px 0 10px; }
        .course-name {
            font-family: 'Poppins';
            font-size: 22px;
            font-weight: 800;
            color: #0F172A;
            margin-bottom: 6px;
            line-height: 1.3;
        }

        .divider-thin {
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, #4F46E5, #F97316);
            border-radius: 2px;
            margin: 20px auto;
        }

        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 32px;
        }
        .cert-footer-col { text-align: center; }
        .cert-signature {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-style: italic;
            color: #0F172A;
            margin-bottom: 6px;
        }
        .cert-footer-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #94A3B8;
            border-top: 1px solid #E2E8F0;
            padding-top: 8px;
            margin-top: 4px;
        }
        .cert-id-box {
            background: rgba(79,70,229,0.06);
            border: 1px solid rgba(79,70,229,0.15);
            border-radius: 8px;
            padding: 10px 16px;
            text-align: center;
        }
        .cert-id-label { font-size: 10px; text-transform: uppercase; letter-spacing: 2px; color: #94A3B8; margin-bottom: 4px; }
        .cert-id-value { font-size: 14px; font-weight: 700; color: #4F46E5; font-family: 'Poppins'; }

        @media print {
            body { background: white; padding: 0; justify-content: flex-start; }
            .action-bar { display: none; }
            .certificate-outer { box-shadow: none; max-width: 100%; }
            .watermark { opacity: 0.04 !important; }
        }
    </style>
</head>
<body>
    <div class="action-bar">
        <a href="student_dash.php" class="btn btn-back">← Back to Dashboard</a>
        <button onclick="window.print()" class="btn btn-print">🖨️ Print / Save as PDF</button>
    </div>

    <div class="certificate-outer">
        <div class="certificate-wrapper">
            <!-- Corner Ornaments -->
            <div class="corner corner-tl"></div>
            <div class="corner corner-tr"></div>
            <div class="corner corner-bl"></div>
            <div class="corner corner-br"></div>

            <!-- Watermark -->
            <div class="watermark">IMPULSE TECH</div>

            <!-- Header -->
            <div class="cert-header">
                <div class="cert-logo-mark">
                    <div class="cert-seal">🎓</div>
                </div>
                <div class="cert-heading">Certificate of Completion</div>
                <div class="cert-sub">Impulse Tech Institute — Official Record</div>
            </div>

            <div class="divider"></div>

            <!-- Body -->
            <div class="cert-body">
                <div class="cert-presented">This certificate is proudly presented to</div>
                <div class="student-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="cert-for">For the successful completion of the full curriculum of</div>
                <div class="course-name"><?php echo htmlspecialchars($course_title); ?></div>
            </div>

            <div class="divider-thin"></div>

            <!-- Footer -->
            <div class="cert-footer">
                <div class="cert-footer-col">
                    <div class="cert-signature">Impulse Tech</div>
                    <div class="cert-footer-label">Issuing Authority</div>
                </div>

                <div class="cert-id-box">
                    <div class="cert-id-label">Certificate ID</div>
                    <div class="cert-id-value"><?php echo $cert_number; ?></div>
                    <div style="font-size:11px; color:#94A3B8; margin-top:4px;"><?php echo $issue_date; ?></div>
                </div>

                <div class="cert-footer-col">
                    <div class="cert-signature">✓ Verified</div>
                    <div class="cert-footer-label">Curriculum Director</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>