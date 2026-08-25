<?php
include "../config/database.php";
session_start();

if (isset($_SESSION["student_id"])) {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $student_id = $conn->real_escape_string($_POST["student_id"]);
    $password = md5($_POST["password"]);

    $sql = "SELECT student_id FROM students WHERE student_id='$student_id' AND password='$password'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows === 1) {
        $_SESSION["student_id"] = $student_id;
        header("Location: dashboard.php");
        exit();
    } else {
        $message = "Invalid Student ID or Password";
    }
}
?>

<?php include "../includes/header.php"; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="content-panel">
                <div class="section-heading text-center">
                    <h1 class="h4 mb-1">Student Login</h1>
                    <p class="mb-0">Sign in with your student ID to continue.</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-danger"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST" class="mt-3">
                    <div class="mb-3">
                        <label class="form-label">Student ID</label>
                        <input type="number" name="student_id" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary">Login</button>
                        <a href="register.php" class="btn btn-outline-secondary">Create an account</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
