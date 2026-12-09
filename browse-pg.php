<?php
/**
 * Ahmedabad PG Manager — Browse PGs
 */

// Diagnostic check for XAMPP
if (!file_exists(__DIR__ . '/includes/header.php') || !file_exists(__DIR__ . '/config/database.php')) {
    if (file_exists(__DIR__ . '/ahmedabad-pg-manager/includes/header.php') && file_exists(__DIR__ . '/ahmedabad-pg-manager/config/database.php')) {
        header("Location: ahmedabad-pg-manager/browse-pg.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
        exit;
    }
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Browse Ahmedabad PG Properties";
$basePath = '';
require_once __DIR__ . '/includes/header.php';

// Filter inputs
$area = trim($_GET['area'] ?? '');
$keyword = trim($_GET['keyword'] ?? '');
$rentMax = !empty($_GET['rent_max']) ? (float)$_GET['rent_max'] : null;
$availability = trim($_GET['availability'] ?? '');

// Build Query
$sql = "
    SELECT p.*, 
           (SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.room_id WHERE r.pg_id = p.pg_id AND b.status = 'available') as available_beds,
           (SELECT image_path FROM pg_images WHERE pg_id = p.pg_id LIMIT 1) as cover_image
    FROM pg_properties p
    WHERE p.status = 'active'
";
$params = [];

if ($area !== '') {
    $sql .= " AND p.area = :area";
    $params[':area'] = $area;
}

if ($keyword !== '') {
    $sql .= " AND (p.pg_name LIKE :kw1 OR p.description LIKE :kw2 OR p.address LIKE :kw3)";
    $kwWildcard = '%' . $keyword . '%';
    $params[':kw1'] = $kwWildcard;
    $params[':kw2'] = $kwWildcard;
    $params[':kw3'] = $kwWildcard;
}

if ($rentMax) {
    $sql .= " AND p.rent_starting <= :rent_max";
    $params[':rent_max'] = $rentMax;
}

if ($availability === 'available') {
    $sql .= " AND (SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.room_id WHERE r.pg_id = p.pg_id AND b.status = 'available') > 0";
}

$sql .= " ORDER BY p.rent_starting ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pgListings = $stmt->fetchAll();
?>

<div class="container" style="padding-top: 30px; padding-bottom: 60px;">
    <!-- Page Header & Filters -->
    <div style="margin-bottom: 30px;">
        <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--dark); margin-bottom: 8px;">Browse PG Accommodations</h1>
        <p style="color: var(--slate-600);">Explore verified paying guest accommodations across Ahmedabad's top student & corporate hubs.</p>
    </div>

    <!-- Filter Bar -->
    <div class="search-box" style="margin-bottom: 36px;">
        <form method="GET" action="browse-pg.php" class="search-form-grid">
            <div class="form-group">
                <label for="area">Area / Locality</label>
                <select name="area" id="area">
                    <option value="">All Ahmedabad Areas</option>
                    <?php
                    $areas = ['Navrangpura', 'Vastrapur', 'Satellite', 'Bodakdev', 'SG Highway', 'Bopal', 'Prahlad Nagar', 'Paldi', 'Maninagar', 'Naranpura', 'Chandkheda'];
                    foreach ($areas as $a): ?>
                        <option value="<?= e($a) ?>" <?= $area === $a ? 'selected' : '' ?>><?= e($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="keyword">Keyword</label>
                <input type="text" name="keyword" id="keyword" placeholder="Search by name, street, college..." value="<?= e($keyword) ?>">
            </div>

            <div class="form-group">
                <label for="rent_max">Max Rent</label>
                <select name="rent_max" id="rent_max">
                    <option value="">Any Budget</option>
                    <option value="7000" <?= $rentMax == 7000 ? 'selected' : '' ?>>Up to ₹7,000 / mo</option>
                    <option value="9000" <?= $rentMax == 9000 ? 'selected' : '' ?>>Up to ₹9,000 / mo</option>
                    <option value="12000" <?= $rentMax == 12000 ? 'selected' : '' ?>>Up to ₹12,000 / mo</option>
                    <option value="16000" <?= $rentMax == 16000 ? 'selected' : '' ?>>Up to ₹16,000 / mo</option>
                </select>
            </div>

            <div class="form-group">
                <label for="avail">Availability</label>
                <select name="availability" id="avail">
                    <option value="">All Listings</option>
                    <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available Beds Only</option>
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Filter</button>
                <a href="browse-pg.php" class="btn btn-outline" style="padding: 10px;">Reset</a>
            </div>
        </form>
    </div>

    <!-- Listing Results -->
    <div class="pg-cards-grid">
        <?php if (!empty($pgListings)): ?>
            <?php foreach ($pgListings as $pg): ?>
                <article class="pg-card">
                    <div class="pg-card-img-wrap">
                        <img src="<?= !empty($pg['cover_image']) ? e($pg['cover_image']) : 'assets/images/pg-satellite.jpg' ?>" alt="<?= e($pg['pg_name']) ?>" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=800&q=80';">
                        <span class="pg-area-badge"><?= e($pg['area']) ?></span>
                        <span class="pg-beds-available"><?= (int)$pg['available_beds'] ?> Beds Free</span>
                        <span style="position: absolute; bottom: 8px; left: 8px; background: rgba(15,23,42,0.85); backdrop-filter: blur(4px); color: #fff; font-size: 0.7rem; font-weight: 700; padding: 3px 8px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.2);">🌐 360° Photo Tour</span>
                    </div>

                    <div class="pg-card-body">
                        <h3 class="pg-card-title"><?= e($pg['pg_name']) ?></h3>
                        <p class="pg-card-address"><?= e($pg['address']) ?></p>

                        <p style="font-size: 0.85rem; color: var(--slate-600); margin-bottom: 14px; line-height: 1.4;">
                            <?= e(mb_strimwidth($pg['description'] ?? '', 0, 95, '...')) ?>
                        </p>

                        <div class="pg-card-footer">
                            <div class="pg-rent-info">
                                <span class="rent-label">Starting Rent</span>
                                <span class="rent-amount"><?= formatCurrency($pg['rent_starting']) ?></span>
                            </div>
                            <a href="pg-details.php?id=<?= (int)$pg['pg_id'] ?>" class="btn btn-primary-sm">View Details</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px; background: var(--white); border-radius: var(--radius-lg); border: 1px solid var(--slate-200);">
                <h3 style="margin-bottom: 8px; color: var(--dark);">No PGs Match Your Search Criteria</h3>
                <p style="color: var(--slate-600); margin-bottom: 16px;">Try adjusting your filters or resetting the search parameters.</p>
                <a href="browse-pg.php" class="btn btn-primary">Reset All Filters</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
