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

$education_entries = [];
$edu_sql = "SELECT * FROM cv_education WHERE student_id='$student_id' ORDER BY id ASC";
$edu_result = $conn->query($edu_sql);

if ($edu_result && $edu_result->num_rows > 0) {
    while ($row = $edu_result->fetch_assoc()) {
        $education_entries[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $institutes = $_POST["institute_name"] ?? [];
    $years = $_POST["passing_year"] ?? [];
    $results = $_POST["result"] ?? [];
    $out_of_vals = $_POST["out_of"] ?? [];
    $current_flags = $_POST["currently_studying"] ?? [];

    if (!$conn->query("DELETE FROM cv_education WHERE student_id='$student_id'")) {
        $errors[] = "Unable to reset existing records: " . $conn->error;
    } else {
        $saved_rows = 0;

        foreach ($institutes as $index => $value) {
            $institute = trim($value ?? "");
            $year = trim($years[$index] ?? "");
            $result_value = trim($results[$index] ?? "");
            $out_of_value = trim($out_of_vals[$index] ?? "");
            $is_current = isset($current_flags[$index]) && $current_flags[$index] === "1" ? 1 : 0;

            if ($institute === "" && $year === "" && $result_value === "" && $out_of_value === "") {
                continue;
            }

            $institute_db = $conn->real_escape_string($institute);
            $year_db = $conn->real_escape_string($year);
            $result_db = $conn->real_escape_string($result_value);
            $out_of_db = $conn->real_escape_string($out_of_value);

            $insert_sql = "
                INSERT INTO cv_education (
                    student_id,
                    institute_name,
                    passing_year,
                    result,
                    out_of,
                    currently_studying
                ) VALUES (
                    '$student_id',
                    '$institute_db',
                    '$year_db',
                    '$result_db',
                    '$out_of_db',
                    $is_current
                )
            ";

            if ($conn->query($insert_sql)) {
                $saved_rows++;
            } else {
                $errors[] = "Error saving record for {$institute}: " . $conn->error;
            }
        }

        if (empty($errors)) {
            $message = $saved_rows > 0
                ? "Educational information updated successfully."
                : "All educational records have been cleared.";
        }
    }

    // Re-fetch entries after update
    $education_entries = [];
    $edu_result = $conn->query($edu_sql);
    if ($edu_result && $edu_result->num_rows > 0) {
        while ($row = $edu_result->fetch_assoc()) {
            $education_entries[] = $row;
        }
    }

    if (!empty($errors)) {
        $message = implode(" ", $errors);
    }
}

$form_rows = !empty($education_entries)
    ? array_values($education_entries)
    : [
        [
            "institute_name" => "",
            "passing_year" => "",
            "result" => "",
            "out_of" => "",
            "currently_studying" => 0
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
                <h1 class="h3 mb-1">Educational background</h1>
                <p class="mb-0">List every major qualification so faculty can review your progress.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-3">Educational records</h6>
                        <form method="POST">
                            <div id="educationRows">
                                <?php foreach ($form_rows as $rowIndex => $row): ?>
                                    <?php
                                        $label_number = $rowIndex + 1;
                                        $allow_remove = count($form_rows) > 1;
                                    ?>
                                    <div class="edu-entry border rounded p-3 mb-3" data-row-index="<?php echo $rowIndex; ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <strong class="edu-entry-label">Qualification <?php echo $label_number; ?></strong>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-edu-row" <?php echo $allow_remove ? "" : "disabled"; ?>>
                                                <i class="bi bi-x-circle"></i> Remove
                                            </button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Institute name</label>
                                                <input type="text" class="form-control" name="institute_name[<?php echo $rowIndex; ?>]" placeholder="e.g., IUB" value="<?php echo htmlspecialchars($row["institute_name"] ?? ""); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Passing / expected year</label>
                                                <input type="text" class="form-control" name="passing_year[<?php echo $rowIndex; ?>]" placeholder="e.g., 2024" value="<?php echo htmlspecialchars($row["passing_year"] ?? ""); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Result</label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control" name="result[<?php echo $rowIndex; ?>]" placeholder="Result" value="<?php echo htmlspecialchars($row["result"] ?? ""); ?>">
                                                    <span class="input-group-text">/</span>
                                                    <input type="text" class="form-control" name="out_of[<?php echo $rowIndex; ?>]" placeholder="Out of" value="<?php echo htmlspecialchars($row["out_of"] ?? ""); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="1" name="currently_studying[<?php echo $rowIndex; ?>]" <?php echo !empty($row["currently_studying"]) ? "checked" : ""; ?>>
                                                    <label class="form-check-label">I am currently studying here</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <button type="button" class="btn btn-outline-primary w-100 mb-3" id="addEducationRow">
                                <i class="bi bi-plus-circle"></i> Add another qualification
                            </button>

                            <button class="btn btn-primary">Save educational info</button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card-lite">
                        <h6 class="text-uppercase text-muted small mb-2">At a glance</h6>
                        <?php if (!empty($education_entries)): ?>
                            <ul class="timeline-lite mb-0">
                                <?php foreach ($education_entries as $entry): ?>
                                    <li class="mb-3">
                                        <strong class="d-block"><?php echo htmlspecialchars($entry["institute_name"]); ?></strong>
                                        <small class="text-muted d-block">
                                            <?php echo htmlspecialchars($entry["passing_year"] ?: "Year TBD"); ?>
                                            <?php if (!empty($entry["currently_studying"])): ?>
                                                · <span class="badge bg-primary-subtle text-primary">Current</span>
                                            <?php endif; ?>
                                        </small>
                                        <?php if (!empty($entry["result"])): ?>
                                            <small>Result: <?php echo htmlspecialchars($entry["result"]); ?><?php echo $entry["out_of"] ? " / " . htmlspecialchars($entry["out_of"]) : ""; ?></small>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-muted mb-0">No education history saved yet. Use the form to add your first record.</p>
                        <?php endif; ?>
                    </div>

                    <div class="card-lite mt-3">
                        <h6 class="text-uppercase text-muted small mb-2">Tips</h6>
                        <ul class="timeline-lite mb-0">
                            <li>
                                <strong class="d-block">Start with the latest degree</strong>
                                <small>Helps reviewers follow your academic story.</small>
                            </li>
                            <li>
                                <strong class="d-block">Include expected graduation</strong>
                                <small>Especially if you are still pursuing the program.</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<template id="educationRowTemplate">
    <div class="edu-entry border rounded p-3 mb-3" data-row-index="__INDEX__">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <strong class="edu-entry-label">Qualification</strong>
            <button type="button" class="btn btn-sm btn-outline-danger remove-edu-row">
                <i class="bi bi-x-circle"></i> Remove
            </button>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Institute name</label>
                <input type="text" class="form-control" name="institute_name[__INDEX__]" placeholder="e.g., Greenfield University">
            </div>
            <div class="col-md-6">
                <label class="form-label">Passing / expected year</label>
                <input type="text" class="form-control" name="passing_year[__INDEX__]" placeholder="e.g., 2024">
            </div>
            <div class="col-md-6">
                <label class="form-label">Result</label>
                <div class="input-group">
                    <input type="text" class="form-control" name="result[__INDEX__]" placeholder="Result">
                    <span class="input-group-text">/</span>
                    <input type="text" class="form-control" name="out_of[__INDEX__]" placeholder="Out of">
                </div>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="1" name="currently_studying[__INDEX__]">
                    <label class="form-check-label">I am currently studying here</label>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    (function () {
        const rowsWrapper = document.getElementById("educationRows");
        const addBtn = document.getElementById("addEducationRow");
        const template = document.getElementById("educationRowTemplate").innerHTML;
        let nextIndex = <?php echo (int) $next_index; ?>;

        const updateLabels = () => {
            const rows = rowsWrapper.querySelectorAll(".edu-entry");
            rows.forEach((row, idx) => {
                const label = row.querySelector(".edu-entry-label");
                if (label) {
                    label.textContent = `Qualification ${idx + 1}`;
                }
                const removeBtn = row.querySelector(".remove-edu-row");
                if (removeBtn) {
                    removeBtn.disabled = rows.length === 1;
                }
            });
        };

        const bindRemove = (row) => {
            const removeBtn = row.querySelector(".remove-edu-row");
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
            bindRemove(row);
            nextIndex++;
            updateLabels();
        };

        addBtn.addEventListener("click", addRow);
        rowsWrapper.querySelectorAll(".edu-entry").forEach(bindRemove);
        updateLabels();
    })();
</script>

<?php include "../includes/footer.php"; ?>
