-- Migration 137 : photo d'un proche (remplace l'avatar dessiné quand elle existe).
-- Le fichier est chiffré (AES-256-GCM, DEK propre) et stocké via MedicalFileStore (disque ou S3) :
-- photo_path = /uploads/medical/relative-photos/{relative_id}-{aléa}.encrypted.
-- Additive, sans modification des données existantes. Servie au seul titulaire et aux soignants ayant accès à son dossier.

ALTER TABLE patient_relatives
    ADD COLUMN photo_path VARCHAR(255) NULL AFTER birth_date_dek,
    ADD COLUMN photo_dek TEXT NULL AFTER photo_path,
    ADD COLUMN photo_mime VARCHAR(32) NULL AFTER photo_dek,
    ADD COLUMN photo_updated_at DATETIME NULL AFTER photo_mime;
