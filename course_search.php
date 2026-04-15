<?php
require 'includes/header.php';
require 'includes/config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') die("Access Denied.");

// Handle Registration exactly as you wrote it
if (isset($_GET['register_id'])) {
    $user_id = $_SESSION['user_id'];
    $course_id = $_GET['register_id'];

    try {
        $stmt = $conn->prepare("INSERT INTO registrations (student_id, course_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $course_id);
        $stmt->execute();
        echo "<script>alert('Registration Successful!'); window.location='student_dashboard.php';</script>";
    } catch(mysqli_sql_exception $e) {
        echo "<script>alert('You are already registered for this course.'); window.location='student_dashboard.php';</script>";
    }
}
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Available Courses</h4>
        <div style="width: 250px;">
            <input type="text" id="searchBox" class="form-control" placeholder="Search course..." onkeyup="performAjaxSearch()">
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="courseTable">
                <thead style="background-color: #d1e7dd;">
                    <tr>
                        <th width="5%">#</th>
                        <th width="15%">Code</th>
                        <th width="50%">Course Name</th>
                        <th width="10%">Credits</th>
                        <th width="20%">Action</th>
                    </tr>
                </thead>
                <tbody id="courseData">
                    </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function performAjaxSearch() {
    let searchQuery = document.getElementById("searchBox").value;
    
    // Create the AJAX request
    let xhr = new XMLHttpRequest();
    xhr.open("POST", "ajax_search.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    
    // When the server responds, put the HTML inside the tbody
    xhr.onload = function() {
        if (this.status == 200) {
            document.getElementById("courseData").innerHTML = this.responseText;
        }
    };
    
    // Send the search text
    xhr.send("search=" + encodeURIComponent(searchQuery));
}

// Run the search automatically when the page loads so the table isn't empty
window.onload = performAjaxSearch;
</script>

<?php require 'includes/footer.php'; ?>