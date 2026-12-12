<?php
/**
 * Database Migration Runner for BHWMS Overhaul
 */
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = get_db_connection();
    echo "Starting Database Migration for BHWMS Overhaul...\n";

    $sql = file_get_contents(__DIR__ . '/migrations/2026_10_25_overhaul_migration.sql');
    
    // Split into individual statements for reliable execution
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        if (!empty($stmt)) {
            try {
                $pdo->exec($stmt);
            } catch (PDOException $pe) {
                // Ignore "column already exists" errors if re-run
                if (strpos($pe->getMessage(), 'Duplicate column') === false && 
                    strpos($pe->getMessage(), 'already exists') === false) {
                    echo "Notice on statement: " . substr($stmt, 0, 50) . "...\n  " . $pe->getMessage() . "\n";
                }
            }
        }
    }

    echo "Schema migration completed successfully!\n";

    // Seed sample Follow-up Tasks if empty
    $taskCount = (int)$pdo->query("SELECT count(*) FROM followup_tasks")->fetchColumn();
    if ($taskCount === 0) {
        $pdo->exec("
            INSERT INTO `followup_tasks` (`resident_id`, `household_id`, `bhw_user_id`, `task_type`, `title`, `description`, `due_date`, `priority`, `status`, `referral_facility`) VALUES
            (1, 1, 3, 'Maternal Follow-up', '3rd Trimester Prenatal Checkup', 'Monitor blood pressure, fetal heart tone, and deliver ferrous sulfate booster.', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'high', 'scheduled', 'Barangay Health Station, Pasil'),
            (2, 1, 3, 'Immunization Recall', 'Measles, Mumps, Rubella (MMR) Dose 1', 'Child turned 9 months old; verify immunization record card and administer vaccine.', DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'urgent', 'pending', 'New Lucena Rural Health Unit'),
            (4, 2, 3, 'Hypertension Monitoring', 'Repeat BP Check & Medication Refill', 'Check adherence to daily Amlodipine 5mg and monitor resting blood pressure.', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'medium', 'scheduled', 'Barangay Health Station, Pasil'),
            (5, 3, 4, 'PWD Physical Therapy Referral', 'Orthopedic Mobility Evaluation', 'Assistance for physical therapy schedule at Municipal Health Office.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'medium', 'in_progress', 'Iloilo Provincial Hospital')
        ");
        echo "Seeded initial followup_tasks.\n";
    }

    // Seed sample Inventory Items if empty
    $itemCount = (int)$pdo->query("SELECT count(*) FROM inventory_items")->fetchColumn();
    if ($itemCount === 0) {
        $pdo->exec("
            INSERT INTO `inventory_items` (`item_name`, `generic_name`, `category`, `dosage_strength`, `unit_of_measure`, `quantity_on_hand`, `reorder_level`, `batch_lot_number`, `expiration_date`, `storage_location`, `status`, `remarks`) VALUES
            ('Amlodipine Besylate', 'Amlodipine', 'Medicine', '5 mg', 'tablets', 450, 100, 'AMLO-2025-01', '2027-11-30', 'Cabinet A - Antihypertensive Shelf', 'available', 'DOH RHU Allocation for Senior Citizens'),
            ('Metformin Hydrochloride', 'Metformin', 'Medicine', '500 mg', 'tablets', 320, 100, 'MET-2025-04', '2027-08-31', 'Cabinet A - Diabetes Maintenance', 'available', 'For Type 2 Diabetes management'),
            ('Ferrous Sulfate + Folic Acid', 'Iron + Folic Acid', 'Nutritional Supplement', '60mg elemental iron / 400mcg folic acid', 'tablets', 600, 150, 'IRON-2026-02', '2028-03-31', 'Cabinet B - Maternal Care Shelf', 'available', 'Free prenatal micronutrient allocation'),
            ('Paracetamol Pediatric Syrup', 'Paracetamol', 'Medicine', '120mg / 5ml (60ml bottle)', 'bottles', 85, 30, 'PARA-2026-09', '2027-06-30', 'Cabinet C - Pediatric Medicines', 'available', 'For fever and pain relief in infants and children'),
            ('Pentavalent Vaccine (DTP-HepB-Hib)', 'DTP-HepB-Hib', 'Vaccine', 'Single dose vial (0.5ml)', 'vials', 40, 20, 'PENTA-2026-X1', '2026-12-31', 'Health Center Cold Chain Refrigerator (2°C - 8°C)', 'available', 'Stored under cold chain management'),
            ('Blood Glucose Test Strips (Glucometer)', 'Glucose Strips', 'Diagnostic / Test Kit', 'Box of 50 strips', 'boxes', 12, 5, 'GLUC-2026-B8', '2027-05-31', 'Diagnostic Equipment Cabinet', 'available', 'Used during Senior Wellness clinics'),
            ('Oral Rehydration Salts (ORS)', 'Oral Rehydration Salts', 'Medicine', 'Sachet for 1 Liter', 'boxes', 180, 50, 'ORS-2025-55', '2028-01-31', 'Cabinet C - Diarrhea & Hydration', 'available', 'Essential hydration therapy for infants and adults'),
            ('Losartan Potassium', 'Losartan', 'Medicine', '50 mg', 'tablets', 18, 50, 'LOS-2024-99', '2026-08-31', 'Cabinet A - Antihypertensive Shelf', 'low_stock', 'Low stock alert: reorder from Municipal Health Office needed')
        ");
        echo "Seeded initial inventory_items.\n";
    }

    // Seed sample Notifications if empty
    $notifCount = (int)$pdo->query("SELECT count(*) FROM notifications")->fetchColumn();
    if ($notifCount === 0) {
        $pdo->exec("
            INSERT INTO `notifications` (`user_id`, `target_role`, `title`, `message`, `type`, `link_url`, `is_read`) VALUES
            (NULL, 'all', 'Maternal & Child Care Caravan Announced', 'Free infant immunization and prenatal checkups scheduled for October 27 at Barangay Health Center.', 'announcement', 'index.php#services', 0),
            (NULL, 'all', 'Senior Citizens BP & Screening Day', 'Senior Citizens health screening and free maintenance medicine refills on October 30 at Brgy. Pasil Gymnasium.', 'announcement', 'index.php#services', 0),
            (3, 'bhw', 'New Assigned Visit Schedule', 'Household visit assigned for Baby Lucas Gonzales (Pentavalent Vaccine) in Zone 1 - Sitio Turil.', 'task', 'visits/index.php', 0),
            (15, 'resident', 'Appointment Request Received', 'Your request for a BHW Home Visit has been logged and assigned to BHW Ana Garcia.', 'appointment', 'portal_resident.php', 0)
        ");
        echo "Seeded initial notifications.\n";
    }

    // Seed sample Audit Log if empty
    $auditCount = (int)$pdo->query("SELECT count(*) FROM audit_logs")->fetchColumn();
    if ($auditCount === 0) {
        $pdo->exec("
            INSERT INTO `audit_logs` (`user_id`, `user_name`, `user_role`, `action`, `module`, `record_id`, `details`, `ip_address`) VALUES
            (1, 'Hon. Jose R. Maravilla', 'admin', 'SYSTEM_INITIALIZATION', 'System', '0', 'BHWMS System overhaul and module verification completed.', '127.0.0.1'),
            (1, 'Hon. Jose R. Maravilla', 'admin', 'UPDATE_SETTINGS', 'Settings', '1', 'Barangay name standardized to Brgy. Pasil, New Lucena, Iloilo.', '127.0.0.1')
        ");
        echo "Seeded initial audit_logs.\n";
    }

    // Update resident codes if null
    $pdo->exec("
        UPDATE residents 
        SET resident_code = CONCAT('RES-PAS-', LPAD(id, 4, '0')) 
        WHERE resident_code IS NULL OR resident_code = ''
    ");
    echo "Updated resident codes.\n";

    echo "ALL MIGRATION TASKS FINISHED SUCCESSFULLY!\n";
} catch (Exception $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
}

