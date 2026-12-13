@if(session('success') || session('error'))
    <div class="toast-stack" role="status" aria-live="polite">
        @if(session('success'))
            <div class="flash" data-autoclose>
                <i class="bi bi-check-circle-fill"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" aria-label="Dismiss"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="flash flash-error" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" aria-label="Dismiss"></button>
            </div>
        @endif
    </div>
@endif
