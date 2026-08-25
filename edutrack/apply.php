<?php
include "config/database.php";
session_start();

if (!isset($_SESSION["student_id"])) {
    header("Location: modules/login.php");
    exit();
}

$studentSessionId = $_SESSION["student_id"];
$studentNumericId = is_numeric($studentSessionId) ? (int) $studentSessionId : 0;
$jobId = isset($_GET["job_id"]) ? (int) $_GET["job_id"] : (int) ($_POST["job_id"] ?? 0);
$job = null;
$message = "";
$messageType = "info";
$hasApplied = false;
$existingApplication = null;
$defaultCv = null;
$coverLetterValue = "";
$resumeOptionValue = "";

if ($jobId > 0) {
    $job_sql = "
        SELECT 
            jp.id,
            jp.job_title,
            jp.job_category,
            jp.job_type,
            jp.salary_range,
            jp.location,
            jp.application_deadline,
            jp.created_at,
            jprov.company_name
        FROM job_posts jp
        INNER JOIN job_providers jprov ON jp.employer_id = jprov.id
        WHERE jp.id = '$jobId'
        LIMIT 1
    ";
    $job_result = $conn->query($job_sql);
    if ($job_result && $job_result->num_rows === 1) {
        $job = $job_result->fetch_assoc();
    } else {
        $message = "We couldn’t find that job. Please select an active posting from the job board.";
        $messageType = "warning";
    }
} else {
    $message = "Select a job from the listings before submitting an application.";
    $messageType = "warning";
}

$studentIdEscaped = $conn->real_escape_string($studentSessionId);
$cv_sql = "SELECT uploaded_cv FROM cv_personal_info WHERE student_id='$studentIdEscaped' LIMIT 1";
$cv_result = $conn->query($cv_sql);
if ($cv_result && $cv_result->num_rows === 1) {
    $defaultCvRow = $cv_result->fetch_assoc();
    $defaultCv = $defaultCvRow["uploaded_cv"] ?? null;
}

