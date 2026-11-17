-- Apply once to the existing ql-su-kien database BEFORE deploying reservation expiry.
-- Retain canceled invoices, registrations and ticket IDs for audit.
-- Canceled reservations are excluded from available-ticket counts and check-in.
ALTER TABLE hoadon
  MODIFY COLUMN TrangThaiThanhToan
  ENUM('CHO_THANH_TOAN','DA_THANH_TOAN','DA_HUY')
  NOT NULL DEFAULT 'CHO_THANH_TOAN';

CREATE INDEX idx_hoadon_status_date ON hoadon (TrangThaiThanhToan, NgayLap);
