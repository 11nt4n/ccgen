<?php
// Additional authoring fields; not a verified normative SFR catalogue.
$t=fn($label,$columns,$extra=[])=>['label'=>$label,'type'=>'table','required'=>true,'columns'=>$columns]+$extra;
$x=fn($label,$extra=[])=>['label'=>$label,'type'=>'textarea','required'=>true]+$extra;
return [
'introduction'=>[
'evaluated_configuration'=>$x('Konfigurasi evaluasi: edisi, platform, opsi, fitur aktif / nonaktif dan batas TOE'),
'delivery_inventory'=>$t('Inventaris TOE dan panduan', ['identifier'=>'Identifier / version','type'=>'Hardware / software / firmware / guidance','scope'=>'Included / excluded','delivery'=>'Delivery / identification']),
'environment_inventory'=>$t('Komponen lingkungan non-TOE', ['component'=>'Component','version'=>'Version / minimum specification','purpose'=>'Purpose / interface / trust boundary'],['required'=>false]),
],
'conformance'=>[
'cc_reference'=>$x('Versi lengkap CC, bagian, revisi, errata dan interpretasi yang digunakan'),
'pp_claims'=>$t('Detail setiap PP / PP-Configuration / module', ['reference'=>'Unique reference / version','conformance'=>'Conformance type','toe'=>'TOE type consistency','problem'=>'Security problem consistency','objectives'=>'Objectives consistency','requirements'=>'Requirements consistency'],['when'=>['pp','claimed']]),
'package_claims'=>$t('Klaim assurance / functional package', ['identifier'=>'Package / version / source','type'=>'Assurance / functional','claim'=>'Conformant / augmented / justification','scope'=>'Scope']),
'evaluation_methods'=>$x('Evaluation Methods / Evaluation Activities: identitas, versi, cakupan dan disposition; nyatakan tidak ada apabila tidak berlaku'),
'assurance_extension_rationale'=>$x('Konsistensi perluasan SAR terhadap PP / PP-Configuration serta dampak pada EM / EA',['when'=>['augmentation','claimed']]),
],
'extended'=>[
'extended_details'=>$t('Detail setiap extended component dan element', ['component'=>'Class / family / component ID','origin'=>'Why existing CC components are insufficient','hierarchy'=>'Family behaviour / levelling / hierarchy','element'=>'Element ID / requirement text','operations'=>'Permitted operations','dependencies'=>'Dependencies / rationale','management'=>'Management activities','audit'=>'Auditable events','evaluation'=>'Objective evaluation guidance'],['when'=>['has_extended','yes']]),
],
'objectives'=>[
'coverage_matrix'=>$t('Matriks problem ke objectives dan rationale kecukupan', ['problem'=>'Threat / OSP / assumption ID','type'=>'Threat / OSP / assumption','objective'=>'O. / OE. ID','rationale'=>'Counter / enforce / uphold; collective sufficiency'],['eals'=>['EAL2']]),
],
'requirements'=>[
'sfr_components'=>$t('SFR yang dipilih sesuai fungsi produk', ['identifier'=>'Component ID / iteration','title'=>'Title','source'=>'Part 2 / extended / version / page','scope'=>'Applicable TOE function']),
'sfr_elements'=>$t('Pernyataan lengkap setiap element SFR setelah operasi', ['component'=>'Component / iteration','element'=>'Element ID','statement'=>'Full instantiated requirement','source'=>'Source / version / page']),
'sfr_operations'=>$t('Operasi SFR: satu baris per operasi', ['element'=>'Element / iteration ID','type'=>'Assignment / selection / refinement / iteration','original'=>'Original operation','value'=>'Completed operation value','rationale'=>'Explanation / consistency'],['required'=>false]),
'operation_disposition'=>$x('Konvensi penandaan operasi dan konfirmasi semua operasi diselesaikan; jelaskan jika tidak ada operasi'),
'dependencies'=>$t('Dependency SFR dan SAR', ['requirement'=>'Requirement ID','dependency'=>'Required dependency / alternatives','fulfilment'=>'Selected component / not satisfied','rationale'=>'Hierarchy / alternative / non-satisfaction justification']),
'sar_statement'=>$x('Pernyataan SAR global seluruh TOE: baseline paket, sumber / revisi, tambahan dan extension'),
'additional_sars'=>$t('SAR tambahan / extended di luar baseline', ['identifier'=>'Component / element ID','statement'=>'Requirement text / source','reason'=>'Selection rationale','dependencies'=>'Dependencies / disposition'],['required'=>false]),
'sfr_objective_matrix'=>$t('Matriks SFR ke tujuan keamanan TOE', ['sfr'=>'SFR ID','objective'=>'TOE objective ID','rationale'=>'How SFR meets objective / collective sufficiency'],['eals'=>['EAL2']]),
'direct_coverage'=>$t('EAL1: rationale langsung jika threats / OSP didefinisikan', ['problem'=>'Threat / OSP ID','sfr'=>'SFR / environmental objective','rationale'=>'Countering / enforcement rationale'],['required'=>false,'eals'=>['EAL1']]),
],
'specification'=>[
'sfr_coverage'=>$t('Matriks seluruh SFR ke TSS', ['sfr'=>'SFR / element / iteration ID','function'=>'TSF function / TSS paragraph','explanation'=>'How implementation satisfies requirement']),
'consistency_review'=>$x('Konsistensi TSS dengan TOE overview, description, konfigurasi evaluasi dan seluruh SFR'),
],
];