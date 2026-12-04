<div class="col-12 col-md-6" id="amountField">
    <label for="amountInput" id="amountLabel" class="form-label small fw-semibold">
        {{ $isExpense ? 'Total Biaya (Rp)' : 'Jumlah Pemasukan (Rp)' }} <span class="text-danger">*</span>
    </label>
    <div class="input-group tx-input-group">
        <span class="input-group-text">Rp</span>
        <input type="number" name="amount" id="amountInput" min="1" inputmode="numeric"
               value="{{ old('amount', $transaction?->amount) }}"
               class="form-control tx-amount-input @error('amount') is-invalid @enderror"
               placeholder="Contoh: 250000" required>
    </div>
    @error('amount')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    <div id="amountHint" class="form-text">Isi total uang yang dikeluarkan atau diterima.</div>
</div>
