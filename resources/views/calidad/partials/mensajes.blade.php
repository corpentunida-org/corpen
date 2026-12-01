{{-- Mensajes flash del módulo Calidad (toastr del layout). @json evita romper el JS con comillas. --}}
@push('scripts')
    <script>
        @if (session('success'))
            toastr.success(@json(session('success')));
        @endif
        @if (session('error'))
            toastr.error(@json(session('error')));
        @endif
        @if ($errors->any())
            toastr.error(@json($errors->first()));
        @endif
    </script>
@endpush
