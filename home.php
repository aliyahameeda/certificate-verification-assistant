<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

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

        .reveal { opacity:0; transform:translateY(14px); transition:opacity 500ms ease,transform 500ms ease; }
        .reveal.is-visible { opacity:1; transform:translateY(0); }

        /* HERO */
        .hero-band {
            margin: -1.5rem -1.5rem 0;
            padding: 4.5rem 2rem 3.5rem;
            background: linear-gradient(135deg, #fff7ed 0%, #ffffff 55%, #f0fdf4 100%);
            border-bottom: 1px solid #f1f5f9;
        }
        .hero { max-width: 1200px; margin: 0 auto; }
        .hero-grid { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 3.5rem; align-items: center; }
        .hero-kicker {
            display: inline-flex; align-items: center; gap: 0.4rem;
            font-size: 0.78rem; font-weight: 700; letter-spacing: 0.06em;
            text-transform: uppercase; color: #c2410c;
            background: #fff7ed; border: 1px solid #fed7aa;
            padding: 0.3rem 0.85rem; border-radius: 999px; margin-bottom: 1.25rem;
        }
        .hero h1 {
            margin: 0 0 1rem;
            font-size: clamp(2.2rem, 4vw, 3.1rem);
            font-weight: 900; line-height: 1.1; letter-spacing: -1px; color: #0f172a;
        }
        .hero h1 span { color: var(--primary); }
        .hero p { margin: 0 0 2rem; color: #64748b; font-size: 1.05rem; line-height: 1.7; max-width: 44ch; }
        .hero-actions { display: flex; gap: 0.75rem; flex-wrap: wrap; }

        /* Hero card */
        .hero-card {
            background: #fff; border-radius: 20px; padding: 1.75rem;
            box-shadow: 0 24px 56px rgba(15,23,42,0.10); border: 1px solid #f1f5f9;
            position: relative;
        }
        .hero-card-ai {
            position: absolute; top: -14px; right: 18px;
            background: #0f172a; color: #fff; font-size: 0.78rem; font-weight: 600;
            padding: 0.35rem 0.85rem; border-radius: 999px;
            box-shadow: 0 4px 12px rgba(15,23,42,0.2);
        }
        .hero-card-ai span { color: #4ade80; }
        .hero-card-head {
            display: flex; align-items: center; gap: 0.65rem;
            padding-bottom: 1rem; margin-bottom: 1rem; border-bottom: 1px solid #f1f5f9;
        }
        .hero-card-icon {
            width: 38px; height: 38px; border-radius: 10px;
            background: #fff7ed; display: flex; align-items: center;
            justify-content: center; font-size: 1.1rem;
        }
        .hero-card-ttl { font-weight: 700; font-size: 0.9rem; color: #0f172a; }
        .hero-card-sub { font-size: 0.78rem; color: #94a3b8; }
        .hero-items { display: flex; flex-direction: column; gap: 0.6rem; }
        .hero-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 0.65rem 0.85rem; border-radius: 10px; background: #f8fafc;
            font-size: 0.85rem; font-weight: 500; color: #334155;
        }
        .hero-item-left { display: flex; align-items: center; gap: 0.55rem; }
        .dot { width: 8px; height: 8px; border-radius: 50%; }
        .dot-g { background: #22c55e; }
        .dot-o { background: #f97316; }
        .dot-b { background: #3b82f6; }
        .hbadge { font-size: 0.72rem; font-weight: 600; padding: 0.18rem 0.55rem; border-radius: 999px; }
        .hb-green { background: #dcfce7; color: #16a34a; }
        .hb-orange { background: #fff7ed; color: #c2410c; }
        .hb-blue { background: #eff6ff; color: #2563eb; }
        .hero-ai-note {
            margin-top: 1rem; padding: 0.7rem 0.9rem;
            background: linear-gradient(135deg, #fff7ed, #fef3c7);
            border: 1px solid #fed7aa; border-radius: 10px;
            font-size: 0.82rem; color: #92400e; font-weight: 500;
        }

        /* STATS */
        .stats-band { background: #0f172a; padding: 3rem 2rem; margin: 0 -1.5rem; }
        .stats-inner {
            max-width: 1200px; margin: 0 auto;
            display: grid; grid-template-columns: repeat(3,1fr); gap: 2rem; text-align: center;
        }
        .stat-num { font-size: 2.4rem; font-weight: 900; color: #f97316; letter-spacing: -1px; }
        .stat-lbl { font-size: 0.875rem; color: #94a3b8; margin-top: 0.2rem; font-weight: 500; }

        /* SECTIONS */
        .section { max-width: 1200px; margin: 0 auto; padding: 3.5rem 1.5rem; }
        .eyebrow {
            font-size: 0.72rem; font-weight: 700; letter-spacing: 0.1em;
            text-transform: uppercase; color: var(--primary); margin-bottom: 0.5rem;
        }
        .sec-title { margin: 0 0 0.5rem; font-size: clamp(1.5rem,3vw,2rem); font-weight: 800; letter-spacing: -0.5px; color: #0f172a; }
        .sec-sub { margin: 0 0 2.25rem; color: #64748b; font-size: 0.975rem; max-width: 48ch; line-height: 1.7; }

        /* HOW IT WORKS */
        .how-grid { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 1.25rem; }
        .how-card {
            background: #fff; border: 1.5px solid #f1f5f9; border-radius: 16px; padding: 1.5rem 1.25rem;
            transition: border-color 0.2s, box-shadow 0.2s, transform 0.2s;
        }
        .how-card:hover { border-color: #fed7aa; box-shadow: 0 12px 32px rgba(249,115,22,0.08); transform: translateY(-3px); }
        .how-num {
            width: 30px; height: 30px; border-radius: 8px;
            background: #fff7ed; color: #f97316; font-weight: 800; font-size: 0.78rem;
            display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.85rem;
        }
        .how-ico { font-size: 1.4rem; margin-bottom: 0.5rem; display: block; }
        .how-card h3 { margin: 0 0 0.3rem; font-size: 0.92rem; font-weight: 700; color: #0f172a; }
        .how-card p { margin: 0; color: #64748b; font-size: 0.85rem; line-height: 1.6; }

        /* FEATURES */
        .feat-bg { background: #f8fafc; margin: 0 -1.5rem; padding: 3.5rem 2rem; }
        .feat-inner { max-width: 1200px; margin: 0 auto; }
        .feat-grid { display: grid; grid-template-columns: repeat(2,1fr); gap: 1rem; }
        .feat-card {
            background: #fff; border-radius: 16px; padding: 1.75rem;
            border: 1.5px solid #f1f5f9; transition: border-color 0.2s, box-shadow 0.2s;
        }
        .feat-card:hover { border-color: #fed7aa; box-shadow: 0 8px 24px rgba(249,115,22,0.06); }
        .feat-ico { font-size: 1.6rem; margin-bottom: 0.65rem; display: block; }
        .feat-ttl { font-weight: 700; font-size: 0.92rem; color: #0f172a; margin-bottom: 0.3rem; }
        .feat-dsc { font-size: 0.85rem; color: #64748b; line-height: 1.6; }

        /* CTA */
        .cta-band {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            margin: 0 -1.5rem; padding: 4rem 2rem; text-align: center;
        }
        .cta-band h2 { font-size: clamp(1.6rem,3vw,2.2rem); font-weight: 900; color: #fff; margin: 0 0 0.75rem; letter-spacing: -0.5px; }
        .cta-band p { color: rgba(255,255,255,0.85); margin: 0 0 2rem; font-size: 1rem; }
        .cta-btns { display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap; }
        .btn-white { background: #fff; color: #f97316; padding: 0.8rem 1.75rem; border-radius: 10px; font-weight: 700; font-size: 0.92rem; text-decoration: none; transition: transform 0.15s; }
        .btn-white:hover { transform: translateY(-1px); }
        .btn-ghost { background: transparent; color: #fff; padding: 0.8rem 1.75rem; border-radius: 10px; font-weight: 600; font-size: 0.92rem; text-decoration: none; border: 2px solid rgba(255,255,255,0.5); transition: border-color 0.15s, transform 0.15s; }
        .btn-ghost:hover { border-color: #fff; transform: translateY(-1px); }

        /* CONTACT */
        .contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; align-items: start; }
        .contact-card { background: #fff; border: 1.5px solid #f1f5f9; border-radius: 16px; padding: 1.75rem; }
        .contact-row { display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.88rem; }
        .contact-row:last-child { border: none; }
        .c-label { color: #94a3b8; font-weight: 500; }
        .c-value { color: #0f172a; font-weight: 600; }

        @media (max-width: 920px) {
            .hero-grid { grid-template-columns: 1fr; }
            .hero-card { display: none; }
            .how-grid { grid-template-columns: repeat(2,1fr); }
            .feat-grid { grid-template-columns: 1fr; }
            .stats-inner { grid-template-columns: 1fr; gap: 1.5rem; }
            .contact-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 520px) {
            .how-grid { grid-template-columns: 1fr; }
            .hero-band { padding: 2.5rem 1rem 2rem; }
            .section { padding: 2.5rem 1rem; }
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
                <button class="nav-toggle" type="button" aria-label="Toggle navigation">☰</button>
                <ul class="nav-links">
                    <li><a href="<?= e(APP_URL) ?>/home.php">Home</a></li>
                    <li><a href="<?= e(APP_URL) ?>/index.php">Login</a></li>
                    <li><a href="<?= e(APP_URL) ?>/register.php">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">

        <!-- HERO -->
        <section class="hero-band" aria-label="Hero">
            <div class="hero">
                <div class="hero-grid">
                    <div class="reveal">
                        <div class="hero-kicker">🔐 AI-Powered · Primary Source Verification</div>
                        <h1>Certificate Verification,<br><span>Done Right.</span></h1>
                        <p>Submit certificates, get them verified at the source, and receive results — powered by AI officer assignment.</p>
                        <div class="hero-actions">
                            <a class="btn btn-primary" href="<?= e(APP_URL) ?>/register.php">Start Verification →</a>
                            <a class="btn btn-outline" href="<?= e(APP_URL) ?>/index.php" style="color:var(--primary);border-color:var(--primary);">Sign In</a>
                        </div>
                    </div>
                    <div class="hero-card reveal">
                        <div class="hero-card-ai">AI Recommended <span>✓</span></div>
                        <div class="hero-card-head">
                            <div class="hero-card-icon">📋</div>
                            <div>
                                <div class="hero-card-ttl">Verification Dashboard</div>
                                <div class="hero-card-sub">Live certificate status</div>
                            </div>
                        </div>
                        <div class="hero-items">
                            <div class="hero-item">
                                <div class="hero-item-left"><div class="dot dot-g"></div>Employment Certificate</div>
                                <span class="hbadge hb-green">✓ Genuine</span>
                            </div>
                            <div class="hero-item">
                                <div class="hero-item-left"><div class="dot dot-o"></div>Education Certificate</div>
                                <span class="hbadge hb-orange">Under Review</span>
                            </div>
                            <div class="hero-item">
                                <div class="hero-item-left"><div class="dot dot-b"></div>Medical Certificate</div>
                                <span class="hbadge hb-blue">Assigned</span>
                            </div>
                        </div>
                        <div class="hero-ai-note">🤖 AI selected the nearest available officer for fastest verification</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- STATS -->
        <div class="stats-band reveal">
            <div class="stats-inner">
                <div>
                    <div class="stat-num">3</div>
                    <div class="stat-lbl">Roles — Applicant, Admin, Officer</div>
                </div>
                <div>
                    <div class="stat-num">AI</div>
                    <div class="stat-lbl">Powered Officer Recommendation</div>
                </div>
                <div>
                    <div class="stat-num">100%</div>
                    <div class="stat-lbl">Traceable Verification Workflow</div>
                </div>
            </div>
        </div>

        <!-- HOW IT WORKS -->
        <section class="section reveal" aria-label="Workflow">
            <div class="eyebrow">How it works</div>
            <h2 class="sec-title">Four steps to verified.</h2>
            <p class="sec-sub">From submission to result — simple, transparent, and fully traceable.</p>
            <div class="how-grid">
                <div class="how-card">
                    <div class="how-num">01</div>
                    <span class="how-ico">📋</span>
                    <h3>Applicant Submits</h3>
                    <p>Upload your certificate and select the issuing institution.</p>
                </div>
                <div class="how-card">
                    <div class="how-num">02</div>
                    <span class="how-ico">🤖</span>
                    <h3>AI Assigns Officer</h3>
                    <p>AI recommends the best available officer by workload and distance.</p>
                </div>
                <div class="how-card">
                    <div class="how-num">03</div>
                    <span class="how-ico">🏛️</span>
                    <h3>Officer Verifies</h3>
                    <p>Officer visits the institution and verifies the certificate at source.</p>
                </div>
                <div class="how-card">
                    <div class="how-num">04</div>
                    <span class="how-ico">✅</span>
                    <h3>Result Delivered</h3>
                    <p>Applicant receives a verified badge or fraud notice with reason.</p>
                </div>
            </div>
        </section>

        <!-- FEATURES -->
        <div class="feat-bg reveal">
            <div class="feat-inner">
                <div class="eyebrow">Features</div>
                <h2 class="sec-title">Everything you need.</h2>
                <p class="sec-sub">Built for all three roles — each with their own focused experience.</p>
                <div class="feat-grid">
                    <div class="feat-card">
                        <span class="feat-ico">🤖</span>
                        <div class="feat-ttl">AI Officer Recommendation</div>
                        <div class="feat-dsc">Random Forest model picks the best officer based on pending tasks, completion rate, and distance to institution.</div>
                    </div>
                    <div class="feat-card">
                        <span class="feat-ico">📍</span>
                        <div class="feat-ttl">Real Road Distance</div>
                        <div class="feat-dsc">OpenRouteService API calculates accurate road-based distance, petrol usage, and travel cost per trip.</div>
                    </div>
                    <div class="feat-card">
                        <span class="feat-ico">🏅</span>
                        <div class="feat-ttl">Verified Badge</div>
                        <div class="feat-dsc">Genuine certificates get a verification badge. Fraud results include the officer's detailed reason and resubmission option.</div>
                    </div>
                    <div class="feat-card">
                        <span class="feat-ico">🔒</span>
                        <div class="feat-ttl">Role-Based Access</div>
                        <div class="feat-dsc">Three separate portals — Applicant, Admin, and Officer — each with secure, role-restricted access.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CONTACT -->
        <section class="section reveal" aria-label="Contact">
            <div class="eyebrow">Contact</div>
            <h2 class="sec-title">Need help?</h2>
            <p class="sec-sub">Reach out to the system administrator for support.</p>
            <div class="contact-grid">
                <div class="contact-card">
                    <?php if ($admin): ?>
                        <div class="contact-row">
                            <span class="c-label">Administrator</span>
                            <span class="c-value"><?= e((string)($admin['full_name'] ?? 'Admin')) ?></span>
                        </div>
                        <div class="contact-row">
                            <span class="c-label">Email</span>
                            <span class="c-value"><?= e((string)($admin['username'] ?? '—')) ?></span>
                        </div>
                        <div class="contact-row">
                            <span class="c-label">Support</span>
                            <span class="c-value">Available on working days</span>
                        </div>
                    <?php else: ?>
                        <p style="color:#64748b; margin:0;">Admin contact not available right now.</p>
                    <?php endif; ?>
                </div>
                <div class="contact-card" style="background:linear-gradient(135deg,#f97316,#ea580c); border-color:transparent;">
                    <h3 style="margin:0 0 0.5rem; color:#fff; font-size:1.05rem;">Ready to get started?</h3>
                    <p style="color:rgba(255,255,255,0.85); margin:0 0 1.5rem; font-size:0.875rem;">Create an account and submit your first certificate in minutes.</p>
                    <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                        <a class="btn-white" href="<?= e(APP_URL) ?>/register.php">Create Account</a>
                        <a class="btn-ghost" href="<?= e(APP_URL) ?>/index.php">Sign In</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <div class="cta-band reveal">
            <h2>Verify your certificate today.</h2>
            <p>Fast, secure, and AI-powered primary source verification.</p>
            <div class="cta-btns">
                <a href="<?= e(APP_URL) ?>/register.php" class="btn-white">Create Account</a>
                <a href="<?= e(APP_URL) ?>/index.php" class="btn-ghost">Sign In</a>
            </div>
        </div>

    </main>

    <footer class="main-footer">
        <p>&copy; <?= date('Y') ?> Certificate Verification Site Visit Assistant</p>
    </footer>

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
    <script src="<?= e(APP_URL) ?>/assets/js/app.js"></script>
</body>
</html>
