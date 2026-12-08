<?php

namespace App\Models\Ikp;

/**
 * Master checklist: CK01 Faktor Mitigasi (C8), CK02 Tindakan Perbaikan (C13),
 * CK03 Tindakan Mengurangi Risiko (C14). Level 2 = sub kelompok, level 3 = butir checklist.
 */
class IkpChecklistTindakan extends IkpHierarchicalMaster
{
    protected $table = 'tbl_ikp_checklist_tindakan';
}
