<?php
include "config/database.php";
include "includes/header.php";

$jobId = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$job = null;

if ($jobId > 0) {
    $job_sql = "
        SELECT 
            jp.*,
            jprov.company_name,
            jprov.contact_person,
            jprov.email AS provider_email,
            jprov.phone AS provider_phone
        FROM job_posts jp
        INNER JOIN job_providers jprov ON jp.employer_id = jprov.id
        WHERE jp.id = '$jobId'
        LIMIT 1
    ";

    $job_result = $conn->query($job_sql);
    if ($job_result && $job_result->num_rows === 1) {
        $job = $job_result->fetch_assoc();
    }
}

$deadlineRaw = trim($job["application_deadline"] ?? "");
$deadlineTs = $deadlineRaw ? strtotime($deadlineRaw) : null;
$deadlineLabel = $deadlineRaw ?: "Flexible / Ongoing";
$daysLeft = null;

if ($deadlineTs && $deadlineTs > 0) {
    $daysLeft = ceil(($deadlineTs - strtotime("today")) / 86400);
    $deadlineLabel = date("d M Y", $deadlineTs);
}

$salary = $job["salary_range"] ?: "Negotiable / Not disclosed";
$location = $job["location"] ?: "Flexible or remote";
$jobType = $job["job_type"] ?: "Unspecified";
$category = $job["job_category"] ?: "General opportunity";
$education = $job["education_required"] ?: "Not specified";
$experience = $job["experience_required"] ?: "Open to diverse experience levels";
$applyEmail = $job["application_email"] ?: $job["provider_email"] ?? "Not specified";
$applyLink = trim($job["application_link"] ?? "");
$companyName = $job["company_name"] ?? "Hiring partner";
$initials = strtoupper(mb_substr($companyName, 0, 2));
$postedOn = $job["created_at"] ? date("d M Y", strtotime($job["created_at"])) : "Recently posted";

$requirementsList = array_filter(array_map("trim", preg_split("/\r\n|\n|\r/", $job["requirements"] ?? "")));
$responsibilitiesList = array_filter(array_map("trim", preg_split("/\r\n|\n|\r/", $job["responsibilities"] ?? "")));
?>

