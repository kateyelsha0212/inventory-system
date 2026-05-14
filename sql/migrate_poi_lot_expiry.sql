-- ============================================================
-- Migration: Add lot_number & expiry_date to purchase_order_items
-- Run this once against your existing database.
-- Safe to run even if columns already exist (IF NOT EXISTS guard).
-- ============================================================

ALTER TABLE `purchase_order_items`
    ADD COLUMN IF NOT EXISTS `lot_number`  VARCHAR(100) DEFAULT NULL AFTER `unit_cost`,
    ADD COLUMN IF NOT EXISTS `expiry_date` DATE         DEFAULT NULL AFTER `lot_number`;
