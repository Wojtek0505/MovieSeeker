<?php
declare(strict_types=1);

/*
 * Strona szczegółów filmu.
 *
 * Użycie: movie.php?id=<TMDB_ID>
 * Skrypt jest wielokrotnego użytku – wystarczy podać identyfikator filmu
 * z TMDB (np. z podpowiedzi wyszukiwarki lub z kart rekomendacji).
 */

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
    ? $movie['title'] . ($movie['year'] !== '' ? ' (' . $movie['year'] . ')' : '') . ' — MovieSeeker'
    : 'MovieSeeker';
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
                    <span>🎬</span>
                <?php endif; ?>
            </div>

            <div class="detail-info">
                <h1><?= e($movie['title']) ?></h1>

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
                        <span class="chip chip-rating">★ <?= e(number_format($movie['rating'], 1, ',', '')) ?> / 10
                            <small>(<?= (int)$movie['votes'] ?>)</small></span>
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
                                    <span>👤</span>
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

    </article>

<?php endif; ?>

    <footer>MovieSeeker <span>•</span> Dane: TMDB</footer>

</main>

<script src="assets/js/search.js"></script>

</body>
</html>
