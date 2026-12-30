
async function loadProducts() {

    const container = document.getElementById('seznam-produktu');

    if (!container) return;

    try {

        const response = await fetch('php/products.php');

        if (!response.ok) {
            throw new Error('Chyba při načítání produktů.');
        }

        const products = await response.json();

        if (!Array.isArray(products)) {
            throw new Error('Neplatná data z databáze.');
        }

        container.innerHTML = '';

        if (products.length === 0) {
            container.textContent = 'Zatím nemáme žádné produkty.';
            return;
        }

        products.forEach(product => {

            const card = document.createElement('div');
            card.classList.add('product-card');

            // Fotografie
            const image = document.createElement('img');

            if (product.images && product.images.length > 0) {
                image.src = product.images[0];
                image.alt = product.name;
            } else {
                image.alt = 'Fotografie není k dispozici';
            }

            image.classList.add('product-image');

            // Název
            const name = document.createElement('h3');
            name.textContent = product.name;

            // Popis
            const description = document.createElement('p');
            description.textContent = product.description || '';

            // Cena
            const price = document.createElement('p');
            price.textContent = product.price + ' Kč';

            // Kategorie
            const category = document.createElement('p');
            category.textContent = product.category;

            // Velikosti
            const sizeLabel = document.createElement('label');
            sizeLabel.textContent = 'Dostupné velikosti:';

            const sizeSelect = document.createElement('select');

            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = 'Vyberte velikost';

            sizeSelect.appendChild(defaultOption);

            (product.sizes || []).forEach(size => {

                const option = document.createElement('option');

                option.value = size.id;
                option.textContent =
                    size.name + ' (skladem: ' + size.quantity + ')';

                sizeSelect.appendChild(option);

            });

            // Přidání prvků do karty
            card.append(
                image,
                name,
                description,
                price,
                category,
                sizeLabel,
                sizeSelect
            );

            container.appendChild(card);

        });

    } catch (error) {

        console.error('Chyba:', error);

        container.textContent =
            'Produkty se nepodařilo načíst.';

    }

}

document.addEventListener('DOMContentLoaded', loadProducts);
