<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-login.php");
    exit();
}

$provider_id = $_SESSION["job_provider_id"];
$job_id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$message = "";
$messageType = "info";
$job = null;

if ($job_id > 0) {
    $job_sql = "
        SELECT *
        FROM job_posts
        WHERE id='$job_id' AND employer_id='$provider_id'
    ";
    $job_result = $conn->query($job_sql);
    $job = $job_result ? $job_result->fetch_assoc() : null;
}

if (!$job) {
    $message = "Unable to locate that job post.";
    $messageType = "danger";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $job) {
    $job_title = $conn->real_escape_string(trim($_POST["job_title"] ?? ""));
    $job_description = $conn->real_escape_string(trim($_POST["job_description"] ?? ""));
    $job_type = $conn->real_escape_string(trim($_POST["job_type"] ?? ""));
    $job_category = $conn->real_escape_string(trim($_POST["job_category"] ?? ""));
    $salary_range = $conn->real_escape_string(trim($_POST["salary_range"] ?? ""));
    $location = $conn->real_escape_string(trim($_POST["location"] ?? ""));
    $requirements = $conn->real_escape_string(trim($_POST["requirements"] ?? ""));
    $responsibilities = $conn->real_escape_string(trim($_POST["responsibilities"] ?? ""));
    $education_required = $conn->real_escape_string(trim($_POST["education_required"] ?? ""));
    $experience_required = $conn->real_escape_string(trim($_POST["experience_required"] ?? ""));
    $application_deadline = $conn->real_escape_string(trim($_POST["application_deadline"] ?? ""));
    $application_email = $conn->real_escape_string(trim($_POST["application_email"] ?? ""));

    if ($job_title && $job_description && $application_email) {
        $update_sql = "
            UPDATE job_posts
            SET 
                job_title='$job_title',
                job_description='$job_description',
                job_type='$job_type',
                job_category='$job_category',
                salary_range='$salary_range',
                location='$location',
                requirements='$requirements',
                responsibilities='$responsibilities',
                education_required='$education_required',
                experience_required='$experience_required',
                application_deadline='$application_deadline',
                application_email='$application_email'
            WHERE id='$job_id' AND employer_id='$provider_id'
        ";

        if ($conn->query($update_sql) === TRUE) {
            $message = "Job post updated successfully.";
            $messageType = "success";

            $job_result = $conn->query($job_sql);
            $job = $job_result ? $job_result->fetch_assoc() : null;
        } else {
            $message = "Error updating job post: " . $conn->error;
            $messageType = "danger";
        }
    } else {
        $message = "Job title, description, and application email are required.";
        $messageType = "warning";
    }
}

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/job-provider-sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1">Edit job post</h1>
                    <p class="mb-0">Update the listing before students apply.</p>
                </div>
                <a class="btn btn-outline-secondary" href="job-provider-list-jobs.php">
                    <i class="bi bi-arrow-left"></i> Back to posts
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> mt-3"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($job): ?>
                <div class="card-lite mt-3">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Job title</label>
                            <input type="text" name="job_title" class="form-control"
                                   value="<?php echo htmlspecialchars($job['job_title']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Job description</label>
                            <textarea name="job_description" class="form-control" rows="4" required><?php echo htmlspecialchars($job['job_description']); ?></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Job type</label>
                                <select name="job_type" class="form-select">
                                    <?php
                                    $types = ["Full-time", "Part-time", "Internship", "Remote"];
                                    ?>
                                    <option value="">Select type</option>
                                    <?php foreach ($types as $type): ?>
                                        <option value="<?php echo $type; ?>" <?php echo ($job["job_type"] === $type) ? "selected" : ""; ?>>
                                            <?php echo $type; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <input type="text" name="job_category" class="form-control"
                                       value="<?php echo htmlspecialchars($job['job_category']); ?>" placeholder="IT, Marketing, Finance">
                            </div>
                        </div>
                        <div class="row g-3 mt-0">
                            <div class="col-md-6">
                                <label class="form-label">Salary range</label>
                                <input type="text" name="salary_range" class="form-control"
                                       value="<?php echo htmlspecialchars($job['salary_range']); ?>" placeholder="20,000 - 30,000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control"
                                       value="<?php echo htmlspecialchars($job['location']); ?>" placeholder="City or Remote">
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">Requirements</label>
                            <textarea name="requirements" class="form-control" rows="3" placeholder="Technical skills, tools, soft skills"><?php echo htmlspecialchars($job['requirements']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Responsibilities</label>
                            <textarea name="responsibilities" class="form-control" rows="3" placeholder="Daily duties, project ownership"><?php echo htmlspecialchars($job['responsibilities']); ?></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Education required</label>
                                <input type="text" name="education_required" class="form-control"
                                       value="<?php echo htmlspecialchars($job['education_required']); ?>" placeholder="Bachelor's in CS">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Experience required</label>
                                <input type="text" name="experience_required" class="form-control"
                                       value="<?php echo htmlspecialchars($job['experience_required']); ?>" placeholder="1-2 years or entry-level">
                            </div>
                        </div>
                        <div class="row g-3 mt-0">
                            <div class="col-md-6">
                                <label class="form-label">Application deadline</label>
                                <input type="date" name="application_deadline" class="form-control"
                                       value="<?php echo htmlspecialchars($job['application_deadline']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Application email</label>
                                <input type="email" name="application_email" class="form-control"
                                       value="<?php echo htmlspecialchars($job['application_email']); ?>" required>
                            </div>
                        </div>
                        <div class="d-grid mt-3">
                            <button class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
