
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
INSERT INTO products (category_id, name, description, price)
VALUES
(4, 'Elegantní kabelka',
 'Stylová kabelka pro společenské příležitosti.',
 1490);
