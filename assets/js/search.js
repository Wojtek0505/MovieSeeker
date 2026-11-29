/* ------------------------------------------------------------------
 * Wyszukiwarka tytułów z podpowiedziami (autocomplete).
 * ------------------------------------------------------------------ */
(() => {
    const MIN_CHARS = 3;
    const DEBOUNCE_MS = 300;

    const input = document.getElementById('titleSearchInput');
    const list = document.getElementById('titleSuggestions');

    if (!input || !list) {
        return;
    }

    const cache = new Map();
    let timer = null;
    let controller = null;
    let activeIndex = -1;

    function closeList() {
        list.hidden = true;
        list.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    }

    function setActive(index) {
        const items = [...list.querySelectorAll('.suggestion-item')];

        items.forEach(item => item.classList.remove('active'));

        if (items.length === 0) {
            activeIndex = -1;
            return;
        }

        activeIndex = (index + items.length) % items.length;
        items[activeIndex].classList.add('active');
        items[activeIndex].scrollIntoView({ block: 'nearest' });
    }

    function selectMovie(movie) {
        input.value = movie.title;
        closeList();

        // Przejście do strony ze szczegółami filmu.
        window.location.href = 'movie.php?id=' + encodeURIComponent(movie.id);
    }

    function renderSuggestions(movies) {
        list.replaceChildren();
        activeIndex = -1;

        if (movies.length === 0) {
            const empty = document.createElement('li');
            empty.className = 'suggestion-empty';
            empty.textContent = 'Brak pasujących filmów.';
            list.appendChild(empty);
        }

        movies.forEach(movie => {
            const item = document.createElement('li');
            item.className = 'suggestion-item';
            item.setAttribute('role', 'option');

            let thumb;

            if (movie.poster_url) {
                thumb = document.createElement('img');
                thumb.src = movie.poster_url;
                thumb.alt = '';
                thumb.loading = 'lazy';
            } else {
                thumb = document.createElement('div');
                thumb.textContent = '🎬';
            }

            thumb.className = 'suggestion-thumb';

            const text = document.createElement('div');
            text.className = 'suggestion-text';

            const title = document.createElement('span');
            title.className = 'suggestion-title';
            title.textContent = movie.title;

            const year = document.createElement('span');
            year.className = 'suggestion-year';
            year.textContent = movie.year || 'Brak daty';

            text.append(title, year);
            item.append(thumb, text);

            // mousedown zamiast click, żeby zadziałać przed utratą fokusu.
            item.addEventListener('mousedown', event => {
                event.preventDefault();
                selectMovie(movie);
            });

            list.appendChild(item);
        });

        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    async function fetchSuggestions(query) {
        if (cache.has(query)) {
            renderSuggestions(cache.get(query));
            return;
        }

        // Anulujemy poprzednie, nieaktualne zapytanie.
        controller?.abort();
        controller = new AbortController();

        try {
            const response = await fetch(
                'api/suggest.php?q=' + encodeURIComponent(query),
                { signal: controller.signal }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Błąd podpowiedzi.');
            }

            cache.set(query, data.movies);

            // Wyświetlamy tylko, jeśli wpisany tekst się nie zmienił.
            if (input.value.trim() === query) {
                renderSuggestions(data.movies);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
                closeList();
            }
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);

        const query = input.value.trim();

        if (query.length < MIN_CHARS) {
            controller?.abort();
            closeList();
            return;
        }

        timer = setTimeout(() => fetchSuggestions(query), DEBOUNCE_MS);
    });

    input.addEventListener('keydown', event => {
        if (list.hidden) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive(activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive(activeIndex - 1);
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            list.querySelectorAll('.suggestion-item')[activeIndex]
                .dispatchEvent(new MouseEvent('mousedown', { cancelable: true }));
        } else if (event.key === 'Escape') {
            closeList();
        }
    });

    input.addEventListener('focus', () => {
        const query = input.value.trim();

        if (query.length >= MIN_CHARS && cache.has(query)) {
            renderSuggestions(cache.get(query));
        }
    });

    input.addEventListener('blur', closeList);
})();
