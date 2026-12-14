<?php

namespace App\Services;

use App\Models\Starkes\StarkesBab;
use App\Models\Starkes\StarkesEp;
use App\Models\Starkes\StarkesPenilaian;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Smart Importer & Template Generator untuk Master EP STARKES (.xlsx & .csv).
 * Menggunakan ZipArchive jika tersedia, atau pure-PHP ZIP (zlib) + SimpleXML
 * sehingga tidak membutuhkan paket composer tambahan.
 */
class StarkesImportService
{
    /**
     * Impor file Excel (.xlsx) atau CSV (.csv) ke tbl_starkes_ep (dan opsional tbl_starkes_penilaian).
     *
     * @return array{
     *     sheet_name: string,
     *     header_row: int,
     *     total_data_rows: int,
     *     created: int,
     *     updated: int,
     *     duplicates_skipped: int,
     *     scores_imported: int,
     *     failed: int,
     *     errors: array<int, string>,
     *     babs_created: array<int, string>
     * }
     */
    public function importFile(
        string $filePath,
        string $extension,
        ?int $periodeId = null,
        bool $importScores = false,
        ?int $userId = null
    ): array {
        $ext = strtolower(trim($extension));

        if ($ext === 'csv') {
            $sheetName = 'CSV';
            $rows = $this->readCsvRows($filePath);
        } elseif ($ext === 'xlsx') {
            [$sheetName, $rows] = $this->readXlsxRows($filePath);
        } else {
            throw new RuntimeException('Format file tidak didukung. Gunakan file .xlsx atau .csv.');
        }

        if (empty($rows)) {
            throw new RuntimeException('File kosong atau tidak memiliki baris data yang terbaca.');
        }

        // 1. Deteksi baris header otomatis (maksimal 15 baris pertama)
        [$headerRowNumber, $colMap] = $this->detectHeaderRow($rows);
        if ($headerRowNumber === null || !isset($colMap['bab'], $colMap['kode_ep'])) {
            throw new RuntimeException(
                'Header kolom tidak ditemukan. Pastikan file memiliki kolom "Bab" dan "Standar / EP" (atau "Kode EP").'
            );
        }

        $babByKode = StarkesBab::query()
            ->get()
            ->keyBy(fn (StarkesBab $b) => strtoupper(trim($b->kode)));

        $maxBabUrutan = (int) ($babByKode->max('urutan') ?? 16);
        $nextEpUrutanByBab = DB::table('tbl_starkes_ep')
            ->select('bab_id', DB::raw('COALESCE(MAX(urutan), 0) as max_urutan'))
            ->groupBy('bab_id')
            ->pluck('max_urutan', 'bab_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $created = 0;
        $updated = 0;
        $duplicatesSkipped = 0;
        $scoresImported = 0;
        $failed = 0;
        $totalDataRows = 0;
        $errors = [];
        $babsCreated = [];
        $seenInFile = [];

        DB::transaction(function () use (
            $rows,
            $headerRowNumber,
            $colMap,
            $periodeId,
            $importScores,
            $userId,
            &$babByKode,
            &$maxBabUrutan,
            &$nextEpUrutanByBab,
            &$created,
            &$updated,
            &$duplicatesSkipped,
            &$scoresImported,
            &$failed,
            &$totalDataRows,
            &$errors,
            &$babsCreated,
            &$seenInFile
        ) {
            foreach ($rows as $rowNum => $rowCells) {
                if ($rowNum <= $headerRowNumber) {
                    continue;
                }

                $babRaw = $this->cellText($rowCells, $colMap['bab']);
                $kodeEpRaw = $this->cellText($rowCells, $colMap['kode_ep']);
                $elemenRaw = isset($colMap['elemen_penilaian'])
                    ? $this->cellText($rowCells, $colMap['elemen_penilaian'])
                    : '';

                // Lewati baris yang benar-benar kosong
                if ($babRaw === '' && $kodeEpRaw === '' && $elemenRaw === '') {
                    continue;
                }

                $totalDataRows++;

                $babKode = strtoupper(preg_replace('/\s+/', '', $babRaw));
                $kodeEp = preg_replace('/\s+/', ' ', trim($kodeEpRaw));

                if ($babKode === '' || $kodeEp === '') {
                    $failed++;
                    if (count($errors) < 15) {
                        $errors[] = "Baris {$rowNum}: Kolom Bab atau Standar / EP kosong.";
                    }
                    continue;
                }

                if ($elemenRaw === '') {
                    $elemenRaw = $kodeEp;
                }

                // Cocokkan Bab berdasarkan kode (atau buat Bab baru jika belum ada)
                if (!isset($babByKode[$babKode])) {
                    $maxBabUrutan++;
                    $newBab = StarkesBab::create([
                        'kode'     => substr($babKode, 0, 20),
                        'nama'     => $babKode,
                        'kelompok' => 'MRS',
                        'urutan'   => $maxBabUrutan,
                        'is_aktif' => true,
                    ]);
                    $babByKode[$babKode] = $newBab;
                    $babsCreated[] = $babKode;
                }

                /** @var StarkesBab $bab */
                $bab = $babByKode[$babKode];
                $babId = (int) $bab->id;

                // Deduplikasi otomatis per (bab_id, kode_ep) pada file multi-unit
                $dedupKey = $babId . '|' . mb_strtolower($kodeEp, 'UTF-8');
                if (isset($seenInFile[$dedupKey])) {
                    $duplicatesSkipped++;
                    continue;
                }
                $seenInFile[$dedupKey] = true;

                $kodeMetode = isset($colMap['kode_metode'])
                    ? $this->nullableLimit($this->cellText($rowCells, $colMap['kode_metode']), 40)
                    : null;
                $buktiRegulasi = isset($colMap['bukti_regulasi'])
                    ? $this->nullableText($this->cellText($rowCells, $colMap['bukti_regulasi']))
                    : null;
                $metodeAudit = isset($colMap['metode_audit'])
                    ? $this->nullableText($this->cellText($rowCells, $colMap['metode_audit']))
                    : null;
                $opsiSkorRaw = isset($colMap['opsi_skor'])
                    ? $this->cellText($rowCells, $colMap['opsi_skor'])
                    : '';
                $opsiSkor = $this->normalizeOpsiSkor($opsiSkorRaw);

                $existingEp = StarkesEp::query()
                    ->where('bab_id', $babId)
                    ->whereRaw('LOWER(kode_ep) = ?', [mb_strtolower($kodeEp, 'UTF-8')])
                    ->first();

                if ($existingEp) {
                    $existingEp->update([
                        'kode_ep'          => substr($kodeEp, 0, 100),
                        'elemen_penilaian' => $elemenRaw,
                        'kode_metode'      => $kodeMetode,
                        'bukti_regulasi'   => $buktiRegulasi,
                        'metode_audit'     => $metodeAudit,
                        'opsi_skor'        => $opsiSkor,
                        'is_aktif'         => true,
                    ]);
                    $ep = $existingEp;
                    $updated++;
                } else {
                    $nextUrutan = ($nextEpUrutanByBab[$babId] ?? 0) + 1;
                    $nextEpUrutanByBab[$babId] = $nextUrutan;

                    $ep = StarkesEp::create([
                        'bab_id'           => $babId,
                        'kode_ep'          => substr($kodeEp, 0, 100),
                        'elemen_penilaian' => $elemenRaw,
                        'kode_metode'      => $kodeMetode,
                        'bukti_regulasi'   => $buktiRegulasi,
                        'metode_audit'     => $metodeAudit,
                        'opsi_skor'        => $opsiSkor,
                        'urutan'           => $nextUrutan,
                        'is_aktif'         => true,
                    ]);
                    $created++;
                }

                // Opsional: impor skor yang sudah terisi ke periode terpilih
                if ($importScores && $periodeId && isset($colMap['skor'])) {
                    $rawSkor = strtoupper(trim($this->cellText($rowCells, $colMap['skor'])));
                    $normalizedSkor = $this->normalizeScore($rawSkor, $opsiSkor);
                    if ($normalizedSkor !== null) {
                        $temuan = isset($colMap['temuan'])
                            ? $this->nullableText($this->cellText($rowCells, $colMap['temuan']))
                            : null;
                        $rekomendasi = isset($colMap['rekomendasi_rtl'])
                            ? $this->nullableText($this->cellText($rowCells, $colMap['rekomendasi_rtl']))
                            : null;
                        $pic = isset($colMap['pic'])
                            ? $this->nullableLimit($this->cellText($rowCells, $colMap['pic']), 150)
                            : null;
                        $targetSelesai = isset($colMap['target_selesai'])
                            ? $this->parseDateValue($this->cellText($rowCells, $colMap['target_selesai']))
                            : null;
                        $statusTlRaw = isset($colMap['status_tl'])
                            ? $this->cellText($rowCells, $colMap['status_tl'])
                            : '';
                        $statusTl = in_array($normalizedSkor, ['5', '0'], true)
                            ? $this->normalizeStatusTl($statusTlRaw)
                            : null;

                        StarkesPenilaian::updateOrCreate(
                            [
                                'periode_id' => $periodeId,
                                'ep_id'      => $ep->id,
                            ],
                            [
                                'skor'            => $normalizedSkor,
                                'temuan'          => $temuan,
                                'rekomendasi_rtl' => $rekomendasi,
                                'pic'             => $pic,
                                'target_selesai'  => $targetSelesai,
                                'status_tl'       => $statusTl,
                                'dinilai_oleh'    => $userId,
                                'dinilai_at'      => now(),
                            ]
                        );
                        $scoresImported++;
                    }
                }
            }
        });

        return [
            'sheet_name'         => $sheetName,
            'header_row'         => $headerRowNumber,
            'total_data_rows'    => $totalDataRows,
            'created'            => $created,
            'updated'            => $updated,
            'duplicates_skipped' => $duplicatesSkipped,
            'scores_imported'    => $scoresImported,
            'failed'             => $failed,
            'errors'             => $errors,
            'babs_created'       => $babsCreated,
        ];
    }

    /**
     * Buat file template .xlsx siap unduh di direktori temporary.
     */
    public function generateTemplateXlsx(): string
    {
        $headers = [
            'Bab',
            'Standar / EP',
            'Elemen Penilaian',
            'Kode',
            'Bukti / Regulasi',
            'Metode Audit',
            'Opsi Skor',
        ];

        $sampleRows = [
            [
                'TKRS',
                'TKRS 1 EP a',
                'Pemilik menetapkan visi, misi, dan struktur organisasi rumah sakit secara tertulis.',
                'R',
                'SK Struktur Organisasi, Visi & Misi RS, Hospital Bylaws',
                'Telusur dokumen regulasi',
                '10-0',
            ],
            [
                'SKP',
                'SKP 1 EP 1',
                'Rumah sakit menerapkan identifikasi pasien menggunakan minimal 2 identitas sebelum tindakan.',
                'D/W/O',
                'SPO Identifikasi Pasien, gelang identitas, observasi kepatuhan',
                'Observasi lapangan & wawancara staf',
                '10-5-0',
            ],
        ];

        $allRows = array_merge([$headers], $sampleRows);

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols>'
            . '<col min="1" max="1" width="12" customWidth="1"/>'
            . '<col min="2" max="2" width="18" customWidth="1"/>'
            . '<col min="3" max="3" width="52" customWidth="1"/>'
            . '<col min="4" max="4" width="12" customWidth="1"/>'
            . '<col min="5" max="5" width="38" customWidth="1"/>'
            . '<col min="6" max="6" width="28" customWidth="1"/>'
            . '<col min="7" max="7" width="14" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>';

        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $styleAttr = $rowNum === 1 ? ' s="1"' : '';
            $sheetXml .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $val) {
                $colLetter = $this->columnIndexToLetter($cIdx);
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetXml .= '<c r="' . $colLetter . $rowNum . '" t="inlineStr"' . $styleAttr . '>'
                    . '<is><t>' . $escaped . '</t></is></c>';
            }
            $sheetXml .= '</row>';
        }

