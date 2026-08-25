<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-login.php");
    exit();
}

$provider_id = $_SESSION["job_provider_id"];
$message = "";
$messageType = "info";

$jobsSql = "
    SELECT id, job_title, job_category, created_at
    FROM job_posts
    WHERE employer_id = '$provider_id'
    ORDER BY created_at DESC
";
$jobsResult = $conn->query($jobsSql);
$jobs = [];
$jobIds = [];

if ($jobsResult) {
    while ($job = $jobsResult->fetch_assoc()) {
        $jobs[] = $job;
        $jobIds[] = (int) $job["id"];
    }
}

$applicationsByJob = [];

if (!empty($jobIds)) {
    $idList = implode(",", $jobIds);
    $applicationsSql = "
        SELECT 
            ja.id,
            ja.job_id,
            ja.applied_at,
            ja.status,
            ja.student_id,
            s.email,
            s.name AS student_name
        FROM job_applications ja
        INNER JOIN students s ON ja.student_id = s.student_id
        WHERE ja.job_id IN ($idList)
        ORDER BY ja.applied_at DESC
    ";
    $applicationsResult = $conn->query($applicationsSql);
    if ($applicationsResult) {
        while ($row = $applicationsResult->fetch_assoc()) {
            $applicationsByJob[$row["job_id"]][] = $row;
        }
    }
}

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/job-provider-sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h1 class="h3 mb-1">Applicant tracker</h1>
                    <p class="mb-0">Review who applied to each role and jump into their details.</p>
                </div>
                <a class="btn btn-primary" href="job-provider-create-jobs.php">
                    <i class="bi bi-plus-lg"></i> Post another job
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> mt-3"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if (empty($jobs)): ?>
                <div class="text-center py-5 text-muted">
                    <p class="mb-2">No job posts yet. Create one to start receiving applications.</p>
                    <a class="btn btn-primary btn-sm" href="job-provider-create-jobs.php">Create a job post</a>
                </div>
            <?php else: ?>
                <div class="job-applications-stack mt-4">
                    <?php foreach ($jobs as $job): ?>
                        <?php
                        $jobApps = $applicationsByJob[$job["id"]] ?? [];
                        $jobBadge = $job["job_category"] ?: "General";
                        ?>
                        <div class="card-lite mb-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div>
                                    <h2 class="h5 mb-1"><?php echo htmlspecialchars($job["job_title"]); ?></h2>
                                    <span class="badge bg-secondary-subtle text-secondary"><?php echo htmlspecialchars($jobBadge); ?></span>
                                </div>
                                <span class="badge bg-dark text-white"><?php echo count($jobApps); ?> applicants</span>
                            </div>

                            <?php if (empty($jobApps)): ?>
                                <p class="text-muted mb-0">No applicants yet for this role.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Applicant</th>
                                                <th>Email</th>
                                                <th>Status</th>
                                                <th>Applied on</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($jobApps as $app): ?>
                                                <?php
                                                $status = $app["status"] ?: "Submitted";
                                                $statusClass = "badge bg-secondary";
                                                if (stripos($status, "interview") !== false) {
                                                    $statusClass = "badge bg-info text-dark";
                                                } elseif (stripos($status, "offer") !== false) {
                                                    $statusClass = "badge bg-success";
                                                } elseif (stripos($status, "rejected") !== false) {
                                                    $statusClass = "badge bg-danger";
                                                }
                                                $appliedDate = $app["applied_at"] ? date("d M Y", strtotime($app["applied_at"])) : "—";
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($app["student_name"] ?: "Student #" . $app["student_id"]); ?></td>
                                                    <td><?php echo htmlspecialchars($app["email"]); ?></td>
                                                    <td><span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                                    <td><?php echo htmlspecialchars($appliedDate); ?></td>
                                                    <td class="text-end">
                                                        <a href="job-provider-applied-details.php?id=<?php echo $app["id"]; ?>" class="btn btn-sm btn-outline-primary">
                                                            View details
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
