# MovieSeeker

MovieSeeker to aplikacja internetowa służąca do wyszukiwania i rekomendowania filmów na podstawie preferencji użytkownika, opisu nastroju lub poszukiwanych gatunków.

Aplikacja wykorzystuje PHP, MySQL oraz API serwisu The Movie Database (TMDB).

## Wymagania

- XAMPP z Apache, PHP (zalecane PHP 8+) i MySQL/MariaDB.
- Rozszerzenia PHP: `pdo_mysql`, `mbstring`, `curl`.
- Konto w serwisie TMDB i token dostępu do TMDB API.

## Instalacja w XAMPP

1. Sklonuj repozytorium lub pobierz projekt z GitHuba.
2. Umieść folder `MovieSeeker` w katalogu `C:\xampp\htdocs\`.
3. Uruchom Apache i MySQL w panelu XAMPP.
4. Otwórz [phpMyAdmin](http://localhost/phpmyadmin).
5. Wybierz zakładkę **Import**, wskaż plik `database/movieseeker.sql` i zaimportuj bazę danych.
6. Sprawdź dane połączenia z bazą w pliku `config/database.php`.
   - Domyślnie: host `127.0.0.1`, użytkownik `root`, puste hasło.
7. Skonfiguruj dostęp do TMDB API:
   - Otwórz folder `config`.
   - Utwórz nowy plik tekstowy o nazwie `tmdb-key.txt`.
   - Wklej do niego swój TMDB API Read Access Token.
   - Zapisz plik. Powinna znajdować się w nim wyłącznie wartość tokenu, bez dodatkowego kodu lub cudzysłowów.
8. Otwórz aplikację pod adresem:

   [http://localhost/MovieSeeker/](http://localhost/MovieSeeker/)

**Ważne:** Plik `config/tmdb-key.txt` zawiera prywatny token dostępu i nie jest udostępniany w repozytorium. Nie należy publikować go na GitHubie ani udostępniać innym osobom.

## Funkcjonalności

- Rekomendowanie filmów na podstawie opisu użytkownika.
- Rozpoznawanie gatunków filmowych i wybranych określeń opisujących nastrój.
- Wyszukiwanie filmów z wykorzystaniem TMDB API.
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
- `Chciałbym obejrzeć film science fiction`
- `Poleć mi polskie komedie`
- `Szukam japońskiego fantasy`
- `Poproszę thrillery z lat 90.`

Po otrzymaniu rekomendacji można skorzystać z opcji wyświetlenia kolejnych propozycji.

## Ważne informacje

- MovieSeeker nie jest chatbotem opartym na dużym modelu językowym. Rekomendacje są generowane przez mechanizm dopasowujący słowa kluczowe, gatunki i określone preferencje użytkownika.
- Dane o filmach, w tym plakaty i opisy, są pobierane z TMDB API.
- Do działania aplikacji wymagany jest prawidłowy token dostępu do TMDB.
- Historia rozmowy jest przechowywana w sesji PHP, a nie w osobnym systemie kont użytkowników.

## Struktura projektu

- `index.php` — strona główna i interfejs rozmowy.
- `api/recommend.php` — endpoint obsługujący zapytania i zwracający rekomendacje.
- `src/RecommendationService.php` — mechanizm dopasowywania preferencji i rekomendowania filmów.
- `src/TMDBService.php` — komunikacja z TMDB API.
- `src/MovieRepository.php` — dostęp do danych filmowych w bazie.
- `config/database.php` — konfiguracja połączenia z bazą danych.
- `config/tmdb.php` — konfiguracja dostępu do TMDB API.
- `config/tmdb-key.txt` — lokalny plik zawierający token dostępu do TMDB (nie jest częścią repozytorium).
- `database/movieseeker.sql` — schemat i dane bazy danych.
- `assets/css/style.css` — style aplikacji.
- `assets/js/app.js` — obsługa interfejsu i komunikacji z API.

## Źródła danych

Dane filmowe dostarcza [The Movie Database (TMDB)](https://www.themoviedb.org/).

This product uses the TMDB API but is not endorsed or certified by TMDB.