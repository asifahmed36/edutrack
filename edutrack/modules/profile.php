<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];

// Fetch student info
$sql = "SELECT * FROM students WHERE student_id='$student_id'";
$result = $conn->query($sql);
$user = $result->fetch_assoc();

$message = "";

// Update info
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_POST["name"];
    $email = $_POST["email"];
    $new_password = $_POST["password"];

    if (!empty($new_password)) {
        $password_sql = ", password='" . md5($new_password) . "'";
    } else {
        $password_sql = "";
    }

    $update = "
        UPDATE students 
        SET name='$name', email='$email' $password_sql
        WHERE student_id='$student_id'
    ";

    if ($conn->query($update)) {
        $message = "Profile updated successfully.";
        
        // Re-fetch updated info
        $sql = "SELECT * FROM students WHERE student_id='$student_id'";
        $user = $conn->query($sql)->fetch_assoc();
    } else {
        $message = "Error updating profile: " . $conn->error;
    }
}

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/sidebar.php"; ?>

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
                        <h6 class="text-uppercase text-muted small mb-3">Student details</h6>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Student ID</label>
                                <input type="text" class="form-control" value="<?php echo $user['student_id']; ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Full name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo $user['name']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email address</label>
                                <input type="email" name="email" class="form-control" value="<?php echo $user['email']; ?>" required>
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
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        </div>
                        <h5 class="mb-0"><?php echo $user['name']; ?></h5>
                        <p class="text-muted"><?php echo $user['email']; ?></p>
                        <div class="d-flex justify-content-between text-start mt-3">
                            <div>
                                <p class="text-muted small mb-0">Student ID</p>
                                <strong><?php echo $user['student_id']; ?></strong>
                            </div>
                            <div>
                                <p class="text-muted small mb-0">Status</p>
                                <strong>Active</strong>
                            </div>
                        </div>
                    </div>
                    <div class="card-lite mt-3">
                        <h6 class="text-uppercase text-muted small mb-2">Quick tips</h6>
                        <ul class="timeline-lite">
                            <li>
                                <strong class="d-block">Keep contact info updated</strong>
                                <small>Helps faculty reach you quickly.</small>
                            </li>
                            <li>
                                <strong class="d-block">Use a strong password</strong>
                                <small>Change it regularly.</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
