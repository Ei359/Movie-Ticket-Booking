<?php
$pageTitle = "Manage Movies";
$activePage = "manage_movies";
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_movie'])) {
    $movieId = (int) ($_POST['movie_id'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh the page and try again.', 'danger');
        adminRedirect('manage_movies.php');
    }

    if ($movieId <= 0) {
        adminSetFlash('Invalid movie selected.', 'danger');
        adminRedirect('manage_movies.php');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT movie_id, title, poster FROM movies WHERE movie_id = ? FOR UPDATE');
        $stmt->execute([$movieId]);
        $movie = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$movie) {
            throw new RuntimeException('The selected movie no longer exists.');
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM bookings b
             INNER JOIN showtimes s ON s.showtime_id = b.showtime_id
             WHERE s.movie_id = ?'
        );
        $stmt->execute([$movieId]);

        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('This movie cannot be deleted because it has booking history.');
        }

        $stmt = $pdo->prepare(
            'DELETE FROM seats
             WHERE showtime_id IN (
                 SELECT showtime_id FROM showtimes WHERE movie_id = ?
             )'
        );
        $stmt->execute([$movieId]);

        $stmt = $pdo->prepare('DELETE FROM showtimes WHERE movie_id = ?');
        $stmt->execute([$movieId]);

        $stmt = $pdo->prepare('DELETE FROM movies WHERE movie_id = ?');
        $stmt->execute([$movieId]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('The movie could not be deleted.');
        }

        $pdo->commit();

        adminDeletePosterIfUnused($pdo, (string) ($movie['poster'] ?? ''));
        adminSetFlash('Movie "' . (string) ($movie['title'] ?? 'Movie') . '" deleted successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        adminSetFlash(
            $e instanceof RuntimeException ? $e->getMessage() : 'The movie could not be deleted.',
            'danger'
        );
    }

    adminRedirect('manage_movies.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'Now Showing', 'Coming Soon'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(m.title LIKE ? OR m.genre LIKE ? OR m.language LIKE ?)';
    $search = '%' . $q . '%';
    array_push($params, $search, $search, $search);
}

if ($status !== 'all') {
    $where[] = 'm.status = ?';
    $params[] = $status;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    'SELECT
        m.movie_id,
        m.title,
        m.genre,
        m.duration,
        m.language,
        m.release_date,
        m.poster,
        m.status,
        COUNT(DISTINCT s.showtime_id) AS showtime_count,
        COUNT(DISTINCT b.booking_id) AS booking_count
     FROM movies m
     LEFT JOIN showtimes s ON s.movie_id = m.movie_id
     LEFT JOIN bookings b ON b.showtime_id = s.showtime_id'
    . $whereSql .
    ' GROUP BY
        m.movie_id, m.title, m.genre, m.duration, m.language,
        m.release_date, m.poster, m.status
      ORDER BY m.movie_id DESC'
);
$stmt->execute($params);
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalMovies = (int) $pdo->query('SELECT COUNT(*) FROM movies')->fetchColumn();
$flash = adminGetFlash();

