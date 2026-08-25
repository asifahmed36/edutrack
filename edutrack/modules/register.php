<?php
include "../config/database.php";
session_start();

if (isset($_SESSION["student_id"])) {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $conn->real_escape_string(trim($_POST["student_name"]));
    $email = $conn->real_escape_string(trim($_POST["email"]));
    $student_id = $conn->real_escape_string(trim($_POST["student_id"]));
    $password = md5($_POST["password"]);

    $sql = "INSERT INTO students (name, email, student_id, password)
            VALUES ('$name', '$email', '$student_id', '$password')";

    $result = $conn->query($sql);

    if ($result === TRUE) {
        $message = "Registration successful!";
    } else {
        $message = "Error: " . $conn->error;
    }
}
?>

<?php include "../includes/header.php"; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="content-panel">
                <div class="section-heading text-center">
                    <h1 class="h4 mb-1">Create your account</h1>
                    <p class="mb-0">Sign up to access the EduTrack student portal.</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-info"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST" class="mt-3">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label">Full name</label>
                            <input type="text" name="student_name" class="form-control" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Student ID</label>
                            <input type="number" name="student_id" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                    <div class="d-grid gap-2 mt-4">
                        <button class="btn btn-primary">Register</button>
                        <a href="login.php" class="btn btn-outline-secondary">Already have an account?</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
