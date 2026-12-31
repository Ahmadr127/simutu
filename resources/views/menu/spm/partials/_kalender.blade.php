@php
    $selectedSpmUnits = $selectedSpmUnits ?? ($selectedSpm->units_list ?? []);
    $editableUnitIds = $editableUnitIds ?? ($selectedSpm->editable_unit_ids ?? []);
    $calendarUnitId = (int) ($calendarUnitId ?? ($selectedSpm->default_calendar_unit_id ?? ($selectedSpm->unit_id ?? 0)));
    $calendarUnitName = $calendarUnitName ?? ($selectedSpm->nama_unit ?? '-');
    $isPartnerUnitReadOnly = !empty($isPartnerUnitReadOnly);
    $isCalendarReadOnly = !empty($isCalendarReadOnly);
    $isMultiUnitCal = count($selectedSpmUnits) > 1;
@endphp

@if (!isset($noWrapper) || !$noWrapper)
    <div class="{{ $colClass ?? 'col-5 col-lg-5 col-md-5' }} px-2">
@endif
    <div class="card" id="kalenderSection"
        data-spm-id="{{ $selectedSpmId ?? '' }}"
        data-calendar-unit-id="{{ $calendarUnitId }}"
        data-calendar-unit-name="{{ $calendarUnitName }}"
        data-read-only="{{ $isCalendarReadOnly ? '1' : '0' }}">
        <div class="card-header">
            <div class="d-flex justify-content-center align-items-center text-center">
                <div>
                    <h5 class="mb-1">{{ $selectedSpm->nama_spm ?? 'Tidak ada data' }}</h5>
                    <small class="text-muted">
                        {{ $calendarUnitName }} — {{ $kalenderData['bulanNama'] ?? '' }} {{ $tahun ?? '' }}
                    </small>
                </div>
            </div>

            {{-- Switcher Pill Unit saat SPM Multi-Unit --}}
            @if ($isMultiUnitCal)
                <div class="mt-3 pt-2 border-top">
                    <div class="small text-muted text-center mb-2" style="font-size: 0.72rem;">
                        <i class="bi bi-diagram-2 me-1"></i>Pilih unit untuk melihat atau mengisi kalender harian:
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-1">
                        @foreach ($selectedSpmUnits as $su)
                            @php
                                $uId = (int) $su['id'];
                                $isActiveUnit = $uId === $calendarUnitId;
                                $isEditableUnit = in_array($uId, $editableUnitIds, true);
                            @endphp
                            <button type="button"
                                onclick="loadCalendar({{ (int) $selectedSpmId }}, {{ $uId }})"
                                class="btn btn-sm d-inline-flex align-items-center gap-1 {{ $isActiveUnit ? ($isEditableUnit ? 'btn-primary' : 'btn-secondary') : ($isEditableUnit ? 'btn-outline-primary' : 'btn-outline-secondary') }}"
                                style="font-size: 0.74rem; padding: 0.25rem 0.6rem; border-radius: 999px;"
                                title="{{ $isEditableUnit ? 'Unit Anda — Dapat Diisi' : 'Unit Mitra — Lihat Saja' }}">
                                <i class="bi {{ $isEditableUnit ? 'bi-pencil-square' : 'bi-eye' }}"></i>
                                <span>{{ $su['nama_unit'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-center gap-3 mt-2" style="font-size: 0.69rem;">
                        <span class="text-primary"><i class="bi bi-pencil-square me-1"></i>Dapat Diisi</span>
                        <span class="text-secondary"><i class="bi bi-eye me-1"></i>Lihat Saja (Unit Mitra)</span>
                    </div>
                </div>
            @endif
        </div>

        <div class="card-body">
            @if ($isPartnerUnitReadOnly)
                <div class="alert alert-secondary border-0 py-2 px-3 mb-3 d-flex align-items-center gap-2"
                    style="font-size: 0.78rem; border-radius: 8px;">
                    <i class="bi bi-eye-fill flex-shrink-0"></i>
                    <span>
                        Mode <strong>Lihat Saja</strong> untuk unit mitra <strong>{{ $calendarUnitName }}</strong>.
                        Pengisian data hanya dapat dilakukan pada unit Anda sendiri.
                    </span>
                </div>
            @endif

            <div class="calendar-grid border-0 shadow-sm rounded-3">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                    <div class="calendar-header">{{ $hari }}</div>
                @endforeach

                @for ($i = 0; $i < $kalenderData['skip']; $i++)
                    <div class="calendar-day bg-light"></div>
                @endfor

                @for ($d = 1; $d <= $kalenderData['daysInMonth']; $d++)
                    @php
                        $tglFull = Carbon\Carbon::create($tahun, $bulan, $d)->format('Y-m-d');
                        $isToday = $tglFull == date('Y-m-d');
                        $pengisian = $kalenderData['dataPengisian']->get($tglFull);
                        $sudahIsi = $pengisian !== null;
                        $onClick = $onClickAction ?? 'handleDateClick';
                        $dayClickable = $sudahIsi || !$isCalendarReadOnly;
                    @endphp

                    <div class="calendar-day {{ !$dayClickable ? 'bg-light bg-opacity-50' : '' }}"
                        onclick="{{ $onClick }}(
                            '{{ $tglFull }}',
                            {{ $sudahIsi ? 'true' : 'false' }},
                            {{ $sudahIsi ? $pengisian->id : 'null' }},
                            {{ $isCalendarReadOnly ? 'true' : 'false' }})"
                        style="cursor: {{ $dayClickable ? 'pointer' : 'not-allowed' }};">
                        <span class="{{ $isToday ? 'today-highlight' : '' }}">{{ $d }}</span>

                        <div class="d-block mt-1 text-center">
                            @if ($sudahIsi)
                                <span class="dot bg-success d-block mx-auto mb-1"></span>
                                <small class="text-muted fw-semibold" style="font-size: 0.75rem;">
                                    @php
                                        $num = (float)$pengisian->numerator;
                                        $den = (float)$pengisian->denominator;
                                        $fmtNum = (floor($num) == $num) ? number_format($num, 0, ',', '.') : rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
                                        $fmtDen = (floor($den) == $den) ? number_format($den, 0, ',', '.') : rtrim(rtrim(number_format($den, 2, ',', '.'), '0'), ',');
                                    @endphp
                                    {{ $fmtNum }} / {{ $fmtDen }}
                                </small>
                            @else
                                <span class="dot border d-block mx-auto"></span>
                            @endif
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
@if (!isset($noWrapper) || !$noWrapper)
    </div>
@endif
