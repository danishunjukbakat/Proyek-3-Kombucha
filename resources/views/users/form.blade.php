@csrf

<div class="form-group">

    <label for="name">Nama Pengguna</label>

    <input
        type="text"
        name="name"
        id="name"
        value="{{ old('name', $account?->name) }}"
        required
    >

    @error('name')
        <small class="field-error">{{ $message }}</small>
    @enderror

</div>

<div class="form-group">

    <label for="email">Email</label>

    <input
        type="email"
        name="email"
        id="email"
        value="{{ old('email', $account?->email) }}"
        required
    >

    @error('email')
        <small class="field-error">{{ $message }}</small>
    @enderror

</div>

@if (!$account)

    <div class="form-group">

        <label for="password">Password</label>

        <input
            type="password"
            name="password"
            id="password"
            autocomplete="new-password"
            required
        >

        @error('password')
            <small class="field-error">{{ $message }}</small>
        @enderror

    </div>

    <div class="form-group">

        <label for="password_confirmation">
            Konfirmasi Password
        </label>

        <input
            type="password"
            name="password_confirmation"
            id="password_confirmation"
            autocomplete="new-password"
            required
        >

    </div>

@endif

<div class="form-group">

    <label for="role">Role Pengguna</label>

    <select name="role" id="role" required>

        @foreach ([
            'pemilik' => 'Pemilik',
            'persediaan' => 'Bagian Persediaan',
            'produksi' => 'Bagian Produksi'
        ] as $value => $label)

            <option value="{{ $value }}"
                @selected(old('role', $account?->role ?? 'persediaan') === $value)>

                {{ $label }}

            </option>

        @endforeach

    </select>

    @error('role')
        <small class="field-error">{{ $message }}</small>
    @enderror

</div>

<div class="form-group">

    <label for="is_active">Status Akun</label>

    <select name="is_active" id="is_active" required>

        <option value="1"
            @selected((string) old('is_active', $account?->is_active ?? true) === '1')>
            Aktif
        </option>

        <option value="0"
            @selected((int) old('is_active', $account?->is_active ?? true) === 0)>
            Nonaktif
        </option>

    </select>

    @error('is_active')
        <small class="field-error">{{ $message }}</small>
    @enderror

</div>

<div class="form-actions">

    <button type="submit" class="btn-primary">
        Simpan
    </button>

    <a href="{{ route('users.index') }}" class="btn-secondary">
        Batal
    </a>

</div>
