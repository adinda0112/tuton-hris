@if (app(\App\Services\AttendanceDemo::class)->enabled())
    <div class="feedback border-amber-200 bg-amber-50 text-amber-950" role="status"><strong>SIMULASI</strong> · Database terpisah dengan data sintetis.</div>
@endif