$pageTitle = 'Manage Movies';
$activePage = 'manage_movies';
$pageScript = 'management';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div>
        <div class="small text-body-secondary text-uppercase fw-semibold mb-1">Movies</div>
        <h1 class="display-6 fw-bold mb-2">Manage Movies</h1>
        <p class="text-body-secondary mb-0">Edit movie information or remove movies that have no booking history.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="add_movie.php" class="btn btn-warning fw-semibold px-4">Add Movie</a>
        <a href="dashboard.php" class="btn btn-outline-secondary px-4">Dashboard</a>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
        <?= adminEscape($flash['message'] ?? '') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Total Movies</div>
                <div class="h2 fw-bold mb-0"><?= number_format($totalMovies) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-lg-7">
                <label for="q" class="form-label fw-semibold">Search Movies</label>
                <input class="form-control" id="q" type="search" name="q" value="<?= adminEscape($q) ?>" placeholder="Search title, genre or language...">
            </div>
            <div class="col-lg-3">
                <label for="status" class="form-label fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="Now Showing" <?= $status === 'Now Showing' ? 'selected' : '' ?>>Now Showing</option>
                    <option value="Coming Soon" <?= $status === 'Coming Soon' ? 'selected' : '' ?>>Coming Soon</option>
                </select>
            </div>
            <div class="col-lg-2 d-grid">
                <button type="submit" class="btn btn-outline-secondary">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-body border-bottom px-4 py-3">
        <h2 class="h5 fw-bold mb-1">Existing Movies</h2>
        <p class="small text-body-secondary mb-0">Movies with any booking history are protected from deletion.</p>
    </div>

    <?php if ($movies): ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Movie</th>
                        <th>Status</th>
                        <th>Release Date</th>
                        <th class="text-center">Showtimes</th>
                        <th class="text-center">Bookings</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($movies as $movie): ?>
                    <?php
                    $movieId = (int) ($movie['movie_id'] ?? 0);
                    $bookingCount = (int) ($movie['booking_count'] ?? 0);
                    $poster = trim((string) ($movie['poster'] ?? ''));
                    $posterPath = $poster !== '' ? '../uploads/posters/' . rawurlencode($poster) : '';
                    ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-3">
                                <?php if ($poster !== ''): ?>
                                    <img src="<?= adminEscape($posterPath) ?>" width="48" height="68" class="rounded object-fit-cover border" alt="<?= adminEscape(($movie['title'] ?? 'Movie') . ' poster') ?>">
                                <?php else: ?>
                                    <div class="rounded border bg-body-tertiary d-flex align-items-center justify-content-center text-body-secondary small" style="width:48px;height:68px;">No poster</div>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-semibold"><?= adminEscape($movie['title'] ?? '') ?></div>
                                    <div class="small text-body-secondary"><?= adminEscape($movie['genre'] ?? '') ?><?= trim((string) ($movie['language'] ?? '')) !== '' ? ' · ' . adminEscape($movie['language']) : '' ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= ($movie['status'] ?? '') === 'Now Showing' ? 'text-bg-success' : 'text-bg-warning' ?>">
                                <?= adminEscape($movie['status'] ?? '') ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $releaseDate = trim((string) ($movie['release_date'] ?? ''));
                            echo $releaseDate !== '' ? adminEscape(date('M j, Y', strtotime($releaseDate))) : '—';
                            ?>
                        </td>
                        <td class="text-center"><?= number_format((int) ($movie['showtime_count'] ?? 0)) ?></td>
                        <td class="text-center"><?= number_format($bookingCount) ?></td>
                        <td class="text-end pe-4">
                            <div class="d-flex justify-content-end gap-2 flex-wrap">
                                <a href="edit_movie.php?id=<?= $movieId ?>" class="btn btn-sm btn-outline-primary">Edit</a>

                                <?php if ($bookingCount > 0): ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="This movie has booking history">Has Bookings</button>
                                <?php else: ?>
                                    <form method="POST" class="d-inline" data-confirm-form="Delete '<?= adminEscape($movie['title'] ?? 'this movie') ?>'? This permanently removes the movie, unused showtimes and seats. This cannot be undone.">
                                        <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>">
                                        <input type="hidden" name="movie_id" value="<?= $movieId ?>">
                                        <button type="submit" name="delete_movie" value="1" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="text-center py-5 px-4">
            <h3 class="h6 fw-semibold">No movies found</h3>
            <p class="small text-body-secondary">Try changing the filter or add a movie.</p>
            <a href="add_movie.php" class="btn btn-warning">Add Movie</a>
        </div>
    <?php endif; ?>
</div>

<div class="alert alert-warning border-0 mt-4 mb-0">
    <strong>Safety rule:</strong> movie deletion is blocked when customer booking history exists. Use Edit if you only need to change the movie listing.
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
