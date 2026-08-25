<?php
include "config/database.php";
include "includes/header.php";

$jobs_sql = "
    SELECT 
        jp.id,
        jp.job_title,
        jp.job_category,
        jp.salary_range,
        jp.application_deadline,
        jp.location,
        jp.job_type,
        jprov.company_name
    FROM job_posts jp
    INNER JOIN job_providers jprov ON jp.employer_id = jprov.id
    ORDER BY jp.created_at DESC
";
$jobs_result = $conn->query($jobs_sql);

$upcomingJobs = [];
$today = strtotime("today");

if ($jobs_result) {
    while ($job = $jobs_result->fetch_assoc()) {
        $deadlineRaw = trim($job["application_deadline"] ?? "");
        $deadlineTs = $deadlineRaw !== "" ? strtotime($deadlineRaw) : null;
        $isUpcoming = true;

        if ($deadlineRaw !== "") {
            if ($deadlineTs !== false) {
                $isUpcoming = $deadlineTs >= $today;
            } else {
                // Flexible deadlines remain visible
                $isUpcoming = true;
            }
        }

        if ($isUpcoming) {
            $job["deadline_timestamp"] = $deadlineTs;
            $upcomingJobs[] = $job;
        }
    }

    usort($upcomingJobs, function ($a, $b) {
        $aTs = $a["deadline_timestamp"] ?? PHP_INT_MAX;
        $bTs = $b["deadline_timestamp"] ?? PHP_INT_MAX;
        return $aTs <=> $bTs;
    });
}
?>

<div class="container py-5 job-board">
    <section class="job-board-hero mb-5">
        <span class="badge bg-white text-dark fw-semibold text-uppercase mb-3">Open roles</span>
        <h1 class="display-6 fw-semibold mb-3">Browse active opportunities from trusted hiring partners.</h1>
        <p class="lead mb-4">Each posting highlights the essentials—company, category, salary insight, and deadline—so you can focus on applying before time runs out.</p>
        <div class="job-metrics">
            <div class="job-metric">
                <span class="text-uppercase small opacity-75">Live jobs</span>
                <div class="h2 fw-bold mb-0"><?php echo count($upcomingJobs); ?></div>
            </div>
            <div class="job-metric">
                <span class="text-uppercase small opacity-75">Top categories</span>
                <div class="h5 mb-0">IT • Marketing • Finance</div>
            </div>
            <div class="job-metric">
                <span class="text-uppercase small opacity-75">Need help?</span>
                <div class="h6 mb-0">Contact your career mentor</div>
            </div>
        </div>
    </section>

    <section class="job-table p-4">
        <?php if (count($upcomingJobs) === 0): ?>
            <div class="text-center py-5">
                <h3 class="fw-semibold mb-2">No open jobs just yet</h3>
                <p class="text-muted mb-4">We’re curating new opportunities. Check back soon or follow providers for alerts.</p>
                <a href="modules/job-provider-login.php" class="btn btn-outline-primary btn-sm">Job Provider? Post here</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Company & Role</th>
                            <th>Salary</th>
                            <th>Category</th>
                            <th>Deadline</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcomingJobs as $job): ?>
                            <?php
                            $companyName = $job["company_name"] ?? "Hiring Partner";
                            $initials = strtoupper(mb_substr($companyName, 0, 2));
                            $salary = $job["salary_range"] ?: "Negotiable";
                            $category = $job["job_category"] ?: "General";
                            $deadlineRaw = trim($job["application_deadline"] ?? "");
                            $deadlineTs = $job["deadline_timestamp"] ?? null;
                            $deadlineLabel = $deadlineRaw ?: "Flexible";
                            $daysLeft = null;

                            if ($deadlineTs && $deadlineTs !== PHP_INT_MAX) {
                                $daysLeft = ceil(($deadlineTs - strtotime("today")) / 86400);
                                $deadlineLabel = date("d M Y", $deadlineTs);
                            }

                            $deadlineClass = "bg-success bg-opacity-10 text-success";
                            if ($daysLeft !== null && $daysLeft <= 3) {
                                $deadlineClass = "bg-danger bg-opacity-10 text-danger";
                            } elseif ($daysLeft !== null && $daysLeft <= 7) {
                                $deadlineClass = "bg-warning bg-opacity-10 text-warning";
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="company-avatar"><?php echo htmlspecialchars($initials); ?></span>
                                        <div>
                                            <p class="mb-1 text-uppercase small text-muted"><?php echo htmlspecialchars($companyName); ?></p>
                                            <strong class="d-block"><?php echo htmlspecialchars($job["job_title"]); ?></strong>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($job["location"] ?: "Flexible location"); ?>
                                                <?php if (!empty($job["job_type"])): ?>
                                                    • <?php echo htmlspecialchars($job["job_type"]); ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($salary); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($category); ?></td>
                                <td>
                                    <span class="deadline-chip badge text-white <?php echo $deadlineClass; ?>">
                                        <?php echo htmlspecialchars($deadlineLabel); ?>
                                        <?php if ($daysLeft !== null): ?>
                                            <small>(<?php echo $daysLeft; ?> days left)</small>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="job-details.php?id=<?php echo $job["id"]; ?>" class="btn btn-sm btn-outline-primary">
                                        View details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php include "includes/footer.php"; ?>
