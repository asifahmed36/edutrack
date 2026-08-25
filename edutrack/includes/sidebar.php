<?php
$current_page = basename($_SERVER["PHP_SELF"]);
?>

<aside class="sidebar border rounded bg-white p-3 col-md-2">
    <div class="mb-3">
        <p class="text-uppercase text-muted small mb-1">Student panel</p>
        <h5 class="mb-0">Quick links</h5>
    </div>

    <div class="list-group list-group-flush">
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>" href="../modules/dashboard.php">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>" href="../modules/profile.php">
            <i class="bi bi-person-circle"></i>
            Profile
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'personal-info.php' ? 'active' : ''; ?>" href="../modules/personal-info.php">
            <i class="bi bi-person-check"></i>
            Personal Information
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'education-info.php' ? 'active' : ''; ?>" href="../modules/education-info.php">
            <i class="bi bi-mortarboard-fill"></i>
            Educational Information
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'experience.php' ? 'active' : ''; ?>" href="../modules/experience.php">
            <i class="bi bi-person-video2"></i>
            Experience Information
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'accomplishment.php' ? 'active' : ''; ?>" href="../modules/accomplishment.php">
            <i class="bi bi-calendar2-check"></i>
            Accomplishment Information
        </a>
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?php echo $current_page === 'applied-jobs.php' ? 'active' : ''; ?>" href="../modules/applied-jobs.php">
            <i class="bi bi-calendar2-check"></i>
            Applied Jobs
        </a>
    </div>

    <div class="mt-4 p-3 bg-light rounded border">
        <p class="small text-muted mb-1">Need a break?</p>
        <a href="../modules/logout.php" class="btn btn-outline-secondary w-100">Logout</a>
    </div>
</aside>
