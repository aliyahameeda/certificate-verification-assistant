<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Fetch admin contact (username stores email)
$admin = null;
try {
    $stmt = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'admin' LIMIT 1");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    $admin = null;
}

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e(APP_NAME) ?> - Home</title>
    <link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/style.css" />
    <style>
        html { scroll-behavior: smooth; }

        .reveal {
            opacity: 0;
            transform: translateY(12px);
            transition: opacity 500ms ease, transform 500ms ease;
            will-change: opacity, transform;
        }
        .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        .hero-band {
            margin: -1.5rem -1.5rem 0;
            padding: 3.25rem 1.5rem 2.25rem;
            background:
                radial-gradient(1200px 300px at 30% 10%, rgba(249,115,22,0.16), rgba(249,115,22,0) 55%),
                linear-gradient(180deg, rgba(255,255,255,0.7), rgba(245,245,245,1));
            border-bottom: 1px solid rgba(229, 231, 235, 0.9);
        }

        .hero {
            max-width: 1200px;
            margin: 0 auto;
        }
        .hero-grid {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 2rem;
            align-items: center;
        }
        .hero-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--primary-dark);
            background: rgba(249, 115, 22, 0.10);
            border: 1px solid rgba(249, 115, 22, 0.18);
            padding: 0.35rem 0.7rem;
            border-radius: 999px;
        }
        .hero h1 {
            margin: 0.9rem 0 0.8rem;
            font-size: clamp(2rem, 3.6vw, 3rem);
            line-height: 1.12;
            letter-spacing: -0.4px;
        }
        .hero p {
            margin: 0 0 1.4rem;
            color: var(--text-muted);
            font-size: 1.05rem;
            max-width: 60ch;
        }
        .hero-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .hero-figure {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid rgba(229, 231, 235, 0.95);
            box-shadow: var(--shadow);
            background: linear-gradient(135deg, rgba(249,115,22,0.10), rgba(255,255,255,1));
        }
        .hero-figure img {
            width: 100%;
            height: 340px;
            object-fit: cover;
            display: block;
            filter: saturate(1.05);
        }
        .hero-figure-caption {
            padding: 0.8rem 1rem;
            background: #fff;
            color: var(--text-muted);
            font-size: 0.9rem;
            border-top: 1px solid rgba(229, 231, 235, 0.95);
        }

        .section {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1.25rem 1.5rem 2.5rem;
        }
        .section-title {
            margin: 0 0 0.25rem;
            font-size: 1.6rem;
            letter-spacing: -0.2px;
        }
        .section-sub {
            margin: 0 0 1.25rem;
            color: var(--text-muted);
        }

        .section.centered {
            text-align: center;
        }
        .section.centered .section-sub {
            margin-left: auto;
            margin-right: auto;
            max-width: 70ch;
        }

        .about-list {
            margin: 0.9rem 0 0;
            padding-left: 1.1rem;
            color: var(--text);
        }
        .about-list li { margin: 0.35rem 0; }

        .feature-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            align-items: center;
        }
        .feature-card {
            background: #fff;
            border: 1px solid rgba(229, 231, 235, 0.95);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 1.2rem 1.1rem;
        }
        .feature-media {
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(229, 231, 235, 0.95);
            box-shadow: var(--shadow);
        }
        .feature-media img {
            width: 100%;
            height: 320px;
            object-fit: cover;
            display: block;
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            align-items: center;
        }
        .about-media {
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(229, 231, 235, 0.95);
            box-shadow: var(--shadow);
        }
        .about-media img {
            width: 100%;
            height: 320px;
            object-fit: cover;
            display: block;
        }
        .about-points {
            margin: 1rem 0 0;
            padding: 0;
            list-style: none;
            display: grid;
            gap: 0.65rem;
        }
        .about-points li {
            background: rgba(249, 115, 22, 0.06);
            border: 1px solid rgba(249, 115, 22, 0.12);
            border-radius: 12px;
            padding: 0.75rem 0.9rem;
            color: var(--text);
        }

        .how-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
        .how-card {
            background: #fff;
            border: 1px solid rgba(229, 231, 235, 0.95);
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.04);
            padding: 1rem;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }
        .how-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
            border-color: rgba(249, 115, 22, 0.22);
        }
        .how-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(249, 115, 22, 0.12);
            border: 1px solid rgba(249, 115, 22, 0.22);
            color: var(--primary-dark);
            font-weight: 900;
            margin-bottom: 0.6rem;
        }
        .how-card h3 {
            margin: 0 0 0.35rem;
            font-size: 1rem;
        }
        .how-card p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .vm-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .vm-card {
            background: #fff;
            border: 1px solid rgba(229, 231, 235, 0.95);
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.04);
            padding: 1.2rem 1.1rem;
        }
        .vm-card .tag {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-weight: 800;
            color: var(--primary-dark);
            background: rgba(249, 115, 22, 0.10);
            border: 1px solid rgba(249, 115, 22, 0.18);
            padding: 0.35rem 0.65rem;
            border-radius: 999px;
            font-size: 0.8rem;
            margin-bottom: 0.65rem;
        }
        .vm-card p {
            margin: 0;
            color: var(--text);
            font-size: 1.02rem;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 1rem;
            align-items: start;
        }
        .contact-card {
            background: #fff;
            border: 1px solid rgba(229, 231, 235, 0.95);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 1.1rem;
        }
        .contact-row {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 0.65rem;
            padding: 0.55rem 0;
            border-bottom: 1px dashed rgba(229, 231, 235, 0.95);
        }
        .contact-row:last-child { border-bottom: none; }
        .contact-label { color: var(--text-muted); font-weight: 700; }
        .contact-value { color: var(--text); font-weight: 700; }
        .muted { color: var(--text-muted); }

        .public-footer {
            border-top: 1px solid rgba(229, 231, 235, 0.95);
            padding: 1.25rem 1.5rem;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        @media (max-width: 920px) {
            .hero-grid { grid-template-columns: 1fr; }
            .hero-figure img { height: 280px; }
            .about-grid { grid-template-columns: 1fr; }
            .how-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .contact-grid { grid-template-columns: 1fr; }
            .feature-grid { grid-template-columns: 1fr; }
            .feature-media img { height: 280px; }
        }
        @media (max-width: 520px) {
            .how-grid { grid-template-columns: 1fr; }
            .hero-band { padding: 2.5rem 1rem 1.5rem; margin-left: -1.5rem; margin-right: -1.5rem; }
            .section { padding: 1rem 1rem 2rem; }
        }
</style>
</head>
<body>
    <header class="main-header">
        <div class="header-inner">
            <a href="<?= e(APP_URL) ?>/home.php" class="brand">
                <span class="brand-logo">
                    <img src="<?= e(APP_URL) ?>/assets/images/logo.jpg" alt="Logo">
                </span>
                <span class="brand-title">
                    <span class="brand-title-main">Certificate Verification Assistant</span>
                    <span class="brand-title-sub">Public</span>
                </span>
            </a>

            <nav class="main-nav" aria-label="Main navigation">
                <button class="nav-toggle" type="button" aria-label="Toggle navigation">
                    ☰
                </button>
                <ul class="nav-links">
                    <li><a href="<?= e(APP_URL) ?>/home.php">Home</a></li>
                    <li><a href="<?= e(APP_URL) ?>/index.php">Login</a></li>
                    <li><a href="<?= e(APP_URL) ?>/register.php">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <main class="main-content">
    <section class="hero-band" aria-label="Hero">
        <div class="hero">
            <div class="hero-grid">
                <div class="reveal">
                    <div class="hero-kicker">Plan smarter site visits</div>
                    <h1>Smart Certificate Verification System</h1>
                    <p>
                        Helping verification officers plan efficient site visits while ensuring authenticity of institutional records.
                    </p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="<?= e(APP_URL) ?>/index.php">Get Started</a>
                        <a class="btn btn-outline" href="<?= e(APP_URL) ?>/register.php">Register</a>
                    </div>
                </div>
                <figure class="hero-figure reveal">
                    <img
                        src="https://images.unsplash.com/photo-1526628953301-3e589a6a8b74?auto=format&fit=crop&w=1200&q=80"
                        alt="Map and planning concept"
                        loading="lazy"
                    />
                    <figcaption class="hero-figure-caption">
                        Daily schedule and travel estimates for field verification.
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="section reveal" aria-label="About">
        <h2 class="section-title">What This System Does</h2>
        <p class="section-sub">A simple workflow to create, assign, and track certificate verification site visits.</p>

        <div class="about-grid">
            <div class="card" style="margin:0;">
                <p class="muted" style="margin-top:0; margin-bottom:0.75rem;">
                    Administrators manage verification requests and assign tasks to officers. Officers get a clean daily view of
                    scheduled institutions, record verification outcomes, and keep everything auditable.
                </p>
                <ul class="about-list">
                    <li><strong>Admin assigns verification tasks</strong> with institution details and schedule.</li>
                    <li><strong>Officers visit institutions</strong> and verify authenticity on the ground.</li>
                    <li><strong>The system manages and tracks</strong> tasks, status, and submitted results.</li>
                </ul>
            </div>
            <div class="about-media">
                <img
                    src="https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1200&q=80"
                    alt="Professional workflow"
                    loading="lazy"
                />
            </div>
        </div>
    </section>

    <section class="section reveal" aria-label="Workflow">
        <h2 class="section-title">How It Works</h2>
        <p class="section-sub">Four steps that keep the entire process structured and traceable.</p>

        <div class="how-grid">
            <div class="how-card">
                <div class="how-icon">✓</div>
                <h3>Task Assignment</h3>
                <p>Admin creates a task and assigns an officer.</p>
            </div>
            <div class="how-card">
                <div class="how-icon">📅</div>
                <h3>Daily Task View</h3>
                <p>Officers see a clean, date-wise schedule.</p>
            </div>
            <div class="how-card">
                <div class="how-icon">🗺</div>
                <h3>Route Planning</h3>
                <p>Estimate distance to plan time and travel.</p>
            </div>
            <div class="how-card">
                <div class="how-icon">📝</div>
                <h3>Verification Submission</h3>
                <p>Officer submits results and updates status.</p>
            </div>
        </div>
    </section>

    <section class="section reveal" aria-label="Optimized travel">
        <h2 class="section-title">Optimized Travel Planning</h2>
        <p class="section-sub">Designed for days where officers visit multiple institutions.</p>

        <div class="feature-grid">
            <div class="feature-card">
                <p class="muted" style="margin-top:0;">
                    Officers may have multiple visits on a single day. The system helps estimate travel distance and provides a simple
                    fuel usage and cost approximation—useful for planning and reporting.
                </p>
                <div class="vm-grid" style="margin-top:1rem;">
                    <div class="vm-card" style="box-shadow:none;">
                        <div class="tag">DISTANCE</div>
                        <p>Route-based distance estimate per task.</p>
                    </div>
                    <div class="vm-card" style="box-shadow:none;">
                        <div class="tag">FUEL & COST</div>
                        <p>Approximate petrol usage and travel cost.</p>
                    </div>
                </div>
            </div>
            <div class="feature-media">
                <img
                    src="https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1200&q=80"
                    alt="Route and travel planning"
                    loading="lazy"
                />
            </div>
        </div>
    </section>

    <section class="section centered reveal" aria-label="Purpose">
        <h2 class="section-title">Our Purpose</h2>
        <p class="section-sub">
            To simplify and streamline certificate verification by connecting administrators and field officers through an efficient digital workflow.
        </p>
    </section>

    <section class="section reveal" aria-label="Contact">
        <h2 class="section-title">Contact</h2>
        <p class="section-sub">For support or administrative queries, reach out to the system administrator.</p>

        <div class="contact-grid">
            <div class="contact-card">
                <?php if ($admin): ?>
                    <div class="contact-row">
                        <div class="contact-label">Name</div>
                        <div class="contact-value"><?= e((string)($admin['full_name'] ?? 'Admin')) ?></div>
                    </div>
                    <div class="contact-row">
                        <div class="contact-label">Email</div>
                        <div class="contact-value">
                            <?= e((string)($admin['username'] ?? '—')) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" style="margin:0;">
                        Admin contact is not available right now. Please try again later.
                    </div>
                <?php endif; ?>
            </div>
            <div class="contact-card">
                <h3 style="margin-top:0;">Quick Links</h3>
                <p class="muted" style="margin-top:0.25rem;">Start using the system in seconds.</p>
                <div style="display:flex; gap:0.6rem; flex-wrap:wrap; margin-top:0.75rem;">
                    <a class="btn btn-primary" href="<?= e(APP_URL) ?>/index.php">Login</a>
                    <a class="btn btn-outline" href="<?= e(APP_URL) ?>/register.php">Register</a>
                </div>
            </div>
        </div>
    </section>

    <script>
    (function() {
        var els = Array.prototype.slice.call(document.querySelectorAll('.reveal'));
        if (!('IntersectionObserver' in window)) {
            els.forEach(function(el) { el.classList.add('is-visible'); });
            return;
        }
        var io = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        els.forEach(function(el) { io.observe(el); });
    })();
    </script>

    </main>
    <footer class="main-footer">
        <p>&copy; <?= date('Y') ?> Certificate Verification Site Visit Assistant</p>
    </footer>
    <script src="<?= e(APP_URL) ?>/assets/js/app.js"></script>
</body>
</html>
