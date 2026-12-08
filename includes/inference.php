<?php


function label_keyakinan(float $cf): string
{
    if ($cf >= 0.80) {
        return 'Sangat Yakin';
    }

    if ($cf >= 0.60) {
        return 'Yakin';
    }

    if ($cf >= 0.40) {
        return 'Cukup Yakin';
    }

    return 'Perlu Pemeriksaan Lanjutan';
}

function jalankan_inferensi(PDO $koneksi, array $selected_codes): array
{
    $selected_codes = array_values(array_filter(array_map('strval', $selected_codes), function ($kode) {
        return $kode !== '';
    }));
    $selected_codes = array_values(array_unique($selected_codes));

    $facts = [];
    $fact_keys = [];

    if (count($selected_codes) > 0) {
        $placeholder = implode(', ', array_fill(0, count($selected_codes), '?'));
        $stmt = $koneksi->prepare("SELECT code, name, fact_key FROM symptoms WHERE code IN ($placeholder) ORDER BY code");
        $stmt->execute($selected_codes);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $gejala) {
            $facts[] = [
                'code' => $gejala['code'],
                'name' => $gejala['name'],
                'fact_key' => $gejala['fact_key'],
            ];
            $fact_keys[] = $gejala['fact_key'];
        }
    }

    $rules = $koneksi->query(
        'SELECT r.id, r.rule_code, r.cf_value,
                d.code AS disease_code,
                d.name AS disease_name,
                d.description AS disease_description,
                d.causes AS disease_causes,
                d.treatment AS disease_treatment
         FROM rules r
         JOIN diseases d ON d.id = r.disease_id
         ORDER BY r.rule_code'
    )->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $koneksi->query(
        'SELECT rc.rule_id, s.code, s.name, s.fact_key
         FROM rule_conditions rc
         JOIN symptoms s ON s.id = rc.symptom_id
         ORDER BY s.code'
    );

    $kondisi_per_rule = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $baris) {
        $kondisi_per_rule[$baris['rule_id']][] = [
            'code' => $baris['code'],
            'name' => $baris['name'],
            'fact_key' => $baris['fact_key'],
        ];
    }


    $rules_evaluated = [];
    $fired_rules = [];

    foreach ($rules as $rule) {
        $kondisi = isset($kondisi_per_rule[$rule['id']]) ? $kondisi_per_rule[$rule['id']] : [];
        $matched = 0;
        $kondisi_trace = [];

        foreach ($kondisi as $c) {
            $terpilih = in_array($c['fact_key'], $fact_keys, true);
            if ($terpilih) {
                $matched++;
            }
            $kondisi_trace[] = [
                'code' => $c['code'],
                'name' => $c['name'],
                'selected' => $terpilih,
            ];
        }

        $cf_value = (float) $rule['cf_value'];
        $met = count($kondisi) > 0 && $matched === count($kondisi);

        $entri = [
            'rule_code' => $rule['rule_code'],
            'disease_code' => $rule['disease_code'],
            'disease_name' => $rule['disease_name'],
            'cf_value' => $cf_value,
            'conditions' => $kondisi_trace,
            'total' => count($kondisi),
            'matched' => $matched,
            'met' => $met,
        ];

        $rules_evaluated[] = $entri;
        if ($met) {
            $fired_rules[] = $entri;
        }
    }

    $rule_asli = [];
    foreach ($rules as $rule) {
        $rule_asli[$rule['rule_code']] = $rule;
    }

    $kandidat = [];
    foreach ($fired_rules as $rule) {
        $kode = $rule['disease_code'];
        if (!isset($kandidat[$kode])) {
            $kandidat[$kode] = [
                'rule' => $rule_asli[$rule['rule_code']],
                'cf_values' => [],
                'rule_codes' => [],
                'symptoms' => [],
            ];
        }
        $kandidat[$kode]['cf_values'][] = $rule['cf_value'];
        $kandidat[$kode]['rule_codes'][] = $rule['rule_code'];

        foreach ($rule['conditions'] as $c) {
            if ($c['selected']) {
                $kandidat[$kode]['symptoms'][$c['code']] = [
                    'code' => $c['code'],
                    'name' => $c['name'],
                ];
            }
        }
    }

    $diagnoses = [];
    foreach ($kandidat as $kode => $data) {
        $cf_values = $data['cf_values'];
        usort($cf_values, function ($a, $b) {
            return $b <=> $a;
        });

        $cf_trace = [];
        $cf_total = 0.0;
        foreach ($cf_values as $i => $cf) {
            if ($i === 0) {
                $cf_total = $cf;
                $cf_trace[] = number_format($cf, 2, '.', '');
            } else {
                $cf_baru = $cf_total + $cf * (1 - $cf_total);
                $cf_trace[] = 'kombinasi dengan ' . number_format($cf, 2, '.', '') . ' → ' . number_format($cf_baru, 2, '.', '');
                $cf_total = $cf_baru;
            }
        }

        $supporting = array_values($data['symptoms']);
        usort($supporting, function ($a, $b) {
            return strcmp($a['code'], $b['code']);
        });

        $rule = $data['rule'];
        $diagnoses[$kode] = [
            'code' => $rule['disease_code'],
            'name' => $rule['disease_name'],
            'description' => $rule['disease_description'],
            'causes' => $rule['disease_causes'],
            'treatment' => $rule['disease_treatment'],
            'cf' => $cf_total,
            'percent' => $cf_total * 100,
            'label' => label_keyakinan($cf_total),
            'supporting_symptoms' => $supporting,
            'cf_trace' => $cf_trace,
            'fired_rule_codes' => $data['rule_codes'],
        ];
    }

    $sorted_diagnoses = array_values($diagnoses);
    usort($sorted_diagnoses, function ($a, $b) {
        return $b['cf'] <=> $a['cf'];
    });

    return [
        'facts' => $facts,
        'fact_keys' => $fact_keys,
        'rules_evaluated' => $rules_evaluated,
        'fired_rules' => $fired_rules,
        'diagnoses' => $diagnoses,
        'sorted_diagnoses' => $sorted_diagnoses,
        'has_diagnosis' => count($sorted_diagnoses) > 0,
    ];
}