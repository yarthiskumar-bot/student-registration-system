<?php
require 'includes/header.php';
require 'includes/config.php';

// Security check
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
    die("Access Denied.");
}

$msg = "";
$student_id = $_SESSION['user_id'];

// --- 1. UPLOAD SUPPORTING DOCUMENT ACTION ---
if (isset($_POST['upload_doc'])) {
    if (isset($_FILES['matric_card']) && $_FILES['matric_card']['error'] == 0) {
        $allowed_ext = 'pdf';
        $allowed_mime = 'application/pdf';
        $max_size = 5 * 1024 * 1024; // 5MB limit

        $filename = $_FILES['matric_card']['name'];
        $file_tmp = $_FILES['matric_card']['tmp_name'];
        $file_size = $_FILES['matric_card']['size'];
        $file_type = mime_content_type($file_tmp);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Validate File Type and Size
        if ($ext == $allowed_ext && $file_type == $allowed_mime) {
            if ($file_size <= $max_size) {
                // Ensure directory exists
                $upload_dir = 'uploads/documents/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                // Generate a unique filename to prevent overwriting
                $new_filename = "matric_" . $student_id . "_" . time() . ".pdf";
                $dest = $upload_dir . $new_filename;

                // Move file and update database
                if (move_uploaded_file($file_tmp, $dest)) {
                    $stmt = $conn->prepare("UPDATE users SET matric_card_pdf = ? WHERE id = ?");
                    $stmt->bind_param("si", $dest, $student_id);
                    if ($stmt->execute()) {
                        $msg = "<div class='alert alert-success'>Matric Card PDF uploaded successfully!</div>";
                    }
                } else {
                    $msg = "<div class='alert alert-danger'>Failed to move uploaded file. Check folder permissions.</div>";
                }
            } else {
                $msg = "<div class='alert alert-danger'>File size exceeds the 5MB limit.</div>";
            }
        } else {
            $msg = "<div class='alert alert-danger'>Invalid file format. Only PDF files are allowed.</div>";
        }
    } else {
        $msg = "<div class='alert alert-danger'>Please select a valid PDF file to upload.</div>";
    }
}

// --- 2. DROP COURSE ACTION ---
if (isset($_GET['drop_id'])) {
    $drop_id = $_GET['drop_id'];
    $stmt = $conn->prepare("DELETE FROM registrations WHERE id = ? AND student_id = ?");
    $stmt->bind_param("ii", $drop_id, $student_id);
    if ($stmt->execute()) {
        $msg = "<div class='alert alert-warning'>Course dropped successfully.</div>";
    }
}

// --- 3. Fetch User's Current Document ---
$stmt_user = $conn->prepare("SELECT matric_card_pdf FROM users WHERE id = ?");
$stmt_user->bind_param("i", $student_id);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$current_doc = $user_data['matric_card_pdf'];

// --- 4. VIEW REGISTERED COURSES ---
$stmt = $conn->prepare("
    SELECT r.id as reg_id, c.course_code, c.course_name, c.credit_hours 
    FROM registrations r 
    JOIN courses c ON r.course_id = c.id 
    WHERE r.student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$my_courses = $stmt->get_result();
?>

<div class="container mt-4">
    <?php if($msg) echo $msg; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Supporting Document (Matric Card)</h5>
            <form method="POST" enctype="multipart/form-data" class="row g-2 align-items-center">
                <div class="col-md-8">
                    <input type="file" name="matric_card" class="form-control" accept="application/pdf" required>
                    <small class="text-muted">Allowed format: PDF only. Max size: 5MB.</small>
                </div>
                <div class="col-md-4">
                    <button type="submit" name="upload_doc" class="btn btn-success w-100 fw-bold">Upload Document</button>
                </div>
            </form>

            <?php if (!empty($current_doc) && file_exists($current_doc)): ?>
                <div class="mt-3 p-3 bg-light rounded border">
                    <span class="text-success fw-bold">✔ Document Uploaded:</span> 
                    <a href="<?= htmlspecialchars($current_doc) ?>" target="_blank" class="btn btn-sm btn-outline-primary ms-2">View Current PDF</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">My Registered Courses</h4>
        <a href="course_search.php" class="btn btn-primary fw-bold">+ Add New Course</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <table class="table table-bordered table-striped align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th width="15%">Code</th>
                        <th width="50%">Course Name</th>
                        <th width="15%">Credits</th>
                        <th width="20%">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($my_courses->num_rows > 0): ?>
                        <?php while($row = $my_courses->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['course_code']) ?></td>
                            <td><?= htmlspecialchars($row['course_name']) ?></td>
                            <td><?= htmlspecialchars($row['credit_hours']) ?></td>
                            <td>
                                <a href="?drop_id=<?= $row['reg_id'] ?>" class="btn btn-sm btn-danger w-100" onclick="return confirm('Are you sure you want to drop this course?')">Drop Course</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">You have no registered courses yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>