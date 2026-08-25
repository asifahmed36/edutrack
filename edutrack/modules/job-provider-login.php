<?php
include "../config/database.php";
session_start();

if (isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-dashboard.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $conn->real_escape_string(trim($_POST["email"] ?? ""));
    $password = md5($_POST["password"] ?? "");

    if ($email && $password) {
        $sql = "
            SELECT id, company_name 
            FROM job_providers 
            WHERE email='$email' AND password='$password'
        ";

        $result = $conn->query($sql);

        if ($result && $result->num_rows === 1) {
            $provider = $result->fetch_assoc();
            $_SESSION["job_provider_id"] = $provider["id"];
            $_SESSION["job_provider_company"] = $provider["company_name"];
            header("Location: job-provider-dashboard.php");
            exit();
        } else {
            $message = "Invalid email or password.";
        }
    } else {
        $message = "Please provide email and password.";
    }
}
?>

<?php include "../includes/header.php"; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="content-panel">
                <div class="section-heading text-center">
                    <h1 class="h4 mb-1">Job Provider Login</h1>
                    <p class="mb-0">Post opportunities and review applicants.</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-danger"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST" class="mt-3">
                    <div class="mb-3">
                        <label class="form-label">Email address</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary">Login</button>
                        <a href="job-provider-register.php" class="btn btn-outline-secondary">Create provider account</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
