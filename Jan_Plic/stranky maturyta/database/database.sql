-- =====================================
-- ELEGANCE - DATABAZE E-SHOPU
-- =====================================

PRAGMA foreign_keys = ON;


-- 1. KATEGORIE
CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL
);


-- 2. PRODUKTY
CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    description TEXT,
    price REAL NOT NULL CHECK (price >= 0),
    accessory_type TEXT,
    color TEXT,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);


-- 3. FOTOGRAFIE PRODUKTU
CREATE TABLE product_images (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    image_path TEXT NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id)
        ON DELETE CASCADE
);


-- 4. VELIKOSTI
CREATE TABLE sizes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);


-- 5. DOSTUPNOST VELIKOSTI PRODUKTU
CREATE TABLE product_sizes (
    product_id INTEGER NOT NULL,
    size_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (product_id, size_id),
    FOREIGN KEY (product_id) REFERENCES products(id)
        ON DELETE CASCADE,
    FOREIGN KEY (size_id) REFERENCES sizes(id)
);


-- 6. ZAKAZNICKE UCTY
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL
);


-- 7. OBJEDNAVKY
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    order_date TEXT DEFAULT CURRENT_TIMESTAMP,
    status TEXT NOT NULL DEFAULT 'Nová',
    total_price REAL NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);


-- 8. POLOZKY OBJEDNAVKY
CREATE TABLE order_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    size_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    price REAL NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (size_id) REFERENCES sizes(id)
);


-- =====================================
-- VLOZENI ZAKLADNICH KATEGORII
-- =====================================

INSERT INTO categories (name) VALUES
('Dámská móda'),
('Pánská móda'),
('Boty'),
('Doplňky');


-- =====================================
-- VLOZENI VELIKOSTI
-- =====================================

INSERT INTO sizes (name) VALUES
('XS'),
('S'),
('M'),
('L'),
('XL'),
('XXL');


-- =====================================
-- INDEXY PRO RYCHLEJSI VYHLEDAVANI
-- =====================================

CREATE INDEX idx_products_category
ON products(category_id);

CREATE INDEX idx_orders_user
ON orders(user_id);

CREATE INDEX idx_product_images_product
ON product_images(product_id);


-- =====================================
-- TESTOVACI PRODUKTY
-- =====================================

-- Dámská móda
INSERT INTO products (category_id, name, description, price)
VALUES
(1, 'Vínové společenské šaty',
 'Elegantní šaty vhodné na plesy a slavnostní příležitosti.',
 2490),

(1, 'Černé večerní šaty',
 'Elegantní černé šaty s jednoduchým designem.',
 2190);


-- Pánská móda
INSERT INTO products (category_id, name, description, price)
VALUES
(2, 'Pánský společenský oblek',
 'Elegantní oblek vhodný na společenské události.',
 4990),

(2, 'Bílá společenská košile',
 'Klasická bílá košile pro formální příležitosti.',
 1290);


-- Boty
INSERT INTO products (category_id, name, description, price)
VALUES
(3, 'Černé společenské boty',
 'Elegantní boty vhodné ke společenskému oblečení.',
 1890);


-- Doplňky
INSERT INTO products (category_id, name, description, price, accessory_type, color)
VALUES
(4, 'Černá kabelka 1', 'Elegantní černá kabelka pro slavnostní večery.', 1490, 'kabelky', 'cerna'),
(4, 'Bílá kabelka 2', 'Světlá kabelka s jemným elegantním provedením.', 1590, 'kabelky', 'bila'),
(4, 'Modrá kabelka 3', 'Stylová kabelka výrazné modré barvy.', 1690, 'kabelky', 'modra'),
(4, 'Zlaté náušnice 1', 'Nadčasové zlaté náušnice pro společenské příležitosti.', 790, 'sperky', 'zlata'),
(4, 'Stříbrný náramek 2', 'Elegantní stříbrný náramek s decentním leskem.', 890, 'sperky', 'stribrna'),
(4, 'Bílé perlové náušnice 3', 'Perlové náušnice vhodné k plesovým šatům.', 990, 'sperky', 'bila'),
(4, 'Černé hodinky 1', 'Pánské hodinky s černým ciferníkem.', 2490, 'hodinky', 'cerna'),
(4, 'Stříbrné hodinky 2', 'Klasické stříbrné hodinky pro společenské události.', 2790, 'hodinky', 'stribrna'),
(4, 'Modré hodinky 3', 'Moderní hodinky s modrým ciferníkem.', 2690, 'hodinky', 'modra'),
(4, 'Černá kravata 1', 'Elegantní černá kravata pro formální příležitosti.', 590, 'kravaty', 'cerna'),
(4, 'Modrá kravata 2', 'Sytě modrá kravata vhodná k šedému i tmavému obleku.', 690, 'kravaty', 'modra'),
(4, 'Bílá kravata 3', 'Bílá společenská kravata pro výjimečné události.', 720, 'kravaty', 'bila'),
(4, 'Černý motýlek 1', 'Klasický černý motýlek ke společenskému obleku.', 490, 'motylky', 'cerna'),
(4, 'Modrý motýlek 2', 'Modrý motýlek s jemnou elegantní strukturou.', 590, 'motylky', 'modra'),
(4, 'Bílý motýlek 3', 'Svatební bílý motýlek pro slavnostní příležitost.', 590, 'motylky', 'bila'),
(4, 'Černý pás 1', 'Černý kožený pásek s moderní přezkou.', 890, 'pasky', 'cerna'),
(4, 'Hnědý pás 2', 'Hnědý kožený pásek vhodný ke společenskému oblečení.', 990, 'pasky', 'hneda'),
(4, 'Bílý pás 3', 'Světlý pásek s minimalistickým designem.', 790, 'pasky', 'bila');
