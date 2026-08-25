<?php
session_start();
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

$studentSessionId = $_SESSION["student_id"];
$studentNumericId = is_numeric($studentSessionId) ? (int) $studentSessionId : 0;
$studentName = "Student";

$studentStmt = $conn->prepare("SELECT name FROM students WHERE student_id = ? LIMIT 1");
if ($studentStmt) {
    $studentStmt->bind_param("s", $studentSessionId);
    if ($studentStmt->execute()) {
        $studentResult = $studentStmt->get_result();
        if ($studentResult && $studentResult->num_rows === 1) {
            $studentRow = $studentResult->fetch_assoc();
            if (!empty($studentRow["name"])) {
                $studentName = $studentRow["name"];
            }
        }
    }
    $studentStmt->close();
}

$totalApplications = 0;
$pendingApplications = 0;
$lastAppliedAt = null;

if ($studentNumericId > 0) {
    $applicationSql = "
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN status IS NULL OR status IN ('Submitted','Pending','Under Review') THEN 1 ELSE 0 END) AS pending,
            MAX(applied_at) AS last_applied_at
        FROM job_applications
        WHERE student_id = ?
    ";
    $applicationStmt = $conn->prepare($applicationSql);
    if ($applicationStmt) {
        $applicationStmt->bind_param("i", $studentNumericId);
        if ($applicationStmt->execute()) {
            $stats = $applicationStmt->get_result()->fetch_assoc();
            if ($stats) {
                $totalApplications = (int) ($stats["total"] ?? 0);
                $pendingApplications = (int) ($stats["pending"] ?? 0);
                $lastAppliedAt = $stats["last_applied_at"] ?? null;
            }
        }
        $applicationStmt->close();
    }
}

$profileSections = [
    "cv_personal_info",
    "cv_education",
    "cv_experience",
    "cv_accomplishments"
];

$filledSections = 0;
foreach ($profileSections as $tableName) {
    $sql = "SELECT COUNT(*) AS total FROM $tableName WHERE student_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $studentSessionId);
        if ($stmt->execute()) {
            $countRow = $stmt->get_result()->fetch_assoc();
            if (!empty($countRow["total"])) {
                $filledSections++;
            }
        }
        $stmt->close();
    }
}
$totalSections = count($profileSections);
$profileCompletion = $totalSections > 0 ? round(($filledSections / $totalSections) * 100) : 0;

$totalJobs = 0;
$jobsResult = $conn->query("SELECT COUNT(*) AS total FROM job_posts");
if ($jobsResult) {
    $jobsRow = $jobsResult->fetch_assoc();
    $totalJobs = (int) ($jobsRow["total"] ?? 0);
}

$lastAppliedLabel = $lastAppliedAt ? date("d M Y", strtotime($lastAppliedAt)) : "No submissions yet";
$jobsSubtext = $totalJobs > 0 ? "Opportunities live now" : "No listings right now";

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel">
            <div class="section-heading">
                <h1 class="h3 mb-1">Hi, <?php echo htmlspecialchars($studentName); ?></h1>
                <p class="mb-0">Your job search snapshot in four quick metrics.</p>
            </div>

            <div class="stat-grid">
                <div class="stat-card">
                    <p>Applications submitted</p>
                    <strong><?php echo number_format($totalApplications); ?></strong>
                    <small class="text-muted"><?php echo htmlspecialchars($lastAppliedLabel); ?></small>
                </div>
                <div class="stat-card">
                    <p>Awaiting decisions</p>
                    <strong><?php echo number_format($pendingApplications); ?></strong>
                    <small class="text-muted">Statuses pending review</small>
                </div>
                <div class="stat-card">
                    <p>Profile completion</p>
                    <strong><?php echo $profileCompletion; ?>%</strong>
                    <small class="text-muted"><?php echo $filledSections; ?> / <?php echo $totalSections; ?> sections updated</small>
                </div>
                <div class="stat-card">
                    <p>Active job posts</p>
                    <strong><?php echo number_format($totalJobs); ?></strong>
                    <small class="text-muted"><?php echo htmlspecialchars($jobsSubtext); ?></small>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
