@if (session('success'))
    <div class="mvc-flash-wrap">
        <div class="alert-banner alert-success" role="status">
            <i data-lucide="check-circle-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    </div>
@endif

@if (session('error'))
    <div class="mvc-flash-wrap">
        <div class="alert-banner alert-danger" role="alert">
            <i data-lucide="alert-circle"></i>
            <span>{{ session('error') }}</span>
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="mvc-flash-wrap">
        <div class="alert-banner alert-danger" role="alert">
            <i data-lucide="alert-triangle"></i>
            <div>
                <strong>Periksa kembali isian Anda:</strong>
                <ul class="mvc-error-list">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
