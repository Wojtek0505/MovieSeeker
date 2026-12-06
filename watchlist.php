<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/WatchlistRepository.php';
require_once __DIR__ . '/src/RatingRepository.php';
require_once __DIR__ . '/src/TMDBService.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['user']['id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user']['id'];

$movies = [];
$error = false;

try {
    $pdo = Database::connect();

    $repository = new WatchlistRepository($pdo);
    $ratingRepository = new RatingRepository($pdo);

    $savedMovies = $repository->getForUser($userId);
    $tmdb = new TMDBService();

    foreach ($savedMovies as $savedMovie) {
        $movieId = (int)$savedMovie['tmdb_movie_id'];

        try {
            $movie = $tmdb->getMovieDetails($movieId);

            if ($movie !== null) {
                $movie['user_rating'] = $ratingRepository->getUserRating(
                    $userId,
                    $movieId
                );

                $movies[] = $movie;
            }
        } catch (Throwable $exception) {
            error_log((string)$exception);
            $error = true;
        }
    }
} catch (Throwable $exception) {
    error_log((string)$exception);
    $error = true;
}

?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Moja watchlista - MovieSeeker</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php require __DIR__ . '/partials/topbar.php'; ?>

<main class="page-shell">

    <section class="watchlist-page">
        <h1>Moja watchlista</h1>
        <p>Filmy, które chcesz obejrzeć.</p>

        <?php if ($error): ?>
            <p class="form-error">
                Nie udało się pobrać wszystkich danych. Spróbuj ponownie później.
            </p>
        <?php endif; ?>

        <p id="watchlist-message" role="status" aria-live="polite"></p>

        <?php if (empty($movies)): ?>

            <div class="detail-error" id="watchlist-empty">
                <h2>Twoja watchlista jest pusta</h2>
                <p>Przejdź do wyszukiwarki i dodaj filmy, które chcesz obejrzeć.</p>
                <a href="index.php">Wróć do wyszukiwarki</a>
            </div>

        <?php else: ?>

            <div class="watchlist-grid" id="watchlist-grid">

                <?php foreach ($movies as $movie): ?>

                    <div class="watchlist-item" data-movie-id="<?= (int)$movie['id'] ?>">

                        <a
                            class="watchlist-card"
                            href="movie.php?id=<?= (int)$movie['id'] ?>"
                        >
                            <div class="watchlist-poster">

                                <?php if ($movie['poster_url']): ?>
                                    <img
                                        src="<?= e($movie['poster_url']) ?>"
                                        alt="Plakat filmu <?= e($movie['title']) ?>"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <span>Brak plakatu</span>
                                <?php endif; ?>

                            </div>

                            <div class="watchlist-card-info">
                                <h2><?= e($movie['title']) ?></h2>

                                <?php if ($movie['year'] !== ''): ?>
                                    <span><?= e($movie['year']) ?></span>
                                <?php endif; ?>

                                <?php if ($movie['votes'] > 0): ?>
                                    <span>
                                        ★ <?= e(number_format($movie['rating'], 1, ',', '')) ?>/10
                                        <small>Średnia TMDB</small>
                                    </span>
                                <?php endif; ?>

                                <?php if ($movie['user_rating'] !== null): ?>
                                    <span class="watchlist-user-rating">
                                        ★ Twoja ocena:
                                        <?= (int)$movie['user_rating'] ?>/10
                                    </span>
                                <?php else: ?>
                                    <span class="watchlist-no-rating">
                                        Nie oceniono – kliknij, aby ocenić
                                    </span>
                                <?php endif; ?>
                            </div>
                        </a>

                        <button
                            type="button"
                            class="watchlist-remove-button"
                            data-remove-movie="<?= (int)$movie['id'] ?>"
                        >
                            Usuń z watchlisty
                        </button>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>
    </section>

    <footer>MovieSeeker <span>•</span> Dane: TMDB</footer>

</main>

<script src="assets/js/search.js"></script>
<script src="assets/js/watchlist.js"></script>

</body>
</html>
