<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$studentSessionId = $_SESSION["student_id"];
$studentNumericId = is_numeric($studentSessionId) ? (int) $studentSessionId : 0;
$applicationId = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$message = "";
$messageType = "info";
$application = null;

if ($applicationId > 0 && $studentNumericId > 0) {
    $application_sql = "
        SELECT 
            ja.*,
            jp.job_title,
            jp.job_description,
            jp.job_category,
            jp.salary_range,
            jp.location,
            jp.job_type,
            jp.application_deadline,
            jprov.company_name,
            jprov.contact_person,
            jprov.email AS provider_email,
            jprov.phone AS provider_phone
        FROM job_applications ja
        INNER JOIN job_posts jp ON ja.job_id = jp.id
        INNER JOIN job_providers jprov ON jp.employer_id = jprov.id
        WHERE ja.id = '$applicationId' AND ja.student_id = '$studentNumericId'
        LIMIT 1
    ";
    $result = $conn->query($application_sql);
    if ($result && $result->num_rows === 1) {
        $application = $result->fetch_assoc();
    } else {
        $message = "We couldn’t find that application. Please select one from your applied jobs list.";
        $messageType = "warning";
    }
} else {
    $message = "Missing application reference. Return to your applied jobs.";
    $messageType = "warning";
}

$status = $application["status"] ?? "Submitted";
$statusClass = "badge bg-secondary";
if (stripos($status, "interview") !== false) {
    $statusClass = "badge bg-info text-dark";
} elseif (stripos($status, "offer") !== false) {
    $statusClass = "badge bg-success";
} elseif (stripos($status, "rejected") !== false) {
    $statusClass = "badge bg-danger";
}

$salary = $application["salary_range"] ?? "Negotiable";
$location = $application["location"] ?? "Flexible";
$jobType = $application["job_type"] ?? "Unspecified";
$companyName = $application["company_name"] ?? "Hiring partner";
$deadlineLabel = "Flexible";
$daysLeft = null;
if (!empty($application["application_deadline"])) {
    $deadlineTs = strtotime($application["application_deadline"]);
    if ($deadlineTs) {
        $deadlineLabel = date("d M Y", $deadlineTs);
        $daysLeft = ceil(($deadlineTs - strtotime("today")) / 86400);
    } else {
        $deadlineLabel = $application["application_deadline"];
    }
}
$appliedDate = $application && $application["applied_at"] ? date("d M Y", strtotime($application["applied_at"])) : "—";

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h1 class="h3 mb-1">Application details</h1>
                    <p class="mb-0">Review what you submitted and the latest status.</p>
                </div>
                <a href="applied-jobs.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to applied jobs
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> mt-3"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($application): ?>
                <div class="application-hero mt-4 mb-4">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                        <div>
                            <p class="text-uppercase small text-white-50 mb-1"><?php echo htmlspecialchars($companyName); ?></p>
                            <h2 class="h4 text-white mb-2"><?php echo htmlspecialchars($application["job_title"]); ?></h2>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($location); ?></span>
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($jobType); ?></span>
                                <?php if (!empty($application["job_category"])): ?>
                                    <span class="badge bg-white text-dark"><?php echo htmlspecialchars($application["job_category"]); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="text-uppercase small text-white-50 mb-1">Application status</p>
                            <span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="detail-card mb-4">
                            <h3 class="h6 text-uppercase text-muted mb-3">Role overview</h3>
                            <p class="mb-4">
                                <strong>Salary range:</strong> <?php echo htmlspecialchars($salary); ?> <br>
                                <strong>Application deadline:</strong> <?php echo htmlspecialchars($deadlineLabel); ?>
                                <?php if ($daysLeft !== null): ?>
                                    <span class="badge bg-primary-subtle text-primary ms-2"><?php echo $daysLeft; ?> days left</span>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($application["job_description"])): ?>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($application["job_description"])); ?></p>
                            <?php else: ?>
                                <p class="text-muted mb-0">No description provided.</p>
                            <?php endif; ?>
                        </div>

                        <div class="detail-card">
                            <h3 class="h6 text-uppercase text-muted mb-3">Your submission</h3>
                            <p class="mb-1"><strong>Applied on:</strong> <?php echo htmlspecialchars($appliedDate); ?></p>
                            <p class="mb-3"><strong>Cover letter:</strong></p>
                            <div class="bg-light rounded p-3 mb-3">
                                <?php if (!empty($application["cover_letter"])): ?>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($application["cover_letter"])); ?></p>
                                <?php else: ?>
                                    <p class="text-muted mb-0">You didn’t include a cover letter.</p>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-2">
                                <?php if (!empty($application["resume_file"])): ?>
                                    <a href="../<?php echo htmlspecialchars($application["resume_file"]); ?>" target="_blank" class="btn btn-outline-primary">
                                        <i class="bi bi-file-earmark-text"></i> View resume
                                    </a>
                                <?php endif; ?>
                                <a href="../job-details.php?id=<?php echo $application["job_id"]; ?>" class="btn btn-outline-secondary">
                                    Job details page
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="detail-card">
                            <h3 class="h6 text-uppercase text-muted mb-3">Provider contact</h3>
                            <p class="mb-1"><strong><?php echo htmlspecialchars($companyName); ?></strong></p>
                            <p class="mb-3 text-muted">Contact person: <?php echo htmlspecialchars($application["contact_person"] ?: "Hiring team"); ?></p>
                            <ul class="list-unstyled mb-3">
                                <?php if (!empty($application["provider_email"])): ?>
                                    <li class="mb-2">
                                        <i class="bi bi-envelope text-primary me-2"></i>
                                        <?php echo htmlspecialchars($application["provider_email"]); ?>
                                    </li>
                                <?php endif; ?>
                                <?php if (!empty($application["provider_phone"])): ?>
                                    <li class="mb-2">
                                        <i class="bi bi-telephone text-primary me-2"></i>
                                        <?php echo htmlspecialchars($application["provider_phone"]); ?>
                                    </li>
                                <?php endif; ?>
                            </ul>
                            <p class="small text-muted mb-0">Need to update your info? Head to your profile settings to keep everything polished.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
