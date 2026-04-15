<?php
session_start();
require 'includes/config.php';

// Security check
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
    die("Access Denied.");
}

if (isset($_POST['search'])) {
    // 1. Clean the input (removes accidental spaces at the beginning/end)
    $searchTerm = trim($_POST['search']);
    $search = "%" . $searchTerm . "%";
    $user_id = $_SESSION['user_id'];

    // 2. Fetch the courses the student is already registered for
    $registered_ids = [];
    $reg_check = $conn->prepare("SELECT course_id FROM registrations WHERE student_id = ?");
    $reg_check->bind_param("i", $user_id);
    $reg_check->execute();
    $res = $reg_check->get_result();
    while($r = $res->fetch_assoc()) { 
        $registered_ids[] = $r['course_id']; 
    }

    // 3. Search Database (This explicitly checks BOTH course_code AND course_name)
    $stmt = $conn->prepare("SELECT * FROM courses WHERE course_code LIKE ? OR course_name LIKE ?");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $courses = $stmt->get_result();

    // 4. Output the table rows
    if ($courses->num_rows > 0) {
        $n = 1;
        while ($row = $courses->fetch_assoc()) {
            $is_reg = in_array($row['id'], $registered_ids);
            
            echo "<tr>";
            echo "<td>" . $n++ . "</td>";
            echo "<td class='fw-bold text-uppercase'>" . htmlspecialchars($row['course_code']) . "</td>";
            echo "<td>" . htmlspecialchars($row['course_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['credit_hours']) . "</td>";
            echo "<td>";
            
            // Show Green Registered button or Blue Register button
            if ($is_reg) {
                echo "<button class='btn btn-sm btn-success disabled w-100 fw-bold'>Registered</button>";
            } else {
                echo "<a href='?register_id={$row['id']}' class='btn btn-sm btn-primary w-100'>Register</a>";
            }
            
            echo "</td>";
            echo "</tr>";
        }
    } else {
        // Message if neither the Code nor the Name matches anything
        echo "<tr><td colspan='5' class='text-center text-muted py-3'>No courses found matching '<b>" . htmlspecialchars($searchTerm) . "</b>'.</td></tr>";
    }
}
?>