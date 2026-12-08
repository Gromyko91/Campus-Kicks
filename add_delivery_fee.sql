-- Run this once in phpMyAdmin while the kyalo_shop database is selected.
ALTER TABLE orders
    ADD COLUMN delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00
    AFTER delivery_address;
