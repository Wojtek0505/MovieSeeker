document.addEventListener('DOMContentLoaded', () => {
    const csrfElement = document.querySelector('#csrf-token');
    const csrfToken = csrfElement?.dataset.token;

    const form = document.querySelector('[data-comment-form]');
    const commentsList = document.querySelector('.comments-list');

    if (form && commentsList) {
        const message = form.querySelector('[data-comment-message]');
        const textarea = form.querySelector('[name="content"]');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const content = textarea.value.trim();

            if (!content || content.length > 1000) {
                message.textContent = 'Komentarz musi mieć od 1 do 1000 znaków.';
                return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            message.textContent = 'Dodawanie komentarza...';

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
                        action: 'add',
                        movie_id: form.dataset.movieId,
                        content: content,
                        csrf_token: csrfToken
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Nie udało się dodać komentarza.');
                }

                const emptyMessage = commentsList.querySelector(':scope > p');

                if (emptyMessage) {
                    emptyMessage.remove();
                }

                const comment = document.createElement('article');
                comment.className = 'comment-card';

                const header = document.createElement('div');
                header.className = 'comment-header';

                const username = document.createElement('strong');
                username.textContent =
                    document.querySelector('.account-username')?.textContent.trim() || 'Ty';

                const time = document.createElement('time');
                time.textContent = new Date().toLocaleString('pl-PL');

                header.append(username, time);

                const text = document.createElement('p');
                text.textContent = content;

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'comment-delete-button';
                deleteButton.textContent = 'Usuń';
                deleteButton.dataset.commentDelete = '';
                deleteButton.dataset.commentId = result.comment_id;
                deleteButton.dataset.endpoint = form.dataset.endpoint;

                header.append(deleteButton);

                comment.append(header, text);
                commentsList.prepend(comment);

                textarea.value = '';
                message.textContent = result.message;

            } catch (error) {
                message.textContent = error.message || 'Wystąpił błąd.';
            } finally {
                submitButton.disabled = false;
            }
        });
    }

    document.addEventListener('click', async (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        const button = target.closest('[data-comment-delete]');

        if (!button) {
            return;
        }

        if (!confirm('Czy na pewno chcesz usunąć ten komentarz?')) {
            return;
        }

        button.disabled = true;

        try {
            if (!csrfToken) {
                throw new Error('Brak tokenu bezpieczeństwa. Odśwież stronę.');
            }

            const response = await fetch(button.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    action: 'delete',
                    comment_id: button.dataset.commentId,
                    movie_id: form?.dataset.movieId ||
                        new URLSearchParams(window.location.search).get('id'),
                    csrf_token: csrfToken
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Nie udało się usunąć komentarza.');
            }

            const comment = button.closest('.comment-card');
            comment.remove();

            if (commentsList && !document.querySelector('.comment-card')) {
                const emptyMessage = document.createElement('p');
                emptyMessage.textContent = 'Nie ma jeszcze komentarzy. Bądź pierwszy!';
                commentsList.append(emptyMessage);
            }

        } catch (error) {
            alert(error.message || 'Wystąpił błąd.');
            button.disabled = false;
        }
    });
});
