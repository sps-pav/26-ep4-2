// Vytvoří URL obrázku podle typu oblečení nebo obuvi.
const getProductImage = (category, name) => {
    const text = `${category} ${name}`.toLocaleLowerCase('cs-CZ');
    let imageUrl = 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=700';

    if (text.includes('šaty') || text.includes('satén')) {
        imageUrl = 'https://images.unsplash.com/photo-1566174053879-31528523f8ae?w=700';
    } else if (text.includes('sukně')) {
        imageUrl = 'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?w=700';
    } else if (text.includes('kalhoty')) {
        imageUrl = 'https://images.unsplash.com/photo-1594633312681-425c7b97ccd1?w=700';
    } else if (text.includes('halenka') || text.includes('košile')) {
        imageUrl = 'https://images.unsplash.com/photo-1551163943-3f6a855d1153?w=700';
    } else if (text.includes('sako') || text.includes('kostým')) {
        imageUrl = 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=700';
    } else if (text.includes('oblek')) {
        imageUrl = 'https://images.unsplash.com/photo-1594938298603-c8148c4dae35?w=700';
    } else if (text.includes('obuv') || text.includes('lodičk') || text.includes('sandál')
        || text.includes('balerín') || text.includes('kozačk') || text.includes('mokasín')
        || text.includes('polobot') || text.includes('boty')) {
        imageUrl = 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=700';
    }

    return `<img class="product-card-image" src="${imageUrl}" alt="${name}">`;
};

// Vytvoří URL obrázku podle typu doplňku.
const getAccessoryImage = category => {
    const images = {
        kabelky: 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=700',
        sperky: 'https://images.unsplash.com/photo-1611591437281-460bfbe1220a?w=700',
        hodinky: 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=700',
        kravaty: 'https://images.unsplash.com/photo-1598033129183-c4f50c736f10?w=700',
        motylky: 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=700',
        pasky: 'https://images.unsplash.com/photo-1624222247344-550fb8d8f6c2?w=700'
    };
    return `<img class="product-card-image" src="${images[category] || images.kabelky}" alt="Módní doplněk">`;
};

// Vytvoří e-mailovou doménu pro oddělení dat jednotlivých uživatelů.
const getStorageScope = () => {
    try {
        const user = JSON.parse(localStorage.getItem('eleganceCurrentUser') || 'null');
        return user && user.email
            ? `user:${user.email.toLocaleLowerCase('cs-CZ')}`
            : 'guest';
    } catch {
        return 'guest';
    }
};

// Vytvoří klíč localStorage pro košík, oblíbené nebo objednávky uživatele.
const getScopedStorageKey = baseName => {
    return `${baseName}:${getStorageScope()}`;
};

const migrateLegacyUserData = () => {
    const scope = getStorageScope();
    if (scope === 'guest') return;

    ['eleganceCart', 'eleganceFavorites'].forEach(baseName => {
        const scopedKey = getScopedStorageKey(baseName);
        if (localStorage.getItem(scopedKey) !== null) return;

        const legacyValue = localStorage.getItem(baseName);
        if (legacyValue !== null) {
            localStorage.setItem(scopedKey, legacyValue);
            localStorage.removeItem(baseName);
        }
    });
};

// Načte košík z localStorage, pokud uživatel něco vložil dříve.
const getCart = () => {
    try {
        migrateLegacyUserData();
        return JSON.parse(localStorage.getItem(getScopedStorageKey('eleganceCart')) || '[]');
    } catch {
        return [];
    }
};

const saveCart = cart => {
    localStorage.setItem(getScopedStorageKey('eleganceCart'), JSON.stringify(cart));
};

const getOrders = () => {
    try {
        migrateLegacyUserData();
        return JSON.parse(localStorage.getItem(getScopedStorageKey('eleganceOrders')) || '[]');
    } catch {
        return [];
    }
};

const saveOrders = orders => {
    localStorage.setItem(getScopedStorageKey('eleganceOrders'), JSON.stringify(orders));
};

const getFavorites = () => {
    try {
        migrateLegacyUserData();
        return JSON.parse(localStorage.getItem(getScopedStorageKey('eleganceFavorites')) || '[]');
    } catch {
        return [];
    }
};

const saveFavorites = favorites => {
    localStorage.setItem(getScopedStorageKey('eleganceFavorites'), JSON.stringify(favorites));
};

const updateFavoritesCount = () => {
    const count = getFavorites().length;
    document.querySelectorAll('.favorites-count').forEach(element => {
        element.textContent = count;
    });
};

const toggleFavorite = product => {
    const favorites = getFavorites();
    const existingIndex = favorites.findIndex(item => item.id === product.id);

    if (existingIndex >= 0) {
        favorites.splice(existingIndex, 1);
    } else {
        favorites.push(product);
    }

    saveFavorites(favorites);
    updateFavoritesCount();
};

const updateCartCount = () => {
    const count = getCart().reduce((total, item) => total + item.quantity, 0);
    document.querySelectorAll('.cart-count').forEach(element => {
        element.textContent = count;
    });
};

// Přidá produkt do košíku nebo zvýší počet stejného produktu.
const addToCart = (name, price, category) => {
    const cart = getCart();
    const existing = cart.find(item => item.name === name);
    if (existing) {
        existing.quantity += 1;
    } else {
        cart.push({
            id: `${category}-${name}`.toLocaleLowerCase('cs-CZ'),
            name,
            price,
            category,
            quantity: 1
        });
    }
    saveCart(cart);
    updateCartCount();
};

const getUsers = () => {
    try {
        return JSON.parse(localStorage.getItem('eleganceUsers') || '[]');
    } catch {
        return [];
    }
};

const getCurrentUser = () => {
    try {
        return JSON.parse(localStorage.getItem('eleganceCurrentUser') || 'null');
    } catch {
        return null;
    }
};

const hashPassword = async password => {
    if (window.crypto && window.crypto.subtle) {
        const data = new TextEncoder().encode(password);
        const hash = await window.crypto.subtle.digest('SHA-256', data);
        return Array.from(new Uint8Array(hash))
            .map(byte => byte.toString(16).padStart(2, '0'))
            .join('');
    }

    let hash1 = 0x811c9dc5;
    let hash2 = 0x9e3779b9;
    for (let index = 0; index < password.length; index++) {
        const code = password.charCodeAt(index);
        hash1 = Math.imul(hash1 ^ code, 16777619);
        hash2 = Math.imul(hash2 ^ code, 1597334677);
    }
    return `${(hash1 >>> 0).toString(16)}-${(hash2 >>> 0).toString(16)}`;
};

const updateAccountLink = () => {
    const user = getCurrentUser();
    document.querySelectorAll('.account-link').forEach(link => {
        link.textContent = user ? `Účet: ${user.name}` : 'Účet';
    });
};

// Převádí speciální znaky, aby vstup nebyl vložen jako HTML kód.
const escapeHtml = value => String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

