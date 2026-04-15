<?php
require 'includes/header.php';
require 'includes/config.php';

$error = ''; $success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = 'student'; 
    
    // Task 4: Server-side validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } else {
        if (empty($error)) {
            // Task 1: Hashing
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Removed profile_pic from SQL and bind_param
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);
            
            if ($stmt->execute()) {
                // Clickable login link inside the success message
                $success = "Registration successful! <a href='login.php' class='alert-link fw-bold text-decoration-underline'>Click here to login.</a>";
            } else {
                $error = "Email already exists!";
            }
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h3 class="mb-4 text-center">System Registration</h3>
                
                <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
                <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>
                
                <form method="POST" onsubmit="return validateForm()">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter your full name" required>
                    </div>
                    <div class="mb-3">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                    </div>
                    <div class="mb-4">
                        <label>Password</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Create a password (min 6 chars)" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2">Register Account</button>
                    
                    <div class="mt-4 text-center">
                        <p class="mb-0 text-muted">Already have an account? <a href="login.php" class="text-primary fw-bold text-decoration-none">Login here</a></p>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<script>
function validateForm() {
    let pw = document.getElementById("password").value;
    if(pw.length < 6) { 
        alert("Password must be at least 6 characters."); 
        return false; 
    }
    return true;
}
</script>
<?php require 'includes/footer.php'; ?>