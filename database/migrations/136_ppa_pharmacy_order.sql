-- Migration 136 : origine « pharmacy_order » (patient d'une commande acceptée par la pharmacie)
-- Le patient (ou le proche concerné) reste dans « Mes patients » de la pharmacie après clôture ou annulation.

ALTER TABLE patient_professional_access
    MODIFY source ENUM(
        'created',
        'appointment_accepted',
        'appointment_linked',
        'manual_link',
        'qr_origin',
        'lab_assignment',
        'pharmacy_order'
    ) NOT NULL DEFAULT 'created';

-- Rattrapage : commandes déjà acceptées un jour (statut actuel ou historique des transitions).
INSERT IGNORE INTO patient_professional_access (id, patient_id, professional_id, source, appointment_id, created_at)
SELECT UUID(), subject.pid, subject.pharmacy_id, 'pharmacy_order', NULL, NOW()
FROM (
    SELECT DISTINCT
        CASE WHEN po.relative_id IS NULL THEN po.patient_id ELSE pr.profile_id END AS pid,
        po.pharmacy_id
    FROM pharmacy_orders po
    LEFT JOIN patient_relatives pr ON pr.id = po.relative_id
    WHERE po.status IN ('acceptee', 'en_cours', 'terminee')
       OR EXISTS (
           SELECT 1 FROM pharmacy_order_events ev
           WHERE ev.order_id = po.id AND ev.to_status = 'acceptee'
       )
) subject
WHERE subject.pid IS NOT NULL AND subject.pid <> subject.pharmacy_id;
