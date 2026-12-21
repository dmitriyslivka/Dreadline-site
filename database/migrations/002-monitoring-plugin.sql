-- Run once for an existing installation after the base schema.
ALTER TABLE server_status_snapshots
    ADD COLUMN payload_json JSON NULL AFTER latency_ms;