if ($jobId > 0 && $studentNumericId > 0) {
    $application_sql = "
        SELECT id, resume_file, status, applied_at
        FROM job_applications
        WHERE job_id='$jobId' AND student_id='$studentNumericId'
        LIMIT 1
    ";
    $application_result = $conn->query($application_sql);
    if ($application_result && $application_result->num_rows === 1) {
        $existingApplication = $application_result->fetch_assoc();
        $hasApplied = true;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $job) {
    $cover_letter = trim($_POST["cover_letter"] ?? "");
    $resumeOptionValue = $_POST["resume_option"] ?? ($defaultCv ? "existing" : "upload");
    $coverLetterValue = $cover_letter;
    $errors = [];
    $resumePath = "";

    if ($hasApplied) {
        $errors[] = "You already submitted an application for this position.";
    }

    if (strlen($cover_letter) < 30) {
        $errors[] = "Cover letter should be at least 30 characters to describe your motivation.";
    }

    if ($resumeOptionValue === "existing") {
        if ($defaultCv) {
            $resumePath = $defaultCv;
        } else {
            $errors[] = "No saved CV found. Please upload a resume file.";
        }
    } elseif ($resumeOptionValue === "upload") {
        if (!empty($_FILES["resume_file"]["name"])) {
            $allowed_cv_ext = ["pdf", "doc", "docx"];
            $cv_ext = strtolower(pathinfo($_FILES["resume_file"]["name"], PATHINFO_EXTENSION));

            if (!in_array($cv_ext, $allowed_cv_ext)) {
                $errors[] = "Resume must be a PDF, DOC, or DOCX file.";
            } else {
                $cv_dir = __DIR__ . "/uploads/cv_documents/";
                if (!is_dir($cv_dir)) {
                    mkdir($cv_dir, 0777, true);
                }

                $cv_filename = $studentSessionId . "_job_" . $jobId . "_" . time() . "." . $cv_ext;
                $cv_target = $cv_dir . $cv_filename;

                if (move_uploaded_file($_FILES["resume_file"]["tmp_name"], $cv_target)) {
                    $resumePath = "uploads/cv_documents/" . $cv_filename;
                } else {
                    $errors[] = "Failed to upload resume. Please try again.";
                }
            }
        } else {
            $errors[] = "Upload a resume file when choosing the upload option.";
        }
    } else {
        $errors[] = "Select how you want to attach your resume.";
    }

    if (empty($errors) && $resumePath) {
        $status = "Submitted";
        $coverLetterEsc = $conn->real_escape_string($cover_letter);
        $resumeEsc = $conn->real_escape_string($resumePath);

        $insert_sql = "
            INSERT INTO job_applications (job_id, student_id, cover_letter, resume_file, status)
            VALUES ('$jobId', '$studentNumericId', '$coverLetterEsc', '$resumeEsc', '$status')
        ";

        if ($conn->query($insert_sql)) {
            $message = "Application submitted successfully. We'll notify the provider.";
            $messageType = "success";
            $hasApplied = true;
            $existingApplication = [
                "resume_file" => $resumePath,
                "status" => $status,
                "applied_at" => date("Y-m-d H:i:s")
            ];
        } else {
            $message = "Unable to submit application: " . $conn->error;
            $messageType = "danger";
        }
    } elseif (!empty($errors)) {
        $message = implode(" ", $errors);
        $messageType = "danger";
    }
}

if (!$resumeOptionValue) {
    $resumeOptionValue = $defaultCv ? "existing" : "upload";
}

$deadlineLabel = "Flexible / Ongoing";
$daysLeft = null;
$salary = $job["salary_range"] ?? "Negotiable";
$location = $job["location"] ?? "Flexible";
$jobType = $job["job_type"] ?? "Unspecified";
$companyName = $job["company_name"] ?? "Hiring partner";

if ($job) {
    $deadlineRaw = trim($job["application_deadline"] ?? "");
    if ($deadlineRaw !== "") {
        $deadlineTs = strtotime($deadlineRaw);
        if ($deadlineTs && $deadlineTs > 0) {
            $deadlineLabel = date("d M Y", $deadlineTs);
            $daysLeft = ceil(($deadlineTs - strtotime("today")) / 86400);
        } else {
            $deadlineLabel = $deadlineRaw;
        }
    }
}

include "includes/header.php";
?>

<div class="container py-5 apply-wrapper">
    <?php if ($message): ?>
        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> mb-4">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if (!$job): ?>
        <div class="detail-card text-center py-5">
            <i class="bi bi-briefcase text-primary fs-1 mb-3"></i>
            <h2 class="h4 mb-2">No job selected</h2>
            <p class="text-muted mb-4">Return to the job board and pick the role you want to apply for.</p>
            <a href="jobs.php" class="btn btn-primary">Browse jobs</a>
        </div>
    <?php else: ?>
        <section class="apply-hero mb-4">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                <div>
                    <p class="text-uppercase small opacity-75 mb-1"><?php echo htmlspecialchars($companyName); ?></p>
                    <h1 class="h3 text-white mb-2"><?php echo htmlspecialchars($job["job_title"]); ?></h1>
                    <div class="apply-tags">
                        <span class="badge bg-light text-dark"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($location); ?></span>
                        <span class="badge bg-light text-dark"><i class="bi bi-clock me-1"></i><?php echo htmlspecialchars($jobType); ?></span>
                        <?php if (!empty($job["job_category"])): ?>
                            <span class="badge bg-white text-dark"><i class="bi bi-grid-1x2 me-1"></i><?php echo htmlspecialchars($job["job_category"]); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-end">
                    <p class="text-uppercase small opacity-75 mb-1 text-white-50">Deadline</p>
                    <div class="h5 text-white mb-0">
                        <?php echo htmlspecialchars($deadlineLabel); ?>
                        <?php if ($daysLeft !== null): ?>
                            <span class="badge bg-white text-dark ms-2"><?php echo $daysLeft; ?> days left</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="detail-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Application form</h2>
                        <a href="job-details.php?id=<?php echo $jobId; ?>" class="btn btn-sm btn-outline-secondary">
                            View job details
                        </a>
                    </div>

                    <?php if ($hasApplied): ?>
                        <div class="alert alert-success">
                            <strong>Already applied.</strong> Status: <?php echo htmlspecialchars($existingApplication["status"]); ?>.
                            <?php if (!empty($existingApplication["applied_at"])): ?>
                                Submitted on <?php echo date("d M Y", strtotime($existingApplication["applied_at"])); ?>.
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="job_id" value="<?php echo $jobId; ?>">

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Cover letter</label>
                                <textarea name="cover_letter" class="form-control" rows="6" placeholder="Share why you're the right fit and any standout experience."><?php echo htmlspecialchars($coverLetterValue); ?></textarea>
                                <small class="text-muted">Aim for at least 3-4 sentences.</small>
                            </div>

                            <div class="mb-4">
                                <p class="form-label fw-semibold mb-3">Resume attachment</p>
                                <div class="resume-option form-check mb-3">
                                    <input class="form-check-input" type="radio" name="resume_option" id="resumeExisting" value="existing"
                                           <?php echo $resumeOptionValue === "existing" ? "checked" : ""; ?>
                                           <?php echo $defaultCv ? "" : "disabled"; ?>>
                                    <label class="form-check-label" for="resumeExisting">
                                        Use saved CV
                                        <?php if ($defaultCv): ?>
                                            <small class="d-block text-muted">We’ll attach your existing file. <a href="<?php echo htmlspecialchars($defaultCv); ?>" target="_blank">Preview CV</a></small>
                                        <?php else: ?>
                                            <small class="d-block text-muted">No CV on file. Upload a new one instead.</small>
                                        <?php endif; ?>
                                    </label>
                                </div>

                                <div class="resume-option form-check">
                                    <input class="form-check-input" type="radio" name="resume_option" id="resumeUpload" value="upload"
                                           <?php echo $resumeOptionValue === "upload" ? "checked" : ""; ?>>
                                    <label class="form-check-label" for="resumeUpload">
                                        Upload new resume
                                        <small class="d-block text-muted">PDF, DOC, or DOCX up to 3MB.</small>
                                    </label>
                                    <div class="resume-upload-field mt-3 <?php echo $resumeOptionValue === "upload" ? "" : "d-none"; ?>">
                                        <input type="file" name="resume_file" class="form-control" accept=".pdf,.doc,.docx">
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button class="btn btn-primary btn-lg" type="submit">
                                    <i class="bi bi-send"></i> Submit application
                                </button>
                            </div>
                        </form>
                        <script>
                            document.addEventListener("DOMContentLoaded", function () {
                                const uploadRadio = document.getElementById("resumeUpload");
                                const existingRadio = document.getElementById("resumeExisting");
                                const uploadField = document.querySelector(".resume-upload-field");

                                if (!uploadField) return;

                                const toggleField = () => {
                                    if (uploadRadio && uploadRadio.checked) {
                                        uploadField.classList.remove("d-none");
                                    } else {
                                        uploadField.classList.add("d-none");
                                    }
                                };

                                [uploadRadio, existingRadio].forEach(radio => {
                                    if (radio) {
                                        radio.addEventListener("change", toggleField);
                                    }
                                });

                                toggleField();
                            });
                        </script>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="detail-card apply-summary">
                    <h3 class="h6 text-uppercase text-muted mb-3">Quick facts</h3>
                    <ul class="list-unstyled mb-4">
                        <li class="meta-item">
                            <span class="label">Company</span>
                            <span class="value"><?php echo htmlspecialchars($companyName); ?></span>
                        </li>
                        <li class="meta-item">
                            <span class="label">Salary</span>
                            <span class="value"><?php echo htmlspecialchars($salary ?: "Negotiable"); ?></span>
                        </li>
                        <li class="meta-item">
                            <span class="label">Location</span>
                            <span class="value"><?php echo htmlspecialchars($location); ?></span>
                        </li>
                        <li class="meta-item">
                            <span class="label">Type</span>
                            <span class="value"><?php echo htmlspecialchars($jobType); ?></span>
                        </li>
                    </ul>
                    <div class="border rounded-3 p-3 bg-light">
                        <p class="small text-muted mb-2">Need to refresh your information?</p>
                        <a href="modules/personal-info.php" class="btn btn-outline-primary w-100 mb-2">Update profile & CV</a>
                        <?php if ($defaultCv): ?>
                            <a href="<?php echo htmlspecialchars($defaultCv); ?>" target="_blank" class="btn btn-outline-secondary w-100">Download saved CV</a>
                        <?php else: ?>
                            <small class="text-muted">No CV uploaded yet.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include "includes/footer.php"; ?>
