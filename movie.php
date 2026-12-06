<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/WatchlistRepository.php';
require_once __DIR__ . '/src/CommentRepository.php';
require_once __DIR__ . '/src/RatingRepository.php';
require_once __DIR__ . '/src/TMDBService.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatRuntime(int $minutes): string
{
    if ($minutes <= 0) {
        return '';
    }

    $hours = intdiv($minutes, 60);
    $rest = $minutes % 60;

    return trim(($hours > 0 ? $hours . ' h ' : '') . ($rest > 0 ? $rest . ' min' : ''));
}

function formatDate(string $date): string
{
    $timestamp = strtotime($date);

    return $timestamp ? date('d.m.Y', $timestamp) : '';
}

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$userId = (int)($_SESSION['user']['id'] ?? 0);

$movie = null;
$errorTitle = null;
$errorText = null;

if ($id === false) {
    http_response_code(400);
    $errorTitle = 'Nieprawidłowy film';
    $errorText = 'Nie podano poprawnego identyfikatora filmu.';
} else {
    try {
        $movie = (new TMDBService())->getMovieDetails($id);

        if ($movie === null) {
            http_response_code(404);
            $errorTitle = 'Nie znaleziono filmu';
            $errorText = 'Film o podanym identyfikatorze nie istnieje.';
        }
    } catch (Throwable $e) {
        error_log((string)$e);

        http_response_code(502);
        $errorTitle = 'Nie udało się pobrać danych';
        $errorText = 'Wystąpił problem z pobraniem szczegółów filmu. Spróbuj ponownie za chwilę.';
    }
}

$pageTitle = $movie !== null
    ? $movie['title'] . ($movie['year'] !== '' ? ' (' . $movie['year'] . ')' : '') . ' - MovieSeeker'
    : 'MovieSeeker';

/*
 * Watchlista.
 */

$inWatchlist = false;
$watchlistError = false;

if ($movie !== null && $userId > 0) {
    try {
        $watchlistRepository = new WatchlistRepository(Database::connect());
        $inWatchlist = $watchlistRepository->contains($userId, (int)$id);
    } catch (Throwable $e) {
        error_log((string)$e);
        $watchlistError = true;
    }
}

/*
 * Komentarze i oceny użytkowników.
 */

$comments = [];
$averageRating = null;
$ratingCount = 0;
$userRating = null;
$communityError = false;

if ($movie !== null) {
    try {
        $pdo = Database::connect();

        $commentRepository = new CommentRepository($pdo);
        $ratingRepository = new RatingRepository($pdo);

        $comments = $commentRepository->getForMovie((int)$id);

        $ratingSummary = $ratingRepository->getAverageForMovie((int)$id);
        $averageRating = $ratingSummary['average_rating'];
        $ratingCount = (int)$ratingSummary['rating_count'];

        if ($userId > 0) {
            $userRating = $ratingRepository->getUserRating($userId, (int)$id);
        }
    } catch (Throwable $e) {
        error_log((string)$e);
        $communityError = true;
    }
}
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php require __DIR__ . '/partials/topbar.php'; ?>

<main class="page-shell">

    <a class="back-link" href="index.php">← Wróć do wyszukiwarki</a>

<?php if ($movie === null): ?>

    <section class="detail-error">
        <h1><?= e($errorTitle) ?></h1>
        <p><?= e($errorText) ?></p>
    </section>

