<?php
require_once '../includes/db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: view_sitters.php");
    exit;
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM sitters WHERE id = ?");
$stmt->execute([$id]);
$sitter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sitter) {
    echo "Sitter not found.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sitter Details</title>
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f2f5;
            padding: 40px;
        }
        .card {
            display: flex;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            max-width: 900px;
            margin: auto;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }
        .card img {
            width: 300px;
            object-fit: cover;
            background: #eee;
        }
        .card-content {
            padding: 25px;
            flex: 1;
        }
        .card-content h2 {
            margin: 0 0 15px;
            font-size: 24px;
            color: #2d3436;
        }
        .details {
            margin-bottom: 20px;
        }
        .details p {
            margin: 10px 0;
            font-size: 15px;
            color: #444;
        }
        .details p i {
            color: #0984e3;
            margin-right: 8px;
        }
        .btn-group {
            margin-top: 25px;
        }
        .btn {
            display: inline-block;
            padding: 10px 18px;
            margin-right: 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-back {
            background: #636e72;
            color: #fff;
        }
        .btn-back:hover {
            background: #2d3436;
        }
        .btn-cert {
            background: #0984e3;
            color: #fff;
        }
        .btn-cert:hover {
            background: #74b9ff;
        }
        .status {
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 10px;
        }
        .status.pending { background: #ffeaa7; color: #d35400; }
        .status.approved { background: #55efc4; color: #00b894; }
        .status.rejected { background: #fab1a0; color: #d63031; }
    </style>
</head>
<body>
    <div class="card">
        <!-- Profile Photo -->
        <img src="../uploads/sitters/<?= htmlspecialchars($sitter['profile_photo_path']) ?>"  alt="Profile Photo">

        <!-- Sitter Details -->
        <div class="card-content">
            <h2><i class="fa-solid fa-user"></i> <?= htmlspecialchars($sitter['full_name']) ?></h2>

            <div class="details">
                <p><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($sitter['email']) ?></p>
                <p><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($sitter['mobile']) ?></p>
                <p><i class="fa-solid fa-calendar-days"></i> DOB: <?= htmlspecialchars($sitter['date_of_birth']) ?></p>
                <p><i class="fa-solid fa-genderless"></i> Gender: <?= htmlspecialchars($sitter['gender']) ?></p>
                <p><i class="fa-solid fa-map-marker-alt"></i> <?= htmlspecialchars($sitter['address']) ?>, <?= htmlspecialchars($sitter['location']) ?></p>
                <p><i class="fa-solid fa-briefcase"></i> Worked before: <?= htmlspecialchars($sitter['worked_before']) ?></p>
                <p><i class="fa-solid fa-briefcase"></i> <?= htmlspecialchars($sitter['experience']) ?> years experience</p>
                <p><i class="fa-solid fa-clipboard-list"></i> <?= htmlspecialchars($sitter['experience_details']) ?></p>
                <p><i class="fa-solid fa-info-circle"></i> <?= nl2br(htmlspecialchars($sitter['bio'])) ?></p>
                <p><i class="fa-solid fa-calendar"></i> Registered on: <?= $sitter['created_at'] ?></p>
                <p>Status: 
                    <span class="status <?= strtolower($sitter['status']) ?>">
                        <?= ucfirst($sitter['status']) ?>
                    </span>
                </p>
            </div>

            <div class="btn-group">
                <a href="../uploads/sitters/<?= htmlspecialchars($sitter['certificate_path']) ?>" target="_blank" class="btn btn-cert">
                    <i class="fa-solid fa-file-pdf"></i> View Certificate
                </a>
                <a href="../uploads/sitters/<?= htmlspecialchars($sitter['id_proof_path']) ?>" target="_blank" class="btn btn-cert">
                    <i class="fa-solid fa-file-pdf"></i> View ID Proof
                </a>
                <a href="approve_sitters.php" class="btn btn-back">
                    <i class="fa-solid fa-arrow-left"></i> Back to Sitters
                </a>
            </div>
        </div>
    </div>
</body>
</html>
