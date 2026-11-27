<nav aria-label="Halaman hasil" class="flex flex-wrap items-center justify-between gap-3 text-sm">
    <p>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
    <div class="flex gap-4">
        @if ($paginator->previousPageUrl()) <a class="underline" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a> @endif
        @if ($paginator->nextPageUrl()) <a class="underline" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a> @endif
    </div>
</nav>
