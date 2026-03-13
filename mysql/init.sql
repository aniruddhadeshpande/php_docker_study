CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);

INSERT INTO products (name, description, price) VALUES
('Laptop Stand', 'Aluminum adjustable stand for 13-17 inch laptops.', 39.99),
('Mechanical Keyboard', 'Hot-swappable keyboard with tactile switches.', 89.50),
('USB-C Dock', 'Multi-port dock with HDMI and ethernet.', 59.00);
