<style>
    .st-panel {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
    }
    .st-kpi-card {
        background: #ffffff;
        border: 1px solid #eef2f6;
        border-radius: 12px;
        padding: 1rem 1.15rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        height: 100%;
    }
    .st-kpi-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        color: #64748b;
    }
    .st-kpi-value {
        font-size: 1.55rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .st-table th {
        font-size: 0.73rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #475569;
        background: #f8fafc;
        white-space: nowrap;
    }
    .st-table td {
        vertical-align: middle;
        font-size: 0.85rem;
    }
    .st-badge-status {
        display: inline-block;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .st-chip-kode {
        display: inline-block;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #334155;
        white-space: nowrap;
    }
    .st-chip-opsi-10-0 {
        display: inline-block;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        background: #fef3c7;
        border: 1px solid #f59e0b;
        color: #92400e;
        white-space: nowrap;
    }
    .st-chip-opsi-10-5-0 {
        display: inline-block;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        white-space: nowrap;
    }
    .st-chip-aktif {
        display: inline-block;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        font-size: 0.73rem;
        font-weight: 700;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
        white-space: nowrap;
    }
    .st-chip-nonaktif {
        display: inline-block;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        font-size: 0.73rem;
        font-weight: 700;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        white-space: nowrap;
    }
    .st-bab-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.42rem 0.78rem;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        background: #ffffff;
        color: #334155;
        border: 1px solid #e2e8f0;
        transition: all 0.15s ease;
    }
    .st-bab-pill:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .st-bab-pill.is-active {
        background: #007774;
        border-color: #007774;
        color: #ffffff;
    }
    .st-bab-pill.is-active .st-pill-count {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }
    .st-pill-count {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 6px;
        background: #f1f5f9;
        color: #475569;
        font-variant-numeric: tabular-nums;
    }
    .st-pill-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .st-ep-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.95rem 1.1rem;
        margin-bottom: 0.75rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .st-ep-card.is-temuan {
        border-color: #fecaca;
        background: #fffafa;
    }
    .st-ep-card.is-terpenuhi {
        border-color: #bbf7d0;
    }
    .st-ep-card.is-tdd {
        border-color: #cbd5e1;
        background: #f8fafc;
    }
    .st-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .st-filter-bar .st-filter-select {
        flex: 0 0 210px;
        display: inline-flex !important;
        align-items: center !important;
        height: 32px !important;
        min-height: 32px !important;
        margin: 0 !important;
        padding: 0 1.85rem 0 0.65rem !important;
        font-size: 0.8rem;
        line-height: 30px !important;
    }
    .st-filter-bar .st-filter-search {
        flex: 1 1 240px;
        max-width: 440px;
        display: flex;
        align-items: stretch;
        height: 32px;
        margin: 0;
    }
    .st-filter-bar .st-filter-search .input-group-text,
    .st-filter-bar .st-filter-search .form-control,
    .st-filter-bar .st-filter-search .btn {
        height: 32px !important;
        min-height: 32px !important;
        margin: 0 !important;
        display: inline-flex;
        align-items: center;
        font-size: 0.8rem;
        line-height: 1.2;
    }
    .st-filter-bar .st-filter-search .input-group-text {
        padding: 0 0.55rem;
    }
    .st-filter-bar .st-filter-search .form-control {
        display: block;
        padding: 0.22rem 0.65rem !important;
    }
    .st-filter-bar .st-filter-search .btn {
        padding: 0 0.8rem;
    }
    .st-filter-bar .st-filter-right {
        margin-left: auto;
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        height: 32px;
    }
    .st-reset-btn {
        height: 36px;
        padding: 0 11px;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 600;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .st-reset-btn:hover {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #dc2626;
    }
    @media (max-width: 767.98px) {
        .st-filter-bar .st-filter-select {
            flex: 1 1 100%;
        }
    }
    .st-score-btn {
        min-width: 48px;
        height: 36px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.82rem;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .st-score-btn:hover:not(:disabled) {
        border-color: #64748b;
        background: #f8fafc;
    }
    .st-score-btn:disabled {
        opacity: 0.42;
        cursor: not-allowed;
        background: #f1f5f9;
        color: #94a3b8;
        text-decoration: line-through;
    }
    .st-score-btn.active-10 {
        background: #059669;
        border-color: #059669;
        color: #ffffff;
    }
    .st-score-btn.active-5 {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }
    .st-score-btn.active-0 {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }
    .st-score-btn.active-TDD {
        background: #475569;
        border-color: #475569;
        color: #ffffff;
    }
    .st-temuan-panel {
        background: #ffffff;
        border: 1px dashed #fca5a5;
        border-radius: 8px;
        padding: 0.85rem 1rem;
        margin-top: 0.75rem;
    }
    .st-save-state {
        font-size: 0.74rem;
        font-weight: 600;
    }
    .st-meta-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.55rem 0.75rem;
        font-size: 0.8rem;
        color: #475569;
    }
    .st-btn-excel {
        background-color: #1D6F42 !important;
        border-color: #1D6F42 !important;
        color: #ffffff !important;
    }
    .st-btn-excel:hover,
    .st-btn-excel:focus {
        background-color: #165934 !important;
        border-color: #165934 !important;
        color: #ffffff !important;
    }
    .st-tier-grid {
        display: grid;
        grid-template-columns: 42px 130px 1fr;
        gap: 8px;
        align-items: center;
    }
    .st-tier-grid .st-color-input {
        width: 42px;
        height: 36px;
        padding: 3px;
        margin: 0;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        cursor: pointer;
        display: block;
    }
    .st-tier-grid .st-pct-group {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        height: 36px;
        margin: 0;
    }
    .st-tier-grid .st-pct-group .input-group-text {
        height: 36px;
        padding: 0 8px;
        margin: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
    }
    .st-tier-grid .st-pct-group .form-control {
        height: 36px;
        min-height: 36px;
        padding: 0 6px;
        margin: 0;
        text-align: center;
        font-size: 0.84rem;
        font-weight: 600;
    }
    .st-tier-grid .st-label-input {
        height: 36px;
        min-height: 36px;
        padding: 0 10px;
        margin: 0;
        font-size: 0.84rem;
    }
    @media (max-width: 575.98px) {
        .st-tier-grid {
            grid-template-columns: 42px 115px 1fr;
        }
    }
</style>
