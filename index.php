<?php
/**
 * Ahmedabad PG Manager — Homepage
 */

// Auto-detection & Diagnostic Check for XAMPP
if (!file_exists(__DIR__ . '/includes/header.php') || !file_exists(__DIR__ . '/config/database.php')) {
    // Check if the user extracted into an 'ahmedabad-pg-manager' subfolder
    if (file_exists(__DIR__ . '/ahmedabad-pg-manager/includes/header.php') && file_exists(__DIR__ . '/ahmedabad-pg-manager/config/database.php')) {
        header("Location: ahmedabad-pg-manager/index.php");
        exit;
    }

    // Friendly diagnostic screen to guide XAMPP setup
    header('HTTP/1.1 500 Internal Server Error');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Ahmedabad PG Manager — XAMPP Setup Assistant</title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f172a; color: #f8fafc; padding: 40px 20px; line-height: 1.6; }
            .card { max-width: 720px; margin: 0 auto; background: #1e293b; border: 1px solid #334155; border-radius: 20px; padding: 36px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); }
            .badge { display: inline-block; background: #ea580c; color: #fff; padding: 4px 12px; border-radius: 999px; font-size: 0.75rem; font-weight: bold; margin-bottom: 14px; text-transform: uppercase; letter-spacing: 0.05em; }
            h1 { color: #38bdf8; font-size: 1.6rem; margin-bottom: 12px; }
            p { color: #94a3b8; font-size: 0.95rem; margin-bottom: 14px; }
            .path-box { background: #090d16; border: 1px solid #334155; border-radius: 12px; padding: 12px 16px; font-family: Consolas, monospace; font-size: 0.85rem; color: #facc15; word-break: break-all; margin: 16px 0; }
            .step { background: rgba(51,65,85,0.4); border-left: 4px solid #38bdf8; padding: 14px 18px; border-radius: 8px; margin: 14px 0; font-size: 0.9rem; }
            .step strong { color: #f8fafc; }
            .tree { background: #090d16; padding: 16px; border-radius: 12px; font-family: Consolas, monospace; font-size: 0.82rem; color: #94a3b8; overflow-x: auto; margin: 14px 0; border: 1px solid #334155; }
            .tree strong { color: #38bdf8; }
            .btn { display: inline-block; background: #2563eb; color: #fff; padding: 10px 22px; border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: background 0.2s; }
            .btn:hover { background: #1d4ed8; }
        </style>
    </head>
    <body>
        <div class="card">
            <span class="badge">XAMPP Setup Assistant</span>
            <h1>⚠️ Missing Required Project Folders</h1>
            <p>You opened <code>index.php</code> in your browser, but PHP could not find the required <code>includes/header.php</code> or <code>config/database.php</code> file in this directory.</p>
            
            <div class="path-box">
                Current Working Directory: <?= htmlspecialchars(__DIR__) ?>
            </div>

            <div class="step">
                <strong>Why did this happen?</strong><br>
                Only <code>index.php</code> was copied to this folder, or the project was extracted into a nested subdirectory without extracting its folders alongside <code>index.php</code>.
            </div>

            <div class="step">
                <strong>How to fix in 10 seconds:</strong><br>
                Extract all files and folders together directly into <code><?= htmlspecialchars(__DIR__) ?></code>:
            </div>

            <div class="tree">
<?= htmlspecialchars(__DIR__) ?>/
├── 📄 <strong>index.php</strong> (Homepage)
├── 📄 <strong>browse-pg.php</strong> (Browse & Search)
├── 📄 <strong>pg-details.php</strong> (360° Photo Tour & Bed Selection)
├── 📄 <strong>login.php</strong> & <strong>register.php</strong>
├── 📁 <strong>includes/</strong> (header.php, footer.php, auth.php, functions.php)
├── 📁 <strong>config/</strong> (database.php)
├── 📁 <strong>assets/</strong> (css/, js/, images/, videos/)
├── 📁 <strong>admin/</strong> (Admin Dashboard & Management)
├── 📁 <strong>manager/</strong> (PG Manager Portal)
├── 📁 <strong>tenant/</strong> (Tenant Dashboard & Bookings)
└── 📁 <strong>database/</strong> (ahmedabad_pg_manager.sql)
            </div>

            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #334155; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <span style="font-size: 0.85rem; color: #94a3b8;">After copying all folders, reload the page:</span>
                <a href="index.php" class="btn">🔄 Refresh Page</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Find Your Perfect PG in Ahmedabad";
$basePath = '';
require_once __DIR__ . '/includes/header.php';

// Fetch Featured PGs from Database
try {
    $stmt = $pdo->query("
        SELECT p.*, 
               (SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.room_id WHERE r.pg_id = p.pg_id AND b.status = 'available') as available_beds,
               (SELECT image_path FROM pg_images WHERE pg_id = p.pg_id LIMIT 1) as cover_image
        FROM pg_properties p
        WHERE p.status = 'active'
        ORDER BY p.rent_starting ASC
        LIMIT 6
    ");
    $featuredPGs = $stmt->fetchAll();
} catch (Exception $e) {
    $featuredPGs = [];
}
?>

<!-- Hero Section with Modern Background & 3D Depth -->
<section class="hero-wrapper">
    <div class="hero-overlay"></div>

    <div class="container hero-content">
        <div class="hero-grid">
            <div class="hero-text">
                <h1 style="color: #ffffff;"><span style="color: #ffffff;">Find Your Perfect</span> <span>PG in Ahmedabad</span></h1>
                <p>Verified, comfortable student and professional paying guest accommodations across Navrangpura, Satellite, Vastrapur, Bopal, and Prahlad Nagar. Instant bed availability & transparent booking.</p>
                <div class="hero-cta-group">
                    <a href="browse-pg.php" class="btn btn-primary">Browse All PGs</a>
                    <a href="#how-it-works" class="btn btn-outline" style="color:#ffffff; border-color: rgba(255,255,255,0.4);">How It Works</a>
                </div>
            </div>

            <!-- 3D Showcase Glass Card -->
            <div class="hero-3d-card">
                <div class="hero-badge-strip">
                    <span>★ Top Rated PGs</span>
                    <span>Direct Bed Booking</span>
                </div>
                <h3 style="color:#ffffff; margin-bottom: 12px; font-size: 1.4rem;">Smart Student & Coliving Network</h3>
                <p style="color:#cbd5e1; font-size: 0.95rem; margin-bottom: 20px;">
                    Whether you are an engineering student at LDCE, a management scholar near IIM Vastrapur, or an IT professional in Satellite, browse verified beds with 3-time meals and Wi-Fi included.
                </p>
                <div style="display: flex; justify-content: space-between; border-top: 1px solid rgba(255,255,255,0.15); padding-top: 14px;">
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: var(--accent);">500+</div>
                        <div style="font-size: 0.75rem; color:#94a3b8;">Beds Available</div>
                    </div>
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #10b981;">100%</div>
                        <div style="font-size: 0.75rem; color:#94a3b8;">Verified Owners</div>
                    </div>
                    <div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #60a5fa;">₹6,000</div>
                        <div style="font-size: 0.75rem; color:#94a3b8;">Starting / Month</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Quick Search Bar -->
<div class="container search-container">
    <div class="search-box">
        <form action="browse-pg.php" method="GET" class="search-form-grid">
            <div class="form-group">
                <label for="area">Area / Locality</label>
                <select name="area" id="area">
                    <option value="">All Ahmedabad Areas</option>
                    <option value="Navrangpura">Navrangpura (Colleges/CEPT)</option>
                    <option value="Satellite">Satellite (Executive Stays)</option>
                    <option value="Vastrapur">Vastrapur (IIM/Lake area)</option>
                    <option value="Bopal">Bopal (South Bopal)</option>
                    <option value="Maninagar">Maninagar (BRTS corridor)</option>
                    <option value="Prahlad Nagar">Prahlad Nagar (Corporate)</option>
                    <option value="Chandkheda">Chandkheda (GTU area)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="pg_name">PG Name / Keyword</label>
                <input type="text" name="keyword" id="pg_name" placeholder="e.g. Swastik, Shreeji...">
            </div>

            <div class="form-group">
                <label for="rent_max">Budget (Max Rent)</label>
                <select name="rent_max" id="rent_max">
                    <option value="">Any Budget</option>
                    <option value="7000">Up to ₹7,000 / mo</option>
                    <option value="9000">Up to ₹9,000 / mo</option>
                    <option value="12000">Up to ₹12,000 / mo</option>
                    <option value="15000">Above ₹12,000 / mo</option>
                </select>
            </div>

            <div class="form-group">
                <label for="avail">Availability</label>
                <select name="availability" id="avail">
                    <option value="">All Listings</option>
                    <option value="available" selected>Available Beds Only</option>
                </select>
            </div>

            <div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Search PGs</button>
            </div>
        </form>
    </div>
</div>

<!-- Featured PG Properties Section -->
<section class="container" style="margin-bottom: 70px;">
    <div class="section-title-wrap">
        <h2>Featured PG Properties in Ahmedabad</h2>
        <p>Curated accommodations with verified amenities, food service, and security</p>
    </div>

    <div class="pg-cards-grid">
        <?php if (!empty($featuredPGs)): ?>
            <?php foreach ($featuredPGs as $pg): ?>
                <article class="pg-card">
                    <div class="pg-card-img-wrap">
                        <img src="<?= !empty($pg['cover_image']) ? e($pg['cover_image']) : 'assets/images/pg-satellite.jpg' ?>" alt="<?= e($pg['pg_name']) ?>" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=800&q=80';">
                        <span class="pg-area-badge"><?= e($pg['area']) ?></span>
                        <span class="pg-beds-available"><?= (int)$pg['available_beds'] ?> Beds Free</span>
                    </div>

                    <div class="pg-card-body">
                        <h3 class="pg-card-title"><?= e($pg['pg_name']) ?></h3>
                        <p class="pg-card-address"><?= e($pg['address']) ?></p>

                        <div class="pg-amenities-tags">
                            <span class="pg-amenity-tag">Wi-Fi</span>
                            <span class="pg-amenity-tag">Homely Food</span>
                            <span class="pg-amenity-tag">AC / Cooler</span>
                            <span class="pg-amenity-tag">RO Water</span>
                        </div>

                        <div class="pg-card-footer">
                            <div class="pg-rent-info">
                                <span class="rent-label">Starting From</span>
                                <span class="rent-amount"><?= formatCurrency($pg['rent_starting']) ?></span>
                            </div>
                            <a href="pg-details.php?id=<?= (int)$pg['pg_id'] ?>" class="btn btn-outline-sm">View Details</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; grid-column: 1/-1; color: var(--slate-600);">No PG properties currently listed. Please check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<!-- How It Works Section -->
<section id="how-it-works" style="background: var(--slate-100); padding: 70px 0; margin-bottom: 70px;">
    <div class="container">
        <div class="section-title-wrap">
            <h2>How It Works</h2>
            <p>Direct, transparent 4-step accommodation booking workflow</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px;">
            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dbeafe; color: var(--primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-weight: 800;">1</div>
                <h4 style="margin-bottom: 8px;">Explore PGs</h4>
                <p style="font-size: 0.9rem; color: var(--slate-600);">Filter by your university or office area in Ahmedabad, rent range, and facilities.</p>
            </div>

            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dbeafe; color: var(--primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-weight: 800;">2</div>
                <h4 style="margin-bottom: 8px;">Select Available Bed</h4>
                <p style="font-size: 0.9rem; color: var(--slate-600);">Inspect exact rooms (Single, Double, Triple sharing) and choose your preferred unoccupied bed.</p>
            </div>

            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dbeafe; color: var(--primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-weight: 800;">3</div>
                <h4 style="margin-bottom: 8px;">Manager Approval</h4>
                <p style="font-size: 0.9rem; color: var(--slate-600);">The independent PG manager approves your booking request and reserves your spot.</p>
            </div>

            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dbeafe; color: var(--primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-weight: 800;">4</div>
                <h4 style="margin-bottom: 8px;">Pay & Check-In</h4>
                <p style="font-size: 0.9rem; color: var(--slate-600);">Complete your initial rent deposit online or in cash, receive instant receipts, and move in!</p>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="container" style="margin-bottom: 70px;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center;">
        <div>
            <span style="color: var(--primary); font-weight: 700; font-size: 0.9rem; text-transform: uppercase;">About the System</span>
            <h2 style="font-size: 2.2rem; font-weight: 800; margin: 8px 0 16px; color: var(--dark);">Ahmedabad PG Manager</h2>
            <p style="color: var(--slate-600); margin-bottom: 16px;">
                Designed specifically for the vibrant educational and corporate capital of Gujarat. Whether you are studying at CEPT, LDCE, Nirma, Gujarat University, or working along SG Highway, finding a clean PG with honest rent shouldn't be stressful.
            </p>
            <p style="color: var(--slate-600); margin-bottom: 24px;">
                Our platform eliminates broker commissions, gives PG owners autonomous control over their independent properties, and allows tenants to lodge complaints directly.
            </p>
            <a href="register.php" class="btn btn-primary">Join as Tenant</a>
        </div>
        <div style="background: var(--white); padding: 28px; border-radius: var(--radius-xl); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm);">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
                <span style="color: var(--primary);"><?= get_app_icon('shield', 24) ?></span>
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: var(--dark);">Verified Ahmedabad Stay Standards</h3>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">
                <div style="padding: 12px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-weight: 700; font-size: 0.88rem; color: var(--dark); display: flex; align-items: center; gap: 6px;">
                        <span>✓</span> Zero Brokerage
                    </div>
                    <div style="font-size: 0.76rem; color: var(--slate-600); margin-top: 2px;">Direct booking with PG managers without middlemen commission.</div>
                </div>
                <div style="padding: 12px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-weight: 700; font-size: 0.88rem; color: var(--dark); display: flex; align-items: center; gap: 6px;">
                        <span>✓</span> Biometrics &amp; CCTV
                    </div>
                    <div style="font-size: 0.76rem; color: var(--slate-600); margin-top: 2px;">24/7 security guard, corridor surveillance, and female warden for girls PGs.</div>
                </div>
                <div style="padding: 12px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-weight: 700; font-size: 0.88rem; color: var(--dark); display: flex; align-items: center; gap: 6px;">
                        <span>✓</span> Homely Kathiyawadi Food
                    </div>
                    <div style="font-size: 0.76rem; color: var(--slate-600); margin-top: 2px;">Hygiene audited meals 3 times a day with dedicated Jain options.</div>
                </div>
                <div style="padding: 12px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-weight: 700; font-size: 0.88rem; color: var(--dark); display: flex; align-items: center; gap: 6px;">
                        <span>✓</span> High-Speed Wi-Fi
                    </div>
                    <div style="font-size: 0.76rem; color: var(--slate-600); margin-top: 2px;">100+ Mbps fiber connection optimized for remote work and exams.</div>
                </div>
            </div>

            <div style="font-size: 0.8rem; font-weight: 700; color: var(--slate-500); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;">Explore By Locality</div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="browse-pg.php?area=Navrangpura" class="btn btn-outline-sm" style="font-size: 0.75rem; padding: 6px 12px;">Navrangpura (CEPT / GU)</a>
                <a href="browse-pg.php?area=Vastrapur" class="btn btn-outline-sm" style="font-size: 0.75rem; padding: 6px 12px;">Vastrapur (IIM-A)</a>
                <a href="browse-pg.php?area=Satellite" class="btn btn-outline-sm" style="font-size: 0.75rem; padding: 6px 12px;">Satellite (Mansi)</a>
                <a href="browse-pg.php?area=SG+Highway" class="btn btn-outline-sm" style="font-size: 0.75rem; padding: 6px 12px;">SG Highway (IT Hub)</a>
                <a href="browse-pg.php?area=Bopal" class="btn btn-outline-sm" style="font-size: 0.75rem; padding: 6px 12px;">South Bopal</a>
                <a href="browse-pg.php?area=Prahlad+Nagar" class="btn btn-outline-sm" style="font-size: 0.75rem; padding: 6px 12px;">Prahlad Nagar</a>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section id="contact" style="background: var(--slate-100); padding: 60px 0;">
    <div class="container" style="max-width: 800px; text-align: center;">
        <h2 style="font-size: 2rem; font-weight: 800; color: var(--dark); margin-bottom: 12px;">Need Help Finding a PG?</h2>
        <p style="color: var(--slate-600); margin-bottom: 30px;">Have questions regarding booking, PG manager registration, or payment methods? Get in touch with our Ahmedabad support desk.</p>
        <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap;">
            <div style="background: var(--white); padding: 18px 24px; border-radius: var(--radius-md); border: 1px solid var(--slate-200);">
                <strong>Email Support:</strong> support@ahmedabadpg.com
            </div>
            <div style="background: var(--white); padding: 18px 24px; border-radius: var(--radius-md); border: 1px solid var(--slate-200);">
                <strong>Helpline:</strong> +91 (079) 2630-1122
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
