<?php
session_start();
require_once '../includes/db_connect.php';

// Check session and determine user type
if (isset($_SESSION['user_id'])) {
    $sender_type = 'User';
    $sender_id   = (int)$_SESSION['user_id'];
} elseif (isset($_SESSION['sitter_id'])) {
    $sender_type = 'Sitter';
    $sender_id   = (int)$_SESSION['sitter_id'];
} else {
    header("Location: login.php");
    exit;
}

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback_text = trim($_POST['feedback_text'] ?? '');
    $type = $_POST['type'] ?? 'Feedback';

    if ($feedback_text !== '') {
        $stmt = $conn->prepare("INSERT INTO feedbacks (sender_type, sender_id, feedback_text, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$sender_type, $sender_id, $feedback_text, $type]);
        $msg = "<div class='alert alert-success text-center'>✅ $type submitted successfully!</div>";
    } else {
        $msg = "<div class='alert alert-warning text-center'>⚠️ Please enter your feedback or complaint.</div>";
    }
}

// Fetch only logged-in user's feedbacks
$stmt = $conn->prepare("SELECT * FROM feedbacks WHERE sender_type=? AND sender_id=? ORDER BY created_at DESC");
$stmt->execute([$sender_type, $sender_id]);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Feedbacks & Complaints - PawPal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Inter', sans-serif;
        }
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
        }
        h3 i { color: #198754; }
        textarea { resize: none; }
        .btn-success {
            background: linear-gradient(90deg, #198754, #16a34a);
            border: none;
            font-weight: 500;
        }
        .btn-success:hover { background: #157347; }
        .badge-status {
            font-size: 0.8rem;
            padding: 6px 10px;
            border-radius: 8px;
        }
        .badge-pending { background: #ffc107; color: #212529; }
        .badge-replied { background: #198754; }
        .reply-box {
            background: #f1f9f2;
            border-left: 4px solid #198754;
            padding: 10px 15px;
            border-radius: 10px;
            margin-top: 8px;
        }
        .feedback-type {
            font-weight: 500;
            color: #0d6efd;
        }
        .toggle-reply {
            cursor: pointer;
            font-size: 0.9rem;
            color: #0d6efd;
        }
        .toggle-reply i {
            transition: transform 0.3s;
        }
        .toggle-reply.collapsed i {
            transform: rotate(90deg);
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card p-4">
                <h3 class="text-center mb-4"><i class="bi bi-chat-dots-fill me-2"></i>Feedback & Complaints</h3>

                <?= $msg ?? '' ?>

                <div class="row g-4">
                    <!-- Submit form -->
                    <div class="col-md-5">
                        <h5 class="mb-3">Submit New</h5>
                        <form method="post">
                            <div class="mb-3">
                                <select name="type" class="form-select shadow-sm" required>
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

                    <!-- Feedback list -->
                    <div class="col-md-7">
                        <h5 class="mb-3">My Previous Feedbacks</h5>
                        <?php if ($feedbacks): ?>
                            <ul class="list-group">
                                <?php foreach ($feedbacks as $f): ?>
                                    <?php 
                                        $status = htmlspecialchars($f['status']);
                                        $badgeClass = $status === 'Replied' ? 'badge-replied' : 'badge-pending';
                                        $type = htmlspecialchars($f['type']);
                                    ?>
                                    <li class="list-group-item mb-2 rounded shadow-sm">
                                        <span class="feedback-type"><i class="bi bi-chat-quote-fill me-1"></i><?= $type ?></span>
                                        <p class="mt-1 mb-1"><?= nl2br(htmlspecialchars($f['feedback_text'])) ?></p>
                                        <small class="text-muted">Submitted: <?= date('Y-m-d H:i', strtotime($f['created_at'])) ?></small><br>
                                        <span class="badge badge-status <?= $badgeClass; ?> mt-1"><?= $status; ?></span>

                                        <?php if ($status === 'Replied' && !empty($f['admin_reply'])): ?>
                                            <div class="mt-2">
                                                <span class="toggle-reply collapsed" data-bs-toggle="collapse" href="#reply<?= $f['id']; ?>">
                                                    <i class="bi bi-caret-down-fill me-1"></i>View Admin Reply
                                                </span>
                                                <div class="collapse mt-2" id="reply<?= $f['id']; ?>">
                                                    <div class="reply-box">
                                                        <strong><i class="bi bi-person-check-fill me-1 text-success"></i>Admin Reply:</strong>
                                                        <div><?= htmlspecialchars($f['admin_reply']) ?></div>
                                                        <small class="text-muted">Replied: <?= date('Y-m-d H:i', strtotime($f['replied_at'])) ?></small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted">No feedback or complaint submitted yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="index.php" class="btn btn-outline-secondary">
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
