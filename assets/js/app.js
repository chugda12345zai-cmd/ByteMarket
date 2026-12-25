document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('#productSearch');
    const filterButtons = [...document.querySelectorAll('[data-category]')];
    const sortSelect = document.querySelector('#sortProducts');
    const grid = document.querySelector('#productGrid');
    const emptyState = document.querySelector('#emptyState');
    if (!grid) return;

    let selectedCategory = 'Все комплектующие';
    const cards = [...grid.querySelectorAll('.product-card')];

    function updateCatalog() {
        const query = (search?.value || '').trim().toLocaleLowerCase('ru');
        const visible = cards.filter(card => {
            const matchesName = card.dataset.name.includes(query);
            const matchesCategory = selectedCategory === 'Все комплектующие' || card.dataset.category === selectedCategory;
            card.hidden = !(matchesName && matchesCategory);
            return !card.hidden;
        });

        const sort = sortSelect?.value || 'default';
        visible.sort((a, b) => {
            if (sort === 'asc') return Number(a.dataset.price) - Number(b.dataset.price);
            if (sort === 'desc') return Number(b.dataset.price) - Number(a.dataset.price);
            return cards.indexOf(a) - cards.indexOf(b);
        }).forEach(card => grid.appendChild(card));

        if (emptyState) emptyState.hidden = visible.length !== 0;
    }

    search?.addEventListener('input', updateCatalog);
    sortSelect?.addEventListener('change', updateCatalog);
    filterButtons.forEach(button => button.addEventListener('click', () => {
        selectedCategory = button.dataset.category;
        filterButtons.forEach(item => item.classList.toggle('selected', item === button));
        updateCatalog();
    }));
});
