document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-rating-form]');

    if (!form) {
        return;
    }

    const csrfElement = document.querySelector('#csrf-token');
    const csrfToken = csrfElement?.dataset.token;

    const select = form.querySelector('[name="rating"]');
    const button = form.querySelector('button[type="submit"]');
    const message = form.querySelector('[data-rating-message]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const rating = Number(select.value);

        if (!Number.isInteger(rating) || rating < 1 || rating > 10) {
            message.textContent = 'Wybierz ocenę od 1 do 10.';
            return;
        }

        button.disabled = true;
        message.textContent = 'Zapisywanie oceny...';

        try {
            if (!csrfToken) {
                throw new Error('Brak tokenu bezpieczeństwa. Odśwież stronę.');
            }

            const response = await fetch(form.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    movie_id: form.dataset.movieId,
                    rating: rating,
                    csrf_token: csrfToken
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Nie udało się zapisać oceny.');
            }

            message.textContent = result.message;
            button.textContent = 'Zmień ocenę';

            const summary = document.querySelector('.community-rating-summary');

            if (summary) {
                summary.replaceChildren();

                const average = document.createElement('strong');
                average.textContent = `${Number(result.average_rating).toLocaleString('pl-PL', {
                    minimumFractionDigits: 1,
                    maximumFractionDigits: 1
                })}/10`;

                const count = document.createElement('span');
                count.textContent = `Średnia ocen użytkowników (${result.rating_count})`;

                summary.append(average, count);
            }

        } catch (error) {
            message.textContent = error.message || 'Wystąpił błąd.';
        } finally {
            button.disabled = false;
        }
    });
});
