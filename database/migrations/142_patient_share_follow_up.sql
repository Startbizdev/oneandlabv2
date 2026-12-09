-- Migration 142 : partage de fiche = vrai suivi partagé.
-- Le patient partagé entre dans « Mes patients » du destinataire (lien patient_professional_access d'origine
-- « patient_share »), le destinataire peut refuser, le partage peut se faire depuis la fiche (sans RDV),
-- la discussion entre les deux professionnels réutilise la discussion des rendez-vous (rattachée au partage),
-- et le demandeur d'un avis peut clore sa demande. Ajouts seulement, aucune donnée existante modifiée.

ALTER TABLE patient_professional_access
    MODIFY source ENUM(
        'created',
        'appointment_accepted',
        'appointment_linked',
        'manual_link',
        'qr_origin',
        'lab_assignment',
        'pharmacy_order',
        'patient_share'
    ) NOT NULL DEFAULT 'created';

-- Partage depuis la fiche patient : pas de RDV. patient_dossier_id = fiche suivie (titulaire, ou fiche du proche).
ALTER TABLE patient_shares
    MODIFY COLUMN appointment_id CHAR(36) NULL,
    ADD COLUMN patient_dossier_id CHAR(36) NULL AFTER relative_id,
    ADD COLUMN linked_at DATETIME NULL AFTER last_opened_at,
    ADD COLUMN declined_at DATETIME NULL AFTER revoked_at,
    ADD INDEX idx_patient_shares_dossier_recipient (patient_dossier_id, recipient_profile_id);

ALTER TABLE patient_share_events
    MODIFY COLUMN event ENUM(
        'created', 'link_viewed', 'opened', 'refused', 'revoked', 'opinion_answered', 'signup_linked',
        'added_to_list', 'viewed', 'declined', 'opinion_closed'
    ) NOT NULL;

-- Discussion entre professionnels rattachée au partage (jamais visible du patient).
ALTER TABLE appointment_conversation_messages
    MODIFY COLUMN appointment_id CHAR(36) NULL,
    ADD COLUMN patient_share_id CHAR(36) NULL AFTER appointment_id,
    ADD INDEX idx_conversation_share (patient_share_id, created_at);

ALTER TABLE opinion_requests
    MODIFY COLUMN appointment_id CHAR(36) NULL,
    ADD COLUMN patient_dossier_id CHAR(36) NULL AFTER relative_id,
    ADD COLUMN closed_at DATETIME NULL AFTER answered_at,
    ADD COLUMN closed_by CHAR(36) NULL AFTER closed_at;
