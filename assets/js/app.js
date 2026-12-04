const form = document.getElementById('recommendationForm');
const promptInput = document.getElementById('prompt');
const messages = document.getElementById('chatMessages');
const sendButton = document.getElementById('sendButton');
const clearButton = document.getElementById('clearChat');

// Zapamiętujemy początkową wiadomość powitalną.
const welcomeMessage = messages.querySelector('.message.bot-message')?.outerHTML;

// Rozpoznawanie nowej karty przeglądarki.
const SESSION_KEY = 'movieseeker_tab_session';

let sessionReady = Promise.resolve();

try {
    if (!sessionStorage.getItem(SESSION_KEY)) {
        sessionStorage.setItem(SESSION_KEY, 'active');

        // Nowa karta = nowa rozmowa.
        messages.innerHTML = welcomeMessage || '';

        sessionReady = fetch('api/recommend.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: 'reset'
            })
        }).then(response => {
            if (!response.ok) {
                throw new Error('Nie udało się rozpocząć nowej rozmowy.');
            }
        }).catch(error => {
            console.error(error);
        });
    }
} catch (error) {
    console.error('Nie udało się sprawdzić sesji karty:', error);
}

// Dodawanie wiadomości użytkownika.
function addUserMessage(text) {
    const wrapper = document.createElement('div');
    wrapper.className = 'message user-message';

    const bubble = document.createElement('div');
    bubble.className = 'bubble';
    bubble.textContent = text;

    wrapper.appendChild(bubble);
    messages.appendChild(wrapper);
    messages.scrollTop = messages.scrollHeight;
}

// Dodawanie wiadomości asystenta.
function addBotMessage(text) {
    const wrapper = document.createElement('div');
    wrapper.className = 'message bot-message';

    const avatar = document.createElement('div');
    avatar.className = 'message-avatar';
    avatar.textContent = 'M';

    const bubble = document.createElement('div');
    bubble.className = 'bubble';
    bubble.textContent = text;

    wrapper.append(avatar, bubble);
    messages.appendChild(wrapper);

    return bubble;
}

// Wyświetlanie kart filmów.
function renderMovies(movies, bubble) {
    if (!movies || movies.length === 0) {
        const emptyMessage = document.createElement('p');
        emptyMessage.textContent =
            'Nie znalazłem kolejnych pasujących filmów. Spróbuj zmienić opis wyszukiwania.';
        bubble.appendChild(emptyMessage);
        return;
    }

    let grid = bubble.querySelector('.movie-grid');

    if (!grid) {
        grid = document.createElement('div');
        grid.className = 'movie-grid';
        bubble.appendChild(grid);
    }

    movies.forEach(movie => {
        if (grid.querySelector(`[data-movie-id="${movie.id}"]`)) {
            return;
        }

        const card = document.createElement('a');
        card.className = 'movie-card';
        card.href = `movie.php?id=${encodeURIComponent(movie.id)}`;
        card.dataset.movieId = movie.id;

        const poster = document.createElement('div');
        poster.className = 'poster';

        if (movie.poster_url) {
            const img = document.createElement('img');
            img.src = movie.poster_url;
            img.alt = `Plakat filmu ${movie.title}`;
            img.loading = 'lazy';
            poster.appendChild(img);
        } else {
            poster.textContent = '🎬';
        }

        const info = document.createElement('div');
        info.className = 'movie-info';

        const title = document.createElement('h3');
        title.textContent = movie.title;

        const meta = document.createElement('p');
        meta.textContent = `${movie.production_year} · ${movie.genre}`;

        const description = document.createElement('p');
        description.className = 'movie-description';
        description.textContent = movie.description;

        info.append(title, meta, description);
        card.append(poster, info);
        grid.appendChild(card);
    });
}

// Obsługa przycisku kolejnych propozycji.
function attachMoreButton(bubble, button) {
    if (button.dataset.bound === 'true') {
        return;
    }

    button.dataset.bound = 'true';

    button.addEventListener('click', () => {
        loadMoreMovies(bubble, button);
    });
}

