<?php
require 'includes/header.php';
require 'includes/config.php';

// Security check
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    die("Access Denied.");
}

// --- 1. COURSE MANAGEMENT ACTIONS ---
// Add Course
if (isset($_POST['add_course'])) {
    $stmt = $conn->prepare("INSERT INTO courses (course_code, course_name, credit_hours) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $_POST['code'], $_POST['name'], $_POST['credits']);
    $stmt->execute();
    echo "<div class='alert alert-success mt-3 container'>Course added successfully!</div>";
}
// Update Course
if (isset($_POST['update_course'])) {
    $stmt = $conn->prepare("UPDATE courses SET course_code=?, course_name=?, credit_hours=? WHERE id=?");
    $stmt->bind_param("ssii", $_POST['edit_code'], $_POST['edit_name'], $_POST['edit_credits'], $_POST['course_id']);
    $stmt->execute();
    echo "<div class='alert alert-info mt-3 container'>Course updated successfully!</div>";
}
// Delete Course
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    $stmt->execute();
    echo "<div class='alert alert-warning mt-3 container'>Course deleted.</div>";
}

// Fetch all Courses
$courses = $conn->query("SELECT * FROM courses");

// Fetch all Students (to view their uploaded PDFs)
$students = $conn->query("SELECT id, full_name, email, matric_card_pdf FROM users WHERE role = 'student'");
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <h2>Admin Dashboard</h2>
            <p class="text-muted">Manage system courses and view student documents here.</p>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4 bg-dark text-white">
        <div class="card-body">
            <h5 class="mb-3 text-warning">Add New Course</h5>
            <form method="POST" class="row g-2">
                <div class="col-md-3"><input type="text" name="code" class="form-control" placeholder="Course Code (e.g. DFP40443)" required></div>
                <div class="col-md-5"><input type="text" name="name" class="form-control" placeholder="Course Name" required></div>
                <div class="col-md-2"><input type="number" name="credits" class="form-control" placeholder="Credit Hours" required></div>
                <div class="col-md-2"><button type="submit" name="add_course" class="btn btn-warning w-100 fw-bold">Add Course</button></div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-5">
        <div class="card-body">
            <h5 class="mb-3">Existing Courses (Update / Delete)</h5>
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Credits</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $courses->fetch_assoc()): ?>
                    <tr>
                        <form method="POST">
                            <td><input type="text" name="edit_code" value="<?= htmlspecialchars($row['course_code']) ?>" class="form-control form-control-sm"></td>
                            <td><input type="text" name="edit_name" value="<?= htmlspecialchars($row['course_name']) ?>" class="form-control form-control-sm"></td>
                            <td><input type="number" name="edit_credits" value="<?= $row['credit_hours'] ?>" class="form-control form-control-sm" style="width: 80px;"></td>
                            <td>
                                <input type="hidden" name="course_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="update_course" class="btn btn-sm btn-primary">Update</button>
                                <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this course permanently?')">Delete</a>
                            </td>
                        </form>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-5">
        <div class="card-body">
            <h5 class="mb-3">Registered Students & Documents</h5>
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="5%">ID</th>
                        <th width="35%">Student Name</th>
                        <th width="35%">Email</th>
                        <th width="25%">Matric Card (PDF)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students->num_rows > 0): ?>
                        <?php while($student = $students->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= $student['id'] ?></td>
                            <td><?= htmlspecialchars($student['full_name']) ?></td>
                            <td><?= htmlspecialchars($student['email']) ?></td>
                            <td>
                                <?php if (!empty($student['matric_card_pdf']) && file_exists($student['matric_card_pdf'])): ?>
                                    <a href="<?= htmlspecialchars($student['matric_card_pdf']) ?>" target="_blank" class="btn btn-sm btn-success w-100 fw-bold">
                                        📄 View Document
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-secondary w-100 py-2">Not Uploaded</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">No students found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>