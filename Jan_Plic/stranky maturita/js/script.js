
// =====================================
// NAČÍTÁNÍ PRODUKTŮ Z DATABÁZE
// =====================================

async function loadProducts() {

    try {

        const response = await fetch('php/products.php');

        if (!response.ok) {
            throw new Error('Nepodařilo se načíst produkty.');
        }

        const products = await response.json();

        console.log('Načtené produkty:', products);

    } catch (error) {

        console.error('Chyba:', error);

    }

}

// Načtení produktů po otevření stránky
document.addEventListener('DOMContentLoaded', loadProducts);
