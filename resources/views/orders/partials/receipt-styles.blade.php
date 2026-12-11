.receipt-page {
    min-height: 100vh;
    margin: 0;
    background: #eeeae4;
    color: #111;
    font: 12px/1.45 "Courier New", Courier, monospace;
}

.receipt-shell {
    width: min(calc(100% - 24px), 80mm);
    margin: 24px auto;
}

.receipt-paper {
    box-sizing: border-box;
    width: 100%;
    padding: 7mm 5mm;
    background: #fff;
    box-shadow: 0 8px 28px rgb(0 0 0 / 12%);
}

.receipt-header {
    padding-bottom: 12px;
    border-bottom: 1px dashed #111;
    text-align: center;
}

.receipt-brand {
    display: block;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.08em;
}

.receipt-title {
    margin: 7px 0 2px;
    font-size: 19px;
    font-weight: 700;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.receipt-address,
.receipt-type {
    margin: 3px 0 0;
    font-size: 11px;
    overflow-wrap: anywhere;
}

.receipt-status {
    display: block;
    margin-top: 6px;
    font-weight: 700;
    text-transform: uppercase;
}

.receipt-status--pending,
.receipt-status--unpaid {
    font-weight: 400;
}

.receipt-meta {
    display: grid;
    gap: 4px;
    margin: 12px 0;
}

.receipt-meta-item {
    display: grid;
    grid-template-columns: 96px minmax(0, 1fr);
    gap: 8px;
    min-width: 0;
}

.receipt-meta-item--wide {
    grid-template-columns: 1fr;
    gap: 1px;
}

.receipt-meta-label {
    color: #333;
}

.receipt-meta-value {
    min-width: 0;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.receipt-section-title {
    margin: 10px 0 5px;
    padding: 5px 0;
    border-top: 1px dashed #111;
    border-bottom: 1px dashed #111;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    text-transform: uppercase;
}

.receipt-items {
    padding: 0 0 8px;
}

.receipt-item,
.receipt-total-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    padding: 4px 0;
}

.receipt-item-name {
    display: block;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.receipt-item-quantity {
    display: block;
    margin-top: 1px;
    font-size: 11px;
}

.receipt-item-price {
    flex: 0 0 auto;
    font-weight: 700;
    white-space: nowrap;
}

.receipt-totals {
    display: grid;
    gap: 1px;
    padding: 7px 0;
    border-top: 1px dashed #111;
    border-bottom: 1px dashed #111;
}

.receipt-total-row {
    padding: 3px 0;
}

.receipt-total-row--grand {
    margin-top: 3px;
    padding-top: 6px;
    border-top: 1px solid #111;
    font-size: 15px;
    font-weight: 700;
}

.receipt-code-box {
    margin-top: 10px;
    padding: 8px 0;
    border-bottom: 1px dashed #111;
    text-align: center;
}

.receipt-code-label {
    margin: 0;
    font-size: 10px;
    font-weight: 700;
}

.receipt-code {
    display: block;
    margin: 3px 0;
    font-size: 19px;
    font-weight: 700;
    letter-spacing: 0.12em;
    overflow-wrap: anywhere;
}

.receipt-note,
.receipt-thanks {
    margin: 8px 0 0;
    font-size: 11px;
    text-align: center;
}

.receipt-thanks {
    font-weight: 700;
}

.receipt-actions {
    display: grid;
    gap: 9px;
    margin-top: 14px;
}

.receipt-actions form {
    margin: 0;
}

.receipt-button {
    display: inline-flex;
    width: 100%;
    min-height: 46px;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 15px;
    border: 1px solid #2c1810;
    border-radius: 13px;
    background: #2c1810;
    color: #fff;
    font: inherit;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
}

.receipt-button--confirm {
    border-color: #16803c;
    background: #16803c;
}

.receipt-button--danger {
    border-color: #c62828;
    background: #c62828;
}

.receipt-button--secondary {
    border-color: #ded3c7;
    background: #fff;
    color: #49372b;
}

.receipt-actions-note {
    margin: 2px 0;
    color: #74685e;
    font-size: 0.75rem;
    line-height: 1.45;
    text-align: center;
}

.receipt-button:focus-visible {
    outline: 3px solid #1d4ed8;
    outline-offset: 3px;
}

@media print {
    @page {
        margin: 0;
    }

    .receipt-page {
        min-height: 0;
        background: #fff;
        color: #111;
        font-size: 11px;
    }

    .receipt-shell {
        width: 100%;
        max-width: none;
        margin: 0;
    }

    .receipt-paper {
        width: 80mm;
        padding: 5mm 4mm;
        border: 0;
        border-radius: 0;
        box-shadow: none;
    }

    .receipt-item,
    .receipt-total-row,
    .receipt-meta-item {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .receipt-actions {
        display: none !important;
    }
}
