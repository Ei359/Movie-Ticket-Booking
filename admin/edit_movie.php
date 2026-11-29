<?php
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

$movieId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$movieId || $movieId < 1) {
    adminSetFlash('Invalid movie selected.', 'danger');
    adminRedirect('manage_movies.php');
}

$stmt = $pdo->prepare('SELECT * FROM movies WHERE movie_id = ? LIMIT 1');
$stmt->execute([$movieId]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$movie) {
    adminSetFlash('Movie not found.', 'danger');
    adminRedirect('manage_movies.php');
}

$message = '';
$messageType = 'success';

$title = (string) ($movie['title'] ?? '');
$genre = (string) ($movie['genre'] ?? '');
$duration = (string) ($movie['duration'] ?? '');
$language = (string) ($movie['language'] ?? '');
$releaseDate = (string) ($movie['release_date'] ?? '');
$description = (string) ($movie['description'] ?? '');
$trailer = (string) ($movie['trailer'] ?? '');
$status = (string) ($movie['status'] ?? 'Now Showing');
$currentPoster = (string) ($movie['poster'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $title = trim((string) ($_POST['title'] ?? ''));
    $genre = trim((string) ($_POST['genre'] ?? ''));
    $duration = trim((string) ($_POST['duration'] ?? ''));
    $language = trim((string) ($_POST['language'] ?? ''));
    $releaseDate = trim((string) ($_POST['release_date'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $trailer = trim((string) ($_POST['trailer'] ?? ''));
    $status = (string) ($_POST['status'] ?? 'Now Showing');

    $allowedStatuses = ['Now Showing', 'Coming Soon'];

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $message = 'Your session expired. Refresh the page and try again.';
        $messageType = 'danger';
    } elseif ($title === '' || $genre === '') {
        $message = 'Movie title and genre are required.';
        $messageType = 'danger';
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $message = 'Invalid movie status.';
        $messageType = 'danger';
    } elseif ($trailer !== '' && !filter_var($trailer, FILTER_VALIDATE_URL)) {
        $message = 'Enter a valid trailer URL.';
        $messageType = 'danger';
    } else {
        $newPoster = '';
        $posterToSave = $currentPoster;
        $uploadOk = true;
        $uploadDir = dirname(__DIR__) . '/uploads/posters/';

        if (isset($_FILES['poster']) && ($_FILES['poster']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($_FILES['poster']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $message = 'Poster upload failed.';
                $messageType = 'danger';
                $uploadOk = false;
            } elseif ((int) ($_FILES['poster']['size'] ?? 0) > 5 * 1024 * 1024) {
                $message = 'Poster must be 5 MB or smaller.';
                $messageType = 'danger';
                $uploadOk = false;
            } else {
                $imageInfo = @getimagesize((string) $_FILES['poster']['tmp_name']);
                $mime = $imageInfo['mime'] ?? '';
                $allowedMime = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowedMime[$mime])) {
                    $message = 'Poster must be JPG, PNG or WEBP.';
                    $messageType = 'danger';
                    $uploadOk = false;
                } elseif (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                    $message = 'Could not create the poster directory.';
                    $messageType = 'danger';
                    $uploadOk = false;
                } else {
                    $newPoster = bin2hex(random_bytes(12)) . '.' . $allowedMime[$mime];

                    if (!move_uploaded_file((string) $_FILES['poster']['tmp_name'], $uploadDir . $newPoster)) {
                        $message = 'Could not save the poster file.';
                        $messageType = 'danger';
                        $uploadOk = false;
                    } else {
                        $posterToSave = $newPoster;
                    }
                }
            }
        }

        if ($uploadOk) {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE movies
                     SET title = ?, genre = ?, duration = ?, language = ?, release_date = ?,
                         description = ?, trailer = ?, poster = ?, status = ?
                     WHERE movie_id = ?'
                );
                $stmt->execute([
                    $title,
                    $genre,
                    $duration,
                    $language,
                    $releaseDate !== '' ? $releaseDate : null,
                    $description,
                    $trailer,
                    $posterToSave,
                    $status,
                    $movieId,
                ]);

                if ($newPoster !== '') {
                    adminDeletePosterIfUnused($pdo, $currentPoster);
                    $currentPoster = $newPoster;
                }

                adminSetFlash('Movie updated successfully.');
                adminRedirect('edit_movie.php?id=' . (int) $movieId);
            } catch (Throwable $e) {
                if ($newPoster !== '' && is_file($uploadDir . $newPoster)) {
                    @unlink($uploadDir . $newPoster);
                }

                $message = 'The movie could not be updated. Please try again.';
                $messageType = 'danger';
            }
        }
    }
}

