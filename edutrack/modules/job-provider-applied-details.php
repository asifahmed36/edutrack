<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["job_provider_id"])) {
    header("Location: job-provider-login.php");
    exit();
}

$provider_id = $_SESSION["job_provider_id"];
$applicationId = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$message = "";
$messageType = "info";

$allowedStatuses = [
    "Submitted",
    "Under Review",
    "Interview Scheduled",
    "Interviewing",
    "Offer Extended",
    "Hired",
    "Rejected"
];

function fetchApplication(mysqli $conn, int $applicationId, int $provider_id)
{
    if (!$applicationId) {
        return null;
    }

    $sql = "
        SELECT 
            ja.*,
            jp.job_title,
            jp.salary_range,
            jp.job_category,
            jp.location,
            jp.job_type,
            jp.application_deadline,
            jp.created_at AS job_created_at,
            jprov.company_name,
            s.name AS student_name,
            s.email AS student_email,
            s.student_id AS student_code,
            c.profile_photo,
            c.uploaded_cv,
            c.father_name AS personal_father_name,
            c.mother_name AS personal_mother_name,
            c.dob AS personal_dob,
            c.present_address AS personal_present_address,
            c.permanent_address AS personal_permanent_address,
            c.nationality AS personal_nationality,
            c.marital_status AS personal_marital_status
        FROM job_applications ja
        INNER JOIN job_posts jp ON ja.job_id = jp.id
        INNER JOIN job_providers jprov ON jp.employer_id = jprov.id
        INNER JOIN students s ON ja.student_id = s.student_id
        LEFT JOIN cv_personal_info c ON c.student_id = s.student_id
        WHERE ja.id = '$applicationId'
          AND jp.employer_id = '$provider_id'
        LIMIT 1
    ";

    $result = $conn->query($sql);
    return ($result && $result->num_rows === 1) ? $result->fetch_assoc() : null;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $applicationId > 0) {
    $newStatus = trim($_POST["status"] ?? "");
    if ($newStatus && in_array($newStatus, $allowedStatuses, true)) {
        $statusEsc = $conn->real_escape_string($newStatus);
        $updateSql = "
            UPDATE job_applications ja
            INNER JOIN job_posts jp ON ja.job_id = jp.id
            SET ja.status = '$statusEsc'
            WHERE ja.id = '$applicationId' AND jp.employer_id = '$provider_id'
        ";
        if ($conn->query($updateSql)) {
            $message = "Application status updated to '{$newStatus}'.";
            $messageType = "success";
        } else {
            $message = "Unable to update status: " . $conn->error;
            $messageType = "danger";
        }
    } else {
        $message = "Please select a valid status option.";
        $messageType = "warning";
    }
}

$application = fetchApplication($conn, $applicationId, $provider_id);

if (!$application && !$message) {
    $message = "We couldn’t find that application. Head back to the applicant list.";
    $messageType = "warning";
}

$status = $application["status"] ?? "Submitted";
$statusBadge = "badge bg-secondary";
if (stripos($status, "interview") !== false) {
    $statusBadge = "badge bg-info text-dark";
} elseif (stripos($status, "offer") !== false) {
    $statusBadge = "badge bg-success";
} elseif (stripos($status, "Rejected") !== false) {
    $statusBadge = "badge bg-danger";
} elseif (stripos($status, "Hired") !== false) {
    $statusBadge = "badge bg-primary";
}

$resumeLink = $application["resume_file"] ?? $application["uploaded_cv"] ?? "";
$coverLetter = $application["cover_letter"] ?? "";
$appliedDate = $application && $application["applied_at"] ? date("d M Y", strtotime($application["applied_at"])) : "—";
$deadlineLabel = $application && $application["application_deadline"] ? date("d M Y", strtotime($application["application_deadline"])) : "Flexible";
$jobCategory = $application["job_category"] ?? "General";

$personalInfo = [
    "Father's Name" => $application["personal_father_name"] ?? "—",
    "Mother's Name" => $application["personal_mother_name"] ?? "—",
    "Date of Birth" => $application["personal_dob"] ? date("d M Y", strtotime($application["personal_dob"])) : "—",
    "Present Address" => $application["personal_present_address"] ?? "—",
    "Permanent Address" => $application["personal_permanent_address"] ?? "—",
    "Nationality" => $application["personal_nationality"] ?? "—",
    "Marital Status" => $application["personal_marital_status"] ?? "—"
];

