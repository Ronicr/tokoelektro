<div class="row g-3">
    <div class="col-md-6"><label for="name" class="form-label">Nama Supplier <span class="text-danger">*</span></label><input id="name" name="name" class="form-control" maxlength="150" value="{{ old('name', $supplier->name ?? '') }}" required></div>
    <div class="col-md-6"><label for="contact_person" class="form-label">Nama Kontak</label><input id="contact_person" name="contact_person" class="form-control" maxlength="100" value="{{ old('contact_person', $supplier->contact_person ?? '') }}"></div>
    <div class="col-md-6"><label for="phone" class="form-label">Telepon</label><input id="phone" name="phone" class="form-control" maxlength="20" value="{{ old('phone', $supplier->phone ?? '') }}"></div>
    <div class="col-md-6"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" maxlength="150" value="{{ old('email', $supplier->email ?? '') }}"></div>
    <div class="col-12"><label for="address" class="form-label">Alamat</label><textarea id="address" name="address" rows="2" class="form-control">{{ old('address', $supplier->address ?? '') }}</textarea></div>
    <div class="col-12"><label for="notes" class="form-label">Catatan</label><textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes', $supplier->notes ?? '') }}</textarea></div>
</div>
<div class="form-check my-3"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', isset($supplier) ? $supplier->is_active : true))><label class="form-check-label" for="is_active">Supplier aktif</label></div>
<div class="d-flex gap-2"><button class="btn btn-primary" type="submit">{{ $submitLabel }}</button><a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Batal</a></div>
