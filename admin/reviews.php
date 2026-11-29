<?php
$pageTitle = "Reviews";
$activePage = "reviews";
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

function reviewsReturnUrl(): string
{
    $q = trim((string) ($_POST['return_q'] ?? ''));
    $filter = (string) ($_POST['return_filter'] ?? 'all');
    $page = max(1, (int) ($_POST['return_page'] ?? 1));
    $allowed = ['all', 'replied', 'unreplied', 'active', 'inactive'];
    if (!in_array($filter, $allowed, true)) {
        $filter = 'all';
    }
    return 'reviews.php?' . http_build_query(['q' => $q, 'filter' => $filter, 'page' => $page]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_reply'])) {
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $adminReply = trim((string) ($_POST['admin_reply'] ?? ''));

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh the page and try again.', 'danger');
    } elseif ($reviewId <= 0) {
        adminSetFlash('Invalid review.', 'danger');
    } elseif (adminTextLength($adminReply) > 3000) {
        adminSetFlash('Reply is too long. Maximum 3000 characters.', 'danger');
    } else {
        $stmt = $pdo->prepare('UPDATE customer_reviews SET admin_reply = ? WHERE review_id = ?');
        $stmt->execute([$adminReply !== '' ? $adminReply : null, $reviewId]);
        adminSetFlash($adminReply !== '' ? 'Reply saved successfully.' : 'Reply removed successfully.');
    }

    adminRedirect(reviewsReturnUrl() . '#review-' . max(0, $reviewId));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $newStatus = (string) ($_POST['new_status'] ?? '');

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh the page and try again.', 'danger');
    } elseif ($reviewId <= 0 || !in_array($newStatus, ['Active', 'Inactive'], true)) {
        adminSetFlash('Invalid review status.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE customer_reviews SET status = ? WHERE review_id = ?');
            $stmt->execute([$newStatus, $reviewId]);
            adminSetFlash('Review is now ' . strtolower($newStatus) . '.');
        } catch (Throwable $e) {
            adminSetFlash('Review status could not be updated.', 'danger');
        }
    }

    adminRedirect(reviewsReturnUrl() . '#review-' . max(0, $reviewId));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    $reviewId = (int) ($_POST['review_id'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh the page and try again.', 'danger');
    } elseif ($reviewId <= 0) {
        adminSetFlash('Invalid review.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('DELETE FROM customer_reviews WHERE review_id = ?');
            $stmt->execute([$reviewId]);
            adminSetFlash($stmt->rowCount() === 1 ? 'Review deleted successfully.' : 'Review not found.', $stmt->rowCount() === 1 ? 'success' : 'warning');
        } catch (Throwable $e) {
            adminSetFlash('The review could not be deleted.', 'danger');
        }
    }

    adminRedirect(reviewsReturnUrl());
}

