@if (session('status') && !in_array(session('status'), ['profile-updated', 'password-updated'], true))
    <div class="feedback feedback-success" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any() || $errors->resetPassword->any() || $errors->updatePassword->any())
    <div class="feedback feedback-error" role="alert">
        <p class="font-semibold">Periksa kembali isian Anda.</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
