<?php include "includes/header.php"; ?>

<div class="container py-5 landing-shell">
    <section class="landing-hero mb-5">
        <div class="hero-content">
            <span class="badge-soft mb-3">
                <i class="bi bi-mortarboard"></i>
                Student + Job Provider Network
            </span>
            <h1 class="display-5 fw-semibold mb-3">Build your student career and unlock hiring partners in one modern space.</h1>
            <p class="lead text-light mb-4">Students manage their academic journey, showcase accomplishments, and apply for roles. Job providers publish openings, review applicants, and connect with ready-to-work talent.</p>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="portal-card portal-card--student h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Student Portal</h5>
                            <span class="gradient-pill">Track • Learn • Apply</span>
                        </div>
                        <p class="mb-3">Update your profile, log accomplishments, and apply to curated opportunities from trusted providers.</p>
                        <ul class="portal-list mb-4">
                            <li><i class="bi bi-check-circle"></i>Personal dashboard & reminders</li>
                            <li><i class="bi bi-check-circle"></i>Career-ready profile builder</li>
                            <li><i class="bi bi-check-circle"></i>Direct job applications</li>
                        </ul>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="modules/login.php" class="btn btn-light btn-sm px-4">Student Login</a>
                            <a href="modules/register.php" class="btn btn-outline-light btn-sm px-4">Create Profile</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="portal-card portal-card--provider h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Job Provider Hub</h5>
                            <span class="gradient-pill">Hire • Engage • Grow</span>
                        </div>
                        <p class="mb-3">Publish roles, manage applicants, and collaborate with the EduTrack community to fill skill-ready positions.</p>
                        <ul class="portal-list mb-4">
                            <li><i class="bi bi-check-circle"></i>Post jobs in minutes</li>
                            <li><i class="bi bi-check-circle"></i>Review student credentials</li>
                            <li><i class="bi bi-check-circle"></i>Hire from proven cohorts</li>
                        </ul>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="modules/job-provider-login.php" class="btn btn-outline-light btn-sm px-4">Provider Login</a>
                            <a href="modules/job-provider-register.php" class="btn btn-light btn-sm px-4">Join the Network</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="stat-stack">
                <div class="stat">
                    <span class="text-uppercase small text-light opacity-75">Students onboarded</span>
                    <strong>1200+</strong>
                </div>
                <div class="stat">
                    <span class="text-uppercase small text-light opacity-75">Partner providers</span>
                    <strong>85</strong>
                </div>
                <div class="stat">
                    <span class="text-uppercase small text-light opacity-75">Job postings</span>
                    <strong>340</strong>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-4">
        <div class="col-lg-6">
            <div class="journey-card h-100">
                <p class="text-uppercase text-muted small mb-2">Students</p>
                <h4>Stay ready for every stage of your student career</h4>
                <ul>
                    <li>Capture accomplishments, certifications, and experience.</li>
                    <li>Sync deadlines from coursework and job applications.</li>
                    <li>Get matched to providers seeking your skills.</li>
                </ul>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="journey-card h-100">
                <p class="text-uppercase text-muted small mb-2">Job Providers</p>
                <h4>Build a predictable hiring pipeline</h4>
                <ul>
                    <li>Launch job posts with milestones and eligibility.</li>
                    <li>Review student portfolios and communication history.</li>
                    <li>Collaborate with mentors to ensure fit and readiness.</li>
                </ul>
            </div>
        </div>
    </section>
</div>

<?php include "includes/footer.php"; ?>
