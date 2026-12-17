<div class="row g-3">
    <div class="col-md-6"><label for="name" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label><input id="name" name="name" class="form-control" maxlength="150" value="{{ old('name', $customer->name ?? '') }}" required></div>
    <div class="col-md-6"><label for="phone" class="form-label">Telepon</label><input id="phone" name="phone" class="form-control" maxlength="20" value="{{ old('phone', $customer->phone ?? '') }}"></div>
    <div class="col-md-6"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" maxlength="150" value="{{ old('email', $customer->email ?? '') }}"></div>
    <div class="col-12"><label for="address" class="form-label">Alamat</label><textarea id="address" name="address" rows="3" class="form-control">{{ old('address', $customer->address ?? '') }}</textarea></div>
</div>
<div class="d-flex gap-2 mt-3"><button class="btn btn-primary" type="submit">{{ $submitLabel }}</button><a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Batal</a></div>
