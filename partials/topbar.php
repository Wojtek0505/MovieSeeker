<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../src/Csrf.php';

$csrfToken = Csrf::token();
$currentUser = $_SESSION['user'] ?? null;
?>

<header class="topbar">
    <div id="csrf-token" data-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" hidden></div>

    <a class="brand" href="index.php"><span class="brand-mark">M</span> MovieSeeker</a>

    <div class="title-search" id="titleSearch">
        <label class="sr-only" for="titleSearchInput">Szukaj filmu po tytule</label>
        <input
            id="titleSearchInput"
            type="search"
            placeholder="Szukaj filmu po tytule..."
            autocomplete="off"
            maxlength="100"
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="titleSuggestions"
        >
        <ul id="titleSuggestions" class="title-suggestions" role="listbox" hidden></ul>
    </div>

    <nav class="account-nav">
        <?php if ($currentUser !== null): ?>
            <span class="account-username">
                <?= htmlspecialchars($currentUser['username'], ENT_QUOTES, 'UTF-8') ?>
            </span>

            <a href="watchlist.php">Moja watchlista</a>

            <form action="logout.php" method="POST" class="logout-form">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                >
                <button type="submit" class="logout-button">Wyloguj się</button>
            </form>
        <?php else: ?>
            <a href="login.php">Zaloguj się</a>
            <a href="register.php">Rejestracja</a>
        <?php endif; ?>
    </nav>
</header>
