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
        <a class="account-icon" href="account.php"
            aria-label="Moje konto (<?= htmlspecialchars($currentUser['username'], ENT_QUOTES, 'UTF-8') ?>)"
            title="<?= htmlspecialchars($currentUser['username'], ENT_QUOTES, 'UTF-8') ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <circle cx="12" cy="10" r="3.2"></circle>
                <path d="M5.8 19.2c1.4-2.6 3.7-3.9 6.2-3.9s4.8 1.3 6.2 3.9"></path>
            </svg>
        </a>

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
