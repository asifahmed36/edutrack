<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$studentSessionId = $_SESSION["student_id"];
$studentNumericId = is_numeric($studentSessionId) ? (int) $studentSessionId : 0;
$message = "";

$applications_sql = "
    SELECT 
        ja.id,
        ja.status,
        ja.applied_at,
        ja.resume_file,
        jp.job_title,
        jp.salary_range,
        jp.job_category,
        jprov.company_name
    FROM job_applications ja
    INNER JOIN job_posts jp ON ja.job_id = jp.id
    INNER JOIN job_providers jprov ON jp.employer_id = jprov.id
    WHERE ja.student_id = '$studentNumericId'
    ORDER BY ja.applied_at DESC
";
$applications = $conn->query($applications_sql);

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h1 class="h3 mb-1">Applied jobs</h1>
                    <p class="mb-0">Track every application and jump into details any time.</p>
                </div>
                <a href="../jobs.php" class="btn btn-outline-primary btn-sm">
                    Browse new roles
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="table-responsive mt-4">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Company</th>
                            <th>Job title</th>
                            <th>Salary</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($applications && $applications->num_rows > 0): ?>
                            <?php while ($app = $applications->fetch_assoc()): ?>
                                <?php
                                $companyInitials = strtoupper(mb_substr($app["company_name"], 0, 2));
                                $salary = $app["salary_range"] ?: "Negotiable";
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
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="company-avatar"><?php echo htmlspecialchars($companyInitials); ?></span>
                                            <div>
                                                <strong class="d-block"><?php echo htmlspecialchars($app["company_name"]); ?></strong>
                                                <small class="text-muted"><?php echo htmlspecialchars($app["job_category"] ?: "General role"); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($app["job_title"]); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($salary); ?></strong>
                                    </td>
                                    <td>
                                        <span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($appliedDate); ?></td>
                                    <td class="text-end">
                                        <a href="application-details.php?id=<?php echo $app["id"]; ?>" class="btn btn-sm btn-outline-primary">
                                            View details
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <p class="mb-2">No applications yet. Start applying to roles that fit your goals.</p>
                                    <a href="../jobs.php" class="btn btn-primary btn-sm">Find opportunities</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
