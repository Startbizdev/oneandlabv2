-- Migration 141 : inscription d'un professionnel arrivé par un lien de partage.
-- L'administrateur voit « invité via un partage » ; à la validation, le partage est rattaché au nouveau compte
-- et l'e-mail d'accueil mène directement à la fiche ou à la demande. Le jeton du lien n'est jamais stocké.
-- Ajout d'une colonne facultative, sans modification des données existantes.

ALTER TABLE registration_requests
    ADD COLUMN invited_via_share_id CHAR(36) NULL AFTER emploi;

-- Journal : rattachement du partage au compte créé, à la validation de l'inscription.
ALTER TABLE patient_share_events
    MODIFY COLUMN event ENUM('created', 'link_viewed', 'opened', 'refused', 'revoked', 'opinion_answered', 'signup_linked') NOT NULL;
