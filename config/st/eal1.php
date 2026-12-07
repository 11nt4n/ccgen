<?php
// Package reference metadata, not a product certification claim.
return [
 'name' => 'Evaluation assurance level 1 (EAL1) — Functionally tested',
 'type' => 'Assurance package',
 'st_type' => 'Limited ST',
 'source' => 'CC:2022 Revision 1, Part 5, sections 4.4.2.1–4.4.2.5, Table 2, pp.14–15',
 'url' => 'https://www.commoncriteriaportal.org/files/ccfiles/CC2022PART5R1.pdf',
 'overview' => [
  'EAL1 supports situations requiring some confidence in correct operation where security threats are not considered serious. Independent assurance can support evidence of due care in protecting personal or similar information.',
  'EAL1 requires a limited ST. The required TOE SFRs may be stated directly; deriving them from threats, organisational security policies and assumptions through security objectives is not required.',
  'Evaluation covers the TOE supplied to customers, independent testing against its specification and examination of the supplied guidance. It is intended to be feasible without developer assistance and with minimal outlay.',
  'The evaluation provides evidence of behaviour consistent with the TOE documentation.',
 ],
 'objectives' => [
  'A basic level of assurance is obtained by analysing the limited ST and its SFRs alongside functional/interface specifications and guidance to understand security behaviour.',
  'Supporting activities include a public-domain search for potential vulnerabilities and independent functional and penetration testing of the TSF.',
  'The TOE and relevant evaluation documents must be uniquely identified.',
 ],
 'components' => [
  ['class'=>'ADV: Development','id'=>'ADV_FSP.1','title'=>'Basic functional specification'],
  ['class'=>'AGD: Guidance documents','id'=>'AGD_OPE.1','title'=>'Operational user guidance'],
  ['class'=>'AGD: Guidance documents','id'=>'AGD_PRE.1','title'=>'Preparative procedures'],
  ['class'=>'ALC: Life-cycle support','id'=>'ALC_CMC.1','title'=>'Labelling of the TOE'],
  ['class'=>'ALC: Life-cycle support','id'=>'ALC_CMS.1','title'=>'TOE CM coverage'],
  ['class'=>'ASE: ST evaluation','id'=>'ASE_CCL.1','title'=>'Conformance claims'],
  ['class'=>'ASE: ST evaluation','id'=>'ASE_ECD.1','title'=>'Extended components definition'],
  ['class'=>'ASE: ST evaluation','id'=>'ASE_INT.1','title'=>'ST introduction'],
  ['class'=>'ASE: ST evaluation','id'=>'ASE_OBJ.1','title'=>'Security objectives for the operational environment'],
  ['class'=>'ASE: ST evaluation','id'=>'ASE_REQ.1','title'=>'Stated security requirements'],
  ['class'=>'ASE: ST evaluation','id'=>'ASE_TSS.1','title'=>'TOE summary specification'],
  ['class'=>'ATE: Tests','id'=>'ATE_IND.1','title'=>'Independent testing – conformance'],
  ['class'=>'AVA: Vulnerability assessment','id'=>'AVA_VAN.1','title'=>'Vulnerability survey'],
 ],
];
