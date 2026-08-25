<?php
session_start();

if (!isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-login.php");
    exit();
}

require_once "../config/database.php";

$providerId = (int) $_SESSION["job_provider_id"];
$providerName = "Hiring partner";

$providerStmt = $conn->prepare("SELECT company_name FROM job_providers WHERE id = ? LIMIT 1");
if ($providerStmt) {
    $providerStmt->bind_param("i", $providerId);
    if ($providerStmt->execute()) {
        $providerResult = $providerStmt->get_result();
        if ($providerResult && $providerResult->num_rows === 1) {
            $row = $providerResult->fetch_assoc();
            if (!empty($row["company_name"])) {
                $providerName = $row["company_name"];
            }
        }
    }
    $providerStmt->close();
}

$totalJobs = 0;
$lastJobAt = null;
$jobStatsStmt = $conn->prepare("
    SELECT COUNT(*) AS total_jobs, MAX(created_at) AS last_job_at
    FROM job_posts
    WHERE employer_id = ?
");
if ($jobStatsStmt) {
    $jobStatsStmt->bind_param("i", $providerId);
    if ($jobStatsStmt->execute()) {
        $jobStats = $jobStatsStmt->get_result()->fetch_assoc();
        if ($jobStats) {
            $totalJobs = (int) ($jobStats["total_jobs"] ?? 0);
            $lastJobAt = $jobStats["last_job_at"] ?? null;
        }
    }
    $jobStatsStmt->close();
}

$totalApplications = 0;
$pendingApplications = 0;
$uniqueApplicants = 0;
$lastApplicationAt = null;

$applicationStatsStmt = $conn->prepare("
    SELECT 
        COUNT(*) AS total_apps,
        COUNT(DISTINCT ja.student_id) AS unique_applicants,
        SUM(CASE WHEN ja.status IS NULL OR ja.status IN ('Submitted','Pending','Under Review') THEN 1 ELSE 0 END) AS pending_apps,
        MAX(ja.applied_at) AS last_application_at
    FROM job_applications ja
    INNER JOIN job_posts jp ON ja.job_id = jp.id
    WHERE jp.employer_id = ?
");
if ($applicationStatsStmt) {
    $applicationStatsStmt->bind_param("i", $providerId);
    if ($applicationStatsStmt->execute()) {
        $applicationStats = $applicationStatsStmt->get_result()->fetch_assoc();
        if ($applicationStats) {
            $totalApplications = (int) ($applicationStats["total_apps"] ?? 0);
            $pendingApplications = (int) ($applicationStats["pending_apps"] ?? 0);
            $uniqueApplicants = (int) ($applicationStats["unique_applicants"] ?? 0);
            $lastApplicationAt = $applicationStats["last_application_at"] ?? null;
        }
    }
    $applicationStatsStmt->close();
}

$lastJobLabel = $lastJobAt ? date("d M Y", strtotime($lastJobAt)) : "No postings yet";
$applicationsSubtext = $uniqueApplicants > 0
    ? $uniqueApplicants . " unique applicants"
    : "No applicants yet";
$pendingSubtext = $pendingApplications > 0 ? "Awaiting review" : "All applications reviewed";
$avgAppsPerJob = ($totalJobs > 0 && $totalApplications > 0) ? ($totalApplications / $totalJobs) : 0;
$avgAppsLabel = number_format($avgAppsPerJob, 1);
$avgSubtext = $totalJobs > 0 ? "Across $totalJobs role(s)" : "Post a role to start";
$lastApplicationLabel = $lastApplicationAt ? date("d M Y", strtotime($lastApplicationAt)) : "No submissions yet";

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/job-provider-sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel">
            <div class="section-heading">
                <h1 class="h3 mb-1">Welcome back, <?php echo htmlspecialchars($providerName); ?></h1>
                <p class="mb-0">Quick view of your hiring pipeline.</p>
            </div>

            <div class="stat-grid">
                <div class="stat-card">
                    <p>Roles posted</p>
                    <strong><?php echo number_format($totalJobs); ?></strong>
                    <small class="text-muted"><?php echo htmlspecialchars($lastJobLabel); ?></small>
                </div>
                <div class="stat-card">
                    <p>Applications received</p>
                    <strong><?php echo number_format($totalApplications); ?></strong>
                    <small class="text-muted"><?php echo htmlspecialchars($applicationsSubtext); ?></small>
                </div>
                <div class="stat-card">
                    <p>Pending review</p>
                    <strong><?php echo number_format($pendingApplications); ?></strong>
                    <small class="text-muted"><?php echo htmlspecialchars($pendingSubtext); ?></small>
                </div>
                <div class="stat-card">
                    <p>Avg. apps / role</p>
                    <strong><?php echo $avgAppsLabel; ?></strong>
                    <small class="text-muted"><?php echo htmlspecialchars($avgSubtext); ?></small>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