document.addEventListener('DOMContentLoaded', () => {
    // Aktualizuje počty košíku a oblíbených po načtení stránky.
    updateCartCount();
    updateFavoritesCount();
    updateAccountLink();

    const ensureActionsOnProductCards = () => {
        document.querySelectorAll('.product-card').forEach(card => {
            const title = card.querySelector('h3');
            const priceElement = card.querySelector('strong');
            if (!title || !priceElement) return;

            const priceMatch = priceElement.textContent.match(/([\d\s]+)/);
            const price = priceMatch
                ? Number(priceMatch[1].replace(/\s/g, ''))
                : 0;
            const categoryElement = card.querySelector('.product-card-meta');
            const category = categoryElement
                ? categoryElement.textContent.trim()
                : 'Produkty';
            const productId = `${category}-${title.textContent.trim()}`
                .toLocaleLowerCase('cs-CZ');

            if (!card.querySelector('.favorite-button')) {
                const favoriteButton = document.createElement('button');
                favoriteButton.type = 'button';
                favoriteButton.className = 'favorite-button';
                favoriteButton.dataset.favoriteId = productId;
                favoriteButton.dataset.favoriteName = title.textContent.trim();
                favoriteButton.dataset.favoritePrice = String(price);
                favoriteButton.dataset.favoriteCategory = category;
                favoriteButton.setAttribute('aria-label', 'Přidat do oblíbených');

                const isFavorite = getFavorites().some(item => item.id === productId);
                favoriteButton.textContent = isFavorite ? '♥' : '♡';
                favoriteButton.classList.toggle('active', isFavorite);
                favoriteButton.title = isFavorite
                    ? 'Odebrat z oblíbených'
                    : 'Přidat do oblíbených';

                card.insertBefore(favoriteButton, card.firstChild);
            }

            if (card.querySelector('.cart-add-button')) return;

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'cart-add-button';
            button.dataset.cartName = title.textContent.trim();
            button.dataset.cartPrice = String(price);
            button.dataset.cartCategory = category;
            button.textContent = 'Přidat do košíku';

            const content = card.querySelector('.product-card-content') || card;
            content.appendChild(button);
        });
    };

    ensureActionsOnProductCards();
    const productCardObserver = new MutationObserver(ensureActionsOnProductCards);
    productCardObserver.observe(document.body, { childList: true, subtree: true });

    document.addEventListener('click', event => {
        const button = event.target.closest('.cart-add-button');
        if (button) {
            addToCart(
                button.dataset.cartName,
                Number(button.dataset.cartPrice),
                button.dataset.cartCategory
            );
            button.textContent = 'Přidáno';
            button.disabled = true;
            window.setTimeout(() => {
                button.textContent = 'Přidat do košíku';
                button.disabled = false;
            }, 1000);
            return;
        }

        const favoriteButton = event.target.closest('.favorite-button');
        if (!favoriteButton) return;

        const product = {
            id: favoriteButton.dataset.favoriteId,
            name: favoriteButton.dataset.favoriteName,
            price: Number(favoriteButton.dataset.favoritePrice),
            category: favoriteButton.dataset.favoriteCategory
        };
        toggleFavorite(product);

        const isFavorite = getFavorites().some(item => item.id === product.id);
        favoriteButton.textContent = isFavorite ? '♥' : '♡';
        favoriteButton.classList.toggle('active', isFavorite);
        favoriteButton.title = isFavorite
            ? 'Odebrat z oblíbených'
            : 'Přidat do oblíbených';
    });
    const categoryButtons = document.querySelectorAll('.accessory-filters [data-category].filter-button');
    const colorButtons = document.querySelectorAll('.accessory-filters [data-color].filter-button');
    const accessoryCards = document.querySelectorAll('.accessories-category[data-category][data-colors]');

    if (categoryButtons.length && colorButtons.length && accessoryCards.length) {
        const params = new URLSearchParams(window.location.search);
        let selectedCategory = params.get('category') || 'all';
        let selectedColor = params.get('color') || 'all';

        const setActiveButton = (buttons, attribute, value) => {
            buttons.forEach(button => {
                button.classList.toggle('active', button.getAttribute(attribute) === value);
            });
        };

        const applyFilters = () => {
            let visibleCount = 0;

            accessoryCards.forEach(card => {
                const matchesCategory = selectedCategory === 'all'
                    || card.dataset.category === selectedCategory;

                const cardColors = card.dataset.colors.split(' ');
                const matchesColor = selectedColor === 'all'
                    || cardColors.includes(selectedColor);

                const isVisible = matchesCategory && matchesColor;
                card.classList.toggle('hidden', !isVisible);

                if (isVisible) {
                    visibleCount++;
                }

            });

            setActiveButton(categoryButtons, 'data-category', selectedCategory);
            setActiveButton(colorButtons, 'data-color', selectedColor);

            let visibleProductCount = 0;
            document.querySelectorAll('.accessory-product-card').forEach(card => {
                const matchesCategory = selectedCategory === 'all'
                    || card.dataset.category === selectedCategory;
                const matchesColor = selectedColor === 'all'
                    || card.dataset.color === selectedColor;
                const isVisible = matchesCategory && matchesColor;
                card.classList.toggle('hidden', !isVisible);
                if (isVisible) {
                    visibleProductCount++;
                }
            });

            const result = document.getElementById('filter-result');
            if (result) {
                const hasProducts = document.querySelectorAll('.accessory-product-card').length > 0;
                const count = hasProducts ? visibleProductCount : visibleCount;
                const oneLabel = hasProducts ? 'Nalezen 1 produkt' : 'Nalezena 1 kolekce';
                const manyLabel = hasProducts ? `Nalezeno ${count} produktů` : `Nalezeno ${count} kolekcí`;
                result.textContent = count === 1 ? oneLabel : manyLabel;
            }

            const newParams = new URLSearchParams();
            if (selectedCategory !== 'all') {
                newParams.set('category', selectedCategory);
            }
            if (selectedColor !== 'all') {
                newParams.set('color', selectedColor);
            }

            const query = newParams.toString();
            window.history.replaceState(null, '', `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`);
        };

        categoryButtons.forEach(button => {
            button.addEventListener('click', () => {
                selectedCategory = button.dataset.category;
                applyFilters();
            });
        });

        colorButtons.forEach(button => {
            button.addEventListener('click', () => {
                selectedColor = button.dataset.color;
                applyFilters();
            });
        });

        applyFilters();
    }

    const productContainer = document.getElementById('seznam-produktu');
    if (productContainer) {
        fetch('php/products.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Nepodařilo se načíst produkty');
                }
                return response.json();
            })
            .then(products => {
                if (!Array.isArray(products) || products.length === 0) {
                    productContainer.innerHTML = '<p>Produkty zatím nejsou dostupné.</p>';
                    return;
                }

                productContainer.innerHTML = products.map(product => `
                    <article class="product-card">
                        ${getProductImage(product.category || '', product.name)}
                        <div class="product-card-content">
                            <h3>${product.name}</h3>
                            <p>${product.description || ''}</p>
                            <strong>${Number(product.price).toLocaleString('cs-CZ')} Kč</strong>
                            <button type="button" class="cart-add-button"
                                data-cart-name="${escapeHtml(product.name)}"
                                data-cart-price="${Number(product.price)}"
                                data-cart-category="${escapeHtml(product.category || 'Produkty')}">
                                Přidat do košíku
                            </button>
                        </div>
                    </article>
                `).join('');
            })
            .catch(() => {
                productContainer.innerHTML = '<p>Produkty se nepodařilo načíst.</p>';
            });
    }

    const accessoryProductContainer = document.getElementById('seznam-doplnku');
    if (accessoryProductContainer) {
        const accessories = [
            ['Černá kabelka 1', 'Elegantní černá kabelka pro slavnostní večery.', 1490, 'kabelky', 'cerna'],
            ['Bílá kabelka 2', 'Světlá kabelka s jemným elegantním provedením.', 1590, 'kabelky', 'bila'],
            ['Modrá kabelka 3', 'Stylová kabelka výrazné modré barvy.', 1690, 'kabelky', 'modra'],
            ['Zlaté náušnice 1', 'Nadčasové zlaté náušnice pro společenské příležitosti.', 790, 'sperky', 'zlata'],
            ['Stříbrný náramek 2', 'Elegantní stříbrný náramek s decentním leskem.', 890, 'sperky', 'stribrna'],
            ['Bílé perlové náušnice 3', 'Perlové náušnice vhodné k plesovým šatům.', 990, 'sperky', 'bila'],
            ['Černé hodinky 1', 'Pánské hodinky s černým ciferníkem.', 2490, 'hodinky', 'cerna'],
            ['Stříbrné hodinky 2', 'Klasické stříbrné hodinky pro společenské události.', 2790, 'hodinky', 'stribrna'],
            ['Modré hodinky 3', 'Moderní hodinky s modrým ciferníkem.', 2690, 'hodinky', 'modra'],
            ['Černá kravata 1', 'Elegantní černá kravata pro formální příležitosti.', 590, 'kravaty', 'cerna'],
            ['Modrá kravata 2', 'Sytě modrá kravata vhodná k šedému i tmavému obleku.', 690, 'kravaty', 'modra'],
            ['Bílá kravata 3', 'Bílá společenská kravata pro výjimečné události.', 720, 'kravaty', 'bila'],
            ['Černý motýlek 1', 'Klasický černý motýlek ke společenskému obleku.', 490, 'motylky', 'cerna'],
            ['Modrý motýlek 2', 'Modrý motýlek s jemnou elegantní strukturou.', 590, 'motylky', 'modra'],
            ['Bílý motýlek 3', 'Svatební bílý motýlek pro slavnostní příležitost.', 590, 'motylky', 'bila'],
            ['Černý pás 1', 'Černý kožený pásek s moderní přezkou.', 890, 'pasky', 'cerna'],
            ['Hnědý pás 2', 'Hnědý kožený pásek vhodný ke společenskému oblečení.', 990, 'pasky', 'hneda'],
            ['Bílý pás 3', 'Světlý pásek s minimalistickým designem.', 790, 'pasky', 'bila']
        ];

        const accessoryLabels = {
            kabelky: 'Kabelky',
            sperky: 'Šperky',
            hodinky: 'Hodinky',
            kravaty: 'Kravaty',
            motylky: 'Motýlky',
            pasky: 'Pásky'
        };

        const colorLabels = {
            cerna: 'Černá',
            bila: 'Bílá',
            modra: 'Modrá',
            hneda: 'Hnědá',
            zlata: 'Zlatá',
            stribrna: 'Stříbrná'
        };

        accessoryProductContainer.innerHTML = accessories.map(product => {
            const [name, description, price, category, color] = product;
            const categoryLabel = accessoryLabels[category];
            const colorLabel = colorLabels[color];

            return `
                <article class="product-card accessory-product-card"
                    data-category="${category}"
                    data-color="${color}">
                    <div class="product-card-content">
                        <p class="product-card-meta">${categoryLabel} • ${colorLabel}</p>
                        <h3>${name}</h3>
                        <p>${description}</p>
                        <strong>${price.toLocaleString('cs-CZ')} Kč</strong>
                        <button type="button" class="cart-add-button" data-cart-name="${escapeHtml(name)}" data-cart-price="${price}" data-cart-category="${escapeHtml(category)}">Přidat do košíku</button>
                    </div>
                </article>
            `;
        }).join('');

        const params = new URLSearchParams(window.location.search);
        const selectedCategory = params.get('category') || 'all';
        const selectedColor = params.get('color') || 'all';

        accessoryProductContainer.querySelectorAll('.accessory-product-card').forEach(card => {
            const matchesCategory = selectedCategory === 'all'
                || card.dataset.category === selectedCategory;
            const matchesColor = selectedColor === 'all'
                || card.dataset.color === selectedColor;
            card.classList.toggle('hidden', !(matchesCategory && matchesColor));
        });

        const visibleProductCount = Array.from(
            accessoryProductContainer.querySelectorAll('.accessory-product-card')
        ).filter(card => !card.classList.contains('hidden')).length;

        const filterResult = document.getElementById('filter-result');
        if (filterResult) {
            filterResult.textContent = visibleProductCount === 1
                ? 'Nalezen 1 produkt'
                : `Nalezeno ${visibleProductCount} produktů`;
        }
    }

    const womenProductContainer = document.getElementById('seznam-damske-mody');
    if (womenProductContainer) {
        const womenProducts = [
            ['Vínové společenské šaty', 'Šaty s elegantním střihem pro ples i svatbu.', 2490, 'Šaty'],
            ['Černé večerní šaty', 'Nadčasové šaty s decentním společenským designem.', 2190, 'Šaty'],
            ['Zlatohnědé saténové šaty', 'Lesklé saténové šaty pro výjimečné večery.', 2790, 'Šaty'],
            ['Midi sukně s vysokým pasem', 'Dámská sukně vhodná k halence i saku.', 1290, 'Sukně'],
            ['Černá plisovaná sukně', 'Elegantní sukně s lehkým pohybem látky.', 1390, 'Sukně'],
            ['Červené kalhoty na míru', 'Výrazné kalhoty s moderním střihem.', 1490, 'Kalhoty'],
            ['Černé společenské kalhoty', 'Úzký střih vhodný k košili i saku.', 1590, 'Kalhoty'],
            ['Bílá společenská halenka', 'Dámská halenka z lehké tkaniny.', 990, 'Košile a halenky'],
            ['Šifonová halenka', 'Elegantní halenka do společnosti i do kanceláře.', 1090, 'Košile a halenky'],
            ['Vínové dámské sako', 'Stylové sako doplněné o tenký rovný střih.', 1890, 'Saka a kostýmy'],
            ['Černý dámský kostým', 'Jednoduchý kostým pro slavnostní i pracovní příležitosti.', 2290, 'Saka a kostýmy'],
            ['Černé společenské lodičky', 'Klasické lodičky s pohodlným podpatkem.', 1790, 'Společenská obuv'],
            ['Béžové sandály na podpatku', 'Dámské společenské sandály pro ples i svatbu.', 1590, 'Společenská obuv'],
            ['Černé baleríny', 'Pohodlné dámské baleríny s elegantním zakončením.', 990, 'Společenská obuv'],
            ['Černé kozačky na podpatku', 'Dámské kozačky vhodné na společenské události.', 1990, 'Společenská obuv']
        ];

        womenProductContainer.innerHTML = womenProducts.map(([name, description, price, category]) => `
            <article class="product-card clothing-product-card" data-category="${category}" data-price="${price}">
                ${getProductImage(category, name)}
                <div class="product-card-content">
                    <p class="product-card-meta">${category}</p>
                    <h3>${name}</h3>
                    <p>${description}</p>
                    <strong>${price.toLocaleString('cs-CZ')} Kč</strong>
                    <button type="button" class="cart-add-button" data-cart-name="${escapeHtml(name)}" data-cart-price="${price}" data-cart-category="${escapeHtml(category)}">Přidat do košíku</button>
                </div>
            </article>
        `).join('');

        const womenButtons = document.querySelectorAll('[data-women-category]');
        const womenPriceButtons = document.querySelectorAll('[data-women-price]');
        let selectedWomenCategory = 'all';
        let selectedWomenPrice = 'all';

        const applyWomenFilters = () => {
            let visibleCount = 0;

            womenProductContainer.querySelectorAll('.clothing-product-card').forEach(card => {
                const price = Number(card.dataset.price);
                const matchesCategory = selectedWomenCategory === 'all'
                    || card.dataset.category === selectedWomenCategory;
                const matchesPrice = selectedWomenPrice === 'all'
                    || (selectedWomenPrice === 'low' && price < 1500)
                    || (selectedWomenPrice === 'medium' && price >= 1500 && price <= 2500)
                    || (selectedWomenPrice === 'high' && price > 2500);
                const isVisible = matchesCategory && matchesPrice;

                card.classList.toggle('hidden', !isVisible);
                if (isVisible) visibleCount++;
            });

            womenButtons.forEach(item =>
                item.classList.toggle('active', item.dataset.womenCategory === selectedWomenCategory)
            );
            womenPriceButtons.forEach(item =>
                item.classList.toggle('active', item.dataset.womenPrice === selectedWomenPrice)
            );

            const result = document.getElementById('women-filter-result');
            if (result) {
                result.textContent = visibleCount === 1
                    ? 'Nalezen 1 produkt'
                    : `Nalezeno ${visibleCount} produktů`;
            }
        };

        womenButtons.forEach(button => {
            button.addEventListener('click', () => {
                selectedWomenCategory = button.dataset.womenCategory;
                applyWomenFilters();
            });
        });

        womenPriceButtons.forEach(button => {
            button.addEventListener('click', () => {
                selectedWomenPrice = button.dataset.womenPrice;
                applyWomenFilters();
            });
        });

        const womenCategory = new URLSearchParams(window.location.search).get('category');
        if (womenCategory) {
            const matchingButton = Array.from(womenButtons)
                .find(button => button.dataset.womenCategory === womenCategory);
            if (matchingButton) {
                selectedWomenCategory = matchingButton.dataset.womenCategory;
            }
        }
        applyWomenFilters();
    }

    const menProductContainer = document.getElementById('seznam-panske-mody');
    if (menProductContainer) {
        const menProducts = [
            ['Tmavě modrý společenský oblek', 'Dvoudílný oblek pro svatbu i formální událost.', 4990, 'Obleky'],
            ['Černý večerní oblek', 'Elegantní oblek s moderními úzkými kalhotami.', 5290, 'Obleky'],
            ['Šedý pánský oblek', 'Klasický středně šedý oblek pro společenské příležitosti.', 4690, 'Obleky'],
            ['Bílá společenská košile', 'Košile s klasickým límcem a pravými knoflíčky.', 1290, 'Košile'],
            ['Modrá lněná košile', 'Lepší varianta košile pro večerní i svatební styl.', 1190, 'Košile'],
            ['Černá společenská košile', 'Černá košile vhodná k obleku i k saku.', 1390, 'Košile'],
            ['Černé společenské kalhoty', 'Hladké kalhoty s rovnými nohavicemi.', 1890, 'Kalhoty'],
            ['Šedé pánské kalhoty', 'Univerzální kalhoty ke košili i svetru.', 1790, 'Kalhoty'],
            ['Tmavě modré sako', 'Moderní sako vhodné k kalhotám i džínům.', 2990, 'Saka'],
            ['Šedé společenské sako', 'Elegantní sako pro svatby a slavnostní večery.', 3190, 'Saka'],
            ['Černé polobotky', 'Pánská společenská obuv z eko kůže.', 1890, 'Společenská obuv'],
            ['Hnědé mokasíny', 'Pohodlná obuv pro elegantní lehčí vzhled.', 1690, 'Společenská obuv'],
            ['Černé společenské boty', 'Pánské elegantní boty ke společenskému obleku.', 2490, 'Společenská obuv']
        ];

        menProductContainer.innerHTML = menProducts.map(([name, description, price, category]) => `
            <article class="product-card clothing-product-card" data-category="${category}">
                ${getProductImage(category, name)}
                <div class="product-card-content">
                    <p class="product-card-meta">${category}</p>
                    <h3>${name}</h3>
                    <p>${description}</p>
                    <strong>${price.toLocaleString('cs-CZ')} Kč</strong>
                    <button type="button" class="cart-add-button" data-cart-name="${escapeHtml(name)}" data-cart-price="${price}" data-cart-category="${escapeHtml(category)}">Přidat do košíku</button>
                </div>
            </article>
        `).join('');

        const menButtons = document.querySelectorAll('[data-men-category]');
        menButtons.forEach(button => {
            button.addEventListener('click', () => {
                const selectedCategory = button.dataset.menCategory;
                let visibleCount = 0;

                menButtons.forEach(item => item.classList.toggle('active', item === button));
                menProductContainer.querySelectorAll('.clothing-product-card').forEach(card => {
                    const isVisible = selectedCategory === 'all' || card.dataset.category === selectedCategory;
                    card.classList.toggle('hidden', !isVisible);
                    if (isVisible) visibleCount++;
                });

                const result = document.getElementById('men-filter-result');
                if (result) {
                    result.textContent = visibleCount === 1
                        ? 'Nalezen 1 produkt'
                        : `Nalezeno ${visibleCount} produktů`;
                }
            });
        });

        const menCategory = new URLSearchParams(window.location.search).get('category');
        if (menCategory) {
            const matchingButton = Array.from(menButtons)
                .find(button => button.dataset.menCategory === menCategory);
            if (matchingButton) matchingButton.click();
        } else {
            document.getElementById('men-filter-result').textContent =
                `Nalezeno ${menProducts.length} produktů`;
        }
    }

    const womenCategoryContainer = document.getElementById('seznam-damske-kategorie');
    if (womenCategoryContainer) {
        const womenProducts = [
            ['Vínové společenské šaty', 'Šaty s elegantním střihem pro ples i svatbu.', 2490, 'Šaty'],
            ['Černé večerní šaty', 'Nadčasové šaty s decentním společenským designem.', 2190, 'Šaty'],
            ['Zlatohnědé saténové šaty', 'Lesklé saténové šaty pro výjimečné večery.', 2790, 'Šaty'],
            ['Midi sukně s vysokým pasem', 'Dámská sukně vhodná k halence i saku.', 1290, 'Sukně'],
            ['Černá plisovaná sukně', 'Elegantní sukně s lehkým pohybem látky.', 1390, 'Sukně'],
            ['Červené kalhoty na míru', 'Výrazné kalhoty s moderním střihem.', 1490, 'Kalhoty'],
            ['Černé společenské kalhoty', 'Úzký střih vhodný k košili i saku.', 1590, 'Kalhoty'],
            ['Bílá společenská halenka', 'Dámská halenka z lehké tkaniny.', 990, 'Košile a halenky'],
            ['Šifonová halenka', 'Elegantní halenka do společnosti i do kanceláře.', 1090, 'Košile a halenky'],
            ['Vínové dámské sako', 'Stylové sako doplněné o tenký rovný střih.', 1890, 'Saka a kostýmy'],
            ['Černý dámský kostým', 'Jednoduchý kostým pro slavnostní i pracovní příležitosti.', 2290, 'Saka a kostýmy'],
            ['Černé společenské lodičky', 'Klasické lodičky s pohodlným podpatkem.', 1790, 'Společenská obuv'],
            ['Béžové sandály na podpatku', 'Dámské společenské sandály pro ples i svatbu.', 1590, 'Společenská obuv'],
            ['Černé baleríny', 'Pohodlné dámské baleríny s elegantním zakončením.', 990, 'Společenská obuv'],
            ['Černé kozačky na podpatku', 'Dámské kozačky vhodné na společenské události.', 1990, 'Společenská obuv']
        ];

        womenCategoryContainer.innerHTML = womenProducts.map(([name, description, price, category]) => `
            <article class="product-card clothing-product-card" data-category="${category}" data-price="${price}">
                ${getProductImage(category, name)}
                <div class="product-card-content">
                    <p class="product-card-meta">${category}</p>
                    <h3>${name}</h3>
                    <p>${description}</p>
                    <strong>${price.toLocaleString('cs-CZ')} Kč</strong>
                    <button type="button" class="cart-add-button" data-cart-name="${escapeHtml(name)}" data-cart-price="${price}" data-cart-category="${escapeHtml(category)}">Přidat do košíku</button>
                </div>
            </article>
        `).join('');

        let selectedCategory = new URLSearchParams(window.location.search).get('category') || 'all';
        let selectedPrice = 'all';
        const categoryButtons = document.querySelectorAll('[data-women-category]');
        const priceButtons = document.querySelectorAll('[data-women-price]');

        const applyFilters = () => {
            let visibleCount = 0;
            womenCategoryContainer.querySelectorAll('.clothing-product-card').forEach(card => {
                const price = Number(card.dataset.price);
                const matchesCategory = selectedCategory === 'all'
                    || card.dataset.category === selectedCategory;
                const matchesPrice = selectedPrice === 'all'
                    || (selectedPrice === 'low' && price < 1500)
                    || (selectedPrice === 'medium' && price >= 1500 && price <= 2500)
                    || (selectedPrice === 'high' && price > 2500);
                const visible = matchesCategory && matchesPrice;
                card.classList.toggle('hidden', !visible);
                if (visible) visibleCount++;
            });

            categoryButtons.forEach(button =>
                button.classList.toggle('active', button.dataset.womenCategory === selectedCategory)
            );
            priceButtons.forEach(button =>
                button.classList.toggle('active', button.dataset.womenPrice === selectedPrice)
            );

            document.getElementById('women-filter-result').textContent =
                visibleCount === 1 ? 'Nalezen 1 produkt' : `Nalezeno ${visibleCount} produktů`;
            document.getElementById('product-title').textContent =
                selectedCategory === 'all' ? 'Celá dámská nabídka' : selectedCategory;
            document.getElementById('category-title').textContent =
                selectedCategory === 'all' ? 'Dámská kolekce' : selectedCategory;
        };

        categoryButtons.forEach(button => button.addEventListener('click', () => {
            selectedCategory = button.dataset.womenCategory;
            applyFilters();
        }));
        priceButtons.forEach(button => button.addEventListener('click', () => {
            selectedPrice = button.dataset.womenPrice;
            applyFilters();
        }));
        applyFilters();
    }

    const accessoryCategoryContainer = document.getElementById('seznam-kategorie-doplnku');
    if (accessoryCategoryContainer) {
        const accessories = [
            ['Černá kabelka 1', 'Elegantní černá kabelka pro slavnostní večery.', 1490, 'kabelky', 'cerna'],
            ['Bílá kabelka 2', 'Světlá kabelka s jemným elegantním provedením.', 1590, 'kabelky', 'bila'],
            ['Modrá kabelka 3', 'Stylová kabelka výrazné modré barvy.', 1690, 'kabelky', 'modra'],
            ['Zlaté náušnice 1', 'Nadčasové zlaté náušnice pro společenské příležitosti.', 790, 'sperky', 'zlata'],
            ['Stříbrný náramek 2', 'Elegantní stříbrný náramek s decentním leskem.', 890, 'sperky', 'stribrna'],
            ['Bílé perlové náušnice 3', 'Perlové náušnice vhodné k plesovým šatům.', 990, 'sperky', 'bila'],
            ['Černé hodinky 1', 'Pánské hodinky s černým ciferníkem.', 2490, 'hodinky', 'cerna'],
            ['Stříbrné hodinky 2', 'Klasické stříbrné hodinky pro společenské události.', 2790, 'hodinky', 'stribrna'],
            ['Modré hodinky 3', 'Moderní hodinky s modrým ciferníkem.', 2690, 'hodinky', 'modra'],
            ['Černá kravata 1', 'Elegantní černá kravata pro formální příležitosti.', 590, 'kravaty', 'cerna'],
            ['Modrá kravata 2', 'Sytě modrá kravata vhodná k šedému i tmavému obleku.', 690, 'kravaty', 'modra'],
            ['Bílá kravata 3', 'Bílá společenská kravata pro výjimečné události.', 720, 'kravaty', 'bila'],
            ['Černý motýlek 1', 'Klasický černý motýlek ke společenskému obleku.', 490, 'motylky', 'cerna'],
            ['Modrý motýlek 2', 'Modrý motýlek s jemnou elegantní strukturou.', 590, 'motylky', 'modra'],
            ['Bílý motýlek 3', 'Svatební bílý motýlek pro slavnostní příležitost.', 590, 'motylky', 'bila'],
            ['Černý pás 1', 'Černý kožený pásek s moderní přezkou.', 890, 'pasky', 'cerna'],
            ['Hnědý pás 2', 'Hnědý kožený pásek vhodný ke společenskému oblečení.', 990, 'pasky', 'hneda'],
            ['Bílý pás 3', 'Světlý pásek s minimalistickým designem.', 790, 'pasky', 'bila']
        ];

        const accessoryLabels = {
            kabelky: 'Kabelky',
            sperky: 'Šperky',
            hodinky: 'Hodinky',
            kravaty: 'Kravaty',
            motylky: 'Motýlky',
            pasky: 'Pásky'
        };
        const colorLabels = {
            cerna: 'Černá',
            bila: 'Bílá',
            modra: 'Modrá',
            hneda: 'Hnědá',
            zlata: 'Zlatá',
            stribrna: 'Stříbrná'
        };

        accessoryCategoryContainer.innerHTML = accessories.map(([name, description, price, category, color]) => `
            <article class="product-card accessory-category-card"
                data-category="${category}" data-color="${color}">
                ${getAccessoryImage(category)}
                <div class="product-card-content">
                    <p class="product-card-meta">${accessoryLabels[category]} • ${colorLabels[color]}</p>
                    <h3>${name}</h3>
                    <p>${description}</p>
                    <strong>${price.toLocaleString('cs-CZ')} Kč</strong>
                    <button type="button" class="cart-add-button" data-cart-name="${escapeHtml(name)}" data-cart-price="${price}" data-cart-category="${escapeHtml(category)}">Přidat do košíku</button>
                </div>
            </article>
        `).join('');

        let selectedCategory = new URLSearchParams(window.location.search).get('category') || 'all';
        let selectedColor = 'all';
        const categoryButtons = document.querySelectorAll('[data-accessory-category]');
        const colorButtons = document.querySelectorAll('[data-accessory-color]');

        const applyFilters = () => {
            let visibleCount = 0;
            accessoryCategoryContainer.querySelectorAll('.accessory-category-card').forEach(card => {
                const matchesCategory = selectedCategory === 'all'
                    || card.dataset.category === selectedCategory;
                const matchesColor = selectedColor === 'all'
                    || card.dataset.color === selectedColor;
                const visible = matchesCategory && matchesColor;
                card.classList.toggle('hidden', !visible);
                if (visible) visibleCount++;
            });

            categoryButtons.forEach(button =>
                button.classList.toggle('active', button.dataset.accessoryCategory === selectedCategory)
            );
            colorButtons.forEach(button =>
                button.classList.toggle('active', button.dataset.accessoryColor === selectedColor)
            );
            document.getElementById('accessory-filter-result').textContent =
                visibleCount === 1 ? 'Nalezen 1 produkt' : `Nalezeno ${visibleCount} produktů`;
            document.getElementById('product-title').textContent =
                selectedCategory === 'all' ? 'Celá nabídka doplňků' : accessoryLabels[selectedCategory];
            document.getElementById('category-title').textContent =
                selectedCategory === 'all' ? 'Doplňky' : accessoryLabels[selectedCategory];
        };

        categoryButtons.forEach(button => button.addEventListener('click', () => {
            selectedCategory = button.dataset.accessoryCategory;
            applyFilters();
        }));
        colorButtons.forEach(button => button.addEventListener('click', () => {
            selectedColor = button.dataset.accessoryColor;
            applyFilters();
        }));
        applyFilters();
    }

    const menCategoryContainer = document.getElementById('seznam-panske-kategorie');
    if (menCategoryContainer) {
        const menProducts = [
            ['Tmavě modrý společenský oblek', 'Dvoudílný oblek pro svatbu i formální událost.', 4990, 'Obleky'],
            ['Černý večerní oblek', 'Elegantní oblek s moderními úzkými kalhotami.', 5290, 'Obleky'],
            ['Šedý pánský oblek', 'Klasický středně šedý oblek pro společenské příležitosti.', 4690, 'Obleky'],
            ['Bílá společenská košile', 'Košile s klasickým límcem a pravými knoflíčky.', 1290, 'Košile'],
            ['Modrá lněná košile', 'Moderní košile pro svatební i večerní styl.', 1190, 'Košile'],
            ['Černá společenská košile', 'Černá košile vhodná k obleku i k saku.', 1390, 'Košile'],
            ['Černé společenské kalhoty', 'Hladké kalhoty s rovnými nohavicemi.', 1890, 'Kalhoty'],
            ['Šedé pánské kalhoty', 'Univerzální kalhoty ke košili i svetru.', 1790, 'Kalhoty'],
            ['Tmavě modré sako', 'Moderní sako vhodné k kalhotám i džínům.', 2990, 'Saka'],
            ['Šedé společenské sako', 'Elegantní sako pro svatby a slavnostní večery.', 3190, 'Saka'],
            ['Černé polobotky', 'Pánská společenská obuv z eko kůže.', 1890, 'Společenská obuv'],
            ['Hnědé mokasíny', 'Pohodlná obuv pro elegantní lehčí vzhled.', 1690, 'Společenská obuv'],
            ['Černé společenské boty', 'Pánské elegantní boty ke společenskému obleku.', 2490, 'Společenská obuv']
        ];

        menCategoryContainer.innerHTML = menProducts.map(([name, description, price, category]) => `
            <article class="product-card clothing-product-card" data-category="${category}" data-price="${price}">
                ${getProductImage(category, name)}
                <div class="product-card-content">
                    <p class="product-card-meta">${category}</p>
                    <h3>${name}</h3>
                    <p>${description}</p>
                    <strong>${price.toLocaleString('cs-CZ')} Kč</strong>
                    <button type="button" class="cart-add-button" data-cart-name="${escapeHtml(name)}" data-cart-price="${price}" data-cart-category="${escapeHtml(category)}">Přidat do košíku</button>
                </div>
            </article>
        `).join('');

        let selectedCategory = new URLSearchParams(window.location.search).get('category') || 'all';
        let selectedPrice = 'all';
        const categoryButtons = document.querySelectorAll('[data-men-category]');
        const priceButtons = document.querySelectorAll('[data-men-price]');

        const applyFilters = () => {
            let visibleCount = 0;
            menCategoryContainer.querySelectorAll('.clothing-product-card').forEach(card => {
                const price = Number(card.dataset.price);
                const matchesCategory = selectedCategory === 'all'
                    || card.dataset.category === selectedCategory;
                const matchesPrice = selectedPrice === 'all'
                    || (selectedPrice === 'low' && price < 2000)
                    || (selectedPrice === 'medium' && price >= 2000 && price <= 4000)
                    || (selectedPrice === 'high' && price > 4000);
                const visible = matchesCategory && matchesPrice;
                card.classList.toggle('hidden', !visible);
                if (visible) visibleCount++;
            });

            categoryButtons.forEach(button =>
                button.classList.toggle('active', button.dataset.menCategory === selectedCategory)
            );
            priceButtons.forEach(button =>
                button.classList.toggle('active', button.dataset.menPrice === selectedPrice)
            );
            document.getElementById('men-filter-result').textContent =
                visibleCount === 1 ? 'Nalezen 1 produkt' : `Nalezeno ${visibleCount} produktů`;
            document.getElementById('product-title').textContent =
                selectedCategory === 'all' ? 'Celá pánská nabídka' : selectedCategory;
            document.getElementById('category-title').textContent =
                selectedCategory === 'all' ? 'Pánská kolekce' : selectedCategory;
        };

        categoryButtons.forEach(button => button.addEventListener('click', () => {
            selectedCategory = button.dataset.menCategory;
            applyFilters();
        }));
        priceButtons.forEach(button => button.addEventListener('click', () => {
            selectedPrice = button.dataset.menPrice;
            applyFilters();
        }));
        applyFilters();
    }

    const searchSuggestionCatalog = [
        ['Šaty', 'Kategorie', 'woman-category.html?category=Šaty'],
        ['Sukně', 'Kategorie', 'woman-category.html?category=Sukně'],
        ['Kalhoty', 'Kategorie', 'woman-category.html?category=Kalhoty'],
        ['Košile a halenky', 'Kategorie', 'woman-category.html?category=Košile%20a%20halenky'],
        ['Saka a kostýmy', 'Kategorie', 'woman-category.html?category=Saka%20a%20kostýmy'],
        ['Dámská společenská obuv', 'Kategorie', 'woman-category.html?category=Společenská%20obuv'],
        ['Lodičky', 'Obuv pro ženy', 'woman-category.html?category=Společenská%20obuv'],
        ['Sandály', 'Obuv pro ženy', 'woman-category.html?category=Společenská%20obuv'],
        ['Baleríny', 'Obuv pro ženy', 'woman-category.html?category=Společenská%20obuv'],
        ['Kozačky', 'Obuv pro ženy', 'woman-category.html?category=Společenská%20obuv'],
        ['Černé společenské lodičky', 'Obuv pro ženy', 'woman-category.html?category=Společenská%20obuv'],
        ['Obleky', 'Kategorie', 'man-category.html?category=Obleky'],
        ['Pánské košile', 'Kategorie', 'man-category.html?category=Košile'],
        ['Pánské kalhoty', 'Kategorie', 'man-category.html?category=Kalhoty'],
        ['Pánská saka', 'Kategorie', 'man-category.html?category=Saka'],
        ['Pánská společenská obuv', 'Kategorie', 'man-category.html?category=Společenská%20obuv'],
        ['Společenské boty', 'Obuv pro muže', 'man-category.html?category=Společenská%20obuv'],
        ['Polobotky', 'Obuv pro muže', 'man-category.html?category=Společenská%20obuv'],
        ['Mokasíny', 'Obuv pro muže', 'man-category.html?category=Společenská%20obuv'],
        ['Černé polobotky', 'Obuv pro muže', 'man-category.html?category=Společenská%20obuv'],
        ['Hnědé mokasíny', 'Obuv pro muže', 'man-category.html?category=Společenská%20obuv'],
        ['Kabelky', 'Doplněk', 'accessory-category.html?category=kabelky'],
        ['Šperky', 'Doplněk', 'accessory-category.html?category=sperky'],
        ['Hodinky', 'Doplněk', 'accessory-category.html?category=hodinky'],
        ['Kravaty', 'Doplněk', 'accessory-category.html?category=kravaty'],
        ['Motýlky', 'Doplněk', 'accessory-category.html?category=motylky'],
        ['Pásky', 'Doplněk', 'accessory-category.html?category=pasky'],
        ['Vínové společenské šaty', 'Produkt', 'woman-category.html?category=Šaty'],
        ['Černé večerní šaty', 'Produkt', 'woman-category.html?category=Šaty'],
        ['Midi sukně s vysokým pasem', 'Produkt', 'woman-category.html?category=Sukně'],
        ['Černá plisovaná sukně', 'Produkt', 'woman-category.html?category=Sukně'],
        ['Tmavě modrý společenský oblek', 'Produkt', 'man-category.html?category=Obleky'],
        ['Bílá společenská košile', 'Produkt', 'man-category.html?category=Košile'],
        ['Černá kabelka', 'Produkt', 'accessory-category.html?category=kabelky'],
        ['Zlaté náušnice', 'Produkt', 'accessory-category.html?category=sperky'],
        ['Černé hodinky', 'Produkt', 'accessory-category.html?category=hodinky']
    ];

    document.querySelectorAll('.header-search input').forEach(input => {
        const form = input.closest('.header-search');
        const suggestionBox = form.querySelector('.search-suggestions');
        if (!suggestionBox) return;
        let activeSuggestion = -1;
        let currentMatches = [];

        const normalize = value => value
            .toLocaleLowerCase('cs-CZ')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');

        const updateSuggestions = () => {
            const query = normalize(input.value.trim());
            if (!query) {
                activeSuggestion = -1;
                currentMatches = [];
                suggestionBox.classList.remove('visible');
                suggestionBox.innerHTML = '';
                return;
            }

            currentMatches = searchSuggestionCatalog
                .filter(([name]) => normalize(name).includes(query))
                .slice(0, 8);
            activeSuggestion = -1;

            if (!currentMatches.length) {
                suggestionBox.classList.remove('visible');
                suggestionBox.innerHTML = '';
                return;
            }

            suggestionBox.innerHTML = currentMatches.map(([name, type, link]) => `
                <a class="search-suggestion" href="${link}" role="option">
                    <span>${name}</span>
                    <small>${type}</small>
                </a>
            `).join('');
            suggestionBox.classList.add('visible');
            input.setAttribute('aria-expanded', 'true');
        };

        input.addEventListener('input', updateSuggestions);
        input.addEventListener('focus', updateSuggestions);
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', 'search-suggestions');
        suggestionBox.setAttribute('role', 'listbox');
        suggestionBox.id = 'search-suggestions';

        const setActiveSuggestion = () => {
            const suggestions = suggestionBox.querySelectorAll('.search-suggestion');
            suggestions.forEach((suggestion, index) => {
                suggestion.classList.toggle('active', index === activeSuggestion);
                if (index === activeSuggestion) {
                    suggestion.setAttribute('aria-selected', 'true');
                } else {
                    suggestion.removeAttribute('aria-selected');
                }
            });
        };

        input.addEventListener('keydown', event => {
            const suggestions = suggestionBox.querySelectorAll('.search-suggestion');
            if (!suggestions.length) return;

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                activeSuggestion = (activeSuggestion + 1) % suggestions.length;
                setActiveSuggestion();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                activeSuggestion = activeSuggestion <= 0
                    ? suggestions.length - 1
                    : activeSuggestion - 1;
                setActiveSuggestion();
            } else if (event.key === 'Enter' && activeSuggestion >= 0) {
                event.preventDefault();
                suggestions[activeSuggestion].click();
            } else if (event.key === 'Escape') {
                suggestionBox.classList.remove('visible');
                input.setAttribute('aria-expanded', 'false');
                activeSuggestion = -1;
            }
        });

        document.addEventListener('click', event => {
            if (!form.contains(event.target)) {
                suggestionBox.classList.remove('visible');
                input.setAttribute('aria-expanded', 'false');
            }
        });
    });

    const searchResults = document.getElementById('search-results');
    if (searchResults) {
        const queryParams = new URLSearchParams(window.location.search);
        const query = (queryParams.get('q') || '').trim();
        const headerInput = document.getElementById('header-search-input');
        if (headerInput) headerInput.value = query;

        const products = [
            ['Vínové společenské šaty', 'Šaty pro ples a svatbu', 'Šaty', 'woman-category.html?category=Šaty', 2490],
            ['Černé večerní šaty', 'Elegantní společenské šaty', 'Šaty', 'woman-category.html?category=Šaty', 2190],
            ['Zlatohnědé saténové šaty', 'Saténové večerní šaty', 'Šaty', 'woman-category.html?category=Šaty', 2790],
            ['Midi sukně s vysokým pasem', 'Dámská elegantní sukně', 'Sukně', 'woman-category.html?category=Sukně', 1290],
            ['Černá plisovaná sukně', 'Černá dámská sukně', 'Sukně', 'woman-category.html?category=Sukně', 1390],
            ['Červené kalhoty na míru', 'Dámské společenské kalhoty', 'Kalhoty', 'woman-category.html?category=Kalhoty', 1490],
            ['Černé společenské kalhoty', 'Dámské kalhoty k saku', 'Kalhoty', 'woman-category.html?category=Kalhoty', 1590],
            ['Bílá společenská halenka', 'Dámská bílá košile', 'Košile a halenky', 'woman-category.html?category=Košile%20a%20halenky', 990],
            ['Šifonová halenka', 'Elegantní dámská halenka', 'Košile a halenky', 'woman-category.html?category=Košile%20a%20halenky', 1090],
            ['Vínové dámské sako', 'Dámské společenské sako', 'Saka a kostýmy', 'woman-category.html?category=Saka%20a%20kostýmy', 1890],
            ['Černý dámský kostým', 'Dámský společenský kostým', 'Saka a kostýmy', 'woman-category.html?category=Saka%20a%20kostýmy', 2290],
            ['Černé společenské lodičky', 'Dámská společenská obuv', 'Společenská obuv', 'woman-category.html?category=Společenská%20obuv', 1790],
            ['Béžové sandály na podpatku', 'Dámské společenské sandály', 'Společenská obuv', 'woman-category.html?category=Společenská%20obuv', 1590],
            ['Černé baleríny', 'Dámské elegantní baleríny', 'Společenská obuv', 'woman-category.html?category=Společenská%20obuv', 990],
            ['Černé kozačky na podpatku', 'Dámské společenské kozačky', 'Společenská obuv', 'woman-category.html?category=Společenská%20obuv', 1990],
            ['Tmavě modrý společenský oblek', 'Pánský oblek pro svatbu', 'Obleky', 'man-category.html?category=Obleky', 4990],
            ['Černý večerní oblek', 'Pánský společenský oblek', 'Obleky', 'man-category.html?category=Obleky', 5290],
            ['Šedý pánský oblek', 'Pánský šedý oblek', 'Obleky', 'man-category.html?category=Obleky', 4690],
            ['Bílá společenská košile', 'Pánská bílá košile', 'Košile', 'man-category.html?category=Košile', 1290],
            ['Modrá lněná košile', 'Pánská modrá košile', 'Košile', 'man-category.html?category=Košile', 1190],
            ['Černá společenská košile', 'Pánská černá košile', 'Košile', 'man-category.html?category=Košile', 1390],
            ['Černé společenské kalhoty', 'Pánské elegantní kalhoty', 'Kalhoty', 'man-category.html?category=Kalhoty', 1890],
            ['Šedé pánské kalhoty', 'Pánské šedé kalhoty', 'Kalhoty', 'man-category.html?category=Kalhoty', 1790],
            ['Tmavě modré sako', 'Pánské společenské sako', 'Saka', 'man-category.html?category=Saka', 2990],
            ['Šedé společenské sako', 'Pánské šedé sako', 'Saka', 'man-category.html?category=Saka', 3190],
            ['Černé polobotky', 'Pánská společenská obuv', 'Společenská obuv', 'man-category.html?category=Společenská%20obuv', 1890],
            ['Hnědé mokasíny', 'Pánská hnědá obuv', 'Společenská obuv', 'man-category.html?category=Společenská%20obuv', 1690],
            ['Černé společenské boty', 'Pánské společenské boty', 'Společenská obuv', 'man-category.html?category=Společenská%20obuv', 2490],
            ['Černá kabelka 1', 'Elegantní černá kabelka', 'Kabelky', 'accessory-category.html?category=kabelky', 1490],
            ['Zlaté náušnice 1', 'Zlaté společenské šperky', 'Šperky', 'accessory-category.html?category=sperky', 790],
            ['Stříbrný náramek 2', 'Stříbrný elegantní náramek', 'Šperky', 'accessory-category.html?category=sperky', 890],
            ['Černé hodinky 1', 'Pánské černé hodinky', 'Hodinky', 'accessory-category.html?category=hodinky', 2490],
            ['Černá kravata 1', 'Pánská černá kravata', 'Kravaty', 'accessory-category.html?category=kravaty', 590],
            ['Černý motýlek 1', 'Pánský černý motýlek', 'Motýlky', 'accessory-category.html?category=motylky', 490],
            ['Černý kožený pás 1', 'Pánský černý kožený pásek', 'Pásky', 'accessory-category.html?category=pasky', 890]
        ];

        const normalize = value => value
            .toLocaleLowerCase('cs-CZ')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
        const normalizedQuery = normalize(query);
        const matches = normalizedQuery
            ? products.filter(([name, description, category]) =>
                normalize(`${name} ${description} ${category}`).includes(normalizedQuery)
            )
            : products;

        document.getElementById('search-title').textContent = query
            ? `Výsledky pro „${query}“`
            : 'Vyhledávání';
        document.getElementById('search-description').textContent =
            matches.length === 1
                ? 'Nalezen 1 produkt.'
                : `Nalezeno ${matches.length} produktů.`;

        searchResults.innerHTML = matches.length
            ? matches.map(([name, description, category, link, price]) => `
                <article class="product-card">
                    ${getProductImage(category, name)}
                    <div class="product-card-content">
                        <p class="product-card-meta">${category}</p>
                        <h3>${name}</h3>
                        <p>${description}</p>
                        <strong>${price.toLocaleString('cs-CZ')} Kč</strong>
                        <button type="button" class="cart-add-button" data-cart-name="${escapeHtml(name)}" data-cart-price="${price}" data-cart-category="${escapeHtml(category)}">Přidat do košíku</button>
                        <a class="button search-product-link" href="${link}">ZOBRAZIT PRODUKT</a>
                    </div>
                </article>
            `).join('')
            : '<p class="database-error">Nenalezen žádný produkt. Zkuste jiné klíčové slovo.</p>';
    }

    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    if (loginForm && registerForm) {
        const authCard = document.getElementById('auth-card');
        const profile = document.getElementById('account-profile');
        const tabs = document.querySelectorAll('[data-auth-tab]');
        const currentUser = getCurrentUser();

        const showProfile = user => {
            authCard.hidden = true;
            profile.hidden = false;
            document.getElementById('profile-name').textContent = `Jméno: ${user.name}`;
            document.getElementById('profile-email').textContent = `E-mail: ${user.email}`;
        };

        if (currentUser) showProfile(currentUser);

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(item => item.classList.toggle('active', item === tab));
                loginForm.hidden = tab.dataset.authTab !== 'login';
                registerForm.hidden = tab.dataset.authTab !== 'register';
            });
        });

        registerForm.addEventListener('submit', async event => {
            event.preventDefault();
            const data = new FormData(registerForm);
            const name = data.get('name').trim();
            const email = data.get('email').trim().toLocaleLowerCase('cs-CZ');
            const password = data.get('password');
            const message = document.getElementById('register-message');

            if (name.length < 2) {
                message.textContent = 'Zadejte alespoň dvě písmena jména.';
                return;
            }

            const users = getUsers();
            if (users.some(user => user.email === email)) {
                message.textContent = 'Účet s tímto e-mailem již existuje.';
                return;
            }

            const passwordHash = await hashPassword(password);
            const user = { name, email, passwordHash };
            users.push(user);
            localStorage.setItem('eleganceUsers', JSON.stringify(users));
            localStorage.setItem('eleganceCurrentUser', JSON.stringify({ name, email }));
            migrateLegacyUserData();
            updateAccountLink();
            updateCartCount();
            updateFavoritesCount();
            showProfile({ name, email });
        });

        loginForm.addEventListener('submit', async event => {
            event.preventDefault();
            const data = new FormData(loginForm);
            const email = data.get('email').trim().toLocaleLowerCase('cs-CZ');
            const password = data.get('password');
            const message = document.getElementById('login-message');
            const passwordHash = await hashPassword(password);
            const user = getUsers().find(item =>
                item.email === email && item.passwordHash === passwordHash
            );

            if (!user) {
                message.textContent = 'Nesprávný e-mail nebo heslo.';
                return;
            }

            localStorage.setItem(
                'eleganceCurrentUser',
                JSON.stringify({ name: user.name, email: user.email })
            );
            migrateLegacyUserData();
            updateAccountLink();
            updateCartCount();
            updateFavoritesCount();
            showProfile({ name: user.name, email: user.email });
        });

        document.getElementById('logout-button').addEventListener('click', () => {
            localStorage.removeItem('eleganceCurrentUser');
            updateAccountLink();
            updateCartCount();
            updateFavoritesCount();
            migrateLegacyUserData();
            profile.hidden = true;
            authCard.hidden = false;
            loginForm.reset();
            registerForm.reset();
        });
    }

    const favoritesContainer = document.getElementById('favorites-items');
    if (favoritesContainer) {
        const renderFavorites = () => {
            const favorites = getFavorites();
            updateFavoritesCount();

            if (favorites.length === 0) {
                favoritesContainer.innerHTML =
                    '<p class="database-error">Zatím nemáte žádné oblíbené produkty.</p>';
                return;
            }

            favoritesContainer.innerHTML = favorites.map(item => `
                <article class="product-card favorite-product-card" data-favorite-id="${escapeHtml(item.id)}">
                    ${getProductImage(item.category, item.name)}
                    <div class="product-card-content">
                        <p class="product-card-meta">${escapeHtml(item.category)}</p>
                        <h3>${escapeHtml(item.name)}</h3>
                        <strong>${item.price.toLocaleString('cs-CZ')} Kč</strong>
                        <button type="button" class="favorite-remove-button">Odebrat z oblíbených</button>
                        <button type="button" class="cart-add-button"
                            data-cart-name="${escapeHtml(item.name)}"
                            data-cart-price="${item.price}"
                            data-cart-category="${escapeHtml(item.category)}">
                            Přidat do košíku
                        </button>
                    </div>
                </article>
            `).join('');

            favoritesContainer.querySelectorAll('.favorite-remove-button').forEach(button => {
                button.addEventListener('click', () => {
                    const card = button.closest('.favorite-product-card');
                    const favoriteId = card.dataset.favoriteId;
                    saveFavorites(getFavorites().filter(item => item.id !== favoriteId));
                    renderFavorites();
                });
            });
        };

        renderFavorites();
    }

    const cartItemsContainer = document.getElementById('cart-items');
    if (cartItemsContainer) {
        const renderCart = () => {
            const cart = getCart();
            if (cart.length === 0) {
                cartItemsContainer.innerHTML =
                    '<p class="database-error">Košík je prázdný.</p>';
                document.getElementById('cart-total').textContent = '0 Kč';
                updateCartCount();
                return;
            }

            let total = 0;
            cartItemsContainer.innerHTML = cart.map(item => {
                const subtotal = item.price * item.quantity;
                total += subtotal;
                return `
                    <article class="cart-item" data-cart-id="${escapeHtml(item.id)}">
                        <div>
                            <p class="product-card-meta">${escapeHtml(item.category)}</p>
                            <h2>${escapeHtml(item.name)}</h2>
                            <p>${item.price.toLocaleString('cs-CZ')} Kč za kus</p>
                        </div>
                        <div class="cart-item-controls">
                            <button type="button" class="cart-quantity-button" data-action="decrease" aria-label="Snížit počet">−</button>
                            <strong>${item.quantity}</strong>
                            <button type="button" class="cart-quantity-button" data-action="increase" aria-label="Zvýšit počet">+</button>
                        </div>
                        <strong>${subtotal.toLocaleString('cs-CZ')} Kč</strong>
                        <button type="button" class="cart-remove-button" data-action="remove">Odebrat</button>
                    </article>
                `;
            }).join('');

            document.getElementById('cart-total').textContent =
                `${total.toLocaleString('cs-CZ')} Kč`;
            updateCartCount();
        };

        cartItemsContainer.addEventListener('click', event => {
            const actionButton = event.target.closest('[data-action]');
            if (!actionButton) return;

            const cartItem = actionButton.closest('.cart-item');
            const cartId = cartItem.dataset.cartId;
            const cart = getCart();
            const item = cart.find(entry => entry.id === cartId);
            if (!item) return;

            if (actionButton.dataset.action === 'increase') item.quantity++;
            if (actionButton.dataset.action === 'decrease') item.quantity--;
            if (actionButton.dataset.action === 'remove') {
                const index = cart.findIndex(entry => entry.id === cartId);
                if (index >= 0) cart.splice(index, 1);
            }
            if (item.quantity <= 0) {
                const index = cart.findIndex(entry => entry.id === cartId);
                if (index >= 0) cart.splice(index, 1);
            }
            saveCart(cart);
            renderCart();
        });

        document.getElementById('cart-clear').addEventListener('click', () => {
            saveCart([]);
            renderCart();
        });

        document.getElementById('cart-checkout').addEventListener('click', () => {
            const user = getCurrentUser();
            if (!user) {
                alert('Pro objednávku se musíte přihlásit.');
                window.location.href = 'account.html';
                return;
            }
            if (getCart().length === 0) {
                alert('Košík je prázdný.');
                return;
            }

            const panel = document.getElementById('checkout-panel');
            panel.hidden = false;
            document.getElementById('checkout-name').value = user.name || '';
            document.getElementById('checkout-email').value = user.email || '';
            panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        document.getElementById('checkout-form').addEventListener('submit', event => {
            event.preventDefault();
            const user = getCurrentUser();
            const cart = getCart();

            if (!user) {
                window.location.href = 'account.html';
                return;
            }
            if (cart.length === 0) {
                document.getElementById('checkout-message').textContent =
                    'Košík je prázdný.';
                return;
            }

            const data = new FormData(event.target);
            const total = cart.reduce(
                (sum, item) => sum + item.price * item.quantity,
                0
            );
            const order = {
                id: `OBJ-${Date.now()}`,
                date: new Date().toLocaleString('cs-CZ'),
                status: 'Nová',
                customer: {
                    name: data.get('name').trim(),
                    email: data.get('email').trim(),
                    address: data.get('address').trim(),
                    phone: data.get('phone').trim()
                },
                items: cart,
                total
            };

            const orders = getOrders();
            orders.unshift(order);
            saveOrders(orders);
            saveCart([]);
            renderCart();
            event.target.reset();
            document.getElementById('checkout-panel').hidden = true;
            alert(`Objednávka ${order.id} byla vytvořena.`);
            window.location.href = 'orders.html';
        });

        renderCart();
    }

    const ordersList = document.getElementById('orders-list');
    if (ordersList) {
        const user = getCurrentUser();
        if (!user) {
            window.location.href = 'account.html';
        } else {
            const orders = getOrders();
            if (orders.length === 0) {
                ordersList.innerHTML =
                    '<p class="database-error">Zatím nemáte žádné objednávky.</p>';
            } else {
                ordersList.innerHTML = orders.map(order => `
                    <article class="order-card">
                        <div class="order-card-header">
                            <div>
                                <h2>${escapeHtml(order.id)}</h2>
                                <p>${escapeHtml(order.date)}</p>
                            </div>
                            <span class="order-status">${escapeHtml(order.status)}</span>
                        </div>
                        <ul class="order-items">
                            ${order.items.map(item => `
                                <li>${escapeHtml(item.name)} × ${item.quantity}
                                    — ${(item.price * item.quantity).toLocaleString('cs-CZ')} Kč</li>
                            `).join('')}
                        </ul>
                        <strong class="order-total">
                            Celkem: ${order.total.toLocaleString('cs-CZ')} Kč
                        </strong>
                        <p>${escapeHtml(order.customer.address)} ·
                            ${escapeHtml(order.customer.phone)}</p>
                    </article>
                `).join('');
            }
        }
    }
});
