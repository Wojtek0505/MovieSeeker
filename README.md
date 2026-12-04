# MovieSeeker

MovieSeeker to aplikacja internetowa służąca do wyszukiwania i rekomendowania filmów na podstawie opisu użytkownika: gatunku, nastroju, tematu, kraju, języka, okresu premiery albo filmu, do którego ma być podobny.

Aplikacja wykorzystuje PHP, MySQL, API serwisu The Movie Database (TMDB) oraz lokalny model językowy uruchamiany w programie [Jan](https://jan.ai).

## Jak to działa

1. Użytkownik opisuje, jakiego filmu szuka (np. „coś jak Incepcja” albo „polskie komedie z lat 90.”).
2. Lokalny model w Jan zamienia opis na filtry: gatunki, wykluczone gatunki, język, kraj produkcji, lata, film wzorcowy i słowa kluczowe.
3. PHP zamienia słowa kluczowe i film wzorcowy na prawdziwe identyfikatory słów kluczowych TMDB.
4. TMDB (`discover`) zwraca istniejące filmy pasujące do filtrów, posortowane według popularności.
5. Frontend wyświetla wyniki jako karty filmowe, a kolejne propozycje można pobierać przyciskiem.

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
   - Utwórz nowy plik tekstowy o nazwie `tmdb-key.txt`.
   - Wklej do niego swój TMDB API Read Access Token.
   - Zapisz plik. Powinna znajdować się w nim wyłącznie wartość tokenu, bez dodatkowego kodu lub cudzysłowów.
8. Skonfiguruj Jan (patrz sekcja niżej).
9. Otwórz aplikację pod adresem:

   [http://localhost/MovieSeeker/](http://localhost/MovieSeeker/)

**Ważne:** Plik `config/tmdb-key.txt` zawiera prywatny token dostępu i nie jest udostępniany w repozytorium. Nie należy publikować go na GitHubie ani udostępniać innym osobom.

## Uruchomienie czatu (Jan)

Czat korzysta z lokalnego serwera API programu Jan, zgodnego z formatem OpenAI. Bez uruchomionego Jan wyszukiwarka zwróci komunikat o błędzie.

1. Zainstaluj [Jan](https://jan.ai) i pobierz model czatu, np. `Jan-v3-4b-base-instruct` (wersja Q4).
2. Sprawdź, czy model odpowiada w oknie czatu w samym Jan.
3. Uruchom model (status aktywny) w Jan.
4. Wejdź w ustawienia **Local API Server**, ustaw własny klucz API (np. `jan123`) i kliknij **Start Server**. Domyślny adres to `http://127.0.0.1:1337`, a prefiks API to `/v1`.
5. Sprawdź dokładny identyfikator modelu:

   ```bash
   curl http://127.0.0.1:1337/v1/models -H "Authorization: Bearer jan123"
   ```

   Skopiuj wartość `id` swojego modelu (nie `sentence-transformer-mini`, to model do osadzeń, który nie potrafi generować tekstu).
6. Skonfiguruj klucz API i model:
   - Otwórz folder `config`.
   - Utwórz plik tekstowy o nazwie `jan-key.txt` i wpisz do niego wyłącznie klucz API ustawiony w Jan (bez cudzysłowów i dodatkowego kodu). Na Linuksie możesz użyć polecenia:

     ```bash
     echo -n "jan123" > config/jan-key.txt
     ```

   - W pliku `src/JanClient.php` wpisz identyfikator modelu z kroku 5 (klucz API jest wczytywany automatycznie z `config/jan-key.txt`):

     ```php
     private const URL   = 'http://127.0.0.1:1337/v1/chat/completions';
     private const MODEL = 'identyfikator-modelu-z-kroku-5';
     ```

7. Przetestuj połączenie poza przeglądarką:

   ```bash
   curl http://127.0.0.1:1337/v1/chat/completions \
     -H "Content-Type: application/json" \
     -H "Authorization: Bearer jan123" \
     -d '{"model":"identyfikator-modelu","messages":[{"role":"user","content":"Powiedz cześć"}],"stream":false}'
   ```

   Jeśli wróci odpowiedź w formacie JSON, Jan jest gotowy do pracy z aplikacją.

Uwagi:

- Pierwsze zapytanie po uruchomieniu modelu może trwać od kilkunastu do kilkudziesięciu sekund.
- Jan musi być uruchomiony, z działającym serwerem API i załadowanym modelem, za każdym razem, gdy korzystasz z wyszukiwarki.
- Plik `config/jan-key.txt` zawiera klucz API i nie powinien trafić do repozytorium. Dodaj go do `.gitignore` (razem z `config/tmdb-key.txt`):

  ```
  config/tmdb-key.txt
  config/jan-key.txt
  ```

## Funkcjonalności

- Rekomendowanie filmów na podstawie opisu użytkownika w języku naturalnym.
- Rozumienie opisu przez lokalny model językowy (Jan): gatunki, nastrój, tematy, język, kraj, lata.
- Wyszukiwanie „coś jak [film]” z użyciem prawdziwych słów kluczowych TMDB.
- Filtrowanie rekomendacji według języka oryginalnego, kraju produkcji i okresu premiery.
- Wyświetlanie plakatów, tytułów, roku premiery i opisów filmów.
- Prezentowanie rekomendacji w formie kart filmowych.
- Pobieranie kolejnych propozycji bez powtarzania wcześniej wyświetlonych filmów.
- Interfejs rozmowy przypominający chat.
- Zachowywanie historii rozmowy podczas odświeżania strony w ramach bieżącej sesji przeglądarki.

## Jak sprawdzić działanie aplikacji?

Przykładowe zapytania:

- `Szukam fantasy z magią i przygodą`
- `Poproszę thriller z tajemnicą`
- `Szukam lekkiej komedii`
- `Poleć mi polskie komedie z lat 90.`
- `Szukam japońskiego fantasy`
- `Coś jak Incepcja`

Po otrzymaniu rekomendacji można skorzystać z opcji wyświetlenia kolejnych propozycji.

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
| `Błąd Jan (HTTP 401)` | Klucz w `config/jan-key.txt` różni się od ustawionego w Jan |
| `Brak pliku config/jan-key.txt z kluczem Jan.` | Brak pliku z kluczem lub błędna nazwa (wielkość liter ma znaczenie na Linuksie) |
| `Błąd Jan (HTTP 500)`, „does not support logits computation” | Błędny identyfikator modelu; Jan użył modelu do osadzeń |
| `Call to undefined function curl_init()` | Rozszerzenie `curl` jest wyłączone w `php.ini` |
| `Błąd połączenia z TMDB` / `TMDB zwróciło kod HTTP` | Problem z tokenem lub połączeniem z TMDB |
| Brak wyników bez błędu | Model zwrócił zbyt wąskie filtry; sprawdź w logu linię `Jan criteria` |

## Ważne informacje

- Rekomendacje powstają z połączenia lokalnego modelu językowego (interpretacja opisu) i bazy TMDB (wyszukiwanie i sortowanie filmów). Model nie wskazuje samodzielnie tytułów.
- Wyniki są sortowane według popularności, a TMDB dopasowuje filmy po gatunkach, języku, kraju, latach i słowach kluczowych. Bardzo abstrakcyjne opisy mogą dawać mniej trafne rezultaty.
- Małe modele (około 4 mld parametrów) mogą czasem błędnie zinterpretować zapytanie. Większy model zwykle poprawia jakość filtrów.
- Dane o filmach, w tym plakaty i opisy, są pobierane z TMDB API.
- Do działania aplikacji wymagany jest prawidłowy token dostępu do TMDB oraz uruchomiony serwer API w Jan.
- Historia rozmowy jest przechowywana w sesji PHP, a nie w osobnym systemie kont użytkowników.

## Struktura projektu

- `index.php` — strona główna i interfejs rozmowy.
- `api/recommend.php` — endpoint obsługujący zapytania i zwracający rekomendacje.
- `src/RecommendationService.php` — zamiana opisu na filtry (przez Jan), rozwiązywanie słów kluczowych i wyszukiwanie filmów.
- `src/JanClient.php` — komunikacja z lokalnym serwerem API Jan.
- `src/TMDBService.php` — komunikacja z TMDB API.
- `src/MovieRepository.php` — dostęp do danych filmowych w bazie.
- `config/database.php` — konfiguracja połączenia z bazą danych.
- `config/tmdb.php` — konfiguracja dostępu do TMDB API.
- `config/tmdb-key.txt` — lokalny plik zawierający token dostępu do TMDB (nie jest częścią repozytorium).
- `config/jan-key.txt` — lokalny plik zawierający klucz API serwera Jan (nie jest częścią repozytorium).
- `database/movieseeker.sql` — schemat i dane bazy danych.
- `assets/css/style.css` — style aplikacji.
- `assets/js/search.js` — obsługa czatu i komunikacji z API.
- `assets/js/app.js` — pozostała obsługa interfejsu.

## Źródła danych

Dane filmowe dostarcza [The Movie Database (TMDB)](https://www.themoviedb.org/).

This product uses the TMDB API but is not endorsed or certified by TMDB.