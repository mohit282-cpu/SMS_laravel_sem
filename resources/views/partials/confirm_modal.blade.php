<div id="sms-confirm-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="sms-confirm-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
        <div class="modal-content">
            <div class="sms-confirm-header">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <span class="sms-confirm-icon-wrap" aria-hidden="true">
                        <i id="sms-confirm-icon" class="icon-lock"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0 font-weight-bold text-white" id="sms-confirm-title">{{ __('Confirm Action') }}</h5>
                        <small id="sms-confirm-subtitle" style="color: #B3CFE5;">{{ Qs::getSystemName() }}</small>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="{{ __('Close') }}" style="opacity: 0.85;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="sms-confirm-body">
                <p id="sms-confirm-message" class="mb-0 font-weight-medium"></p>
                <div id="sms-confirm-note" class="sms-confirm-note" style="display: none;">
                    <i class="icon-info22 mr-1"></i>
                    <span id="sms-confirm-note-text"></span>
                </div>
            </div>
            <div class="sms-confirm-footer">
                <button type="button" id="sms-confirm-cancel-btn" class="sms-liquid-btn sms-liquid-btn--ghost-dark" data-dismiss="modal">
                    {{ __('Cancel') }}
                </button>
                <button type="button" id="sms-confirm-ok-btn" class="sms-liquid-btn sms-liquid-btn--primary">
                    <i id="sms-confirm-ok-icon" class="icon-checkmark4"></i>
                    <span id="sms-confirm-ok-text">{{ __('Confirm') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>
