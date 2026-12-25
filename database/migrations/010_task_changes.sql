-- NULL для уже выданных заданий: первый снимок принимается без повторной рассылки.
ALTER TABLE delivery_state ADD COLUMN task_hash TEXT;
ALTER TABLE delivery_state ADD COLUMN task_parts TEXT;
ALTER TABLE task_log ADD COLUMN changes TEXT;
