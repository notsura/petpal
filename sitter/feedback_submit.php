<?php
session_start();
require_once '../includes/db_connect.php';

// Identify sender type
if (isset($_SESSION['user_id'])) {
    $sender_type = 'User';
    $sender_id   = (int)$_SESSION['user_id'];
} elseif (isset($_SESSION['sitter_id'])) {
    $sender_type = 'Sitter';
    $sender_id   = (int)$_SESSION['sitter_id'];
} else {
    header("Location: ../login.php");
    exit;
}

// Handle form submission
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback_text = trim($_POST['feedback_text'] ?? '');
    $feedback_type = $_POST['feedback_type'] ?? 'Feedback';

    if ($feedback_text !== '') {
        $stmt = $conn->prepare("INSERT INTO feedbacks (sender_type, sender_id, feedback_text, type, created_at, status) VALUES (?, ?, ?, ?, NOW(), 'Pending')");
        $stmt->execute([$sender_type, $sender_id, $feedback_text, $feedback_type]);
        $msg = "<div class='alert alert-success text-center'><i class='bi bi-check-circle-fill me-2'></i>$feedback_type submitted successfully!</div>";
    } else {
        $msg = "<div class='alert alert-warning text-center'><i class='bi bi-exclamation-circle-fill me-2'></i>Please enter your feedback or complaint.</div>";
    }
}

// Fetch only this user's feedbacks
$stmt = $conn->prepare("SELECT * FROM feedbacks WHERE sender_type=? AND sender_id=? ORDER BY created_at DESC");
$stmt->execute([$sender_type, $sender_id]);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Feedback & Complaints - PawPal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #f7f9fc 0%, #e9f5ee 100%);
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
        }
        .feedback-card {
            border: none;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            padding: 2rem;
        }
        textarea { resize: none; }
        .feedback-list .list-group-item {
            border-radius: 12px;
            margin-bottom: 12px;
            transition: 0.2s;
        }
        .feedback-list .list-group-item:hover {
            transform: scale(1.01);
            box-shadow: 0 3px 8px rgba(0,0,0,0.08);
        }
        .badge-status {
            font-size: 0.8rem;
            padding: 6px 10px;
            border-radius: 8px;
        }
        .badge-pending { background-color: #ffc107; color: #212529; }
        .badge-replied { background-color: #198754; }
        .badge-type-feedback { background-color: #0d6efd; }
        .badge-type-complaint { background-color: #dc3545; }
        .reply-box {
            background: #f4f8f5;
            border-left: 4px solid #198754;
            padding: 12px 16px;
            border-radius: 8px;
            margin-top: 8px;
            font-size: 0.95rem;
        }
        .toggle-reply {
            font-size: 0.9rem;
            cursor: pointer;
            color: #0d6efd;
            display: inline-flex;
            align-items: center;
        }
        .toggle-reply i {
            transition: transform 0.2s;
        }
        .toggle-reply.collapsed i {
            transform: rotate(90deg);
        }
        .form-section {
            background: #f9fbfd;
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid #e6e6e6;
        }
        .btn-success {
            background: #198754;
            border: none;
        }
        .btn-success:hover { background: #157347; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="feedback-card">
                <h3 class="text-center mb-4">
                    <i class="bi bi-chat-text-fill text-success me-2"></i>
                    Feedback & Complaints
                </h3>

                <?= $msg ?>

                <div class="row g-4">
                    <!-- Left: Submit form -->
                    <div class="col-lg-5">
                        <div class="form-section">
                            <h5 class="mb-3 text-success"><i class="bi bi-pencil-square me-2"></i>Submit New</h5>
                            <form method="post">
                                <div class="mb-3">
                                    <label class="form-label">Type</label>
                                    <select name="feedback_type" class="form-select shadow-sm" required>
                                        <option value="Feedback">Feedback</option>
                                        <option value="Complaint">Complaint</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <textarea name="feedback_text" class="form-control shadow-sm" rows="5" placeholder="Write your feedback or complaint..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-send-fill me-2"></i>Submit
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Right: History -->
                    <div class="col-lg-7">
                        <h5 class="mb-3 text-primary"><i class="bi bi-clock-history me-2"></i>My Previous Submissions</h5>
                        <?php if ($feedbacks): ?>
                            <ul class="list-group feedback-list">
                                <?php foreach ($feedbacks as $f): ?>
                                    <?php
                                        $status = htmlspecialchars($f['status']);
                                        $badgeStatus = $status === 'Replied' ? 'badge-replied' : 'badge-pending';
                                        $type = htmlspecialchars($f['type'] ?? 'Feedback');
                                        $badgeType = $type === 'Complaint' ? 'badge-type-complaint' : 'badge-type-feedback';
                                    ?>
                                    <li class="list-group-item shadow-sm">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge <?= $badgeType; ?>"><?= $type; ?></span>
                                            <span class="badge badge-status <?= $badgeStatus; ?>"><?= $status; ?></span>
                                        </div>
                                        <p class="mt-2 mb-1">
                                            <strong><i class="bi bi-chat-dots-fill me-1 text-success"></i>Message:</strong> 
                                            <?= nl2br(htmlspecialchars($f['feedback_text'])) ?>
                                        </p>
                                        <small class="text-muted">Submitted: <?= date('Y-m-d H:i', strtotime($f['created_at'])) ?></small>

                                        <?php if ($status === 'Replied' && !empty($f['admin_reply'])): ?>
                                            <div class="mt-2">
                                                <span class="toggle-reply collapsed" data-bs-toggle="collapse" href="#reply<?= $f['id']; ?>">
                                                    <i class="bi bi-caret-down-fill me-1"></i>View Admin Reply
                                                </span>
                                                <div class="collapse mt-2" id="reply<?= $f['id']; ?>">
                                                    <div class="reply-box">
                                                        <strong><i class="bi bi-person-check-fill me-1 text-success"></i>Admin Reply:</strong>
                                                        <div><?= nl2br(htmlspecialchars($f['admin_reply'])) ?></div>
                                                        <small class="text-muted">Replied at: <?= date('Y-m-d H:i', strtotime($f['replied_at'])) ?></small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted">No feedback or complaints submitted yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
