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

$experience_entries = [];
$exp_sql = "SELECT * FROM cv_experience WHERE student_id='$student_id' ORDER BY id ASC";
$exp_result = $conn->query($exp_sql);

if ($exp_result && $exp_result->num_rows > 0) {
    while ($row = $exp_result->fetch_assoc()) {
        $experience_entries[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $companies = $_POST["company_name"] ?? [];
    $designations = $_POST["designation"] ?? [];
    $descriptions = $_POST["description"] ?? [];
    $from_dates = $_POST["from_date"] ?? [];
    $to_dates = $_POST["to_date"] ?? [];
    $current_flags = $_POST["currently_working"] ?? [];

    if (!$conn->query("DELETE FROM cv_experience WHERE student_id='$student_id'")) {
        $errors[] = "Unable to reset existing records: " . $conn->error;
    } else {
        $saved_rows = 0;

        foreach ($companies as $index => $value) {
            $company = trim($value ?? "");
            $designation = trim($designations[$index] ?? "");
            $description = trim($descriptions[$index] ?? "");
            $from_date = trim($from_dates[$index] ?? "");
            $to_date = trim($to_dates[$index] ?? "");
            $is_current = isset($current_flags[$index]) && $current_flags[$index] === "1" ? 1 : 0;

            if ($company === "" && $designation === "" && $description === "" && $from_date === "" && $to_date === "") {
                continue;
            }

            $company_db = $conn->real_escape_string($company);
            $designation_db = $conn->real_escape_string($designation);
            $description_db = $conn->real_escape_string($description);
            $from_db = !empty($from_date) ? "'" . $conn->real_escape_string($from_date) . "'" : "NULL";
            $to_db = (!empty($to_date) && !$is_current) ? "'" . $conn->real_escape_string($to_date) . "'" : "NULL";

            $insert_sql = "
                INSERT INTO cv_experience (
                    student_id,
                    company_name,
                    designation,
                    description,
                    from_date,
                    to_date,
                    currently_working
                ) VALUES (
                    '$student_id',
                    '$company_db',
                    '$designation_db',
                    '$description_db',
                    $from_db,
                    $to_db,
                    $is_current
                )
            ";

            if ($conn->query($insert_sql)) {
                $saved_rows++;
            } else {
                $errors[] = "Error saving record for {$company}: " . $conn->error;
            }
        }

        if (empty($errors)) {
            $message = $saved_rows > 0
                ? "Experience information updated successfully."
                : "All experience records have been cleared.";
        }
    }

    // Re-fetch entries after update
    $experience_entries = [];
    $exp_result = $conn->query($exp_sql);
    if ($exp_result && $exp_result->num_rows > 0) {
        while ($row = $exp_result->fetch_assoc()) {
            $experience_entries[] = $row;
        }
    }

    if (!empty($errors)) {
        $message = implode(" ", $errors);
    }
}

$form_rows = !empty($experience_entries)
    ? array_values($experience_entries)
    : [
        [
            "company_name" => "",
            "designation" => "",
            "description" => "",
            "from_date" => "",
            "to_date" => "",
            "currently_working" => 0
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
                <h1 class="h3 mb-1">Professional experience</h1>
                <p class="mb-0">Highlight internships, part-time jobs, or full-time roles you've held.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-3">Experience records</h6>
                        <form method="POST">
                            <div id="experienceRows">
                                <?php foreach ($form_rows as $rowIndex => $row): ?>
                                    <?php
                                        $label_number = $rowIndex + 1;
                                        $allow_remove = count($form_rows) > 1;
                                    ?>
                                    <div class="exp-entry border rounded p-3 mb-3" data-row-index="<?php echo $rowIndex; ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <strong class="exp-entry-label">Experience <?php echo $label_number; ?></strong>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-exp-row" <?php echo $allow_remove ? "" : "disabled"; ?>>
                                                <i class="bi bi-x-circle"></i> Remove
                                            </button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Company / organization</label>
                                                <input type="text" class="form-control" name="company_name[<?php echo $rowIndex; ?>]" placeholder="e.g., TechEdge Ltd." value="<?php echo htmlspecialchars($row["company_name"] ?? ""); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Designation</label>
                                                <input type="text" class="form-control" name="designation[<?php echo $rowIndex; ?>]" placeholder="e.g., Software Intern" value="<?php echo htmlspecialchars($row["designation"] ?? ""); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Start date</label>
                                                <input type="date" class="form-control" name="from_date[<?php echo $rowIndex; ?>]" value="<?php echo htmlspecialchars($row["from_date"] ?? ""); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">End date</label>
                                                <input type="date" class="form-control" name="to_date[<?php echo $rowIndex; ?>]" value="<?php echo htmlspecialchars($row["to_date"] ?? ""); ?>" <?php echo !empty($row["currently_working"]) ? "disabled" : ""; ?>>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description[<?php echo $rowIndex; ?>]" rows="3" placeholder="Brief summary of responsibilities"><?php echo htmlspecialchars($row["description"] ?? ""); ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input currently-working-checkbox" type="checkbox" value="1" data-target="to_date[<?php echo $rowIndex; ?>]" name="currently_working[<?php echo $rowIndex; ?>]" <?php echo !empty($row["currently_working"]) ? "checked" : ""; ?>>
                                                    <label class="form-check-label">I currently work here</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <button type="button" class="btn btn-outline-primary w-100 mb-3" id="addExperienceRow">
                                <i class="bi bi-plus-circle"></i> Add another experience
                            </button>

                            <button class="btn btn-primary">Save experience info</button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-2">Snapshot</h6>
                        <?php if (!empty($experience_entries)): ?>
                            <ul class="timeline-lite mb-0">
                                <?php foreach ($experience_entries as $entry): ?>
                                    <li class="mb-3">
                                        <strong class="d-block"><?php echo htmlspecialchars($entry["designation"] ?: "Role TBD"); ?></strong>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($entry["company_name"] ?: "Company not set"); ?></small>
                                        <small class="text-muted">
                                            <?php
                                                $from = $entry["from_date"] ? date("M Y", strtotime($entry["from_date"])) : "Start?";
                                                $to = !empty($entry["currently_working"]) ? "Present" : ($entry["to_date"] ? date("M Y", strtotime($entry["to_date"])) : "End?");
                                                echo $from . " – " . $to;
                                            ?>
                                        </small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted mb-0">No experience history saved yet. Use the form to add your first role.</p>
                        <?php endif; ?>
                    </div>

                    <div class="card-lite mt-3">
                        <h6 class="text-uppercase text-muted small mb-2">Tips</h6>
                        <ul class="timeline-lite mb-0">
                            <li>
                                <strong class="d-block">Focus on impact</strong>
                                <small>Describe the outcomes of your work rather than just duties.</small>
                            </li>
                            <li>
                                <strong class="d-block">Keep dates accurate</strong>
                                <small>Helps recruiters understand your timeline.</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<template id="experienceRowTemplate">
    <div class="exp-entry border rounded p-3 mb-3" data-row-index="__INDEX__">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <strong class="exp-entry-label">Experience</strong>
            <button type="button" class="btn btn-sm btn-outline-danger remove-exp-row">
                <i class="bi bi-x-circle"></i> Remove
            </button>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Company / organization</label>
                <input type="text" class="form-control" name="company_name[__INDEX__]" placeholder="e.g., TechEdge Ltd.">
            </div>
            <div class="col-md-6">
                <label class="form-label">Designation</label>
                <input type="text" class="form-control" name="designation[__INDEX__]" placeholder="e.g., Software Intern">
            </div>
            <div class="col-md-6">
                <label class="form-label">Start date</label>
                <input type="date" class="form-control" name="from_date[__INDEX__]">
            </div>
            <div class="col-md-6">
                <label class="form-label">End date</label>
                <input type="date" class="form-control to-date-input" name="to_date[__INDEX__]">
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description[__INDEX__]" rows="3" placeholder="Brief summary of responsibilities"></textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input currently-working-checkbox" type="checkbox" value="1" name="currently_working[__INDEX__]">
                    <label class="form-check-label">I currently work here</label>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    (function () {
        const rowsWrapper = document.getElementById("experienceRows");
        const addBtn = document.getElementById("addExperienceRow");
        const template = document.getElementById("experienceRowTemplate").innerHTML;
        let nextIndex = <?php echo (int) $next_index; ?>;

        const updateLabels = () => {
            const rows = rowsWrapper.querySelectorAll(".exp-entry");
            rows.forEach((row, idx) => {
                const label = row.querySelector(".exp-entry-label");
                if (label) {
                    label.textContent = `Experience ${idx + 1}`;
                }
                const removeBtn = row.querySelector(".remove-exp-row");
                if (removeBtn) {
                    removeBtn.disabled = rows.length === 1;
                }
            });
        };

        const toggleToDate = (checkbox) => {
            const row = checkbox.closest(".exp-entry");
            if (!row) return;
            const toDateInput = row.querySelector('input[name^="to_date"]');
            if (!toDateInput) return;
            toDateInput.disabled = checkbox.checked;
            if (checkbox.checked) {
                toDateInput.value = "";
            }
        };

        const bindRowEvents = (row) => {
            const removeBtn = row.querySelector(".remove-exp-row");
            if (removeBtn) {
                removeBtn.addEventListener("click", () => {
                    if (rowsWrapper.children.length === 1) {
                        return;
                    }
                    row.remove();
                    updateLabels();
                });
            }

            row.querySelectorAll(".currently-working-checkbox").forEach((checkbox) => {
                checkbox.addEventListener("change", () => toggleToDate(checkbox));
                toggleToDate(checkbox);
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
        rowsWrapper.querySelectorAll(".exp-entry").forEach(bindRowEvents);
        updateLabels();
    })();
</script>

<?php include "../includes/footer.php"; ?>
