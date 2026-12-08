<?php
require 'config.php';
require 'includes/inference.php';

$selected = isset($_POST['gejala']) ? $_POST['gejala'] : [];

if (!is_array($selected) || count($selected) === 0) {
    header('Location: diagnosis.php?kosong=1');
    exit;
}

$hasil = jalankan_inferensi($koneksi, $selected);

$consultation_id = null;

try {
    $koneksi->beginTransaction();

    $stmt = $koneksi->prepare('INSERT INTO consultations (user_id, trace) VALUES (NULL, CAST(? AS jsonb)) RETURNING id');
    $stmt->execute([json_encode($hasil)]);
    $consultation_id = $stmt->fetchColumn();

    $stmt_symptom = $koneksi->prepare('SELECT id FROM symptoms WHERE code = ?');
    $stmt_cs = $koneksi->prepare('INSERT INTO consultation_symptoms (consultation_id, symptom_id, is_selected) VALUES (?, ?, TRUE)');

    foreach ($hasil['facts'] as $fact) {
        $stmt_symptom->execute([$fact['code']]);
        $symptom_id = $stmt_symptom->fetchColumn();
        $stmt_cs->execute([$consultation_id, $symptom_id]);
    }

    $stmt_disease = $koneksi->prepare('SELECT id FROM diseases WHERE code = ?');
    $stmt_dr = $koneksi->prepare('INSERT INTO diagnosis_results (consultation_id, disease_id, confidence_score) VALUES (?, ?, ?)');

    foreach ($hasil['sorted_diagnoses'] as $diag) {
        $stmt_disease->execute([$diag['code']]);
        $disease_id = $stmt_disease->fetchColumn();
        $stmt_dr->execute([$consultation_id, $disease_id, $diag['cf']]);
    }

    $koneksi->commit();
} catch (PDOException $e) {
    $koneksi->rollBack();
    die('Gagal menyimpan hasil: ' . $e->getMessage());
}

header('Location: riwayat_detail.php?id=' . $consultation_id);
exit;