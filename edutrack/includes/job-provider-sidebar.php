<?php
$current_page = basename($_SERVER["PHP_SELF"]);
?>

<aside class="sidebar border rounded bg-white p-3 col-md-2">
    <div class="mb-3">
        <p class="text-uppercase text-muted small mb-1">Provider panel</p>
        <h5 class="mb-0">Quick links</h5>
    </div>

    <div class="list-group list-group-flush">
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'job-provider-dashboard.php' ? 'active' : ''; ?>" href="../modules/job-provider-dashboard.php">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'job-provider-profile.php' ? 'active' : ''; ?>" href="../modules/job-provider-profile.php">
            <i class="bi bi-person-circle"></i>
            Profile
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'job-provider-create-jobs.php' ? 'active' : ''; ?>" href="../modules/job-provider-create-jobs.php">
            <i class="bi bi-person-check"></i>
            Create Job Post
        </a>
        
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'job-provider-list-jobs.php' ? 'active' : ''; ?>" href="../modules/job-provider-list-jobs.php">
            <i class="bi bi-person-check"></i>
            Job Posts
        </a>

        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'job-provider-applied-list.php' ? 'active' : ''; ?>" href="../modules/job-provider-applied-list.php">
            <i class="bi bi-mortarboard-fill"></i>
            Review Applications
        </a>
    </div>

    <div class="mt-4 p-3 bg-light rounded border">
        <p class="small text-muted mb-1">Need a break?</p>
        <a href="../modules/logout.php" class="btn btn-outline-secondary w-100">Logout</a>
    </div>
</aside>
