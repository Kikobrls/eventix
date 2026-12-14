-- Kolom penyimpanan token Snap Midtrans per pembayaran.
ALTER TABLE payments
    ADD COLUMN snap_token VARCHAR(255) NULL AFTER reference,
    ADD COLUMN redirect_url VARCHAR(500) NULL AFTER snap_token;
