# MovieSeeker

MovieSeeker to aplikacja internetowa służąca do wyszukiwania i rekomendowania filmów na podstawie opisu użytkownika: gatunku, nastroju, tematu, kraju, języka, okresu premiery albo filmu, do którego ma być podobny.

Aplikacja wykorzystuje PHP, MySQL, API serwisu The Movie Database (TMDB) oraz lokalny model językowy uruchamiany w programie [Jan](https://jan.ai).

## Jak to działa

1. Użytkownik opisuje, jakiego filmu szuka (np. „coś jak Incepcja” albo „polskie komedie z lat 90.”).
2. Lokalny model w Jan zamienia opis na filtry: gatunki, wykluczone gatunki, język, kraj produkcji, lata, film wzorcowy i słowa kluczowe.
3. PHP zamienia słowa kluczowe i film wzorcowy na prawdziwe identyfikatory słów kluczowych TMDB.
4. TMDB (`discover`) zwraca istniejące filmy pasujące do filtrów, posortowane według popularności.
5. Frontend wyświetla wyniki jako karty filmowe, a kolejne propozycje można pobierać przyciskiem.
6. Użytkownik może otworzyć szczegóły filmu, dodać go do swojej watchlisty, wystawić ocenę i dodać komentarz.

Model nie wymyśla tytułów filmów, tylko interpretuje zapytanie. Wszystkie filmy, plakaty i opisy pochodzą z TMDB.

## Wymagania

- XAMPP z Apache, PHP (zalecane PHP 8+) i MySQL/MariaDB.
- Rozszerzenia PHP: `pdo_mysql`, `mbstring`, `curl`.
- Konto w serwisie TMDB i token dostępu do TMDB API.
- Program [Jan](https://jan.ai) z pobranym modelem czatu (testowano z `Jan-v3-4b-base-instruct`; sprawdzą się też np. Gemma 3 4B lub Qwen3 4B Instruct).

## Instalacja

1. Sklonuj repozytorium lub pobierz projekt z GitHuba.
2. Umieść folder `MovieSeeker` w katalogu serwera:
   - Windows: `C:\xampp\htdocs\`
   - Linux: `/opt/lampp/htdocs/`
3. Uruchom Apache i MySQL w XAMPP (Linux: `sudo /opt/lampp/lampp start`).
4. Otwórz [phpMyAdmin](http://localhost/phpmyadmin).
5. Wybierz zakładkę **Import**, wskaż plik `database/movieseeker.sql` i zaimportuj bazę danych.
6. Sprawdź dane połączenia z bazą w pliku `config/database.php`.
   - Domyślnie: host `127.0.0.1`, użytkownik `root`, puste hasło.
7. Skonfiguruj dostęp do TMDB API:
   - Otwórz folder `config`.
   - Utwórz plik tekstowy o nazwie `tmdb-key.txt`.
   - Wklej do niego swój TMDB API Read Access Token.
   - Zapisz plik. Powinna znajdować się w nim wyłącznie wartość tokenu, bez dodatkowego kodu lub cudzysłowów.
8. Skonfiguruj Jan (patrz sekcja niżej).
9. Otwórz aplikację pod adresem:

   [http://localhost/MovieSeeker/](http://localhost/MovieSeeker/)

**Ważne:** Pliki `config/tmdb-key.txt` i `config/Jan-key.txt` zawierają dane dostępowe i nie są udostępniane w repozytorium. Nie należy publikować ich na GitHubie ani udostępniać innym osobom.

## Uruchomienie czatu (Jan)

Czat korzysta z lokalnego serwera API programu Jan, zgodnego z formatem OpenAI. Bez uruchomionego Jan wyszukiwarka zwróci komunikat o błędzie.

1. Zainstaluj [Jan](https://jan.ai) i pobierz model czatu, np. `Jan-v3-4b-base-instruct` (wersja Q4).
2. Sprawdź, czy model odpowiada w oknie czatu w samym Jan.
3. Uruchom model (status aktywny) w Jan.
4. Wejdź w ustawienia **Local API Server**, ustaw własny klucz API i kliknij **Start Server**. Domyślny adres to `http://127.0.0.1:1337`, a prefiks API to `/v1`.
5. Sprawdź dokładny identyfikator modelu:

   ```bash
   curl http://127.0.0.1:1337/v1/models -H "Authorization: Bearer TWOJ_KLUCZ"
   ```

   Skopiuj wartość `id` swojego modelu (nie `sentence-transformer-mini`, to model do osadzeń, który nie potrafi generować tekstu).

6. Otwórz folder `config` i utwórz plik `Jan-key.txt`.
7. Wpisz w nim dwie linie:
   - Pierwsza linia: klucz API ustawiony w Jan.
   - Druga linia: dokładny identyfikator modelu odczytany w poprzednim kroku.

   Przykładowa zawartość:

   ```text
   TWOJ_KLUCZ_API
   identyfikator-modelu
   ```

8. Zapisz plik. Nie dodawaj dodatkowych opisów ani cudzysłowów.
9. Przetestuj połączenie poza przeglądarką:

   ```bash
   curl http://127.0.0.1:1337/v1/chat/completions \
     -H "Content-Type: application/json" \
     -H "Authorization: Bearer TWOJ_KLUCZ" \
     -d '{"model":"identyfikator-modelu","messages":[{"role":"user","content":"Powiedz cześć"}],"stream":false}'
   ```

   Jeśli wróci odpowiedź w formacie JSON, Jan jest gotowy do pracy z aplikacją.

Uwagi:

- Pierwsze zapytanie po uruchomieniu modelu może trwać od kilkunastu do kilkudziesięciu sekund.
- Jan musi być uruchomiony, z działającym serwerem API i załadowanym modelem, za każdym razem, gdy korzystasz z wyszukiwarki.
- Klucz API i identyfikator modelu są przechowywane lokalnie w `config/Jan-key.txt`.
- Nie publikuj klucza API na GitHubie.

## Funkcjonalności

### Wyszukiwanie i rekomendacje filmów

- Rekomendowanie filmów na podstawie opisu użytkownika w języku naturalnym.
- Rozumienie opisu przez lokalny model językowy (Jan): gatunki, nastrój, tematy, język, kraj i lata.
- Wyszukiwanie „coś jak [film]” z użyciem prawdziwych słów kluczowych TMDB.
- Filtrowanie rekomendacji według języka oryginalnego, kraju produkcji i okresu premiery.
- Wyświetlanie plakatów, tytułów, roku premiery i opisów filmów.
- Prezentowanie rekomendacji w formie kart filmowych.
- Pobieranie kolejnych propozycji bez powtarzania wcześniej wyświetlonych filmów.
- Interfejs rozmowy przypominający chat.
- Zachowywanie historii rozmowy podczas odświeżania strony w ramach bieżącej sesji przeglądarki.

### Konta użytkowników

- Rejestracja nowych użytkowników.
- Logowanie za pomocą nazwy użytkownika lub adresu e-mail.
- Bezpieczne przechowywanie haseł z wykorzystaniem funkcji `password_hash()`.
- Wylogowanie z konta.
- Wyświetlanie nazwy zalogowanego użytkownika w pasku nawigacyjnym.

### Watchlista

- Dodawanie filmów do osobistej watchlisty.
- Usuwanie filmów z watchlisty.
- Wyświetlanie zapisanych filmów na osobnej stronie.
- Przechowywanie watchlisty niezależnie dla każdego użytkownika.
- Obsługa dodawania i usuwania filmów bez przeładowywania strony.
- Wyświetlanie własnej oceny filmu na karcie watchlisty.

### Komentarze i oceny

- Dodawanie komentarzy do filmów przez zalogowanych użytkowników.
- Wyświetlanie komentarzy wraz z nazwą autora i datą dodania.
- Usuwanie wyłącznie własnych komentarzy.
- Wystawianie ocen w skali od 1 do 10.
- Zmiana wcześniej wystawionej oceny.
- Wyświetlanie średniej oceny społeczności oraz liczby głosów.
- Aktualizowanie komentarzy i ocen bez przeładowywania strony.

### Bezpieczeństwo

- Hashowanie haseł użytkowników.
- Regenerowanie identyfikatora sesji po zalogowaniu.
- Ochrona formularzy i operacji modyfikujących dane przed atakami CSRF.
- Weryfikowanie uprawnień użytkownika przy usuwaniu komentarzy.
- Oddzielenie danych użytkowników, watchlist, komentarzy i ocen w bazie danych.

## Jak sprawdzić działanie aplikacji?

Przykładowe zapytania do wyszukiwarki:

- `Szukam fantasy z magią i przygodą`
- `Poproszę thriller z tajemnicą`
- `Szukam lekkiej komedii`
- `Poleć mi polskie komedie z lat 90.`
- `Szukam japońskiego fantasy`
- `Coś jak Incepcja`

Po otrzymaniu rekomendacji można skorzystać z opcji wyświetlenia kolejnych propozycji.

Pozostałe funkcjonalności można sprawdzić następująco:

1. Utwórz konto przez formularz rejestracji.
2. Zaloguj się na utworzone konto.
3. Otwórz szczegóły wybranego filmu.
4. Dodaj film do watchlisty.
5. Przejdź do swojej watchlisty i sprawdź zapisany film.
6. Wystaw ocenę i dodaj komentarz.
7. Zmień ocenę lub usuń własny komentarz.
8. Wyloguj się i sprawdź, czy dostęp do funkcji wymagających konta jest ograniczony.

Można również utworzyć drugie konto, aby sprawdzić, czy watchlisty są oddzielne, oceny różnych użytkowników są uwzględniane w średniej, a użytkownicy nie mogą usuwać cudzych komentarzy.

## Rozwiązywanie problemów

Aplikacja pokazuje ogólny komunikat „Wystąpił problem podczas pobierania rekomendacji”. Prawdziwą przyczynę znajdziesz w logu PHP:

```bash
tail -n 30 /opt/lampp/logs/php_error_log
```

(Windows: `C:\xampp\apache\logs\error.log` lub `C:\xampp\php\logs\php_error_log`.)

Najczęstsze przyczyny:

| Komunikat | Przyczyna |
|---|---|
| `Jan nie odpowiada: Failed to connect` | Serwer API w Jan nie jest uruchomiony albo port jest inny niż 1337 |
| `Błąd Jan (HTTP 401)` | Klucz w `config/Jan-key.txt` różni się od ustawionego w Jan |
| `Błąd Jan (HTTP 500)`, „does not support logits computation” | Błędny identyfikator modelu; Jan użył modelu do osadzeń |
| `Call to undefined function curl_init()` | Rozszerzenie `curl` jest wyłączone w `php.ini` |
| `Błąd połączenia z TMDB` / `TMDB zwróciło kod HTTP` | Problem z tokenem lub połączeniem z TMDB |
| Brak wyników bez błędu | Model zwrócił zbyt wąskie filtry; sprawdź w logu linię `Jan criteria` |
| Nie można połączyć się z bazą danych | Sprawdź, czy MySQL/MariaDB jest uruchomione i czy dane w `config/database.php` są poprawne |
| Nie można się zalogować | Sprawdź poprawność loginu i hasła |
| Formularz zgłasza wygaśnięcie sesji | Odśwież stronę i spróbuj ponownie |

## Ważne informacje

- Rekomendacje powstają z połączenia lokalnego modelu językowego (interpretacja opisu) i bazy TMDB (wyszukiwanie i sortowanie filmów). Model nie wskazuje samodzielnie tytułów.
- Wyniki są sortowane według popularności, a TMDB dopasowuje filmy po gatunkach, języku, kraju, latach i słowach kluczowych. Bardzo abstrakcyjne opisy mogą dawać mniej trafne rezultaty.
- Małe modele (około 4 mld parametrów) mogą czasem błędnie zinterpretować zapytanie. Większy model zwykle poprawia jakość filtrów.
- Dane o filmach, w tym plakaty i opisy, są pobierane z TMDB API.
- Do działania wyszukiwarki wymagany jest prawidłowy token dostępu do TMDB oraz uruchomiony serwer API w Jan.
- Dane kont, watchlist, komentarzy i ocen są przechowywane w bazie MySQL/MariaDB.
- Historia rozmowy jest przechowywana w sesji PHP, a nie w osobnym systemie historii czatu przypisanym do konta.
- Watchlisty, komentarze i oceny są powiązane z kontami użytkowników.

## Struktura projektu

- `index.php` — strona główna i interfejs rozmowy.
- `login.php` — formularz logowania.
- `register.php` — formularz rejestracji.
- `logout.php` — wylogowanie użytkownika.
- `movie.php` — szczegóły filmu pobierane z TMDB, watchlista, komentarze i oceny.
- `watchlist.php` — osobista watchlista zalogowanego użytkownika.
- `api/recommend.php` — endpoint obsługujący zapytania i zwracający rekomendacje.
- `api/suggest.php` — endpoint podpowiedzi wyszukiwania filmów.
- `api/watchlist.php` — endpoint dodawania i usuwania filmów z watchlisty.
- `api/comments.php` — endpoint obsługi komentarzy.
- `api/ratings.php` — endpoint obsługi ocen.
- `src/RecommendationService.php` — zamiana opisu na filtry (przez Jan), rozwiązywanie słów kluczowych i wyszukiwanie filmów.
- `src/JanClient.php` — komunikacja z lokalnym serwerem API Jan.
- `src/TMDBService.php` — komunikacja z TMDB API.
- `src/MovieRepository.php` — dostęp do danych filmowych w bazie.
- `src/UserRepository.php` — operacje na kontach użytkowników.
- `src/Auth.php` — rejestracja, logowanie i wylogowanie.
- `src/WatchlistRepository.php` — obsługa watchlist użytkowników.
- `src/CommentRepository.php` — obsługa komentarzy.
- `src/RatingRepository.php` — obsługa ocen.
- `src/Csrf.php` — generowanie i weryfikowanie tokenów CSRF.
- `config/database.php` — konfiguracja połączenia z bazą danych.
- `config/tmdb.php` — konfiguracja dostępu do TMDB API.
- `config/tmdb-key.txt` — lokalny plik zawierający token dostępu do TMDB (nie jest częścią repozytorium).
- `config/Jan-key.txt` — lokalny plik zawierający klucz API Jan i identyfikator modelu (nie jest częścią repozytorium).
- `database/movieseeker.sql` — schemat i dane początkowe bazy danych.
- `assets/css/style.css` — style aplikacji.
- `assets/js/search.js` — obsługa czatu i komunikacji z API.
- `assets/js/app.js` — pozostała obsługa interfejsu.
- `assets/js/watchlist.js` — obsługa watchlisty.
- `assets/js/comments.js` — obsługa komentarzy.
- `assets/js/ratings.js` — obsługa ocen.

## Źródła danych

Dane filmowe dostarcza [The Movie Database (TMDB)](https://www.themoviedb.org/).

This product uses the TMDB API but is not endorsed or certified by TMDB.