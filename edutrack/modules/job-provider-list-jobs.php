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

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_job_id"])) {
    $job_id = (int) $_POST["delete_job_id"];
    $delete_sql = "DELETE FROM job_posts WHERE id=$job_id AND employer_id='$provider_id'";

    if ($conn->query($delete_sql) === TRUE) {
        $message = "Job post removed.";
        $messageType = "success";
    } else {
        $message = "Unable to delete job: " . $conn->error;
        $messageType = "danger";
    }
}

$jobs_sql = "
    SELECT id, job_title, job_type, location, created_at, application_deadline
    FROM job_posts
    WHERE employer_id='$provider_id'
    ORDER BY created_at DESC
";
$jobs = $conn->query($jobs_sql);

include "../includes/header.php";
?>

<div class="app-layout col-md-9 m-auto">
    <?php include "../includes/job-provider-sidebar.php"; ?>

    <main class="flex-fill">
        <div class="content-panel mb-4">
            <div class="section-heading d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1">My job posts</h1>
                    <p class="mb-0">Manage the opportunities shared with students.</p>
                </div>
                <a class="btn btn-primary" href="job-provider-create-jobs.php">
                    <i class="bi bi-plus-lg"></i> New job
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> mt-3"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="table-responsive mt-3">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th class="text-center">Type</th>
                            <th>Location</th>
                            <th>Deadline</th>
                            <th>Posted</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($jobs && $jobs->num_rows > 0): ?>
                            <?php while ($job = $jobs->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($job["job_title"]); ?></strong>
                                    </td>
                                    <td class="text-center"><?php echo $job["job_type"] ?: "—"; ?></td>
                                    <td><?php echo $job["location"] ?: "Flexible"; ?></td>
                                    <td><?php echo $job["application_deadline"] ?: "Not set"; ?></td>
                                    <td><?php echo date("d M Y", strtotime($job["created_at"])); ?></td>
                                    <td class="text-end">
                                        <div class="btn-group" role="group">
                                            <a class="btn btn-sm btn-outline-secondary" title="Details"
                                               href="job-provider-details-jobs.php?id=<?php echo $job["id"]; ?>">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a class="btn btn-sm btn-outline-primary" title="Edit"
                                               href="job-provider-edit-jobs.php?id=<?php echo $job["id"]; ?>">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="delete_job_id" value="<?php echo $job["id"]; ?>">
                                                <button class="btn btn-sm btn-outline-danger" title="Delete"
                                                        onclick="return confirm('Delete this job post?');">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <p class="mb-2">You haven’t shared any job posts yet.</p>
                                    <a href="job-provider-create-jobs.php" class="btn btn-outline-primary btn-sm">
                                        Create your first post
                                    </a>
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