        $sheetXml .= '</sheetData></worksheet>';

        $entries = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="CHECKLIST" sheetId="1" r:id="rId1"/></sheets>'
                . '</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2">'
                . '<font><sz val="10"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                . '</fonts>'
                . '<fills count="3">'
                . '<fill><patternFill patternType="none"/></fill>'
                . '<fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FF007774"/></patternFill></fill>'
                . '</fills>'
                . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="2">'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
                . '</cellXfs>'
                . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        $tmpPath = tempnam(sys_get_temp_dir(), 'starkes_tpl_');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat file temporary template.');
        }

        $xlsxPath = $tmpPath . '.xlsx';
        @unlink($tmpPath);

        $this->writeZipEntries($xlsxPath, $entries);

        return $xlsxPath;
    }

    /**
     * Deteksi baris header (maksimal 15 baris pertama) dan petakan indeks kolom.
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array{0:?int, 1:array<string, int>}
     */
    private function detectHeaderRow(array $rows): array
    {
        $checked = 0;
        foreach ($rows as $rowNum => $cells) {
            $checked++;
            if ($checked > 20) {
                break;
            }

            $map = [];
            foreach ($cells as $colIdx => $rawVal) {
                $h = strtolower(preg_replace('/\s+/', ' ', trim((string) $rawVal)));
                if ($h === '') {
                    continue;
                }

                if ($h === 'bab' && !isset($map['bab'])) {
                    $map['bab'] = $colIdx;
                } elseif (
                    !isset($map['kode_ep'])
                    && (
                        str_contains($h, 'standar')
                        || $h === 'kode ep'
                        || $h === 'kode_ep'
                        || $h === 'ep'
                    )
                ) {
                    $map['kode_ep'] = $colIdx;
                } elseif (!isset($map['elemen_penilaian']) && str_contains($h, 'elemen penilaian')) {
                    $map['elemen_penilaian'] = $colIdx;
                } elseif (
                    !isset($map['kode_metode'])
                    && ($h === 'kode' || $h === 'kode metode' || $h === 'kode_metode')
                ) {
                    $map['kode_metode'] = $colIdx;
                } elseif (
                    !isset($map['bukti_regulasi'])
                    && (str_contains($h, 'bukti') || str_contains($h, 'regulasi'))
                ) {
                    $map['bukti_regulasi'] = $colIdx;
                } elseif (
                    !isset($map['metode_audit'])
                    && (str_contains($h, 'metode audit') || $h === 'metode_audit' || $h === 'metode')
                ) {
                    $map['metode_audit'] = $colIdx;
                } elseif (
                    !isset($map['opsi_skor'])
                    && (str_contains($h, 'opsi skor') || $h === 'opsi_skor')
                ) {
                    $map['opsi_skor'] = $colIdx;
                } elseif (!isset($map['skor']) && $h === 'skor') {
                    $map['skor'] = $colIdx;
                } elseif (
                    !isset($map['temuan'])
                    && (str_contains($h, 'temuan') || str_contains($h, 'catatan auditor'))
                ) {
                    $map['temuan'] = $colIdx;
                } elseif (
                    !isset($map['rekomendasi_rtl'])
                    && (str_contains($h, 'rekomendasi') || str_contains($h, 'rtl'))
                ) {
                    $map['rekomendasi_rtl'] = $colIdx;
                } elseif (!isset($map['pic']) && $h === 'pic') {
                    $map['pic'] = $colIdx;
                } elseif (!isset($map['target_selesai']) && str_contains($h, 'target')) {
                    $map['target_selesai'] = $colIdx;
                } elseif (
                    !isset($map['status_tl'])
                    && (str_contains($h, 'status tl') || $h === 'status_tl')
                ) {
                    $map['status_tl'] = $colIdx;
                }
            }

            if (isset($map['bab'], $map['kode_ep'])) {
                return [(int) $rowNum, $map];
            }
        }

        return [null, []];
    }

    /**
     * Baca workbook .xlsx dan pilih sheet CHECKLIST (jika ada) atau sheet pertama.
     *
     * @return array{0:string, 1:array<int, array<int, string>>}
     */
    private function readXlsxRows(string $filePath): array
    {
        $entries = $this->readZipEntries($filePath);

        if (!isset($entries['xl/workbook.xml'])) {
            throw new RuntimeException('File .xlsx tidak valid (xl/workbook.xml tidak ditemukan).');
        }

        $wbXml = @simplexml_load_string($entries['xl/workbook.xml']);
        if (!$wbXml) {
            throw new RuntimeException('Gagal membaca struktur xl/workbook.xml.');
        }

        $wbXml->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $sheetNodes = $wbXml->xpath('//m:sheet') ?: [];
        if (empty($sheetNodes)) {
            throw new RuntimeException('Workbook tidak memiliki worksheet.');
        }

        // Peta rId -> target path dari xl/_rels/workbook.xml.rels
        $relMap = [];
        if (isset($entries['xl/_rels/workbook.xml.rels'])) {
            $relsXml = @simplexml_load_string($entries['xl/_rels/workbook.xml.rels']);
            if ($relsXml) {
                foreach ($relsXml->Relationship as $rel) {
                    $attrs = $rel->attributes();
                    $id = (string) ($attrs['Id'] ?? '');
                    $target = ltrim((string) ($attrs['Target'] ?? ''), '/');
                    if (!str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    $relMap[$id] = $target;
                }
            }
        }

        // Pilih sheet 'CHECKLIST' (case-insensitive) jika tersedia; jika tidak, sheet pertama
        $selectedName = '';
        $selectedTarget = '';
        foreach ($sheetNodes as $idx => $sheet) {
            $attrs = $sheet->attributes();
            $relAttrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $name = (string) ($attrs['name'] ?? ('Sheet' . ($idx + 1)));
            $rId = (string) ($relAttrs['id'] ?? '');
            $target = $relMap[$rId] ?? ('xl/worksheets/sheet' . ($idx + 1) . '.xml');

            if ($idx === 0) {
                $selectedName = $name;
                $selectedTarget = $target;
            }
            if (strtoupper(trim($name)) === 'CHECKLIST') {
                $selectedName = $name;
                $selectedTarget = $target;
                break;
            }
        }

        if (!isset($entries[$selectedTarget])) {
            throw new RuntimeException("Worksheet '{$selectedName}' ({$selectedTarget}) tidak ditemukan di dalam file.");
        }

        // Parse Shared Strings (jika ada)
        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $ssXml = @simplexml_load_string($entries['xl/sharedStrings.xml']);
            if ($ssXml) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $buf = '';
                        foreach ($si->r as $run) {
                            $buf .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $buf;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // Parse rows pada worksheet terpilih
        $sheetXml = @simplexml_load_string($entries[$selectedTarget]);
        if (!$sheetXml) {
            throw new RuntimeException("Gagal mem-parsing XML worksheet '{$selectedName}'.");
        }

        $rows = [];
        if (isset($sheetXml->sheetData->row)) {
            foreach ($sheetXml->sheetData->row as $rowNode) {
                $rowAttrs = $rowNode->attributes();
                $rowNum = (int) ($rowAttrs['r'] ?? (count($rows) + 1));
                $cells = [];
                $fallbackCol = 0;

                foreach ($rowNode->c as $cNode) {
                    $cAttrs = $cNode->attributes();
                    $ref = (string) ($cAttrs['r'] ?? '');
                    if ($ref !== '' && preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
                        $colIdx = $this->columnLetterToIndex($m[1]);
                        $fallbackCol = $colIdx + 1;
                    } else {
                        $colIdx = $fallbackCol++;
                    }

                    $type = (string) ($cAttrs['t'] ?? '');
                    $val = '';
                    if ($type === 's') {
                        $ssIdx = (int) ($cNode->v ?? -1);
                        $val = $sharedStrings[$ssIdx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        if (isset($cNode->is->t)) {
                            $val = (string) $cNode->is->t;
                        } elseif (isset($cNode->is->r)) {
                            foreach ($cNode->is->r as $run) {
                                $val .= (string) ($run->t ?? '');
                            }
                        }
                    } elseif ($type === 'b') {
                        $val = ((string) ($cNode->v ?? '0')) === '1' ? 'TRUE' : 'FALSE';
                    } else {
                        $val = (string) ($cNode->v ?? '');
                    }

                    $cells[$colIdx] = $val;
                }

                $rows[$rowNum] = $cells;
            }
        }

        return [$selectedName, $rows];
    }

    /**
     * Baca file CSV (mendukung delimiter koma atau titik koma dan BOM UTF-8).
     *
     * @return array<int, array<int, string>>
     */
    private function readCsvRows(string $filePath): array
    {
        $fh = @fopen($filePath, 'rb');
        if (!$fh) {
            throw new RuntimeException('Gagal membuka file CSV.');
        }

        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);
            return [];
        }

        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($fh);

        $rows = [];
        $rowNum = 0;
        while (($data = fgetcsv($fh, 0, $delimiter)) !== false) {
            $rowNum++;
            if ($rowNum === 1 && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
            }
            $rows[$rowNum] = array_map(fn ($v) => (string) $v, $data);
        }

        fclose($fh);

        return $rows;
    }

    /**
     * Baca seluruh entri file dari arsip ZIP (.xlsx).
     * Menggunakan ZipArchive jika tersedia, atau pure-PHP ZIP reader via zlib.
     *
     * @return array<string, string>
     */
    private function readZipEntries(string $filePath): array
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) !== true) {
                throw new RuntimeException('Gagal membuka arsip .xlsx.');
            }
            $entries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $content = $zip->getFromIndex($i);
                if ($name !== false && $content !== false) {
                    $entries[$name] = $content;
                }
            }
            $zip->close();
            return $entries;
        }

        $data = @file_get_contents($filePath);
        if ($data === false || strlen($data) < 22) {
            throw new RuntimeException('File .xlsx tidak dapat dibaca atau rusak.');
        }

        $eocdPos = strrpos($data, "PK\x05\x06");
        if ($eocdPos === false) {
            throw new RuntimeException('Format ZIP pada file .xlsx tidak valid.');
        }

        $eocd = unpack(
            'vdisc/vcdDisc/ventriesDisc/ventriesTotal/VcdSize/VcdOffset/vcommentLen',
            substr($data, $eocdPos + 4, 18)
        );
        if (!$eocd) {
            throw new RuntimeException('Gagal membaca header End-of-Central-Directory .xlsx.');
        }

        $pos = (int) $eocd['cdOffset'];
        $totalEntries = (int) $eocd['entriesTotal'];
        $entries = [];

        for ($i = 0; $i < $totalEntries; $i++) {
            if (substr($data, $pos, 4) !== "PK\x01\x02") {
                break;
            }
            $cd = unpack(
                'vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlhOffset',
                substr($data, $pos + 4, 42)
            );
            $name = substr($data, $pos + 46, (int) $cd['nameLen']);
            $pos += 46 + (int) $cd['nameLen'] + (int) $cd['extraLen'] + (int) $cd['commentLen'];

            $lhOffset = (int) $cd['lhOffset'];
            if (substr($data, $lhOffset, 4) !== "PK\x03\x04") {
                continue;
            }
            $lh = unpack(
                'vver/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen',
                substr($data, $lhOffset + 4, 26)
            );
            $dataOffset = $lhOffset + 30 + (int) $lh['nameLen'] + (int) $lh['extraLen'];
            $raw = substr($data, $dataOffset, (int) $cd['compSize']);

            if ((int) $cd['method'] === 0) {
                $entries[$name] = $raw;
            } elseif ((int) $cd['method'] === 8) {
                $inflated = @gzinflate($raw);
                if ($inflated !== false) {
                    $entries[$name] = $inflated;
                }
            }
        }

        return $entries;
    }

    /**
     * Tulis arsip ZIP (.xlsx) menggunakan ZipArchive jika ada, atau pure-PHP ZIP writer (zlib).
     *
     * @param  array<string, string>  $entries
     */
    private function writeZipEntries(string $targetPath, array $entries): void
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($targetPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat arsip .xlsx template.');
            }
            foreach ($entries as $name => $content) {
                $zip->addFromString($name, $content);
            }
            $zip->close();
            return;
        }

        $localChunks = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $name => $content) {
            $uncompSize = strlen($content);
            $crc = crc32($content) & 0xFFFFFFFF;
            $compressed = function_exists('gzdeflate') ? gzdeflate($content, 6) : false;
            if ($compressed !== false) {
                $method = 8;
                $payload = $compressed;
            } else {
                $method = 0;
                $payload = $content;
            }
            $compSize = strlen($payload);
            $nameLen = strlen($name);

            $localHeader = "PK\x03\x04"
                . pack('vvvvvVVVvv', 20, 0, $method, 0, 0, $crc, $compSize, $uncompSize, $nameLen, 0)
                . $name;
            $localChunks .= $localHeader . $payload;

            $centralDir .= "PK\x01\x02"
                . pack('vvvvvvVVVvvvvvVV', 20, 20, 0, $method, 0, 0, $crc, $compSize, $uncompSize, $nameLen, 0, 0, 0, 0, 0, $offset)
                . $name;

            $offset += strlen($localHeader) + $compSize;
            $count++;
        }

        $eocd = "PK\x05\x06"
            . pack('vvvvVVv', 0, 0, $count, $count, strlen($centralDir), $offset, 0);

        if (@file_put_contents($targetPath, $localChunks . $centralDir . $eocd) === false) {
            throw new RuntimeException('Gagal menulis file template .xlsx.');
        }
    }

    private function columnLetterToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return $index - 1;
    }

    private function columnIndexToLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $n = intdiv($n - 1, 26);
        }
        return $letter;
    }

    /**
     * @param  array<int, string>  $cells
     */
    private function cellText(array $cells, int $colIdx): string
    {
        return trim((string) ($cells[$colIdx] ?? ''));
    }

    private function nullableText(string $val): ?string
    {
        $v = trim($val);
        return $v === '' ? null : $v;
    }

    private function nullableLimit(string $val, int $max): ?string
    {
        $v = trim($val);
        if ($v === '') {
            return null;
        }
        return mb_substr($v, 0, $max, 'UTF-8');
    }

    private function normalizeOpsiSkor(string $raw): string
    {
        $clean = preg_replace('/\s+/', '', str_replace(['–', '—', '_'], '-', trim($raw)));
        if ($clean === '10-0' || $clean === '10/0') {
            return StarkesEp::OPSI_10_0;
        }
        return StarkesEp::OPSI_10_5_0;
    }

    private function normalizeScore(string $raw, string $opsiSkor): ?string
    {
        if ($raw === '') {
            return null;
        }
        if ($raw === 'TDD') {
            return 'TDD';
        }
        if (is_numeric($raw)) {
            $num = (int) round((float) $raw);
            if ($num === 10) {
                return '10';
            }
            if ($num === 0) {
                return '0';
            }
            if ($num === 5 && $opsiSkor !== StarkesEp::OPSI_10_0) {
                return '5';
            }
        }
        return null;
    }

    private function normalizeStatusTl(string $raw): string
    {
        $low = strtolower(trim($raw));
        if (str_contains($low, 'selesai') || str_contains($low, 'done')) {
            return StarkesPenilaian::STATUS_SELESAI;
        }
        if (str_contains($low, 'proses') || str_contains($low, 'progress')) {
            return StarkesPenilaian::STATUS_PROSES;
        }
        return StarkesPenilaian::STATUS_BELUM;
    }

    private function parseDateValue(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        // Excel serial date number (misal 46022)
        if (is_numeric($raw) && (float) $raw > 25000 && (float) $raw < 75000) {
            try {
                return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $raw))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
