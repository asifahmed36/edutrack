<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-login.php");
    exit();
}

$provider_id = $_SESSION["job_provider_id"];
$provider_sql = "SELECT * FROM job_providers WHERE id='$provider_id'";
$provider_result = $conn->query($provider_sql);
$provider = $provider_result ? $provider_result->fetch_assoc() : null;

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $company_name = $_POST["company_name"] ?? "";
    $contact_person = $_POST["contact_person"] ?? "";
    $email = $_POST["email"] ?? "";
    $phone = $_POST["phone"] ?? "";
    $new_password = $_POST["password"] ?? "";

    $password_sql = "";
    if (!empty($new_password)) {
        $password_sql = ", password='" . md5($new_password) . "'";
    }

    $update = "
        UPDATE job_providers 
        SET company_name='$company_name', contact_person='$contact_person', email='$email', phone='$phone' $password_sql
        WHERE id='$provider_id'
    ";

    if ($conn->query($update)) {
        $message = "Profile updated successfully.";
        $provider = $conn->query($provider_sql)->fetch_assoc();
    } else {
        $message = "Error updating profile: " . $conn->error;
    }
}

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/job-provider-sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading">
                <h1 class="h3 mb-1">My Profile</h1>
                <p class="mb-0">Review your details and keep them up to date.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-3">Provider details</h6>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Company name</label>
                                <input type="text" name="company_name" class="form-control" value="<?php echo $provider['company_name']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contact person</label>
                                <input type="text" name="contact_person" class="form-control" value="<?php echo $provider['contact_person']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email address</label>
                                <input type="email" name="email" class="form-control" value="<?php echo $provider['email']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo $provider['phone']; ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New password (optional)</label>
                                <input type="password" name="password" class="form-control">
                            </div>
                            <button class="btn btn-primary">Save changes</button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card-lite text-center profile-side">
                        <div class="avatar-badge mx-auto">
                            <?php echo strtoupper(substr($provider['company_name'], 0, 1)); ?>
                        </div>
                        <h5 class="mb-0"><?php echo $provider['company_name']; ?></h5>
                        <p class="text-muted"><?php echo $provider['email']; ?></p>
                        <div class="d-flex justify-content-between text-start mt-3">
                            <div>
                                <p class="text-muted small mb-0">Contact person</p>
                                <strong><?php echo $provider['contact_person']; ?></strong>
                            </div>
                            <div>
                                <p class="text-muted small mb-0">Status</p>
                                <strong>Active</strong>
                            </div>
                        </div>
                        <div class="mt-3 text-start">
                            <p class="text-muted small mb-0">Phone</p>
                            <strong><?php echo $provider['phone'] ?: "Not provided"; ?></strong>
                        </div>
                    </div>
                    <div class="card-lite mt-3">
                        <h6 class="text-uppercase text-muted small mb-2">Quick tips</h6>
                        <ul class="timeline-lite">
                            <li>
                                <strong class="d-block">Keep your contact info updated</strong>
                                <small>Students rely on accurate company data.</small>
                            </li>
                            <li>
                                <strong class="d-block">Use a strong password</strong>
                                <small>Change it regularly to stay secure.</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
