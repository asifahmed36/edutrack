<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];
$message = "";

$info_sql = "SELECT * FROM cv_personal_info WHERE student_id='$student_id' LIMIT 1";
$info_result = $conn->query($info_sql);
$info = ($info_result && $info_result->num_rows > 0) ? $info_result->fetch_assoc() : null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $father_name = $conn->real_escape_string(trim($_POST["father_name"] ?? ""));
    $mother_name = $conn->real_escape_string(trim($_POST["mother_name"] ?? ""));
    $dob = $conn->real_escape_string(trim($_POST["dob"] ?? ""));
    $present_address = $conn->real_escape_string(trim($_POST["present_address"] ?? ""));
    $permanent_address = $conn->real_escape_string(trim($_POST["permanent_address"] ?? ""));
    $nationality = $conn->real_escape_string(trim($_POST["nationality"] ?? ""));
    $marital_status = $conn->real_escape_string(trim($_POST["marital_status"] ?? ""));

    $profile_photo = $info["profile_photo"] ?? null;
    $uploaded_cv = $info["uploaded_cv"] ?? null;
    $errors = [];

    if (!empty($_FILES["profile_photo"]["name"])) {
        $allowed_photo_ext = ["jpg", "jpeg", "png", "webp"];
        $photo_ext = strtolower(pathinfo($_FILES["profile_photo"]["name"], PATHINFO_EXTENSION));

        if (!in_array($photo_ext, $allowed_photo_ext)) {
            $errors[] = "Profile photo must be a JPG, JPEG, PNG, or WEBP file.";
        } else {
            $photo_dir = __DIR__ . "/../uploads/profile_photos/";
            if (!is_dir($photo_dir)) {
                mkdir($photo_dir, 0777, true);
            }

            $photo_filename = $student_id . "_photo_" . time() . "." . $photo_ext;
            $photo_target = $photo_dir . $photo_filename;

            if (move_uploaded_file($_FILES["profile_photo"]["tmp_name"], $photo_target)) {
                $profile_photo = "uploads/profile_photos/" . $photo_filename;
            } else {
                $errors[] = "Failed to upload profile photo.";
            }
        }
    }

    if (!empty($_FILES["uploaded_cv"]["name"])) {
        $allowed_cv_ext = ["pdf", "doc", "docx"];
        $cv_ext = strtolower(pathinfo($_FILES["uploaded_cv"]["name"], PATHINFO_EXTENSION));

        if (!in_array($cv_ext, $allowed_cv_ext)) {
            $errors[] = "CV must be a PDF, DOC, or DOCX file.";
        } else {
            $cv_dir = __DIR__ . "/../uploads/cv_documents/";
            if (!is_dir($cv_dir)) {
                mkdir($cv_dir, 0777, true);
            }

            $cv_filename = $student_id . "_cv_" . time() . "." . $cv_ext;
            $cv_target = $cv_dir . $cv_filename;

            if (move_uploaded_file($_FILES["uploaded_cv"]["tmp_name"], $cv_target)) {
                $uploaded_cv = "uploads/cv_documents/" . $cv_filename;
            } else {
                $errors[] = "Failed to upload CV.";
            }
        }
    }

    if (empty($errors)) {
        $profile_photo_db = $profile_photo ? $conn->real_escape_string($profile_photo) : null;
        $uploaded_cv_db = $uploaded_cv ? $conn->real_escape_string($uploaded_cv) : null;
        $dob_value = !empty($dob) ? "'$dob'" : "NULL";

        if ($info) {
            $update_sql = "
                UPDATE cv_personal_info
                SET father_name='$father_name',
                    mother_name='$mother_name',
                    dob=$dob_value,
                    present_address='$present_address',
                    permanent_address='$permanent_address',
                    nationality='$nationality',
                    marital_status='$marital_status',
                    profile_photo=" . ($profile_photo_db ? "'$profile_photo_db'" : "NULL") . ",
                    uploaded_cv=" . ($uploaded_cv_db ? "'$uploaded_cv_db'" : "NULL") . "
                WHERE student_id='$student_id'
            ";

            if ($conn->query($update_sql)) {
                $message = "Personal information updated successfully.";
            } else {
                $message = "Error updating information: " . $conn->error;
            }
        } else {
            $insert_sql = "
                INSERT INTO cv_personal_info (
                    student_id,
                    father_name,
                    mother_name,
                    dob,
                    present_address,
                    permanent_address,
                    nationality,
                    marital_status,
                    profile_photo,
                    uploaded_cv
                ) VALUES (
                    '$student_id',
                    '$father_name',
                    '$mother_name',
                    $dob_value,
                    '$present_address',
                    '$permanent_address',
                    '$nationality',
                    '$marital_status',
                    " . ($profile_photo_db ? "'$profile_photo_db'" : "NULL") . ",
                    " . ($uploaded_cv_db ? "'$uploaded_cv_db'" : "NULL") . "
                )
            ";

            if ($conn->query($insert_sql)) {
                $message = "Personal information saved successfully.";
            } else {
                $message = "Error saving information: " . $conn->error;
            }
        }

        $info_result = $conn->query($info_sql);
        $info = ($info_result && $info_result->num_rows > 0) ? $info_result->fetch_assoc() : null;
    } else {
        $message = implode(" ", $errors);
    }
}

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading">
                <h1 class="h3 mb-1">My Information</h1>
                <p class="mb-0">Review your details and keep them up to date.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-3">Personal information</h6>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label">Student ID</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($student_id); ?>" readonly>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Date of birth</label>
                                    <input type="date" name="dob" class="form-control" value="<?php echo htmlspecialchars($info["dob"] ?? ""); ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Father's name</label>
                                    <input type="text" name="father_name" class="form-control" value="<?php echo htmlspecialchars($info["father_name"] ?? ""); ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Mother's name</label>
                                    <input type="text" name="mother_name" class="form-control" value="<?php echo htmlspecialchars($info["mother_name"] ?? ""); ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Nationality</label>
                                    <input type="text" name="nationality" class="form-control" value="<?php echo htmlspecialchars($info["nationality"] ?? ""); ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Marital status</label>
                                    <select name="marital_status" class="form-select">
                                        <?php
                                            $statuses = ["Single", "Married", "Divorced", "Widowed"];
                                            $current_status = $info["marital_status"] ?? "";
                                        ?>
                                        <option value="">Select status</option>
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?php echo $status; ?>" <?php echo $current_status === $status ? "selected" : ""; ?>>
                                                <?php echo $status; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Present address</label>
                                    <textarea name="present_address" class="form-control" rows="3"><?php echo htmlspecialchars($info["present_address"] ?? ""); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Permanent address</label>
                                    <textarea name="permanent_address" class="form-control" rows="3"><?php echo htmlspecialchars($info["permanent_address"] ?? ""); ?></textarea>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Profile photo</label>
                                    <input type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                    <small class="text-muted d-block mt-1">Max 2MB, JPG/PNG/WEBP</small>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Upload CV</label>
                                    <input type="file" name="uploaded_cv" class="form-control" accept=".pdf,.doc,.docx">
                                    <small class="text-muted d-block mt-1">PDF or DOC up to 3MB</small>
                                </div>
                            </div>
                            <button class="btn btn-primary mt-4">Save information</button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card-lite text-center profile-side">
                        <div class="avatar-badge mx-auto mb-3">
                            <?php if (!empty($info["profile_photo"])): ?>
                                <img src="../<?php echo htmlspecialchars($info["profile_photo"]); ?>" alt="Profile photo" class="img-fluid rounded-circle" style="width: 72px; height: 72px; object-fit: cover;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($student_id, -1)); ?>
                            <?php endif; ?>
                        </div>
                        <h5 class="mb-0">Student #<?php echo htmlspecialchars($student_id); ?></h5>
                        <p class="text-muted">Last updated <?php echo !empty($info["updated_at"]) ? date("M d, Y h:i A", strtotime($info["updated_at"])) : "not yet set"; ?></p>
                        <div class="text-start mt-3">
                            <p class="mb-1"><strong>Father:</strong> <?php echo htmlspecialchars($info["father_name"] ?? "—"); ?></p>
                            <p class="mb-1"><strong>Mother:</strong> <?php echo htmlspecialchars($info["mother_name"] ?? "—"); ?></p>
                            <p class="mb-1"><strong>Nationality:</strong> <?php echo htmlspecialchars($info["nationality"] ?? "—"); ?></p>
                            <p class="mb-1"><strong>Marital status:</strong> <?php echo htmlspecialchars($info["marital_status"] ?? "—"); ?></p>
                        </div>
                    </div>

                    <div class="card-lite mt-3">
                        <h6 class="text-uppercase text-muted small mb-2">Documents</h6>
                        <?php if (!empty($info["uploaded_cv"])): ?>
                            <a href="../<?php echo htmlspecialchars($info["uploaded_cv"]); ?>" target="_blank" class="btn btn-outline-primary w-100 mb-2">Download CV</a>
                        <?php else: ?>
                            <p class="text-muted small mb-2">No CV uploaded yet.</p>
                        <?php endif; ?>
                        <ul class="timeline-lite mb-0">
                            <li>
                                <strong class="d-block">Keep info current</strong>
                                <small>Helps with scholarship and internship applications.</small>
                            </li>
                            <li>
                                <strong class="d-block">Upload a professional CV</strong>
                                <small>Share the same file you send to recruiters.</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include "../includes/footer.php"; ?>
