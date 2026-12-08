-- Migration 139 : partage de fiche patient et demande d'avis entre professionnels.
-- Lien personnel par destinataire (jeton haché), journal des partages en ajout seul,
-- demandes d'avis et photos chiffrées. Idempotente, sans modification des données existantes.

CREATE TABLE IF NOT EXISTS patient_shares (
    id CHAR(36) NOT NULL PRIMARY KEY,
    kind ENUM('record', 'opinion') NOT NULL,
    sharer_id CHAR(36) NOT NULL,
    appointment_id CHAR(36) NOT NULL,
    patient_id CHAR(36) NOT NULL,
    relative_id CHAR(36) NULL,
    opinion_request_id CHAR(36) NULL,
    channel ENUM('whatsapp', 'in_app') NOT NULL,
    -- Destinataire inscrit, ou premier compte professionnel qui a ouvert le lien (lien personnel).
    recipient_profile_id CHAR(36) NULL,
    recipient_first_name_encrypted TEXT NULL,
    recipient_first_name_dek TEXT NULL,
    recipient_last_name_encrypted TEXT NULL,
    recipient_last_name_dek TEXT NULL,
    recipient_profession VARCHAR(80) NOT NULL,
    recipient_phone_encrypted TEXT NULL,
    recipient_phone_dek TEXT NULL,
    recipient_phone_hash CHAR(64) NULL,
    -- SHA-256 du jeton : le jeton en clair n'existe que dans le lien envoyé.
    token_hash CHAR(64) NULL,
    patient_informed_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    first_opened_at DATETIME NULL,
    last_opened_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_patient_shares_token (token_hash),
    INDEX idx_patient_shares_sharer (sharer_id, created_at),
    INDEX idx_patient_shares_recipient (recipient_profile_id, created_at),
    INDEX idx_patient_shares_patient (patient_id),
    INDEX idx_patient_shares_appointment (appointment_id),
    INDEX idx_patient_shares_opinion (opinion_request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal des partages : qui a partagé, à qui, quand, qui a consulté, révocations. Jamais modifié ni supprimé.
CREATE TABLE IF NOT EXISTS patient_share_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    share_id CHAR(36) NOT NULL,
    event ENUM('created', 'link_viewed', 'opened', 'refused', 'revoked', 'opinion_answered') NOT NULL,
    actor_profile_id CHAR(36) NULL,
    ip_hash CHAR(64) NULL,
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    INDEX idx_patient_share_events_share (share_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS opinion_requests (
    id CHAR(36) NOT NULL PRIMARY KEY,
    requester_id CHAR(36) NOT NULL,
    appointment_id CHAR(36) NOT NULL,
    patient_id CHAR(36) NOT NULL,
    relative_id CHAR(36) NULL,
    reason VARCHAR(40) NOT NULL,
    reason_detail_encrypted TEXT NULL,
    reason_detail_dek TEXT NULL,
    urgency ENUM('none', '48h', 'urgent') NOT NULL,
    message_encrypted TEXT NOT NULL,
    message_dek TEXT NOT NULL,
    include_full_identity TINYINT(1) NOT NULL DEFAULT 0,
    answer_encrypted TEXT NULL,
    answer_dek TEXT NULL,
    answered_by CHAR(36) NULL,
    answered_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_opinion_requests_requester (requester_id, created_at),
    INDEX idx_opinion_requests_appointment (appointment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Photos chiffrées (AES-256-GCM, une clé par fichier) : servies seulement par un endpoint authentifié.
CREATE TABLE IF NOT EXISTS opinion_request_photos (
    id CHAR(36) NOT NULL PRIMARY KEY,
    opinion_request_id CHAR(36) NOT NULL,
    side ENUM('request', 'answer') NOT NULL,
    uploaded_by CHAR(36) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_dek TEXT NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_opinion_request_photos_request (opinion_request_id, side)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
