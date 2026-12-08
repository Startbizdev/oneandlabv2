-- Migration 140 : le journal des partages (patient_share_events) ne peut être ni modifié ni supprimé.
-- Demande le privilège TRIGGER (et SUPER ou log_bin_trust_function_creators si le binlog est actif).

CREATE TRIGGER IF NOT EXISTS patient_share_events_no_update BEFORE UPDATE ON patient_share_events
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'patient_share_events est en ajout seul';

CREATE TRIGGER IF NOT EXISTS patient_share_events_no_delete BEFORE DELETE ON patient_share_events
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'patient_share_events est en ajout seul';