$q = trim((string) ($_GET['q'] ?? ''));
$filter = (string) ($_GET['filter'] ?? 'all');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$allowedFilters = ['all', 'replied', 'unreplied', 'active', 'inactive'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(customer_name LIKE ? OR customer_role LIKE ? OR review LIKE ? OR admin_reply LIKE ?)';
    $search = '%' . $q . '%';
    array_push($params, $search, $search, $search, $search);
}
if ($filter === 'replied') {
    $where[] = "admin_reply IS NOT NULL AND TRIM(admin_reply) <> ''";
} elseif ($filter === 'unreplied') {
    $where[] = "(admin_reply IS NULL OR TRIM(admin_reply) = '')";
} elseif ($filter === 'active') {
    $where[] = "status = 'Active'";
} elseif ($filter === 'inactive') {
    $where[] = "status = 'Inactive'";
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM customer_reviews' . $whereSql);
$countStmt->execute($params);
$filteredTotal = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($filteredTotal / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    'SELECT review_id, customer_name, customer_role, review, rating, admin_reply, status, sort_order
     FROM customer_reviews' . $whereSql . '
     ORDER BY review_id DESC
     LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset
);
$stmt->execute($params);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalReviews = (int) $pdo->query('SELECT COUNT(*) FROM customer_reviews')->fetchColumn();
$totalReplies = (int) $pdo->query("SELECT COUNT(*) FROM customer_reviews WHERE admin_reply IS NOT NULL AND TRIM(admin_reply) <> ''")->fetchColumn();
$activeReviews = (int) $pdo->query("SELECT COUNT(*) FROM customer_reviews WHERE status = 'Active'")->fetchColumn();
$flash = adminGetFlash();

$pageTitle = 'Customer Reviews';
$activePage = 'reviews';
$pageScript = 'reviews';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div><div class="small text-body-secondary text-uppercase fw-semibold mb-1">Customer Feedback</div><h1 class="display-6 fw-bold mb-2">Manage Reviews</h1><p class="text-body-secondary mb-0">Reply to feedback, control homepage visibility and remove inappropriate reviews.</p></div>
    <a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
</div>

<?php if ($flash): ?><div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show"><?= adminEscape($flash['message'] ?? '') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-4"><div class="card border-0 shadow-sm h-100"><div class="card-body p-4"><div class="small text-body-secondary text-uppercase fw-semibold mb-2">Total Reviews</div><div class="h2 fw-bold mb-0"><?= number_format($totalReviews) ?></div></div></div></div>
    <div class="col-sm-4"><div class="card border-0 shadow-sm h-100"><div class="card-body p-4"><div class="small text-body-secondary text-uppercase fw-semibold mb-2">Active</div><div class="h2 fw-bold mb-0"><?= number_format($activeReviews) ?></div></div></div></div>
    <div class="col-sm-4"><div class="card border-0 shadow-sm h-100"><div class="card-body p-4"><div class="small text-body-secondary text-uppercase fw-semibold mb-2">Admin Replies</div><div class="h2 fw-bold mb-0"><?= number_format($totalReplies) ?></div></div></div></div>
</div>

<div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><form method="GET" class="row g-3 align-items-end"><div class="col-lg-7"><label for="q" class="form-label fw-semibold">Search</label><input class="form-control" id="q" type="search" name="q" value="<?= adminEscape($q) ?>" placeholder="Customer, review or reply..."></div><div class="col-lg-3"><label for="filter" class="form-label fw-semibold">Filter</label><select class="form-select" id="filter" name="filter"><option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Reviews</option><option value="replied" <?= $filter === 'replied' ? 'selected' : '' ?>>Replied</option><option value="unreplied" <?= $filter === 'unreplied' ? 'selected' : '' ?>>Without Reply</option><option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $filter === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div><div class="col-lg-2 d-grid"><button class="btn btn-outline-secondary" type="submit">Apply</button></div></form></div></div>

<div class="d-flex justify-content-between align-items-center gap-3 mb-3 small text-body-secondary"><span>Showing <?= number_format(count($reviews)) ?> of <?= number_format($filteredTotal) ?> matching reviews</span><span>Page <?= number_format($page) ?> of <?= number_format($totalPages) ?></span></div>

<?php if ($reviews): ?>
<div class="vstack gap-4">
<?php foreach ($reviews as $review): ?>
    <?php
    $reviewId = (int) $review['review_id'];
    $customerName = trim((string) ($review['customer_name'] ?? '')) ?: 'Customer';
    $customerRole = trim((string) ($review['customer_role'] ?? '')) ?: 'CineBook Customer';
    $reviewText = trim((string) ($review['review'] ?? ''));
    $adminReply = trim((string) ($review['admin_reply'] ?? ''));
    $rating = max(0, min(5, (float) ($review['rating'] ?? 0)));
    $hasReply = $adminReply !== '';
    $isActive = (string) ($review['status'] ?? '') === 'Active';
    ?>
    <article class="card border-0 shadow-sm" id="review-<?= $reviewId ?>">
        <div class="card-header bg-body border-bottom px-4 py-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div><h2 class="h6 fw-bold mb-1"><?= adminEscape($customerName) ?></h2><div class="small text-body-secondary"><?= adminEscape($customerRole) ?></div></div>
                <div class="d-flex align-items-center gap-2"><span class="small fw-semibold"><?= number_format($rating, 1) ?>/5</span><span class="badge <?= $isActive ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span><span class="badge <?= $hasReply ? 'text-bg-primary' : 'text-bg-secondary' ?>"><?= $hasReply ? 'Replied' : 'No Reply' ?></span></div>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-lg-5"><div class="small text-body-secondary text-uppercase fw-semibold mb-2">Customer Review</div><p class="text-body-secondary lh-lg mb-4"><?= nl2br(adminEscape($reviewText)) ?></p><div class="d-flex gap-2 flex-wrap"><form method="POST"><input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>"><input type="hidden" name="review_id" value="<?= $reviewId ?>"><input type="hidden" name="new_status" value="<?= $isActive ? 'Inactive' : 'Active' ?>"><input type="hidden" name="return_q" value="<?= adminEscape($q) ?>"><input type="hidden" name="return_filter" value="<?= adminEscape($filter) ?>"><input type="hidden" name="return_page" value="<?= $page ?>"><button class="btn btn-sm btn-outline-secondary" type="submit" name="toggle_status" value="1"><?= $isActive ? 'Hide Review' : 'Publish Review' ?></button></form><form method="POST" data-confirm-form="Delete this customer review permanently? This cannot be undone."><input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>"><input type="hidden" name="review_id" value="<?= $reviewId ?>"><input type="hidden" name="return_q" value="<?= adminEscape($q) ?>"><input type="hidden" name="return_filter" value="<?= adminEscape($filter) ?>"><input type="hidden" name="return_page" value="<?= $page ?>"><button class="btn btn-sm btn-outline-danger" type="submit" name="delete_review" value="1">Delete</button></form></div></div>
                <div class="col-lg-7"><div class="bg-body-tertiary border rounded-3 p-3 p-lg-4"><div class="small text-body-secondary text-uppercase fw-semibold mb-2">Official Response</div><form method="POST"><input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>"><input type="hidden" name="review_id" value="<?= $reviewId ?>"><input type="hidden" name="return_q" value="<?= adminEscape($q) ?>"><input type="hidden" name="return_filter" value="<?= adminEscape($filter) ?>"><input type="hidden" name="return_page" value="<?= $page ?>"><textarea class="form-control mb-2" name="admin_reply" rows="6" maxlength="3000" data-reply-textarea placeholder="Write a helpful, professional response..."><?= adminEscape($adminReply) ?></textarea><div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2"><span class="small text-body-secondary" data-reply-count>0 / 3000</span><div class="d-flex gap-2"><?php if ($hasReply): ?><button type="button" class="btn btn-outline-secondary btn-sm" data-clear-reply>Clear</button><?php endif; ?><button type="submit" name="save_reply" value="1" class="btn btn-warning btn-sm fw-semibold px-3"><?= $hasReply ? 'Update Reply' : 'Save Reply' ?></button></div></div></form></div></div>
            </div>
        </div>
    </article>
<?php endforeach; ?>
</div>

<?php if ($totalPages > 1): ?><nav class="mt-4" aria-label="Reviews pagination"><ul class="pagination justify-content-center flex-wrap"><?php $base = ['q' => $q, 'filter' => $filter]; ?><li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="?<?= adminEscape(http_build_query($base + ['page' => max(1, $page - 1)])) ?>">Previous</a></li><?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?><li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= adminEscape(http_build_query($base + ['page' => $p])) ?>"><?= $p ?></a></li><?php endfor; ?><li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="?<?= adminEscape(http_build_query($base + ['page' => min($totalPages, $page + 1)])) ?>">Next</a></li></ul></nav><?php endif; ?>
<?php else: ?><div class="card border-0 shadow-sm"><div class="card-body text-center py-5"><h2 class="h5 fw-bold">No reviews found</h2><a href="reviews.php" class="btn btn-outline-secondary">Show All Reviews</a></div></div><?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