function updateMoreButton(bubble, hasMore) {
    let button = bubble.querySelector('.more-movies-button');

    if (!hasMore) {
        button?.remove();
        return;
    }

    if (!button) {
        button = document.createElement('button');
        button.className = 'more-movies-button';
        button.type = 'button';
        button.textContent = 'Pokaż kolejne propozycje';

        bubble.appendChild(button);
    }

    attachMoreButton(bubble, button);
}

// Pobieranie kolejnych filmów.
async function loadMoreMovies(bubble, button) {
    button.disabled = true;
    button.textContent = 'Szukam kolejnych filmów...';

    try {
        const response = await fetch('api/recommend.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: 'more'
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Nie udało się pobrać kolejnych filmów.');
        }

        if (data.movies && data.movies.length > 0) {
            renderMovies(data.movies, bubble);
        } else {
            const message = document.createElement('p');
            message.textContent = data.message;
            bubble.appendChild(message);
        }

        updateMoreButton(bubble, data.has_more);

    } catch (error) {
        button.disabled = false;
        button.textContent = 'Spróbuj ponownie';

        const errorMessage = document.createElement('p');
        errorMessage.textContent = error.message;
        bubble.appendChild(errorMessage);
    }

    messages.scrollTop = messages.scrollHeight;
}

// Przywracanie przycisku z historią odtworzoną przez PHP.
const restoredButtons = [
    ...messages.querySelectorAll('.more-movies-button')
];

// Starsze wyszukiwania nie mogą pobierać kolejnych filmów,
// ponieważ API przechowuje stan tylko ostatniego wyszukiwania.
restoredButtons.forEach((button, index) => {
    if (index !== restoredButtons.length - 1) {
        button.remove();
        return;
    }

    const bubble = button.closest('.bubble');

    if (bubble) {
        attachMoreButton(bubble, button);
    }
});

// Wysyłanie nowego zapytania.
form.addEventListener('submit', async event => {
    event.preventDefault();

    await sessionReady;

    const prompt = promptInput.value.trim();

    if (!prompt) {
        promptInput.focus();
        return;
    }

    addUserMessage(prompt);
    promptInput.value = '';

    // Usuwamy przyciski ze starszych wyszukiwań.
    document.querySelectorAll('.more-movies-button').forEach(button => {
        button.remove();
    });

    sendButton.disabled = true;
    sendButton.querySelector('span').textContent = 'Szukam...';

    const bubble = addBotMessage(
        'Analizuję opis i szukam pasujących filmów...'
    );

    try {
        const response = await fetch('api/recommend.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                prompt: prompt
            })
        });

        const data = await response.json();

        bubble.textContent = data.message || 'Nie udało się uzyskać odpowiedzi.';

        if (data.success && data.understood) {
            renderMovies(data.movies, bubble);
            updateMoreButton(bubble, data.has_more);
        }

    } catch (error) {
        bubble.textContent =
            'Nie udało się połączyć z aplikacją. Sprawdź, czy serwer XAMPP jest uruchomiony.';
    } finally {
        sendButton.disabled = false;
        sendButton.querySelector('span').textContent = 'Znajdź filmy';
        messages.scrollTop = messages.scrollHeight;
    }
});

// Podpowiedzi gotowych zapytań.
document.querySelectorAll('.suggestion').forEach(button => {
    button.addEventListener('click', () => {
        promptInput.value = button.dataset.prompt;
        promptInput.focus();
    });
});

// Ręczne czyszczenie rozmowy.
clearButton.addEventListener('click', async () => {
    clearButton.disabled = true;

    try {
        await sessionReady;

        const response = await fetch('api/recommend.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: 'reset'
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Nie udało się wyczyścić rozmowy.');
        }

        messages.innerHTML = welcomeMessage || '';
        promptInput.value = '';
        promptInput.focus();

    } catch (error) {
        alert(error.message);
    } finally {
        clearButton.disabled = false;
    }
});

// Przewinięcie do końca odtworzonej rozmowy.
messages.scrollTop = messages.scrollHeight;
