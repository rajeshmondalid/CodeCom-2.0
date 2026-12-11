<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About CodeCom</title>
    
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="participant-about">

    <div class="container">
        
        <div class="nav-bar">
            <a href="index.php" class="back-btn">
                &larr; Back to portal
            </a>
        </div>

        <section class="hero">
            <img class="codecom-logo" src="images/logo.png" alt="" width="180" height="60">
            <h1>About CodeCom</h1>
            <p>
                CodeCom is the portal for team registration, coding exams, results, and certificates.
                It was built and is maintained by HyprDevs Software Solutions.
            </p>
            
            <div class="company-links">
                <a href="https://hyprdevs.com" target="_blank" rel="noopener noreferrer" class="social-link">
                    <i data-lucide="globe"></i> Website
                </a>
                <a href="https://www.linkedin.com/company/hyprdevs/" target="_blank" rel="noopener noreferrer" class="social-link">
                    <i data-lucide="linkedin"></i> LinkedIn
                </a>
                <a href="https://www.instagram.com/hyprdevs/" target="_blank" rel="noopener noreferrer" class="social-link">
                    <i data-lucide="instagram"></i> Instagram
                </a>
            </div>
        </section>

        <h2 class="section-title">Organizers</h2>
        
        <div class="team-grid">
            
            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/rajesh.jpg" class="profile-img" alt="Rajesh Mondal">
                </div>
                <h3 class="name">Rajesh Mondal</h3>
                <div class="role">Founder</div>
                <div class="card-socials">
                    <a href="https://www.linkedin.com/in/rajesh-mondal26/" target="_blank" rel="noopener noreferrer" class="icon-btn linkedin" aria-label="LinkedIn profile"><i data-lucide="linkedin"></i></a>
                    <a href="https://www.instagram.com/rajesh.official143/" target="_blank" rel="noopener noreferrer" class="icon-btn instagram" aria-label="Instagram profile"><i data-lucide="instagram"></i></a>
                </div>
            </div>

            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/suparno.jpg" class="profile-img" alt="Suparno Chakraborty">
                </div>
                <h3 class="name">Suparno Chakraborty</h3>
                <div class="role">CEO</div>
                <div class="card-socials">
                    <a href="https://www.linkedin.com/in/suparno-chakraborty-4671a4314/" target="_blank" rel="noopener noreferrer" class="icon-btn linkedin" aria-label="LinkedIn profile"><i data-lucide="linkedin"></i></a>
                    <a href="https://www.instagram.com/suparno5730/" target="_blank" rel="noopener noreferrer" class="icon-btn instagram" aria-label="Instagram profile"><i data-lucide="instagram"></i></a>
                </div>
            </div>

            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/ratul.jpg" class="profile-img" alt="Ratul Shee">
                </div>
                <h3 class="name">Ratul Shee</h3>
                <div class="role">General Manager</div>
                <div class="card-socials">
                    <a href="https://www.linkedin.com/in/ratul-shee-a75794274/" target="_blank" rel="noopener noreferrer" class="icon-btn linkedin" aria-label="LinkedIn profile"><i data-lucide="linkedin"></i></a>
                    <a href="https://www.instagram.com/ig_ratulshee/" target="_blank" rel="noopener noreferrer" class="icon-btn instagram" aria-label="Instagram profile"><i data-lucide="instagram"></i></a>
                </div>
            </div>

            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/ankit.jpg" class="profile-img" alt="Ankit">
                </div>
                <h3 class="name">Ankit Pal</h3>
                <div class="role">Organizer</div>
                <div class="card-socials">
                    <a href="https://www.instagram.com/ankitpal32__/" target="_blank" rel="noopener noreferrer" class="icon-btn instagram" aria-label="Instagram profile"><i data-lucide="instagram"></i></a>
                </div>
            </div>

        </div>

        <div style="text-align: center; margin-top: 60px; color: var(--text-dim); font-size: 0.9rem;">
            &copy; <?= date("Y") ?> HyprDevs Software Solutions. All rights reserved.
        </div>

    </div>

    <script>
        lucide.createIcons();
    </script>
    <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
</body>
</html>
