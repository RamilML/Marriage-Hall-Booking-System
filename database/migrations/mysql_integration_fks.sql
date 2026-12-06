-- Optional MySQL integration foreign keys.
-- Run ONLY after all 12 team tables are merged into the shared `marriage_hall` MySQL database.
-- Do NOT execute automatically in bin/migrate.php.

ALTER TABLE reviews
    ADD CONSTRAINT fk_reviews_venue
        FOREIGN KEY (venue_id) REFERENCES venues (id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_reviews_booking
        FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE SET NULL;
