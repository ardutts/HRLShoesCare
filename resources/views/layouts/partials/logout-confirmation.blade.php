<dialog class="logout-dialog" id="logout-confirmation" aria-labelledby="logout-dialog-title">
    <div class="logout-dialog__content">
        <h2 class="logout-dialog__title" id="logout-dialog-title">Apakah yakin ingin keluar?</h2>
        <img
            src="{{ asset('image/layanan/hrllogo.jpg') }}"
            alt="Logo HRLShoesCare"
            class="logout-dialog__logo">
        <form method="POST" action="{{ route('logout') }}" class="logout-dialog__actions">
            @csrf
            <button type="submit" class="logout-dialog__button logout-dialog__button--confirm">
                Ya
            </button>
            <button type="button" class="logout-dialog__button" data-logout-cancel>
                Tidak
            </button>
        </form>
    </div>
</dialog>