<?php else: ?>

    <article class="movie-detail">

        <?php if ($movie['backdrop_url']): ?>
            <div class="detail-backdrop" style="background-image: url('<?= e($movie['backdrop_url']) ?>')"></div>
        <?php endif; ?>

        <div class="detail-main">

            <div class="detail-poster">
                <?php if ($movie['poster_url']): ?>
                    <img src="<?= e($movie['poster_url']) ?>" alt="Plakat filmu <?= e($movie['title']) ?>">
                <?php else: ?>
                    <span>Brak plakatu</span>
                <?php endif; ?>
            </div>

            <div class="detail-info">

                <div class="detail-heading-row">
                    <h1><?= e($movie['title']) ?></h1>

                    <section class="community-rating-panel">
                        <h2>Oceny użytkowników</h2>

                        <?php if ($communityError): ?>
                            <p class="form-error">Nie udało się pobrać ocen.</p>
                        <?php else: ?>

                            <div class="community-rating-summary">
                                <?php if ($ratingCount > 0): ?>
                                    <strong>
                                        <?= e(number_format((float)$averageRating, 1, ',', '')) ?>/10
                                    </strong>
                                    <span>Średnia ocen (<?= $ratingCount ?>)</span>
                                <?php else: ?>
                                    <p>Ten film nie ma jeszcze ocen.</p>
                                <?php endif; ?>
                            </div>

                            <?php if ($userId > 0): ?>

                                <form
                                    class="rating-form"
                                    data-rating-form
                                    data-movie-id="<?= (int)$id ?>"
                                    data-endpoint="api/ratings.php"
                                >
                                    <label for="userRating">Twoja ocena:</label>

                                    <select id="userRating" name="rating" required>
                                        <option value="">Wybierz ocenę</option>

                                        <?php for ($value = 1; $value <= 10; $value++): ?>
                                            <option
                                                value="<?= $value ?>"
                                                <?= $userRating === $value ? 'selected' : '' ?>
                                            >
                                                <?= $value ?>/10
                                            </option>
                                        <?php endfor; ?>
                                    </select>

                                    <button type="submit">
                                        <?= $userRating !== null ? 'Zmień ocenę' : 'Wystaw ocenę' ?>
                                    </button>

                                    <p data-rating-message aria-live="polite"></p>
                                </form>

                            <?php else: ?>

                                <p>
                                    <a href="login.php">Zaloguj się</a>, aby ocenić ten film.
                                </p>

                            <?php endif; ?>

                        <?php endif; ?>
                    </section>
                </div>

                <?php if ($userId > 0): ?>

                    <?php if (!$watchlistError): ?>
                        <div
                            class="watchlist-control"
                            data-movie-id="<?= (int)$id ?>"
                            data-endpoint="api/watchlist.php"
                        >
                            <button
                                type="button"
                                class="watchlist-button"
                                data-watchlist-button
                                data-action="<?= $inWatchlist ? 'remove' : 'add' ?>"
                            >
                                <?= $inWatchlist ? 'Usuń z watchlisty' : 'Dodaj do watchlisty' ?>
                            </button>

                            <p data-watchlist-message aria-live="polite"></p>
                        </div>
                    <?php else: ?>
                        <p>Nie udało się sprawdzić watchlisty.</p>
                    <?php endif; ?>

                <?php else: ?>

                    <p>
                        <a href="login.php">Zaloguj się</a>, aby dodawać filmy do watchlisty.
                    </p>

                <?php endif; ?>

                <?php if ($movie['original_title'] !== '' && $movie['original_title'] !== $movie['title']): ?>
                    <p class="detail-original">Tytuł oryginalny: <?= e($movie['original_title']) ?></p>
                <?php endif; ?>

                <?php if ($movie['tagline'] !== ''): ?>
                    <p class="detail-tagline">„<?= e($movie['tagline']) ?>”</p>
                <?php endif; ?>

                <div class="detail-chips">
                    <?php if ($movie['year'] !== ''): ?>
                        <span class="chip"><?= e($movie['year']) ?></span>
                    <?php endif; ?>

                    <?php if (formatRuntime($movie['runtime']) !== ''): ?>
                        <span class="chip"><?= e(formatRuntime($movie['runtime'])) ?></span>
                    <?php endif; ?>

                    <?php if ($movie['votes'] > 0): ?>
                        <span class="chip chip-rating">
                            ★ <?= e(number_format($movie['rating'], 1, ',', '')) ?> / 10
                            <small>(<?= (int)$movie['votes'] ?>)</small>
                        </span>
                    <?php endif; ?>

                    <?php foreach ($movie['genres'] as $genre): ?>
                        <span class="chip chip-genre"><?= e($genre) ?></span>
                    <?php endforeach; ?>
                </div>

                <h2>Opis</h2>

                <?php if ($movie['overview'] !== ''): ?>
                    <p class="detail-overview"><?= e($movie['overview']) ?></p>

                    <?php if ($movie['overview_is_fallback']): ?>
                        <p class="detail-note">Brak polskiego opisu – wyświetlono wersję angielską.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="detail-overview">Brak opisu filmu.</p>
                <?php endif; ?>

                <dl class="detail-facts">
                    <?php if (!empty($movie['directors'])): ?>
                        <dt>Reżyseria</dt>
                        <dd><?= e(implode(', ', $movie['directors'])) ?></dd>
                    <?php endif; ?>

                    <?php if ($movie['release_date'] !== '' && formatDate($movie['release_date']) !== ''): ?>
                        <dt>Data premiery</dt>
                        <dd><?= e(formatDate($movie['release_date'])) ?></dd>
                    <?php endif; ?>
                </dl>

                <?php if ($movie['trailer_url']): ?>
                    <a class="trailer-button" href="<?= e($movie['trailer_url']) ?>" target="_blank" rel="noopener noreferrer">
                        ▶ Obejrzyj zwiastun
                    </a>
                <?php endif; ?>

            </div>
        </div>

        <?php if (!empty($movie['cast'])): ?>
            <section class="detail-cast">
                <h2>Obsada</h2>

                <div class="cast-grid">
                    <?php foreach ($movie['cast'] as $person): ?>
                        <div class="cast-card">
                            <div class="cast-photo">
                                <?php if ($person['photo_url']): ?>
                                    <img src="<?= e($person['photo_url']) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span>Brak zdjęcia</span>
                                <?php endif; ?>
                            </div>

                            <strong><?= e($person['name']) ?></strong>

                            <?php if ($person['character'] !== ''): ?>
                                <small><?= e($person['character']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="movie-community">

            <?php if ($communityError): ?>
                <p class="form-error">Nie udało się pobrać komentarzy i ocen.</p>
            <?php else: ?>

                <h2>Komentarze</h2>

                <?php if ($userId > 0): ?>

                    <form
                        class="comment-form"
                        data-comment-form
                        data-movie-id="<?= (int)$id ?>"
                        data-endpoint="api/comments.php"
                    >
                        <label for="commentContent">Dodaj komentarz:</label>

                        <textarea
                            id="commentContent"
                            name="content"
                            maxlength="1000"
                            rows="4"
                            placeholder="Podziel się swoją opinią o filmie..."
                            required
                        ></textarea>

                        <button type="submit">Dodaj komentarz</button>

                        <p data-comment-message aria-live="polite"></p>
                    </form>

                <?php else: ?>

                    <p>
                        <a href="login.php">Zaloguj się</a>, aby dodawać komentarze.
                    </p>

                <?php endif; ?>

                <div class="comments-list">

                    <?php if (empty($comments)): ?>

                        <p>Nie ma jeszcze komentarzy. Bądź pierwszy!</p>

                    <?php else: ?>

                        <?php foreach ($comments as $comment): ?>

                            <article class="comment-card" data-comment-id="<?= (int)$comment['id'] ?>">
                                <div class="comment-header">
                                    <strong><?= e($comment['username']) ?></strong>

                                    <time>
                                        <?= e(date('d.m.Y H:i', strtotime($comment['created_at']))) ?>
                                    </time>
                                </div>

                                <p><?= nl2br(e($comment['content'])) ?></p>

                                <?php if ($userId > 0 && (int)$comment['user_id'] === $userId): ?>
                                    <button
                                        type="button"
                                        data-comment-delete
                                        data-comment-id="<?= (int)$comment['id'] ?>"
                                        data-endpoint="api/comments.php"
                                    >
                                        Usuń komentarz
                                    </button>
                                <?php endif; ?>
                            </article>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

    </article>

<?php endif; ?>

    <footer>MovieSeeker <span>•</span> Dane: TMDB</footer>

</main>

<script src="assets/js/search.js"></script>
<script src="assets/js/watchlist.js"></script>
<script src="assets/js/comments.js"></script>
<script src="assets/js/ratings.js"></script>

</body>
</html>
