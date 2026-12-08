const searchInput = document.querySelector('#collection-search');
const genreFilter = document.querySelector('#genre-filter');
const genreCards = [...document.querySelectorAll('.genre-card')];
const filterToggle = document.querySelector('#filter-toggle');
const filterPanel = document.querySelector('#filter-panel');
const resultsCategory = document.querySelector('#results-category');
const visibleCount = document.querySelector('#visible-count');
const emptyState = document.querySelector('#empty-state');

function updateCollections() {
    const query = searchInput.value.trim().toLocaleLowerCase('id');
    const selectedGenre = genreFilter.value;
    let visibleGenres = 0;

    genreCards.forEach((card) => {
        const matchesGenre = selectedGenre === 'all' || card.dataset.genre === selectedGenre;
        const matchesSearch = card.dataset.search.includes(query);
        const isVisible = matchesGenre && matchesSearch;

        card.hidden = !isVisible;
        visibleGenres += Number(isVisible);
    });

    const selectedOption = genreFilter.options[genreFilter.selectedIndex].text;
    resultsCategory.textContent = selectedGenre === 'all' ? 'Semua koleksi' : selectedOption;
    visibleCount.textContent = `${visibleGenres} genre`;
    emptyState.hidden = visibleGenres > 0;
}

searchInput.addEventListener('input', updateCollections);
genreFilter.addEventListener('change', updateCollections);

filterToggle.addEventListener('click', () => {
    const isExpanded = filterToggle.getAttribute('aria-expanded') === 'true';
    filterToggle.setAttribute('aria-expanded', String(!isExpanded));
    filterPanel.hidden = isExpanded;
});

genreCards.forEach((card) => {
    const button = card.querySelector('.card-toggle');
    const stage = card.querySelector('.book-stage');
    const label = button.getAttribute('aria-label').slice('Buka '.length);

    const arrows = [...card.querySelectorAll('[data-scroll]')];

    function updateRackArrows() {
        const maxScroll = stage.scrollWidth - stage.clientWidth;
        arrows[0].disabled = stage.scrollLeft <= 1;
        arrows[1].disabled = stage.scrollLeft >= maxScroll - 1;
    }

    arrows.forEach((arrow) => {
        arrow.addEventListener('click', () => {
            const book = stage.querySelector('.book-slot');
            const gap = parseFloat(getComputedStyle(stage).columnGap);
            const distance = book.getBoundingClientRect().width + gap;

            stage.scrollBy({
                left: distance * Number(arrow.dataset.scroll),
                behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
            });
        });
    });

    stage.addEventListener('scroll', updateRackArrows);
    new ResizeObserver(updateRackArrows).observe(stage);

    button.addEventListener('click', () => {
        const isOpen = card.classList.toggle('is-open');
        button.setAttribute('aria-expanded', String(isOpen));
        button.setAttribute('aria-label', `${isOpen ? 'Tutup' : 'Buka'} ${label}`);
        stage.inert = !isOpen;
        if (isOpen) updateRackArrows();
    });
});

document.addEventListener('click', (event) => {
    if (!filterPanel.contains(event.target) && !filterToggle.contains(event.target)) {
        filterPanel.hidden = true;
        filterToggle.setAttribute('aria-expanded', 'false');
    }
});

document.addEventListener('keydown', (event) => {
    if (bookDialog.open) return;

    if (event.key === '/' && !['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
        event.preventDefault();
        searchInput.focus();
    }

    if (event.key === 'Escape' && !filterPanel.hidden) {
        filterPanel.hidden = true;
        filterToggle.setAttribute('aria-expanded', 'false');
        filterToggle.focus();
    }
});

const bookDialog = document.querySelector('#book-dialog');
const dialogGenre = document.querySelector('#dialog-book-genre span');
const dialogCover = document.querySelector('#dialog-book-cover');
const dialogTitle = document.querySelector('#dialog-book-title');
const dialogAuthor = document.querySelector('#dialog-book-author');
const dialogRating = document.querySelector('#dialog-book-rating');

const dialogReview = document.querySelector('#dialog-book-review');
const dialogQuote = document.querySelector('#dialog-book-quote');
const dialogQuoteSection = document.querySelector('#dialog-quote-section');

document.querySelectorAll('.book-slot').forEach((book) => {
    book.addEventListener('click', () => {
        const { author, rating, review, quote } = book.dataset;
        dialogGenre.textContent = book.closest('.genre-card').querySelector('h2').textContent;
        dialogCover.replaceChildren(book.querySelector('.book-cover').cloneNode(true));
        dialogTitle.textContent = book.querySelector('.book-caption').textContent;
        dialogAuthor.textContent = author;
        dialogRating.textContent = rating ? `★ ${rating} / 5` : '';
        dialogRating.hidden = !rating;


        dialogReview.textContent = review || 'Belum ada review atau catatan pribadi untuk buku ini.';
        dialogQuote.textContent = quote;
        dialogQuoteSection.hidden = !quote;
        bookDialog.showModal();
    });
});

bookDialog.addEventListener('click', (event) => {
    if (event.target === bookDialog) {
        bookDialog.close();
    }
});
