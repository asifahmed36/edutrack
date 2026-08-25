<?php
include "../config/database.php";
session_start();

if (isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-dashboard.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $companyName = $conn->real_escape_string(trim($_POST["company_name"] ?? ""));
    $contactPerson = $conn->real_escape_string(trim($_POST["contact_person"] ?? ""));
    $email = $conn->real_escape_string(trim($_POST["email"] ?? ""));
    $phone = $conn->real_escape_string(trim($_POST["phone"] ?? ""));
    $password = $_POST["password"] ?? "";

    if ($companyName && $contactPerson && $email && $password) {
        $hashedPassword = md5($password);

        $sql = "
            INSERT INTO job_providers (company_name, contact_person, email, phone, password)
            VALUES ('$companyName', '$contactPerson', '$email', '$phone', '$hashedPassword')
        ";

        if ($conn->query($sql) === TRUE) {
            $message = "Registration successful! You can now log in.";
        } else {
            if ($conn->errno === 1062) {
                $message = "An account with this email already exists.";
            } else {
                $message = "Error: " . $conn->error;
            }
        }
    } else {
        $message = "Please fill in all required fields.";
    }
}
?>

<?php include "../includes/header.php"; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="content-panel">
                <div class="section-heading text-center">
                    <h1 class="h4 mb-1">Job Provider Registration</h1>
                    <p class="mb-0">Join EduTrack to publish opportunities and connect with students.</p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-info"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST" class="mt-3">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Company name</label>
                            <input type="text" name="company_name" class="form-control" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Contact person</label>
                            <input type="text" name="contact_person" class="form-control" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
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
                        <button class="btn btn-primary">Create provider account</button>
                        <a href="job-provider-login.php" class="btn btn-outline-secondary">Already registered?</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
