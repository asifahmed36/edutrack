<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];
$message = "";
$errors = [];

$accomplishments = [];
$acc_sql = "SELECT * FROM cv_accomplishments WHERE student_id='$student_id' ORDER BY id ASC";
$acc_result = $conn->query($acc_sql);

if ($acc_result && $acc_result->num_rows > 0) {
    while ($row = $acc_result->fetch_assoc()) {
        $accomplishments[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $texts = $_POST["accomplishment_text"] ?? [];
    $existing_images = $_POST["existing_image"] ?? [];

    if (!$conn->query("DELETE FROM cv_accomplishments WHERE student_id='$student_id'")) {
        $errors[] = "Unable to reset existing accomplishments: " . $conn->error;
    } else {
        $saved_rows = 0;

        foreach ($texts as $index => $rawText) {
            $text = trim($rawText ?? "");
            $current_image = $existing_images[$index] ?? "";
            $stored_image = $current_image;

            $has_upload = isset($_FILES["accomplishment_image"]["name"][$index]) &&
                $_FILES["accomplishment_image"]["name"][$index] !== "";

            if ($has_upload) {
                $allowed_ext = ["jpg", "jpeg", "png", "webp"];
                $file_name = $_FILES["accomplishment_image"]["name"][$index];
                $tmp_name = $_FILES["accomplishment_image"]["tmp_name"][$index];
                $error_code = $_FILES["accomplishment_image"]["error"][$index];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if ($error_code === UPLOAD_ERR_OK && in_array($ext, $allowed_ext)) {
                    $upload_dir = __DIR__ . "/../uploads/accomplishments/";
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    $new_name = $student_id . "_acc_" . $index . "_" . time() . "." . $ext;
                    $target_path = $upload_dir . $new_name;

                    if (move_uploaded_file($tmp_name, $target_path)) {
                        $stored_image = "uploads/accomplishments/" . $new_name;
                    } else {
                        $errors[] = "Failed to upload image for accomplishment " . ($index + 1) . ".";
                    }
                } else {
                    $errors[] = "Accomplishment image " . ($index + 1) . " must be JPG, JPEG, PNG, or WEBP.";
                }
            }

            if ($text === "" && empty($stored_image)) {
                continue;
            }

            $text_db = $conn->real_escape_string($text);
            $image_db = !empty($stored_image) ? "'" . $conn->real_escape_string($stored_image) . "'" : "NULL";

            $insert_sql = "
                INSERT INTO cv_accomplishments (
                    student_id,
                    accomplishment_text,
                    accomplishment_image
                ) VALUES (
                    '$student_id',
                    '$text_db',
                    $image_db
                )
            ";

            if ($conn->query($insert_sql)) {
                $saved_rows++;
            } else {
                $errors[] = "Error saving accomplishment " . ($index + 1) . ": " . $conn->error;
            }
        }

        if (empty($errors)) {
            $message = $saved_rows > 0
                ? "Accomplishments updated successfully."
                : "All accomplishments have been cleared.";
        }
    }

    // Refresh entries
    $accomplishments = [];
    $acc_result = $conn->query($acc_sql);
    if ($acc_result && $acc_result->num_rows > 0) {
        while ($row = $acc_result->fetch_assoc()) {
            $accomplishments[] = $row;
        }
    }

    if (!empty($errors)) {
        $message = implode(" ", $errors);
    }
}

$form_rows = !empty($accomplishments)
    ? array_values($accomplishments)
    : [
        [
            "accomplishment_text" => "",
            "accomplishment_image" => ""
        ]
    ];

$next_index = count($form_rows);

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading">
                <h1 class="h3 mb-1">Achievements & highlights</h1>
                <p class="mb-0">Showcase awards, publications, competitions, or any proud moments.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-3">Accomplishment entries</h6>
                        <form method="POST" enctype="multipart/form-data">
                            <div id="accomplishmentRows">
                                <?php foreach ($form_rows as $rowIndex => $row): ?>
                                    <?php
                                        $label_number = $rowIndex + 1;
                                        $allow_remove = count($form_rows) > 1;
                                        $image_path = $row["accomplishment_image"] ?? "";
                                    ?>
                                    <div class="acc-entry border rounded p-3 mb-3" data-row-index="<?php echo $rowIndex; ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <strong class="acc-entry-label">Accomplishment <?php echo $label_number; ?></strong>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-acc-row" <?php echo $allow_remove ? "" : "disabled"; ?>>
                                                <i class="bi bi-x-circle"></i> Remove
                                            </button>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="accomplishment_text[<?php echo $rowIndex; ?>]" rows="3" placeholder="e.g., Champion at National Robotics Olympiad"><?php echo htmlspecialchars($row["accomplishment_text"] ?? ""); ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Highlight image (optional)</label>
                                            <input type="file" class="form-control" name="accomplishment_image[<?php echo $rowIndex; ?>]" accept=".jpg,.jpeg,.png,.webp">
                                            <input type="hidden" name="existing_image[<?php echo $rowIndex; ?>]" value="<?php echo htmlspecialchars($image_path); ?>">
                                            <?php if (!empty($image_path)): ?>
                                                <small class="d-block mt-2">
                                                    Current image:
                                                    <a href="../<?php echo htmlspecialchars($image_path); ?>" target="_blank">View file</a>
                                                </small>
                                            <?php else: ?>
                                                <small class="text-muted d-block mt-2">PNG/JPG/WEBP up to 2MB.</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <button type="button" class="btn btn-outline-primary w-100 mb-3" id="addAccomplishmentRow">
                                <i class="bi bi-plus-circle"></i> Add another accomplishment
                            </button>

                            <button class="btn btn-primary">Save accomplishments</button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-2">Summary</h6>
                        <?php if (!empty($accomplishments)): ?>
                            <ul class="timeline-lite mb-0">
                                <?php foreach ($accomplishments as $entry): ?>
                                    <li class="mb-3">
                                        <strong class="d-block"><?php echo htmlspecialchars(mb_strimwidth($entry["accomplishment_text"] ?? "Accomplishment", 0, 60, "...")); ?></strong>
                                        <?php if (!empty($entry["accomplishment_image"])): ?>
                                            <img src="../<?php echo htmlspecialchars($entry["accomplishment_image"]) ?>" alt="<?php echo htmlspecialchars(mb_strimwidth($entry["accomplishment_text"] ?? "Accomplishment", 0, 60, "...")); ?>" style="width: 100px; height: 100px; object-fit: cover;">
                                        <?php else: ?>
                                            <small class="text-muted">Text-only</small>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted mb-0">No accomplishments saved yet. Use the form to add your first highlight.</p>
                        <?php endif; ?>
                    </div>

                    <div class="card-lite mt-3">
                        <h6 class="text-uppercase text-muted small mb-2">Tips</h6>
                        <ul class="timeline-lite mb-0">
                            <li>
                                <strong class="d-block">Be specific</strong>
                                <small>Include the event name, year, and your impact.</small>
                            </li>
                            <li>
                                <strong class="d-block">Add proof</strong>
                                <small>Photos or certificates make achievements more credible.</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<template id="accomplishmentRowTemplate">
    <div class="acc-entry border rounded p-3 mb-3" data-row-index="__INDEX__">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <strong class="acc-entry-label">Accomplishment</strong>
            <button type="button" class="btn btn-sm btn-outline-danger remove-acc-row">
                <i class="bi bi-x-circle"></i> Remove
            </button>
        </div>
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="accomplishment_text[__INDEX__]" rows="3" placeholder="e.g., Champion at National Robotics Olympiad"></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Highlight image (optional)</label>
            <input type="file" class="form-control" name="accomplishment_image[__INDEX__]" accept=".jpg,.jpeg,.png,.webp">
            <input type="hidden" name="existing_image[__INDEX__]" value="">
            <small class="text-muted d-block mt-2">PNG/JPG/WEBP up to 2MB.</small>
        </div>
    </div>
</template>

<script>
    (function () {
        const rowsWrapper = document.getElementById("accomplishmentRows");
        const addBtn = document.getElementById("addAccomplishmentRow");
        const template = document.getElementById("accomplishmentRowTemplate").innerHTML;
        let nextIndex = <?php echo (int) $next_index; ?>;

        const updateLabels = () => {
            const rows = rowsWrapper.querySelectorAll(".acc-entry");
            rows.forEach((row, idx) => {
                const label = row.querySelector(".acc-entry-label");
                if (label) {
                    label.textContent = `Accomplishment ${idx + 1}`;
                }
                const removeBtn = row.querySelector(".remove-acc-row");
                if (removeBtn) {
                    removeBtn.disabled = rows.length === 1;
                }
            });
        };

        const bindRowEvents = (row) => {
            const removeBtn = row.querySelector(".remove-acc-row");
            if (!removeBtn) return;
            removeBtn.addEventListener("click", () => {
                if (rowsWrapper.children.length === 1) {
                    return;
                }
                row.remove();
                updateLabels();
            });
        };

        const addRow = () => {
            const html = template.replace(/__INDEX__/g, nextIndex);
            const wrapper = document.createElement("div");
            wrapper.innerHTML = html.trim();
            const row = wrapper.firstElementChild;
            rowsWrapper.appendChild(row);
            bindRowEvents(row);
            nextIndex++;
            updateLabels();
        };

        addBtn.addEventListener("click", addRow);
        rowsWrapper.querySelectorAll(".acc-entry").forEach(bindRowEvents);
        updateLabels();
    })();
</script>

<?php include "../includes/footer.php"; ?>
