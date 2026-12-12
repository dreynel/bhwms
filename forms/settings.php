<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    $pdo = get_db_connection();

    $barangayName = trim($_POST['barangay_name'] ?? 'Pasil');
    $municipality = trim($_POST['municipality'] ?? 'New Lucena');
    $province = trim($_POST['province'] ?? 'Iloilo');
    $captainName = trim($_POST['captain_name'] ?? '');
    $healthOfficerName = trim($_POST['health_officer_name'] ?? '');
    $contactPhone = trim($_POST['contact_phone'] ?? '');
    $officeAddress = trim($_POST['office_address'] ?? '');
    $announcement = trim($_POST['system_announcement'] ?? '');

    $stmt = $pdo->prepare("
        UPDATE barangay_settings
        SET barangay_name = :bname,
            municipality = :muni,
            province = :prov,
            captain_name = :capt,
            health_officer_name = :officer,
            contact_phone = :phone,
            office_address = :addr,
            system_announcement = :ann,
            updated_at = NOW()
        WHERE id = 1
    ");
    $stmt->execute([
        'bname' => $barangayName,
        'muni' => $municipality,
        'prov' => $province,
        'capt' => $captainName,
        'officer' => $healthOfficerName,
        'phone' => $contactPhone,
        'addr' => $officeAddress,
        'ann' => $announcement,
    ]);

    set_flash('success', 'Barangay LGU and Health Station settings saved successfully.');
}

redirect('forms/index.php');

