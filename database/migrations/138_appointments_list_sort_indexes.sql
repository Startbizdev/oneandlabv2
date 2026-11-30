-- Migration 138 : index de tri des listes de RDV.
-- Les listes trient sur deux colonnes ; sans index composite, MySQL triait toute la table à chaque chargement.
ALTER TABLE appointments
    ADD INDEX idx_appointments_created_scheduled (created_at, scheduled_at),
    ADD INDEX idx_appointments_scheduled_created (scheduled_at, created_at);