$flash = adminGetFlash();
$pageTitle = 'Edit Movie';
$activePage = 'edit_movie';
$pageScript = 'add_movie';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div>
        <div class="small text-body-secondary text-uppercase fw-semibold mb-1">Movies</div>
        <h1 class="display-6 fw-bold mb-2">Edit Movie</h1>
        <p class="text-body-secondary mb-0">Update the movie listing without deleting booking history.</p>
    </div>
    <a href="manage_movies.php" class="btn btn-outline-secondary">Back to Movies</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
        <?= adminEscape($flash['message'] ?? '') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?= adminEscape($messageType) ?> alert-dismissible fade show" role="alert">
        <?= adminEscape($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4 align-items-start">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-body border-bottom px-4 py-3">
                <h2 class="h5 fw-bold mb-1">Movie Information</h2>
                <p class="small text-body-secondary mb-0">Change only the information that needs updating.</p>
            </div>

            <div class="card-body p-4 p-lg-5">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>">

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <label class="form-label fw-semibold" for="title">Movie Title <span class="text-danger">*</span></label>
                            <input class="form-control form-control-lg" id="title" type="text" name="title" value="<?= adminEscape($title) ?>" maxlength="255" required>
                        </div>

                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="genre">Genre <span class="text-danger">*</span></label>
                            <input class="form-control form-control-lg" id="genre" type="text" name="genre" value="<?= adminEscape($genre) ?>" maxlength="150" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="duration">Duration</label>
                            <input class="form-control" id="duration" name="duration" value="<?= adminEscape($duration) ?>" maxlength="50">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="language">Language</label>
                            <input class="form-control" id="language" name="language" value="<?= adminEscape($language) ?>" maxlength="100">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="release_date">Release Date</label>
                            <input class="form-control" id="release_date" type="date" name="release_date" value="<?= adminEscape($releaseDate) ?>">
                        </div>

                        <div class="col-12">
                            <div class="d-flex justify-content-between gap-3">
                                <label class="form-label fw-semibold" for="description">Description</label>
                                <span class="small text-body-secondary" id="descriptionCount">0 / 5000</span>
                            </div>
                            <textarea class="form-control" id="description" name="description" rows="7" maxlength="5000"><?= adminEscape($description) ?></textarea>
                        </div>

                        <div class="col-lg-8">
                            <label class="form-label fw-semibold" for="trailer">Trailer URL</label>
                            <input class="form-control" id="trailer" type="url" name="trailer" value="<?= adminEscape($trailer) ?>" maxlength="500">
                        </div>

                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="status">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="Now Showing" <?= $status === 'Now Showing' ? 'selected' : '' ?>>Now Showing</option>
                                <option value="Coming Soon" <?= $status === 'Coming Soon' ? 'selected' : '' ?>>Coming Soon</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="poster">Replace Poster</label>
                            <input class="form-control" id="poster" type="file" name="poster" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">Leave empty to keep the current poster. Maximum 5 MB.</div>
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button class="btn btn-warning fw-semibold px-4" type="submit" name="save" value="1">Save Changes</button>
                            <a href="manage_movies.php" class="btn btn-outline-secondary px-4">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-body border-bottom px-4 py-3">
                <h2 class="h6 fw-bold mb-0">Poster Preview</h2>
            </div>
            <div class="card-body p-4 text-center">
                <?php $posterUrl = $currentPoster !== '' ? '../uploads/posters/' . rawurlencode($currentPoster) : ''; ?>
                <img
                    id="posterPreview"
                    src="<?= adminEscape($posterUrl) ?>"
                    alt="Poster preview"
                    class="img-fluid rounded border <?= $currentPoster === '' ? 'd-none' : '' ?>"
                    style="max-height:420px;object-fit:cover;">
                <div id="posterPlaceholder" class="border rounded bg-body-tertiary py-5 px-3 text-body-secondary <?= $currentPoster !== '' ? 'd-none' : '' ?>">
                    No poster selected
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
