<?php
// Authoring aids anchored to CC:2022 R1 Part 3; not a normative verdict engine.
$t=fn($label,$columns)=>['label'=>$label,'type'=>'table','required'=>true,'columns'=>$columns];
$x=fn($label)=>['label'=>$label,'type'=>'textarea','required'=>true];
$common=[
 'document_id'=>$x('Identitas unik dokumen bukti'),
 'document_version'=>$x('Versi, tanggal, penulis dan organisasi dokumen'),
 'toe_reference'=>$x('Identitas / versi / konfigurasi TOE yang dicakup dokumen'),
];
return [
 'version'=>'eal1-evidence-v1',
 'source'=>'https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART3R1.pdf',
 'components'=>[
 'ADV_FSP.1'=>['reference'=>'Part 3 §10.3.4, pp.74–75','fields'=>$common+[
  'interfaces'=>$t('Inventaris TSFI dan metode penggunaan (ADV_FSP.1.1C–.3C)',[
   'id'=>'TSFI ID','category'=>'SFR-enforcing / supporting / non-interfering','purpose'=>'Purpose','usage'=>'Method of use / invocation','parameters'=>'Parameters: type, direction, valid values','non_interference'=>'Non-interference rationale (if applicable)',
  ]),
  'sfr_tracing'=>$t('Pemetaan SFR ke TSFI (ADV_FSP.1.4C)',['sfr'=>'SFR / element ID','tsfi'=>'TSFI ID','explanation'=>'How interface implements / supports SFR']),
 ]],
 'AGD_OPE.1'=>['reference'=>'Part 3 §11.2.4, pp.99–100','fields'=>$common+[
  'roles'=>$t('Panduan per peran (AGD_OPE.1.1C–.3C)',['role'=>'User role','functions'=>'Functions / privileges / warnings','interfaces'=>'Secure interface use','parameters'=>'Security parameters / secure values']),
  'events'=>$t('Respons terhadap kejadian keamanan (.4C)',['role'=>'Role','event'=>'Security-relevant event','response'=>'Required action / security impact']),
  'modes'=>$t('Mode operasi, kegagalan dan pemulihan (.5C)',['mode'=>'Normal / failure / error mode','consequence'=>'Security consequences','procedure'=>'Secure recovery / operation']),
  'environment_controls'=>$t('Kontrol lingkungan per peran (.6C)',['objective'=>'OE. ID','role'=>'Responsible role','control'=>'Operational procedure']),
  'clarity'=>$x('Pemeriksaan kejelasan dan kelayakan langkah panduan (.7C)'),
 ]],
 'AGD_PRE.1'=>['reference'=>'Part 3 §11.3.4, p.101','fields'=>$common+[
  'acceptance'=>$t('Penerimaan TOE yang aman (.1C)',['step'=>'Step / order','action'=>'Acceptance / authenticity / integrity check','expected'=>'Expected evidence','failure'=>'Action on mismatch']),
  'installation'=>$t('Instalasi dan penyiapan lingkungan (.2C)',['step'=>'Step / order','prerequisite'=>'Prerequisites / OE. ID','action'=>'Secure installation / configuration','verification'=>'Verification / expected result']),
  'delivery'=>$x('Inventaris TOE yang diserahkan, prasyarat dan referensi prosedur; justifikasi jika instalasi tidak diperlukan'),
 ]],
 'ALC_CMC.1'=>['reference'=>'Part 3 §12.2.4, pp.104–105','fields'=>$common+[
  'unique_reference'=>$x('Referensi TOE unik yang digunakan secara konsisten (.1D)'),
  'labelling'=>$t('Pelabelan TOE dengan referensi unik (.1C)',['item'=>'Delivered TOE item','reference'=>'Unique reference / version','location'=>'Label / UI / command location','verification'=>'How user verifies identity']),
 ]],
 'ALC_CMS.1'=>['reference'=>'Part 3 §12.3.4, p.114','fields'=>$common+[
  'configuration_list'=>$t('Daftar konfigurasi TOE dan seluruh bukti evaluasi (.1C–.2C)',['id'=>'Unique configuration item ID','type'=>'TOE / evaluation evidence','name'=>'Name','version'=>'Version / revision','location'=>'Controlled location / reference','component'=>'Related SAR component']),
  'coverage'=>$x('Kelengkapan cakupan daftar: TOE dan bukti untuk seluruh SAR paket; jelaskan item yang belum tersedia'),
 ]],
 'ATE_IND.1'=>['reference'=>'Part 3 §13.5.4, pp.148–149','fields'=>$common+[
  'test_toe'=>$x('TOE yang disediakan dan kelayakannya untuk pengujian (.1D / .1C)'),
  'environment'=>$t('Lingkungan, alat dan prasyarat uji',['item'=>'Platform / tool / account / prerequisite','version'=>'Version / configuration','purpose'=>'Purpose / availability']),
  'access'=>$x('Instruksi akses TOE, reset data uji, panduan persiapan dan batas pengujian; jangan menyimpan password di sini'),
 ]],
 'AVA_VAN.1'=>['reference'=>'Part 3 §14.3.3, pp.154–155','fields'=>$common+[
  'test_toe'=>$x('Identitas dan kelayakan TOE untuk pengujian kerentanan (.1D / .1C)'),
  'environment'=>$x('Konfigurasi lingkungan operasional, prasyarat, akses pengujian dan batas ruang lingkup'),
 ]],
 ],
 'review_fields'=>[
  'reviewer_identity'=>$x('Nama evaluator / reviewer, organisasi dan referensi penugasan'),
  'review_date'=>['label'=>'Tanggal pencatatan review','type'=>'date','required'=>true],
  'review_record'=>$t('Catatan pemeriksaan bukti oleh reviewer',['element'=>'Element / evidence reference','finding'=>'Observation / finding','follow_up'=>'Follow-up / resolution / limitations']),
  'review_status'=>['label'=>'Status pencatatan internal (bukan keputusan sertifikasi)','type'=>'select','required'=>true,'options'=>['pending'=>'Menunggu pemeriksaan','findings'=>'Ada temuan / perlu perbaikan','recorded'=>'Hasil pemeriksaan telah dicatat']],
 ],
 'independent_tests'=>[
  'test_plan'=>$t('Rencana dan hasil uji independen ATE_IND.1.2E',['id'=>'Test ID','sfr'=>'SFR / TSFI','purpose'=>'Purpose / selection rationale','steps'=>'Steps / inputs / conditions','expected'=>'Expected result','actual'=>'Actual result / outcome','evidence'=>'Log / report reference']),
  'test_summary'=>$x('Cakupan sampel fungsi, hasil, penyimpangan dan keterbatasan uji independen'),
 ],
 'vulnerability_review'=>[
  'searches'=>$t('Pencarian sumber publik AVA_VAN.1.2E',['date'=>'Search date','source'=>'Public source / URL','query'=>'Query / product version','result'=>'Result (including no findings) / evidence']),
  'vulnerabilities'=>$t('Analisis kandidat kerentanan',['id'=>'CVE / advisory / candidate ID','source'=>'Source / date','applicability'=>'TOE applicability / rationale','conditions'=>'Preconditions / attack potential','disposition'=>'Disposition / evidence']),
  'penetration_tests'=>$t('Pengujian penetrasi AVA_VAN.1.3E',['id'=>'Test / candidate ID','setup'=>'Operational configuration / setup','steps'=>'Steps / inputs','expected'=>'Expected result','actual'=>'Actual result / evidence','conclusion'=>'Exploitability with Basic attack potential / limitations']),
  'vulnerability_summary'=>$x('Kesimpulan survei, hasil uji, potensi serangan Basic, residual risk dan keterbatasan; justifikasi eksplisit bila tidak ada kandidat'),
 ],
];
