<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us // HyprDevs</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --bg: #0b0e14;
            --surface: #13171f;
            --surface-hover: #1c212c;
            --border: #30363d;
            --text: #f8fafc;
            --text-dim: #94a3b8;
            --primary: #6366f1;
            --gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0; padding: 0;
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex; flex-direction: column;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 20px;
            width: 100%;
        }

        /* --- NAVIGATION --- */
        .nav-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 50px;
        }
        .back-btn {
            display: flex; align-items: center; gap: 8px;
            color: var(--text-dim); text-decoration: none;
            font-weight: 600; transition: 0.2s;
        }
        .back-btn:hover { color: var(--text); }

        /* --- HERO SECTION --- */
        .hero {
            text-align: center;
            margin-bottom: 60px;
            animation: fadeIn 0.6s ease-out;
        }
        .company-badge {
            background: rgba(99, 102, 241, 0.1); color: var(--primary);
            padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 700;
            display: inline-block; margin-bottom: 20px; border: 1px solid rgba(99, 102, 241, 0.2);
        }
        .hero h1 {
            font-size: 3rem; margin: 0 0 20px 0; font-weight: 800;
            background: linear-gradient(to right, #fff, #94a3b8);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .hero p {
            font-size: 1.1rem; line-height: 1.7; color: var(--text-dim);
            max-width: 700px; margin: 0 auto 30px auto;
        }

        .company-links {
            display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;
        }
        .social-link {
            display: flex; align-items: center; gap: 8px;
            background: var(--surface); border: 1px solid var(--border);
            padding: 12px 24px; border-radius: 8px;
            color: var(--text); text-decoration: none; font-weight: 600;
            transition: all 0.2s;
        }
        .social-link:hover {
            border-color: var(--primary); transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.2);
        }

        /* --- TEAM GRID --- */
        .section-title {
            text-align: center; margin-bottom: 40px; font-size: 1.8rem; font-weight: 700;
            position: relative; display: inline-block; left: 50%; transform: translateX(-50%);
        }
        .section-title::after {
            content: ''; display: block; width: 60px; height: 3px; background: var(--primary);
            margin: 10px auto 0 auto; border-radius: 2px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .team-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            transition: 0.3s;
            position: relative;
            overflow: hidden;
        }
        .team-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .profile-img-container {
            width: 120px; height: 120px;
            margin: 0 auto 20px auto;
            border-radius: 50%;
            padding: 3px;
            background: var(--gradient);
        }
        .profile-img {
            width: 100%; height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--surface);
            background-color: #27272a; /* Fallback color */
        }

        .name { font-size: 1.2rem; font-weight: 700; color: #fff; margin: 0; }
        .role { color: var(--primary); font-size: 0.9rem; font-weight: 600; margin: 5px 0 20px 0; text-transform: uppercase; letter-spacing: 1px; }

        .card-socials {
            display: flex; justify-content: center; gap: 15px;
            margin-top: auto; padding-top: 20px;
            border-top: 1px solid var(--border);
        }
        .icon-btn {
            color: var(--text-dim); transition: 0.2s;
        }
        .icon-btn:hover { color: #fff; transform: scale(1.1); }
        .linkedin:hover { color: #0077b5; }
        .instagram:hover { color: #e1306c; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        @media (max-width: 600px) {
            .hero h1 { font-size: 2rem; }
            .team-grid { grid-template-columns: 1fr; }
        }
    </style>
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body class="participant-about">

    <div class="container">
        
        <div class="nav-bar">
            <a href="index.php" class="back-btn">
                <i data-lucide="arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <section class="hero">
            <div class="company-badge">POWERED BY HYPRDEVS</div>
            <h1>HyprDevs Software Solutions</h1>
            <p>
                HyprDevs is a premier software solutions provider dedicated to transforming ideas into powerful digital realities. 
                This comprehensive Exam & Certification System was conceptualized, architected, and fully developed by our engineering team to ensure a seamless experience for organizers and students alike.
            </p>
            
            <div class="company-links">
                <a href="https://hyprdevs.com" target="_blank" class="social-link">
                    <i data-lucide="globe"></i> Website
                </a>
                <a href="https://www.linkedin.com/company/hyprdevs/" target="_blank" class="social-link">
                    <i data-lucide="linkedin"></i> LinkedIn
                </a>
                <a href="https://www.instagram.com/hyprdevs/" target="_blank" class="social-link">
                    <i data-lucide="instagram"></i> Instagram
                </a>
            </div>
        </section>

        <h2 class="section-title">Meet The Organizers</h2>
        
        <div class="team-grid">
            
            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/rajesh.jpg" onerror="this.src='https://ui-avatars.com/api/?name=Rajesh+Mondal&background=random'" class="profile-img" alt="Rajesh Mondal">
                </div>
                <h3 class="name">Rajesh Mondal</h3>
                <div class="role">Founder</div>
                <div class="card-socials">
                    <a href="https://www.linkedin.com/in/rajesh-mondal26/" target="_blank" class="icon-btn linkedin"><i data-lucide="linkedin"></i></a>
                    <a href="https://www.instagram.com/rajesh.official143/" target="_blank" class="icon-btn instagram"><i data-lucide="instagram"></i></a>
                </div>
            </div>

            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/suparno.jpg" onerror="this.src='https://ui-avatars.com/api/?name=Suparno+Chakraborty&background=random'" class="profile-img" alt="Suparno Chakraborty">
                </div>
                <h3 class="name">Suparno Chakraborty</h3>
                <div class="role">CEO</div>
                <div class="card-socials">
                    <a href="https://www.linkedin.com/in/suparno-chakraborty-4671a4314/" target="_blank" class="icon-btn linkedin"><i data-lucide="linkedin"></i></a>
                    <a href="https://www.instagram.com/suparno5730/" target="_blank" class="icon-btn instagram"><i data-lucide="instagram"></i></a>
                </div>
            </div>

            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/ratul.jpg" onerror="this.src='https://ui-avatars.com/api/?name=Ratul+Shee&background=random'" class="profile-img" alt="Ratul Shee">
                </div>
                <h3 class="name">Ratul Shee</h3>
                <div class="role">General Manager</div>
                <div class="card-socials">
                    <a href="https://www.linkedin.com/in/ratul-shee-a75794274/" target="_blank" class="icon-btn linkedin"><i data-lucide="linkedin"></i></a>
                    <a href="https://www.instagram.com/ig_ratulshee/" target="_blank" class="icon-btn instagram"><i data-lucide="instagram"></i></a>
                </div>
            </div>

            <div class="team-card">
                <div class="profile-img-container">
                    <img src="images/ankit.jpg" onerror="this.src='https://ui-avatars.com/api/?name=Ankit&background=random'" class="profile-img" alt="Ankit">
                </div>
                <h3 class="name">Ankit Pal</h3>
                <div class="role">Organizer</div>
                <div class="card-socials">
                    <a href="#" onclick="return false;" style="opacity:0.3; cursor:default;" class="icon-btn"><i data-lucide="linkedin"></i></a>
                    <a href="https://www.instagram.com/ankitpal32__/" target="_blank" class="icon-btn instagram"><i data-lucide="instagram"></i></a>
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
</body>
</html>
