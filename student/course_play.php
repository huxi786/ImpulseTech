<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Security: Verify enrollment with prepared statement
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'active'");
$stmt->bind_param("ii", $user_id, $course_id);
$stmt->execute();
$enroll_check = $stmt->get_result();
$stmt->close();

if ($enroll_check->num_rows === 0) {
    header("Location: ../404.php?msg=not_enrolled");
    exit();
}

// Fetch course info with prepared statement
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

// --- HANDLE MARK AS COMPLETE ---
if (isset($_POST['mark_complete'])) {
    $completed_lesson_id = intval($_POST['lesson_id']);
    $stmt = $conn->prepare("INSERT IGNORE INTO lesson_progress (student_id, lesson_id, status) VALUES (?, ?, 'completed')");
    $stmt->bind_param("ii", $user_id, $completed_lesson_id);
    $stmt->execute();
    $stmt->close();
    header("Location: course_play.php?id=$course_id&lesson=" . $completed_lesson_id);
    exit();
}

// Fetch all lessons with prepared statement
$stmt = $conn->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY sequence_num ASC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$lessons_result = $stmt->get_result();
$lessons = [];
while ($row = $lessons_result->fetch_assoc()) { $lessons[] = $row; }
$stmt->close();

// FIX: Pre-fetch ALL completed lesson IDs in ONE query (eliminates N+1)
$completed_ids = [];
if (!empty($lessons)) {
    $lesson_ids = array_column($lessons, 'id');
    $placeholders = implode(',', array_fill(0, count($lesson_ids), '?'));
    $types = str_repeat('i', count($lesson_ids) + 1);
    $params = array_merge([$user_id], $lesson_ids);
    $stmt = $conn->prepare("SELECT lesson_id FROM lesson_progress WHERE student_id = ? AND lesson_id IN ($placeholders)");
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $prog_res = $stmt->get_result();
    while ($r = $prog_res->fetch_assoc()) { $completed_ids[] = $r['lesson_id']; }
    $stmt->close();
}

// FIX: Get active lesson from URL param, fallback to first lesson
$active_lesson_id = isset($_GET['lesson']) ? intval($_GET['lesson']) : (isset($lessons[0]) ? $lessons[0]['id'] : 0);
$current_lesson = null;
foreach ($lessons as $l) {
    if ($l['id'] === $active_lesson_id) { $current_lesson = $l; break; }
}
if (!$current_lesson && !empty($lessons)) { $current_lesson = $lessons[0]; $active_lesson_id = $current_lesson['id']; }

$is_completed = in_array($active_lesson_id, $completed_ids);
$total_lessons = count($lessons);
$completed_count = count($completed_ids);
$progress_pct = $total_lessons > 0 ? round(($completed_count / $total_lessons) * 100) : 0;

