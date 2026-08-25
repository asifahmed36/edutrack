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
        SELECT jp.*, jp.created_at, jp.application_deadline,
               jp.job_title, jp.job_description, jp.job_type,
               jp.job_category, jp.salary_range, jp.location,
               jp.requirements, jp.responsibilities,
               jp.education_required, jp.experience_required,
               jp.application_email,
               jprov.company_name, jprov.contact_person, jprov.email AS provider_email
        FROM job_posts jp
        INNER JOIN job_providers jprov ON jp.employer_id = jprov.id
        WHERE jp.id='$job_id' AND jp.employer_id='$provider_id'
    ";
    $result = $conn->query($job_sql);
    $job = $result ? $result->fetch_assoc() : null;
}

if (!$job) {
    $message = "We couldn’t find that job post for your account.";
    $messageType = "danger";
}

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/job-provider-sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1">Job details</h1>
                    <p class="mb-0">Review the full posting before sharing or editing.</p>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary" href="job-provider-list-jobs.php">
                        <i class="bi bi-arrow-left"></i> Back to posts
                    </a>
                    <?php if ($job): ?>
                        <a class="btn btn-primary" href="job-provider-edit-jobs.php?id=<?php echo $job_id; ?>">
                            <i class="bi bi-pencil-square"></i> Edit
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> mt-3"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($job): ?>
                <div class="card-lite mt-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between">
                        <div>
                            <h2 class="h4 mb-1"><?php echo htmlspecialchars($job["job_title"]); ?></h2>
                            <p class="text-muted mb-0">
                                Posted <?php echo date("d M Y", strtotime($job["created_at"])); ?>
                                <?php if ($job["application_deadline"]): ?>
                                    · Deadline: <?php echo date("d M Y", strtotime($job["application_deadline"])); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="d-flex gap-2 flex-wrap mt-3 mt-md-0">
                            <?php if ($job["job_type"]): ?>
                                <span class="badge bg-primary-subtle text-primary">
                                    <i class="bi bi-briefcase me-1"></i><?php echo htmlspecialchars($job["job_type"]); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($job["job_category"]): ?>
                                <span class="badge bg-secondary-subtle text-secondary">
                                    <i class="bi bi-tags me-1"></i><?php echo htmlspecialchars($job["job_category"]); ?>
                                </span>
                            <?php endif; ?>
                            <span class="badge bg-light text-dark border">
                                <i class="bi bi-geo-alt me-1"></i><?php echo $job["location"] ? htmlspecialchars($job["location"]) : "Flexible"; ?>
                            </span>
                        </div>
                    </div>

                    <hr>
                    <h6 class="text-uppercase text-muted small mb-2">Job description</h6>
                    <p><?php echo nl2br(htmlspecialchars($job["job_description"])); ?></p>

                    <div class="row g-4 mt-2">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="text-uppercase text-muted small mb-3">Company</h6>
                                <p class="mb-1 fw-semibold"><?php echo htmlspecialchars($job["company_name"]); ?></p>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-person-badge me-1"></i>
                                    Contact: <?php echo htmlspecialchars($job["contact_person"]); ?>
                                </p>
                                <p class="text-muted mb-0">
                                    <i class="bi bi-envelope me-1"></i>
                                    <?php echo htmlspecialchars($job["provider_email"]); ?>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="text-uppercase text-muted small mb-3">Application</h6>
                                <p class="mb-1">
                                    <i class="bi bi-calendar-event me-1"></i>
                                    Deadline: <?php echo $job["application_deadline"] ? date("d M Y", strtotime($job["application_deadline"])) : "Not set"; ?>
                                </p>
                                <p class="mb-0">
                                    <i class="bi bi-envelope-at me-1"></i>
                                    Email: <?php echo htmlspecialchars($job["application_email"]); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mt-2">
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted small mb-2">Requirements</h6>
                            <p class="mb-0"><?php echo $job["requirements"] ? nl2br(htmlspecialchars($job["requirements"])) : "Not specified"; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted small mb-2">Responsibilities</h6>
                            <p class="mb-0"><?php echo $job["responsibilities"] ? nl2br(htmlspecialchars($job["responsibilities"])) : "Not specified"; ?></p>
                        </div>
                    </div>

                    <div class="row g-4 mt-2">
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted small mb-2">Education required</h6>
                            <p class="mb-0"><?php echo $job["education_required"] ? htmlspecialchars($job["education_required"]) : "Not specified"; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted small mb-2">Experience required</h6>
                            <p class="mb-0"><?php echo $job["experience_required"] ? htmlspecialchars($job["experience_required"]) : "Not specified"; ?></p>
                        </div>
                    </div>

                    <?php if ($job["salary_range"]): ?>
                        <div class="mt-3">
                            <h6 class="text-uppercase text-muted small mb-2">Salary range</h6>
                            <p class="mb-0"><?php echo htmlspecialchars($job["salary_range"]); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
