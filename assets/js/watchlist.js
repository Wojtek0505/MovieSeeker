document.addEventListener('DOMContentLoaded', () => {
    const csrfElement = document.querySelector('#csrf-token');
    const csrfToken = csrfElement?.dataset.token;

    // Obsługa watchlisty na stronie szczegółów filmu
    const control = document.querySelector('.watchlist-control');

    if (control) {
        const button = control.querySelector('[data-watchlist-button]');
        const message = control.querySelector('[data-watchlist-message]');

        button.addEventListener('click', async () => {
            const action = button.dataset.action;
            const movieId = control.dataset.movieId;

            button.disabled = true;
            message.textContent = 'Zapisywanie...';

            try {
                if (!csrfToken) {
                    throw new Error('Brak tokenu bezpieczeństwa. Odśwież stronę.');
                }

                const response = await fetch(control.dataset.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                        movie_id: movieId,
                        action: action,
                        csrf_token: csrfToken
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Nie udało się zmienić watchlisty.');
                }

                button.textContent = result.in_watchlist
                    ? 'Usuń z watchlisty'
                    : 'Dodaj do watchlisty';

                button.dataset.action = result.in_watchlist ? 'remove' : 'add';

                message.textContent = result.in_watchlist
                    ? 'Film dodano do watchlisty.'
                    : 'Film usunięto z watchlisty.';

            } catch (error) {
                message.textContent = error.message || 'Wystąpił błąd.';
            } finally {
                button.disabled = false;
            }
        });
    }

    // Obsługa usuwania filmów bezpośrednio z watchlisty
    const grid = document.querySelector('#watchlist-grid');
    const watchlistMessage = document.querySelector('#watchlist-message');

    if (!grid) {
        return;
    }

    grid.addEventListener('click', async (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        const button = target.closest('[data-remove-movie]');

        if (!button) {
            return;
        }

        const movieId = button.dataset.removeMovie;
        const item = button.closest('.watchlist-item');

        button.disabled = true;
        watchlistMessage.textContent = 'Usuwanie filmu...';

        try {
            if (!csrfToken) {
                throw new Error('Brak tokenu bezpieczeństwa. Odśwież stronę.');
            }

            const response = await fetch('api/watchlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    movie_id: movieId,
                    action: 'remove',
                    csrf_token: csrfToken
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Nie udało się usunąć filmu.');
            }

            item.remove();
            watchlistMessage.textContent = 'Film usunięto z watchlisty.';

            if (grid.children.length === 0) {
                grid.remove();

                const emptyState = document.createElement('div');
                emptyState.className = 'detail-error';
                emptyState.id = 'watchlist-empty';

                const heading = document.createElement('h2');
                heading.textContent = 'Twoja watchlista jest pusta';

                const paragraph = document.createElement('p');
                paragraph.textContent = 'Przejdź do wyszukiwarki i dodaj filmy, które chcesz obejrzeć.';

                const link = document.createElement('a');
                link.href = 'index.php';
                link.textContent = 'Wróć do wyszukiwarki';

                emptyState.append(heading, paragraph, link);

                document.querySelector('.watchlist-page').append(emptyState);
            }

        } catch (error) {
            watchlistMessage.textContent = error.message || 'Wystąpił błąd.';
            button.disabled = false;
        }
    });
});