<div class="container py-5 job-detail-wrapper">
    <?php if (!$job): ?>
        <div class="detail-card text-center py-5">
            <i class="bi bi-briefcase text-primary fs-1 mb-3"></i>
            <h2 class="h4 mb-2">We couldn't find that posting</h2>
            <p class="text-muted mb-4">The job may have been removed or the link is incorrect. Browse other live opportunities instead.</p>
            <a href="jobs.php" class="btn btn-primary">Back to job board</a>
        </div>
    <?php else: ?>
        <section class="job-detail-hero mb-4">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-4">
                <div class="d-flex gap-3 align-items-start">
                    <span class="company-avatar company-avatar-lg"><?php echo htmlspecialchars($initials); ?></span>
                    <div>
                        <p class="text-uppercase small mb-1 text-light opacity-75"><?php echo htmlspecialchars($companyName); ?></p>
                        <h1 class="h2 fw-semibold text-white mb-3"><?php echo htmlspecialchars($job["job_title"]); ?></h1>
                        <div class="job-detail-tags">
                            <?php if (!empty($category)): ?>
                                <span class="badge bg-white text-dark"><i class="bi bi-grid-1x2-fill me-1"></i><?php echo htmlspecialchars($category); ?></span>
                            <?php endif; ?>
                            <span class="badge bg-light text-dark"><i class="bi bi-geo-alt-fill me-1"></i><?php echo htmlspecialchars($location); ?></span>
                            <span class="badge bg-light text-dark"><i class="bi bi-clock-history me-1"></i><?php echo htmlspecialchars($jobType); ?></span>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="jobs.php" class="btn btn-outline-light px-4">
                        <i class="bi bi-arrow-left"></i> View all jobs
                    </a>
                    <a href="apply.php?job_id=<?php echo $jobId; ?>" class="btn btn-light px-4 btn-apply">
                        Apply now
                    </a>
                </div>
            </div>
            <div class="hero-footer mt-4 d-flex flex-wrap gap-4">
                <div>
                    <p class="text-uppercase small text-light opacity-75 mb-1">Application deadline</p>
                    <div class="h5 mb-0 text-white"><?php echo htmlspecialchars($deadlineLabel); ?>
                        <?php if ($daysLeft !== null): ?>
                            <span class="badge rounded-pill bg-light text-dark ms-2"><?php echo $daysLeft; ?> days left</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <p class="text-uppercase small text-light opacity-75 mb-1">Salary insight</p>
                    <div class="h5 mb-0 text-white"><?php echo htmlspecialchars($salary); ?></div>
                </div>
                <div>
                    <p class="text-uppercase small text-light opacity-75 mb-1">Posted on</p>
                    <div class="h5 mb-0 text-white"><?php echo htmlspecialchars($postedOn); ?></div>
                </div>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="detail-card">
                    <h2 class="h5 mb-3">Role overview</h2>
                    <?php if (!empty($job["job_description"])): ?>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($job["job_description"])); ?></p>
                    <?php else: ?>
                        <p class="text-muted mb-0">The hiring partner will share more details during the application stage.</p>
                    <?php endif; ?>
                </div>

                <div class="detail-card">
                    <h2 class="h5 mb-3">Key responsibilities</h2>
                    <?php if ($responsibilitiesList): ?>
                        <ul class="job-detail-list mb-0">
                            <?php foreach ($responsibilitiesList as $item): ?>
                                <li><?php echo htmlspecialchars($item); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted mb-0">Responsibilities will be outlined with shortlisted applicants.</p>
                    <?php endif; ?>
                </div>

                <div class="detail-card">
                    <h2 class="h5 mb-3">Requirements & qualifications</h2>
                    <div class="mb-3">
                        <p class="text-uppercase small text-muted mb-1">Education</p>
                        <strong><?php echo htmlspecialchars($education); ?></strong>
                    </div>
                    <div class="mb-3">
                        <p class="text-uppercase small text-muted mb-1">Experience</p>
                        <strong><?php echo htmlspecialchars($experience); ?></strong>
                    </div>
                    <div>
                        <p class="text-uppercase small text-muted mb-2">Skills & tools</p>
                        <?php if ($requirementsList): ?>
                            <ul class="job-detail-list mb-0">
                                <?php foreach ($requirementsList as $item): ?>
                                    <li><?php echo htmlspecialchars($item); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted mb-0">Bring a growth mindset—the team will guide you on the right stack.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="detail-card job-detail-sidebar">
                    <h3 class="h6 text-uppercase text-muted mb-3">Application essentials</h3>
                    <div class="d-flex gap-3 align-items-center mb-3">
                        <span class="badge rounded-pill bg-primary-subtle text-primary">
                            <i class="bi bi-building"></i>
                        </span>
                        <div>
                            <p class="mb-0 fw-semibold"><?php echo htmlspecialchars($companyName); ?></p>
                            <small class="text-muted">Contact: <?php echo htmlspecialchars($job["contact_person"] ?: "Hiring team"); ?></small>
                        </div>
                    </div>
                    <ul class="list-unstyled job-meta-list mb-4">
                        <li>
                            <i class="bi bi-envelope-fill text-primary me-2"></i>
                            <span><?php echo htmlspecialchars($applyEmail); ?></span>
                        </li>
                        <?php if (!empty($job["provider_phone"])): ?>
                            <li>
                                <i class="bi bi-telephone-fill text-primary me-2"></i>
                                <span><?php echo htmlspecialchars($job["provider_phone"]); ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($applyLink)): ?>
                            <li>
                                <i class="bi bi-link-45deg text-primary me-2"></i>
                                <a href="<?php echo htmlspecialchars($applyLink); ?>" target="_blank" rel="noopener" class="text-decoration-none">Application link</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <div class="d-grid gap-2">
                        <a href="apply.php?job_id=<?php echo $jobId; ?>" class="btn btn-primary">
                            <i class="bi bi-send"></i> Apply via EduTrack
                        </a>
                        <?php if (!empty($applyLink)): ?>
                            <a href="<?php echo htmlspecialchars($applyLink); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                                <i class="bi bi-box-arrow-up-right"></i> External application
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include "includes/footer.php"; ?>
