<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-login.php");
    exit();
}

$provider_id = $_SESSION["job_provider_id"];
$provider_sql = "SELECT company_name, contact_person, email FROM job_providers WHERE id='$provider_id'";
$provider = $conn->query($provider_sql)->fetch_assoc();

$message = "";
$messageType = "info";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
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
    $application_link = $conn->real_escape_string(trim($_POST["application_link"] ?? ""));

    if ($job_title && $job_description && $application_email) {
        $sql = "
            INSERT INTO job_posts (
                employer_id, job_title, job_description, job_type, job_category,
                salary_range, location, requirements, responsibilities,
                education_required, experience_required, application_deadline,
                application_email, application_link
            ) VALUES (
                '$provider_id', '$job_title', '$job_description', '$job_type', '$job_category',
                '$salary_range', '$location', '$requirements', '$responsibilities',
                '$education_required', '$experience_required', '$application_deadline',
                '$application_email', '$application_link'
            )
        ";

        if ($conn->query($sql) === TRUE) {
            $message = "Job post published successfully!";
            $messageType = "success";
        } else {
            $message = "Error creating job post: " . $conn->error;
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
            <div class="section-heading">
                <h1 class="h3 mb-1">Create a job post</h1>
                <p class="mb-0">Share an opportunity with EduTrack students.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-3">Job information</h6>
                        <form method="POST" class="job-form">
                            <div class="mb-3">
                                <label class="form-label">Job title</label>
                                <input type="text" name="job_title" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Job description</label>
                                <textarea name="job_description" class="form-control" rows="4" required></textarea>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Job type</label>
                                    <select name="job_type" class="form-select">
                                        <option value="">Select type</option>
                                        <option value="Full-time">Full-time</option>
                                        <option value="Part-time">Part-time</option>
                                        <option value="Internship">Internship</option>
                                        <option value="Remote">Remote</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Category</label>
                                    <input type="text" name="job_category" class="form-control" placeholder="IT, Marketing, Finance">
                                </div>
                            </div>
                            <div class="row g-3 mt-0">
                                <div class="col-md-6">
                                    <label class="form-label">Salary range</label>
                                    <input type="text" name="salary_range" class="form-control" placeholder="20,000 - 30,000">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Location</label>
                                    <input type="text" name="location" class="form-control" placeholder="City or Remote">
                                </div>
                            </div>
                            <div class="mb-3 mt-3">
                                <label class="form-label">Requirements</label>
                                <textarea name="requirements" class="form-control" rows="3" placeholder="Technical skills, tools, soft skills"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Responsibilities</label>
                                <textarea name="responsibilities" class="form-control" rows="3" placeholder="Daily duties, project ownership"></textarea>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Education required</label>
                                    <input type="text" name="education_required" class="form-control" placeholder="Bachelor's in CS">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Experience required</label>
                                    <input type="text" name="experience_required" class="form-control" placeholder="1-2 years or entry-level">
                                </div>
                            </div>
                            <div class="row g-3 mt-0">
                                <div class="col-md-6">
                                    <label class="form-label">Application deadline</label>
                                    <input type="date" name="application_deadline" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Application email</label>
                                    <input type="email" name="application_email" class="form-control" required>
                                </div>
                            </div>
                            <div class="d-grid mt-3">
                                <button class="btn btn-primary">Publish job post</button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card-lite text-center profile-side">
                        <div class="avatar-badge mx-auto">
                            <?php echo strtoupper(substr($provider["company_name"], 0, 1)); ?>
                        </div>
                        <h5 class="mb-0"><?php echo $provider["company_name"]; ?></h5>
                        <p class="text-muted mb-1"><?php echo $provider["contact_person"]; ?></p>
                        <small class="text-muted"><?php echo $provider["email"]; ?></small>
                        <div class="mt-3 text-start">
                            <p class="text-muted small mb-1">Tips:</p>
                            <ul class="list-unstyled small">
                                <li>• Highlight tangible benefits.</li>
                                <li>• Clarify the interview process.</li>
                                <li>• Share expected start dates.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-lite mt-3">
                        <h6 class="text-uppercase text-muted small mb-2">Need inspiration?</h6>
                        <ul class="timeline-lite">
                            <li>
                                <strong class="d-block">Use dynamic language</strong>
                                <small>Paint a picture of day-to-day work.</small>
                            </li>
                            <li>
                                <strong class="d-block">Mention growth</strong>
                                <small>Students love mentorship and learning.</small>
                            </li>
                            <li>
                                <strong class="d-block">Share next steps</strong>
                                <small>Tell applicants how soon you'll respond.</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
