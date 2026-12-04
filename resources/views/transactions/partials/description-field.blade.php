<div class="col-12" id="descriptionField">
    <label for="descriptionInput" class="form-label small fw-semibold">
        Keterangan <span class="text-muted fw-normal">(opsional)</span>
    </label>
    <input type="text" name="description" id="descriptionInput"
           value="{{ old('description', $transaction?->description) }}"
           class="form-control" placeholder="Contoh: belanja telur, tepung, gula">
</div>
