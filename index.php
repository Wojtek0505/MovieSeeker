<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/MovieRepository.php';
require_once __DIR__ . '/src/RecommendationService.php';
require_once __DIR__ . '/src/TMDBService.php';

$pdo = Database::connect();
$repository = new MovieRepository($pdo);
$tmdb = new TMDBService();
$service = new RecommendationService($tmdb);

if (!isset($_SESSION['conversation'])) {
    $_SESSION['conversation'] = [];
}

$movies = $repository->all();
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MovieSeeker — znajdź swój następny film</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">M</span> MovieSeeker</a>
    <span class="top-note">Twoje kino. Twój wybór.</span>
</header>

<main class="page-shell">

    <section class="hero">
        <div class="eyebrow"><span class="eyebrow-dot"></span> ODKRYJ COŚ NOWEGO</div>
        <h1>Jaki film <span>masz dziś ochotę</span> obejrzeć?</h1>
        <p>Opowiedz nam, czego szukasz. Podpowiemy Ci kilka tytułów, które mogą trafić w Twój gust.</p>
    </section>

    <section class="chat-layout" aria-label="Wyszukiwarka rekomendacji filmowych">

        <div class="chat-panel">

            <div class="panel-heading">
                <div class="bot-avatar">M</div>
                <div>
                    <strong>Asystent MovieSeeker</strong>
                    <small><span class="status-dot"></span> Gotowy do rozmowy</small>
                </div>
                <button id="clearChat" class="text-button" type="button">Wyczyść</button>
            </div>

            <div id="chatMessages" class="messages" aria-live="polite">

                <div class="message bot-message">
                    <div class="message-avatar">M</div>
                    <div class="bubble">
                        <strong>Cześć! 🎬</strong>
                        <p>Opisz, na jaki film masz ochotę. Możesz podać gatunek, klimat, temat albo kilka cech, np. „fantasy z magią i przygodą” lub „lekka komedia na wieczór”.</p>
                    </div>
                </div>

                <?php foreach ($_SESSION['conversation'] as $entry): ?>

                    <div class="message user-message">
                        <div class="bubble"><?= htmlspecialchars($entry['prompt'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>

                    <div class="message bot-message">
                        <div class="message-avatar">M</div>

                        <div class="bubble">
                            <?= htmlspecialchars($entry['reply'] ?? '', ENT_QUOTES, 'UTF-8') ?>

                            <?php if (!empty($entry['movies']) && is_array($entry['movies'])): ?>

                                <div class="movie-grid">
                                    <?php foreach ($entry['movies'] as $movie): ?>

                                        <article class="movie-card" data-movie-id="<?= (int)($movie['id'] ?? 0) ?>">

                                            <div class="poster">
                                                <?php if (!empty($movie['poster_url'])): ?>
                                                    <img
                                                        src="<?= htmlspecialchars($movie['poster_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                        alt="Plakat filmu <?= htmlspecialchars($movie['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                        loading="lazy"
                                                    >
                                                <?php else: ?>
                                                    🎬
                                                <?php endif; ?>
                                            </div>

                                            <div class="movie-info">
                                                <h3><?= htmlspecialchars($movie['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>

                                                <p>
                                                    <?= htmlspecialchars((string)($movie['production_year'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                    ·
                                                    <?= htmlspecialchars($movie['genre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                </p>

                                                <p class="movie-description">
                                                    <?= htmlspecialchars($movie['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                </p>
                                            </div>

                                        </article>

                                    <?php endforeach; ?>
                                </div>

                            <?php endif; ?>

                            <?php if (!empty($entry['has_more'])): ?>
                                <button class="more-movies-button" type="button">
                                    Pokaż kolejne propozycje
                                </button>
                            <?php endif; ?>

                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

            <form id="recommendationForm" class="composer">

                <label class="sr-only" for="prompt">Opisz swoje preferencje filmowe</label>

                <textarea
                    id="prompt"
                    name="prompt"
                    rows="2"
                    maxlength="500"
                    placeholder="Np. Szukam wciągającego thrillera z zagadką..."
                    required
                ></textarea>

                <div class="composer-bottom">
                    <span>Do 500 znaków</span>
                    <button id="sendButton" type="submit">
                        <span>Znajdź filmy</span>
                        <span aria-hidden="true">➜</span>
                    </button>
                </div>

            </form>

            <div class="quick-prompts">
                <span>Nie wiesz, co wpisać?</span>
                <button type="button" class="suggestion" data-prompt="Fantasy z magią, niezwykłym światem i przygodą">✨ Fantasy i przygoda</button>
                <button type="button" class="suggestion" data-prompt="Thriller z tajemnicą i nieoczekiwanym zakończeniem">🕵️ Thriller i zagadka</button>
                <button type="button" class="suggestion" data-prompt="Lekka komedia na poprawę humoru">☀️ Lekka komedia</button>
            </div>

        </div>

        <aside class="side-panel">

            <div class="side-card">
                <div class="side-icon">✦</div>
                <h2>Jak to działa?</h2>

                <ol>
                    <li><span>01</span> Opisz, jakiego filmu szukasz.</li>
                    <li><span>02</span> Przeanalizujemy Twoje preferencje.</li>
                    <li><span>03</span> Otrzymasz 3 dopasowane propozycje.</li>
                    <li><span>04</span> Odkrywaj kolejne filmy.</li>
                </ol>
            </div>

            <div class="side-card mini-card">
                <span class="mini-label">POZNAJ MOVIESEEKER</span>
                <p>Korzystamy z bazy filmów TMDB, aby znaleźć tytuły odpowiadające Twoim preferencjom. Nasz system analizuje gatunki, klimat i motywy opisane w Twojej wiadomości.</p>
            </div>

        </aside>

    </section>

    <footer>MovieSeeker <span>•</span> Projekt MVP 1.0</footer>

</main>

<script src="assets/js/app.js"></script>

</body>
</html>
