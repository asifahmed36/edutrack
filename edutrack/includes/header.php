<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$script = $_SERVER["PHP_SELF"] ?? "";
$pathPrefix = str_contains($script, "/modules/") ? "../" : "";
$isStudentLoggedIn = isset($_SESSION["student_id"]);
$isJobProviderLoggedIn = isset($_SESSION["job_provider_id"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduTrack</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo $pathPrefix; ?>assets/css/style.css">
</head>

<body class="bg-light">

    <nav class="navbar navbar-light bg-white border-bottom shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-semibold" href="<?php echo $pathPrefix; ?>index.php">EduTrack</a>
            <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                  <a href="<?php echo $pathPrefix; ?>jobs.php" class="btn btn-sm btn-outline-primary">Available Jobs</a>
                <?php if ($isStudentLoggedIn): ?>
                    <a href="<?php echo $pathPrefix; ?>modules/dashboard.php" class="btn btn-sm btn-outline-primary">Student Dashboard</a>
                <?php else: ?>
                    <a href="<?php echo $pathPrefix; ?>modules/login.php" class="btn btn-sm btn-outline-primary">Student Login</a>
                    <a href="<?php echo $pathPrefix; ?>modules/register.php" class="btn btn-sm btn-primary">Student Register</a>
                <?php endif; ?>

                <?php if ($isJobProviderLoggedIn): ?>
                    <a href="<?php echo $pathPrefix; ?>modules/job-provider-dashboard.php" class="btn btn-sm btn-outline-success">Provider Space</a>
                <?php else: ?>
                    <a href="<?php echo $pathPrefix; ?>modules/job-provider-login.php" class="btn btn-sm btn-outline-secondary">Provider Login</a>
                    <a href="<?php echo $pathPrefix; ?>modules/job-provider-register.php" class="btn btn-sm btn-secondary">Provider Register</a>
                <?php endif; ?>

                <?php if ($isStudentLoggedIn || $isJobProviderLoggedIn): ?>
                    <a href="<?php echo $pathPrefix; ?>modules/logout.php" class="btn btn-sm btn-outline-dark">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="app-container container-fluid py-4">