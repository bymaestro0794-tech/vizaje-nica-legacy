<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<dialog class="vn-modal-shell" data-vn-modal aria-modal="true" hidden>
    <div class="vn-modal-shell__backdrop" data-vn-modal-backdrop aria-hidden="true"></div>
    <div class="vn-modal-shell__panel" data-vn-modal-panel>
        <button type="button" class="vn-modal-shell__close" data-vn-modal-close
            aria-label="<?= $lclang === 'ro' ? 'Închide' : 'Закрыть' ?>">
            <svg viewBox="0 0 20 20" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2 2l16 16M18 2 2 18"/></svg>
            <span class="vn-modal-shell__handle" aria-hidden="true"></span>
        </button>
        <div class="vn-modal-shell__body" data-vn-modal-body></div>
    </div>
</dialog>
