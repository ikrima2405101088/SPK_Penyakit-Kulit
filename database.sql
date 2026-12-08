CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE TABLE diseases (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    causes TEXT,
    treatment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE symptoms (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    category VARCHAR(20) NOT NULL DEFAULT 'umum',
    fact_key VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rules (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    disease_id UUID NOT NULL REFERENCES diseases(id) ON DELETE CASCADE,
    rule_code VARCHAR(10) NOT NULL UNIQUE,
    cf_value DECIMAL(4,2) NOT NULL DEFAULT 0.50,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rule_conditions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    rule_id UUID NOT NULL REFERENCES rules(id) ON DELETE CASCADE,
    symptom_id UUID NOT NULL REFERENCES symptoms(id) ON DELETE CASCADE,
    UNIQUE (rule_id, symptom_id)
);

CREATE TABLE consultations (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID,
    trace JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE consultation_symptoms (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    consultation_id UUID NOT NULL REFERENCES consultations(id) ON DELETE CASCADE,
    symptom_id UUID NOT NULL REFERENCES symptoms(id) ON DELETE CASCADE,
    is_selected BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE diagnosis_results (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    consultation_id UUID NOT NULL REFERENCES consultations(id) ON DELETE CASCADE,
    disease_id UUID NOT NULL REFERENCES diseases(id) ON DELETE CASCADE,
    confidence_score DECIMAL(4,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO diseases (code, name, description, causes, treatment) VALUES
('P01', 'Jerawat', 'Peradangan pada kelenjar minyak dan folikel rambut yang ditandai komedo, benjolan merah, dan kadang benjolan bernanah, terutama di wajah, dada, dan punggung.', 'Produksi minyak berlebih, sumbatan pori oleh sel kulit mati, pertumbuhan bakteri Cutibacterium acnes, dan perubahan hormon.', 'Cuci wajah dua kali sehari dengan pembersih yang lembut. Jangan memencet atau menggaruk jerawat. Hindari produk perawatan yang berminyak. Produk berbahan benzoil peroksida atau asam salisilat dapat dipakai sesuai petunjuk kemasan. Periksakan ke dokter bila jerawat meradang parah, banyak bernanah, atau meninggalkan bekas.'),
('P02', 'Eksim (Dermatitis)', 'Peradangan kulit kronis yang membuat kulit kering, bersisik, merah, dan gatal; sering muncul di lipatan siku, lutut, atau leher.', 'Gangguan lapisan pelindung kulit, faktor keturunan dan alergi, serta pemicu seperti sabun keras, debu, cuaca kering, atau stres.', 'Oleskan pelembap secara rutin, terutama setelah mandi. Mandi dengan air suam-suam kuku dan hindari sabun yang keras. Kenali dan jauhi pemicu. Jangan menggaruk. Krim kortikosteroid hanya digunakan sesuai anjuran dokter.'),
('P03', 'Kurap', 'Infeksi jamur pada kulit yang menimbulkan bercak merah berbentuk cincin dengan tepi tegas dan terasa gatal.', 'Jamur dermatofita (Tinea corporis) yang menular lewat kontak langsung atau pemakaian bersama handuk dan pakaian.', 'Jaga kulit tetap bersih dan kering. Jangan berbagi handuk atau pakaian. Krim antijamur yang dijual bebas dapat dipakai sesuai petunjuk dan diteruskan hingga beberapa hari setelah bercak hilang. Periksakan ke dokter bila meluas atau tidak membaik.'),
('P04', 'Panu', 'Infeksi jamur ringan yang menimbulkan bercak putih atau cokelat berskuama halus, sering di dada, punggung, dan lengan, dan memburuk saat berkeringat.', 'Pertumbuhan berlebih jamur Malassezia pada kulit, dipicu keringat, kelembapan, dan cuaca panas.', 'Mandi dan ganti pakaian setelah berkeringat. Gunakan sampo atau krim antijamur sesuai petunjuk. Perubahan warna kulit memerlukan waktu untuk pulih meskipun jamur sudah hilang. Periksakan ke dokter bila sering kambuh.'),
('P05', 'Kudis (Skabies)', 'Penyakit kulit akibat tungau yang menyebabkan gatal hebat terutama pada malam hari, sering di sela jari, pergelangan tangan, dan selangkangan.', 'Tungau Sarcoptes scabiei yang menular melalui kontak kulit yang erat atau pemakaian bersama pakaian, handuk, dan sprei.', 'Periksakan ke dokter untuk mendapat obat yang tepat, misalnya krim permetrin. Seluruh anggota serumah perlu diobati bersamaan. Cuci pakaian, handuk, dan sprei dengan air panas lalu jemur hingga kering. Hindari berbagi barang pribadi.');

INSERT INTO symptoms (code, name, category, fact_key) VALUES
('G01', 'Benjolan merah kecil pada kulit', 'tampilan', 'benjolan_merah'),
('G02', 'Benjolan bernanah', 'tampilan', 'benjolan_bernanah'),
('G03', 'Komedo (titik hitam atau putih)', 'tampilan', 'komedo'),
('G04', 'Kulit kering dan bersisik', 'tampilan', 'kulit_kering_bersisik'),
('G05', 'Ruam merah dan meradang', 'tampilan', 'ruam_merah_meradang'),
('G06', 'Bercak merah berbentuk cincin dengan tepi tegas', 'tampilan', 'bercak_cincin'),
('G07', 'Bercak putih atau cokelat halus bersisik', 'tampilan', 'bercak_putih_cokelat'),
('G08', 'Gatal ringan', 'sensasi', 'gatal_ringan'),
('G09', 'Gatal hebat, terutama malam hari', 'sensasi', 'gatal_hebat_malam'),
('G10', 'Nyeri saat disentuh', 'sensasi', 'nyeri_disentuh'),
('G11', 'Muncul di wajah, dada, atau punggung', 'lokasi', 'lokasi_wajah_dada_punggung'),
('G12', 'Muncul di sela jari, pergelangan tangan, atau selangkangan', 'lokasi', 'lokasi_sela_jari_selangkangan'),
('G13', 'Muncul di lipatan siku, lutut, atau leher', 'lokasi', 'lokasi_lipatan'),
('G14', 'Memburuk saat berkeringat atau cuaca panas', 'umum', 'memburuk_berkeringat'),
('G15', 'Anggota keluarga atau orang serumah mengalami gejala serupa', 'umum', 'serumah_gejala_serupa');

INSERT INTO rules (disease_id, rule_code, cf_value)
SELECT id, 'R1', 0.80 FROM diseases WHERE code = 'P01';

INSERT INTO rule_conditions (rule_id, symptom_id)
SELECT r.id, s.id FROM rules r, symptoms s
WHERE r.rule_code = 'R1' AND s.code IN ('G01', 'G03', 'G11');

INSERT INTO rules (disease_id, rule_code, cf_value)
SELECT id, 'R2', 0.70 FROM diseases WHERE code = 'P01';

INSERT INTO rule_conditions (rule_id, symptom_id)
SELECT r.id, s.id FROM rules r, symptoms s
WHERE r.rule_code = 'R2' AND s.code IN ('G02', 'G11');

INSERT INTO rules (disease_id, rule_code, cf_value)
SELECT id, 'R3', 0.80 FROM diseases WHERE code = 'P02';

INSERT INTO rule_conditions (rule_id, symptom_id)
SELECT r.id, s.id FROM rules r, symptoms s
WHERE r.rule_code = 'R3' AND s.code IN ('G04', 'G05', 'G13');

INSERT INTO rules (disease_id, rule_code, cf_value)
SELECT id, 'R4', 0.80 FROM diseases WHERE code = 'P03';

INSERT INTO rule_conditions (rule_id, symptom_id)
SELECT r.id, s.id FROM rules r, symptoms s
WHERE r.rule_code = 'R4' AND s.code IN ('G06', 'G08');

INSERT INTO rules (disease_id, rule_code, cf_value)
SELECT id, 'R5', 0.80 FROM diseases WHERE code = 'P04';

INSERT INTO rule_conditions (rule_id, symptom_id)
SELECT r.id, s.id FROM rules r, symptoms s
WHERE r.rule_code = 'R5' AND s.code IN ('G07', 'G14');

INSERT INTO rules (disease_id, rule_code, cf_value)
SELECT id, 'R6', 0.90 FROM diseases WHERE code = 'P05';

INSERT INTO rule_conditions (rule_id, symptom_id)
SELECT r.id, s.id FROM rules r, symptoms s
WHERE r.rule_code = 'R6' AND s.code IN ('G09', 'G12', 'G15');
