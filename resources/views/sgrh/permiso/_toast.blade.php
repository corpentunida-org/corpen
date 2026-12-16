@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if (session('success')) toastr.success(@json(session('success'))); @endif
            @if (session('error')) toastr.error(@json(session('error'))); @endif
            @if ($errors->any()) toastr.error(@json($errors->first())); @endif
        });
    </script>
@endpush
