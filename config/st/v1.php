<?php
// Application form policy, not a verbatim CC catalogue. Normative anchors are recorded per section.
$field = fn ($label, $type = 'textarea', $required = true, $extra = []) => compact('label', 'type', 'required') + $extra;
$table = fn ($label, $columns, $extra = []) => $field($label, 'table', $extra['required'] ?? true, ['columns' => $columns] + $extra);
return [
    'version' => 'cc2022-r1-form-1',
    'reference' => 'CC:2022 Revision 1',
    'sections' => [
        'introduction' => ['title' => 'ST Introduction', 'component' => 'ASE_INT.1', 'reference' => 'Part 3 §9.2, pp.52–53', 'fields' => [
            'st_title' => $field('Judul ST', 'text'), 'document_id' => $field('ID dokumen ST', 'text'),
            'document_version' => $field('Versi dokumen', 'text'), 'document_date' => $field('Tanggal dokumen', 'date'),
            'developer' => $field('Organisasi developer', 'text'), 'author' => $field('Penulis dokumen', 'text'),
            'revision_history' => $table('Riwayat revisi', ['version' => 'Version', 'date' => 'Date', 'description' => 'Description']),
            'toe_name' => $field('Nama TOE', 'text'), 'product_name' => $field('Nama produk', 'text'),
            'product_version' => $field('Versi produk', 'text'), 'build_number' => $field('Build number', 'text', false),
            'model' => $field('Model produk', 'text', false), 'identification' => $field('Cara mengidentifikasi TOE'),
            'defined_terms' => $table('Istilah yang digunakan', ['term' => 'Term', 'abbreviation' => 'Abbreviation', 'definition' => 'Definition', 'category' => 'Category'], ['required' => false]),
            'description' => $field('Deskripsi produk'), 'purpose' => $field('Tujuan dan penggunaan TOE'),
            'users' => $field('Pengguna yang dituju'), 'toe_type' => $field('Jenis TOE', 'text'),
            'deployment' => $field('Model deployment'), 'security_functions' => $field('Fungsi keamanan utama yang dikonfirmasi developer'),
            'supporting_components' => $field('Komponen non-TOE yang diperlukan, atau pernyataan eksplisit tidak diperlukan'),
            'physical_scope' => $field('Batas fisik TOE, komponen yang termasuk dan dikecualikan'),
            'interfaces' => $field('Antarmuka dan sistem eksternal'), 'guidance' => $field('Dokumentasi panduan'),
            'logical_scope' => $field('Batas logis dan fungsi keamanan TOE'),
        ]],
        'conformance' => ['title' => 'Conformance Claims', 'component' => 'ASE_CCL.1', 'reference' => 'Part 3 §9.3, pp.53–55', 'fields' => [
            'part2' => $field('Kesesuaian Part 2', 'select', true, ['options' => ['conformant' => 'CC Part 2 conformant', 'extended' => 'CC Part 2 extended']]),
            'part3' => $field('Kesesuaian Part 3', 'select', true, ['options' => ['conformant' => 'CC Part 3 conformant', 'extended' => 'CC Part 3 extended']]),
            'pp' => $field('Protection Profile / PP-Configuration', 'select', true, ['options' => ['none' => 'None', 'claimed' => 'Claimed']]),
            'pp_details' => $field('Identitas PP / PP-Configuration dan klaim kesesuaian', 'textarea', true, ['when' => ['pp', 'claimed']]),
            'augmentation' => $field('Assurance augmentation', 'select', true, ['options' => ['none' => 'None', 'claimed' => 'Claimed']]),
            'augmentation_details' => $field('Komponen tambahan dan rationale', 'textarea', true, ['when' => ['augmentation', 'claimed']]),
            'rationale' => $field('Rationale klaim kesesuaian, termasuk batas dan referensi yang berlaku'),
        ]],
        'security_problem' => ['title' => 'Security Problem Definition', 'component' => 'ASE_SPD.1', 'reference' => 'Part 3 §9.4, p.55', 'eals' => ['EAL2'], 'fields' => [
            'assets' => $table('Aset', ['identifier' => 'Asset ID', 'name' => 'Name', 'description' => 'Description', 'property' => 'Security property']),
            'agents' => $table('Agen ancaman', ['identifier' => 'Agent ID', 'description' => 'Description', 'capability' => 'Capability']),
            'threats' => $field('Ancaman berlaku?', 'select', true, ['options' => ['yes' => 'Ada ancaman', 'no' => 'Tidak berlaku dengan justifikasi']]),
            'threat_rows' => $table('Ancaman T.[NAME]', ['identifier' => 'Threat ID', 'agent' => 'Agent', 'asset' => 'Asset', 'action' => 'Adverse action', 'statement' => 'Threat description'], ['when' => ['threats', 'yes']]),
            'threat_reason' => $field('Justifikasi tidak ada ancaman', 'textarea', true, ['when' => ['threats', 'no']]),
            'policies' => $field('OSP berlaku?', 'select', true, ['options' => ['yes' => 'Ada OSP', 'no' => 'Tidak berlaku dengan justifikasi']]),
            'policy_rows' => $table('OSP P.[NAME]', ['identifier' => 'Policy ID', 'statement' => 'Policy statement', 'source' => 'Source'], ['when' => ['policies', 'yes']]),
            'policy_reason' => $field('Justifikasi tidak ada OSP', 'textarea', true, ['when' => ['policies', 'no']]),
            'assumptions' => $field('Asumsi berlaku?', 'select', true, ['options' => ['yes' => 'Ada asumsi', 'no' => 'Tidak berlaku dengan justifikasi']]),
            'assumption_rows' => $table('Asumsi A.[NAME]', ['identifier' => 'Assumption ID', 'statement' => 'Statement', 'condition' => 'Environmental condition'], ['when' => ['assumptions', 'yes']]),
            'assumption_reason' => $field('Justifikasi tidak ada asumsi', 'textarea', true, ['when' => ['assumptions', 'no']]),
        ]],
        'objectives' => ['title' => 'Security Objectives', 'component' => 'ASE_OBJ.2', 'reference' => 'Part 3 §9.5, pp.56–57', 'fields' => [
            'toe' => $table('Tujuan keamanan TOE O.[NAME]', ['identifier' => 'Objective ID', 'statement' => 'Statement', 'basis' => 'Related threats / OSP', 'rationale' => 'Rationale'], ['eals' => ['EAL2']]),
            'environment' => $table('Tujuan lingkungan OE.[NAME]', ['identifier' => 'Objective ID', 'statement' => 'Statement', 'responsible' => 'Responsible entity', 'basis' => 'Related security problem', 'rationale' => 'Rationale']),
            'optional_spd' => $field('Informasi security problem opsional?', 'select', false, ['eals' => ['EAL1'], 'options' => ['no' => 'Tidak didefinisikan', 'yes' => 'Didefinisikan']]),
            'security_problem' => $field('Threats / OSP / assumptions yang dikonfirmasi', 'textarea', true, ['eals' => ['EAL1'], 'when' => ['optional_spd', 'yes']]),
            'mapping_rationale' => $field('Rationale keterlacakan dan coverage tujuan keamanan'),
        ]],
        'extended' => ['title' => 'Extended Components Definition', 'component' => 'ASE_ECD.1', 'reference' => 'Part 3 §9.6, pp.57–58', 'fields' => [
            'has_extended' => $field('Apakah ST mendefinisikan extended components?', 'select', true, ['options' => ['no' => 'No', 'yes' => 'Yes']]),
            'definitions' => $table('Definisi komponen tambahan', ['identifier' => 'Identifier', 'name' => 'Name / type / class / family', 'behaviour' => 'Family behaviour / levelling / hierarchy', 'dependencies' => 'Dependencies / management / audit', 'elements' => 'Requirement elements', 'justification' => 'Extension justification / evaluation considerations'], ['when' => ['has_extended', 'yes']]),
        ]],
        'requirements' => ['title' => 'Security Requirements', 'component' => 'ASE_REQ.2', 'reference' => 'Part 3 §9.7, pp.59–61', 'fields' => [
            'terms' => $field('Definisi subject, object, operation, attribute dan istilah SFR / SAR'),
            'dependency_rationale' => $field('Dependency rationale'), 'sar_rationale' => $field('Alasan pemilihan SAR'),
            'consistency' => $field('Tinjauan konsistensi internal'),
            'mapping_rationale' => $field('Rationale keterlacakan SFR terhadap tujuan TOE', 'textarea', true, ['eals' => ['EAL2']]),
            'direct_rationale' => $field('Rationale langsung SFR dan tujuan lingkungan terhadap threats / OSP, apabila didefinisikan', 'textarea', false, ['eals' => ['EAL1']]),
        ]],
        'specification' => ['title' => 'TOE Summary Specification', 'component' => 'ASE_TSS.1', 'reference' => 'Part 3 §9.8, pp.61–62', 'fields' => [
            'functions' => $table('Implementasi fungsi keamanan', ['name' => 'Security function', 'sfr' => 'Related SFR / elements', 'implementation' => 'Implementation / mechanism / processing flow', 'conditions' => 'Enforcement conditions / roles / parameters', 'behaviour' => 'Success / failure behaviour', 'interfaces' => 'Interfaces / dependencies / limitations', 'evidence' => 'Supporting evidence reference']),
        ]],
    ],
];