$educationRows = [];
if ($application) {
    $studentCodeEsc = $conn->real_escape_string($application["student_code"]);
    $eduSql = "
        SELECT institute_name, passing_year, result, out_of, currently_studying
        FROM cv_education
        WHERE student_id = '$studentCodeEsc'
        ORDER BY id DESC
    ";
    $eduResult = $conn->query($eduSql);
    if ($eduResult) {
        while ($row = $eduResult->fetch_assoc()) {
            $educationRows[] = $row;
        }
    }

    $expSql = "
        SELECT company_name, designation, description, from_date, to_date, currently_working
        FROM cv_experience
        WHERE student_id = '$studentCodeEsc'
        ORDER BY from_date DESC
    ";
    $expResult = $conn->query($expSql);
    $experienceRows = [];
    if ($expResult) {
        while ($row = $expResult->fetch_assoc()) {
            $experienceRows[] = $row;
        }
    }

    $accSql = "
        SELECT accomplishment_text, accomplishment_image
        FROM cv_accomplishments
        WHERE student_id = '$studentCodeEsc'
        ORDER BY id DESC
    ";
    $accResult = $conn->query($accSql);
    $accomplishmentRows = [];
    if ($accResult) {
        while ($row = $accResult->fetch_assoc()) {
            $accomplishmentRows[] = $row;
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
                    <h1 class="h3 mb-1">Applicant overview</h1>
                    <p class="mb-0">Review this candidate’s submission and keep their status up to date.</p>
                </div>
                <a class="btn btn-outline-secondary" href="job-provider-applied-list.php">
                    <i class="bi bi-arrow-left"></i> Back to applicants
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> mt-3"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($application): ?>
                <section class="candidate-hero mt-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="candidate-avatar">
                                <?php if (!empty($application["profile_photo"])): ?>
                                    <img src="../<?php echo htmlspecialchars($application["profile_photo"]); ?>" alt="Applicant photo">
                                <?php else: ?>
                                    <span><?php echo strtoupper(substr($application["student_name"] ?? "A", 0, 1)); ?></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="text-uppercase small text-white-50 mb-1"><?php echo htmlspecialchars($application["company_name"]); ?></p>
                                <h2 class="h4 text-white mb-1"><?php echo htmlspecialchars($application["job_title"]); ?></h2>
                                <p class="mb-0 text-white-50"><?php echo htmlspecialchars($application["student_name"] ?? "Unknown applicant"); ?> • ID: <?php echo htmlspecialchars($application["student_code"]); ?></p>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="text-uppercase small text-white-50 mb-1">Current status</p>
                            <span class="<?php echo $statusBadge; ?>"><?php echo htmlspecialchars($status); ?></span>
                            <p class="text-white-50 small mt-2 mb-0">Applied on <?php echo htmlspecialchars($appliedDate); ?></p>
                        </div>
                    </div>
                </section>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="detail-card mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h3 class="h6 text-uppercase text-muted mb-0">Candidate snapshot</h3>
                                <span class="badge bg-secondary-subtle text-secondary"><?php echo htmlspecialchars($jobCategory); ?></span>
                            </div>
                            <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($application["student_name"]); ?></p>
                            <p class="mb-1">
                                <strong>Email:</strong>
                                <a href="mailto:<?php echo htmlspecialchars($application["student_email"]); ?>">
                                    <?php echo htmlspecialchars($application["student_email"]); ?>
                                </a>
                            </p>
                            <p class="mb-3"><strong>Student ID:</strong> <?php echo htmlspecialchars($application["student_code"]); ?></p>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($resumeLink): ?>
                                    <a href="../<?php echo htmlspecialchars($resumeLink); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-text"></i> View resume
                                    </a>
                                <?php endif; ?>
                                <a href="mailto:<?php echo htmlspecialchars($application["student_email"]); ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-envelope"></i> Email applicant
                                </a>
                            </div>
                        </div>

                        <div class="detail-card mb-4">
                            <h3 class="h6 text-uppercase text-muted mb-3">Cover letter</h3>
                            <?php if ($coverLetter): ?>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($coverLetter)); ?></p>
                            <?php else: ?>
                                <p class="text-muted mb-0">The applicant did not include a cover letter.</p>
                            <?php endif; ?>
                        </div>

                        <div class="detail-card">
                            <h3 class="h6 text-uppercase text-muted mb-3">Job summary</h3>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><strong>Role:</strong> <?php echo htmlspecialchars($application["job_title"]); ?></li>
                                <li class="mb-2"><strong>Salary:</strong> <?php echo htmlspecialchars($application["salary_range"] ?: "Negotiable"); ?></li>
                                <li class="mb-2"><strong>Location:</strong> <?php echo htmlspecialchars($application["location"] ?: "Flexible"); ?></li>
                                <li class="mb-2"><strong>Type:</strong> <?php echo htmlspecialchars($application["job_type"] ?: "Unspecified"); ?></li>
                                <li><strong>Deadline:</strong> <?php echo htmlspecialchars($deadlineLabel); ?></li>
                            </ul>
                        </div>

                        <div class="detail-card mt-4">
                            <h3 class="h6 text-uppercase text-muted mb-3">Accomplishments</h3>
                            <?php if (!empty($accomplishmentRows)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($accomplishmentRows as $acc): ?>
                                        <div class="list-group-item px-0">
                                            <p class="mb-1"><?php echo nl2br(htmlspecialchars($acc["accomplishment_text"] ?? "")); ?></p>
                                            <?php if (!empty($acc["accomplishment_image"])): ?>
                                                <a href="../<?php echo htmlspecialchars($acc["accomplishment_image"]); ?>" target="_blank" class="small text-decoration-none">
                                                    <i class="bi bi-image"></i> View evidence
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">No accomplishments have been shared yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="detail-card mb-4">
                            <h3 class="h6 text-uppercase text-muted mb-3">Personal information</h3>
                            <dl class="row mb-0">
                                <?php foreach ($personalInfo as $label => $value): ?>
                                    <dt class="col-5 text-muted"><?php echo htmlspecialchars($label); ?></dt>
                                    <dd class="col-7 mb-2"><?php echo htmlspecialchars($value); ?></dd>
                                <?php endforeach; ?>
                            </dl>
                        </div>

                        <div class="detail-card mb-4">
                            <h3 class="h6 text-uppercase text-muted mb-3 d-flex justify-content-between align-items-center">
                                <span>Education</span>
                                <span class="badge bg-light text-dark"><?php echo count($educationRows); ?> records</span>
                            </h3>
                            <?php if (!empty($educationRows)): ?>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($educationRows as $edu): ?>
                                        <li class="mb-3">
                                            <strong><?php echo htmlspecialchars($edu["institute_name"] ?? "Institute not provided"); ?></strong>
                                            <div class="small text-muted">
                                                <?php echo htmlspecialchars($edu["passing_year"] ?: "Year N/A"); ?> •
                                                <?php
                                                    $resultVal = $edu["result"] ? $edu["result"] . ($edu["out_of"] ? " / " . $edu["out_of"] : "") : "Result N/A";
                                                    echo htmlspecialchars($resultVal);
                                                ?>
                                                <?php if (!empty($edu["currently_studying"])): ?>
                                                    <span class="badge bg-info text-dark ms-1">Currently enrolled</span>
                                                <?php endif; ?>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted mb-0">No education records available.</p>
                            <?php endif; ?>
                        </div>

                        <div class="detail-card mb-4">
                            <h3 class="h6 text-uppercase text-muted mb-3 d-flex justify-content-between align-items-center">
                                <span>Experience</span>
                                <span class="badge bg-light text-dark"><?php echo count($experienceRows); ?> records</span>
                            </h3>
                            <?php if (!empty($experienceRows)): ?>
                                <div class="timeline-lite mb-0">
                                    <?php foreach ($experienceRows as $exp): ?>
                                        <div class="mb-3">
                                            <strong><?php echo htmlspecialchars($exp["designation"] ?? "Role not provided"); ?></strong>
                                            <div class="small text-muted mb-1"><?php echo htmlspecialchars($exp["company_name"] ?? "Company not provided"); ?></div>
                                            <div class="small text-muted">
                                                <?php
                                                    $from = $exp["from_date"] ? date("M Y", strtotime($exp["from_date"])) : "Start N/A";
                                                    $to = !empty($exp["currently_working"]) ? "Present" : ($exp["to_date"] ? date("M Y", strtotime($exp["to_date"])) : "End N/A");
                                                    echo htmlspecialchars($from . " – " . $to);
                                                ?>
                                            </div>
                                            <?php if (!empty($exp["description"])): ?>
                                                <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($exp["description"])); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">No professional experience records listed.</p>
                            <?php endif; ?>
                        </div>

                        <div class="detail-card mb-4">
                            <h3 class="h6 text-uppercase text-muted mb-3">Status update</h3>
                            <form method="POST" class="status-form">
                                <input type="hidden" name="id" value="<?php echo $applicationId; ?>">
                                <div class="mb-3">
                                    <label class="form-label">Select new status</label>
                                    <select name="status" class="form-select" required>
                                        <?php foreach ($allowedStatuses as $state): ?>
                                            <option value="<?php echo $state; ?>" <?php echo $state === $status ? "selected" : ""; ?>>
                                                <?php echo $state; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button class="btn btn-primary w-100">Update status</button>
                            </form>
                        </div>

                        <div class="detail-card">
                            <h3 class="h6 text-uppercase text-muted mb-3">Quick notes</h3>
                            <ul class="list-unstyled small text-muted mb-0">
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Changing the status helps students stay informed via their portal.</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Use “Interview Scheduled” once a time is confirmed.</li>
                                <li><i class="bi bi-check-circle text-success me-2"></i>“Hired” automatically highlights the job as filled internally.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