// YouTube embed fixer
function getEmbedUrl($url) {
    $parsedUrl = parse_url($url);
    if (isset($parsedUrl['host'])) {
        if (strpos($parsedUrl['host'], 'youtube.com') !== false) {
            if (isset($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $q);
                if (isset($q['v'])) return 'https://www.youtube.com/embed/' . $q['v'] . '?autoplay=0&rel=0';
            }
            if (strpos($parsedUrl['path'], '/embed/') === 0) return $url;
        } elseif (strpos($parsedUrl['host'], 'youtu.be') !== false) {
            return 'https://www.youtube.com/embed/' . trim($parsedUrl['path'], '/') . '?autoplay=0&rel=0';
        }
    }
    return $url;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> | Impulse Tech Player</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-dark: #0F172A;
            --primary-blue: #4F46E5;
            --primary-glow: rgba(79,70,229,0.15);
            --accent-orange: #F97316;
            --bg-light: #F1F5F9;
            --bg-white: #FFFFFF;
            --text-main: #334155;
            --text-muted: #64748B;
            --sidebar-w: 340px;
            --header-h: 70px;
            --border-radius: 12px;
            --border-radius-sm: 8px;
            --transition: all 0.35s cubic-bezier(0.16,1,0.3,1);
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.06);
            --shadow-md: 0 8px 25px rgba(79,70,229,0.1);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg-light); color: var(--text-main); display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        a { text-decoration: none; }

        /* ── Header ── */
        header {
            height: var(--header-h);
            background: var(--primary-dark);
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            position: sticky;
            top: 0;
            z-index: 200;
            flex-shrink: 0;
        }
        .logo { font-family: 'Poppins'; font-size: 20px; font-weight: 800; color: #fff; white-space: nowrap; }
        .logo span { color: var(--primary-blue); }
        .header-center { flex-grow: 1; }
        .course-title-header {
            font-size: 14px;
            font-weight: 600;
            color: #CBD5E1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .progress-bar-header {
            height: 4px;
            background: rgba(255,255,255,0.1);
            border-radius: 2px;
            margin-top: 6px;
            overflow: hidden;
        }
        .progress-fill-header {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-orange));
            border-radius: 2px;
            transition: width 0.6s ease;
        }
        .header-actions { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        .btn-back {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            color: #CBD5E1;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            transition: var(--transition);
            white-space: nowrap;
        }
        .btn-back:hover { background: rgba(255,255,255,0.13); color: #fff; }
        .progress-badge {
            background: rgba(79,70,229,0.2);
            border: 1px solid rgba(79,70,229,0.3);
            color: #818CF8;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 20px;
            white-space: nowrap;
        }
        
        /* ── Main Layout ── */
        .player-layout {
            display: grid;
            grid-template-columns: 1fr var(--sidebar-w);
            flex-grow: 1;
            overflow: hidden;
        }

        /* ── Video Area ── */
        .video-area {
            overflow-y: auto;
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .video-wrapper {
            width: 100%;
            background: #000;
            border-radius: var(--border-radius);
            overflow: hidden;
            aspect-ratio: 16/9;
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
        }
        .video-wrapper iframe { width: 100%; height: 100%; border: none; display: block; }
        .no-video {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            aspect-ratio: 16/9;
            background: linear-gradient(135deg, #0F172A, #1E293B);
            border-radius: var(--border-radius);
            color: #64748B;
        }
        .no-video-icon { font-size: 64px; margin-bottom: 16px; }
        .no-video h3 { font-family: 'Poppins'; color: #94A3B8; margin-bottom: 8px; }

        /* Lesson Info Card */
        .lesson-info-card {
            background: var(--bg-white);
            border-radius: var(--border-radius);
            padding: 24px 28px;
            border: 1px solid rgba(226,232,240,0.8);
            box-shadow: var(--shadow-sm);
        }
        .lesson-info-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
        .lesson-title { font-family: 'Poppins'; font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 6px; }
        .lesson-section-tag {
            font-size: 12px; font-weight: 600; color: var(--primary-blue);
            background: rgba(79,70,229,0.08);
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        .lesson-summary { color: var(--text-muted); font-size: 14px; line-height: 1.7; margin-top: 14px; }

        .btn-complete {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 22px;
            background: linear-gradient(135deg, #10B981, #059669);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(16,185,129,0.25);
        }
        .btn-complete:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(16,185,129,0.35); }
        .btn-completed {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 22px;
            background: rgba(16,185,129,0.1);
            color: #10B981;
            border: 1.5px solid rgba(16,185,129,0.3);
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: default;
            white-space: nowrap;
        }
        .nav-buttons { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
        .btn-nav {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 18px;
            background: rgba(79,70,229,0.07);
            border: 1.5px solid rgba(79,70,229,0.2);
            color: var(--primary-blue);
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-nav:hover { background: var(--primary-blue); color: #fff; border-color: var(--primary-blue); }
        .btn-nav:disabled { opacity: 0.4; cursor: not-allowed; pointer-events: none; }
        .btn-certificate {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 18px;
            background: linear-gradient(135deg, var(--accent-orange), #EA580C);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 12px rgba(249,115,22,0.25);
        }
        .btn-certificate:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(249,115,22,0.35); }

        /* ── Sidebar Playlist ── */
        .playlist-sidebar {
            background: var(--bg-white);
            border-left: 1px solid #E2E8F0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .playlist-header {
            padding: 20px 20px 16px;
            background: var(--primary-dark);
            border-bottom: 1px solid rgba(255,255,255,0.06);
            flex-shrink: 0;
        }
        .playlist-header h3 {
            font-family: 'Poppins';
            font-size: 14px;
            font-weight: 700;
            color: #F8FAFC;
            margin-bottom: 10px;
        }
        .progress-bar-sidebar {
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 3px;
            overflow: hidden;
        }
        .progress-fill-sidebar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-orange));
            border-radius: 3px;
            transition: width 0.6s ease;
        }
        .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 11.5px;
            color: #64748B;
            margin-top: 6px;
        }
        .lesson-list { overflow-y: auto; flex-grow: 1; }
        .lesson-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-bottom: 1px solid rgba(226,232,240,0.5);
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            color: inherit;
        }
        .lesson-item:hover { background: rgba(79,70,229,0.04); }
        .lesson-item.active {
            background: rgba(79,70,229,0.07);
            border-left: 3px solid var(--primary-blue);
        }
        .lesson-num {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #F1F5F9;
            border: 2px solid #CBD5E1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            flex-shrink: 0;
        }
        .lesson-num.completed {
            background: linear-gradient(135deg, #10B981, #059669);
            border-color: #10B981;
            color: #fff;
        }
        .lesson-num.active-num {
            background: linear-gradient(135deg, var(--primary-blue), #6366F1);
            border-color: var(--primary-blue);
            color: #fff;
        }
        .lesson-item-info { flex-grow: 1; overflow: hidden; }
        .lesson-item-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--primary-dark);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lesson-item.active .lesson-item-title { color: var(--primary-blue); }
        .lesson-item-section {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 3px;
        }

        @media (max-width: 900px) {
            .player-layout { grid-template-columns: 1fr; }
            .playlist-sidebar { border-left: none; border-top: 1px solid #E2E8F0; max-height: 320px; }
            body { overflow: auto; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <a href="../index.php" class="logo">Impulse<span>Tech</span></a>
        <div class="header-center">
            <div class="course-title-header"><?php echo htmlspecialchars($course['title']); ?></div>
            <div class="progress-bar-header">
                <div class="progress-fill-header" style="width: <?php echo $progress_pct; ?>%"></div>
            </div>
        </div>
        <div class="header-actions">
            <span class="progress-badge"><?php echo $completed_count; ?>/<?php echo $total_lessons; ?> Lessons</span>
            <a href="student_dash.php" class="btn-back">← Dashboard</a>
        </div>
    </header>

    <div class="player-layout">
        <!-- Video + Info Area -->
        <div class="video-area">
            <?php if ($current_lesson): ?>
                <div class="video-wrapper">
                    <iframe src="<?php echo getEmbedUrl(htmlspecialchars($current_lesson['video_url'])); ?>" allowfullscreen loading="lazy"></iframe>
                </div>

                <div class="lesson-info-card">
                    <div class="lesson-info-top">
                        <div>
                            <div class="lesson-title"><?php echo htmlspecialchars($current_lesson['title']); ?></div>
                            <?php if (!empty($current_lesson['section_name'])): ?>
                                <span class="lesson-section-tag"><?php echo htmlspecialchars($current_lesson['section_name']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($is_completed): ?>
                            <div class="btn-completed">✅ Completed</div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="lesson_id" value="<?php echo $current_lesson['id']; ?>">
                                <button type="submit" name="mark_complete" class="btn-complete">✓ Mark as Complete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($current_lesson['summary'])): ?>
                        <p class="lesson-summary"><?php echo nl2br(htmlspecialchars($current_lesson['summary'])); ?></p>
                    <?php endif; ?>

                    <!-- Navigation Buttons -->
                    <?php
                    $current_index = 0;
                    foreach ($lessons as $idx => $l) {
                        if ($l['id'] === $active_lesson_id) { $current_index = $idx; break; }
                    }
                    $prev_lesson = $current_index > 0 ? $lessons[$current_index - 1] : null;
                    $next_lesson = $current_index < count($lessons) - 1 ? $lessons[$current_index + 1] : null;
                    ?>
                    <div class="nav-buttons">
                        <?php if ($prev_lesson): ?>
                            <a href="course_play.php?id=<?php echo $course_id; ?>&lesson=<?php echo $prev_lesson['id']; ?>" class="btn-nav">← Previous</a>
                        <?php endif; ?>
                        <?php if ($next_lesson): ?>
                            <a href="course_play.php?id=<?php echo $course_id; ?>&lesson=<?php echo $next_lesson['id']; ?>" class="btn-nav">Next →</a>
                        <?php endif; ?>
                        <?php if ($progress_pct === 100): ?>
                            <a href="certificate.php?course_id=<?php echo $course_id; ?>" class="btn-certificate">🏆 Get Certificate</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="no-video">
                    <div class="no-video-icon">🎬</div>
                    <h3>No Lessons Available Yet</h3>
                    <p>The instructor is preparing the curriculum. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Playlist Sidebar -->
        <aside class="playlist-sidebar">
            <div class="playlist-header">
                <h3>📚 Course Content</h3>
                <div class="progress-bar-sidebar">
                    <div class="progress-fill-sidebar" style="width: <?php echo $progress_pct; ?>%"></div>
                </div>
                <div class="progress-label">
                    <span><?php echo $completed_count; ?> of <?php echo $total_lessons; ?> complete</span>
                    <span><?php echo $progress_pct; ?>%</span>
                </div>
            </div>
            <div class="lesson-list">
                <?php foreach ($lessons as $idx => $lesson):
                    $is_done = in_array($lesson['id'], $completed_ids);
                    $is_active = ($lesson['id'] === $active_lesson_id);
                ?>
                <a href="course_play.php?id=<?php echo $course_id; ?>&lesson=<?php echo $lesson['id']; ?>"
                   class="lesson-item <?php echo $is_active ? 'active' : ''; ?>">
                    <div class="lesson-num <?php echo $is_done ? 'completed' : ($is_active ? 'active-num' : ''); ?>">
                        <?php echo $is_done ? '✓' : ($idx + 1); ?>
                    </div>
                    <div class="lesson-item-info">
                        <div class="lesson-item-title"><?php echo htmlspecialchars($lesson['title']); ?></div>
                        <?php if (!empty($lesson['section_name'])): ?>
                            <div class="lesson-item-section"><?php echo htmlspecialchars($lesson['section_name']); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($is_active): ?>
                        <span style="font-size:10px; background: var(--primary-blue); color:#fff; padding: 3px 7px; border-radius: 10px; font-weight:700; white-space:nowrap;">▶ NOW</span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>
</body>
</html>