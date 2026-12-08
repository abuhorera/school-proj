{{-- Dialogs for the Collect Fees page. Included by fees/collect.blade.php, so $selectedStudent, $idempotencyKey and $school are available. --}}
{{-- 1. COLLECT FEE MODAL --}}
<div class="modal fade" id="collectFeeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-cash-register text-primary mr-1.5"></i> Collect fees</h5>
                    @if($selectedStudent)<div class="pay-for">for {{ trim($selectedStudent->first_name . ' ' . $selectedStudent->last_name) }} · {{ $selectedStudent->admission_no }}</div>@endif
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('fees.collect.store') }}" method="POST">
                @csrf
                <input type="hidden" name="student_id" value="{{ $selectedStudent?->id }}">
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                <div class="modal-body">
                    {{-- What is being paid: one row per fee, with the amount that can be changed --}}
                    <div class="pay-lines">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Fee</th><th class="text-right">Due</th><th>Paying now</th><th>Late fine</th></tr></thead>
                            <tbody id="payment-details-body">
                                <tr id="payment-details-empty">
                                    <td colspan="4" class="text-center text-muted small">
                                        <i class="fas fa-hand-pointer mr-1"></i> Tick the fee items to collect in the list first.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-5">
                            <label class="pay-label" for="collect-payment-date">Payment date</label>
                            <input type="date" name="payment_date" id="collect-payment-date" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" class="form-control form-control-sm" required>
                            <small class="form-text text-muted mt-1">Late fines are worked out for this date.</small>
                        </div>
                        <div class="form-group col-md-7">
                            <span class="pay-label" id="pay-mode-label">Payment mode</span>
                            <div class="pay-modes" role="radiogroup" aria-labelledby="pay-mode-label">
                                @foreach(["Cash" => "fa-money-bill-wave", "QR / UPI" => "fa-qrcode", "Card / POS" => "fa-credit-card", "Cheque" => "fa-money-check", "Bank Transfer" => "fa-university", "Other" => "fa-ellipsis-h"] as $modeName => $modeIcon)
                                    <button type="button" role="radio" class="pay-mode{{ $loop->first ? ' is-active' : '' }}" data-mode="{{ $modeName }}" aria-checked="{{ $loop->first ? 'true' : 'false' }}"><i class="fas {{ $modeIcon }}"></i> {{ $modeName }}</button>
                                @endforeach
                            </div>
                            <select name="payment_mode" id="payment_mode_select" class="pay-mode-select" required tabindex="-1" aria-hidden="true" onchange="toggleTxnRef(this.value)">
                                <option value="Cash" selected>Cash</option>
                                <option value="Card / POS">Card / POS</option>
                                <option value="QR / UPI">QR / UPI</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="form-group col-md-12" id="transaction_id_container" style="display: none;">
                            <label class="font-weight-semibold small text-muted mb-1">Reference No. / Cheque No. / Transaction ID</label>
                            <input type="text" name="transaction_id" placeholder="Enter details (Optional)" class="form-control form-control-sm">
                        </div>

                        {{-- UPI QR: shown only when the school's own UPI ID is configured (FEE_UPI_ID) --}}
                        @php
                            $upiVpa = config('fees.upi.vpa');
                            $upiName = config('fees.upi.payee_name') ?: ($school->name ?? 'School');
                        @endphp
                        <div class="col-12 mb-3" id="upi_qr_container" style="display: none;">
                            @if($upiVpa)
                            <div class="p-3 border rounded-xl d-flex flex-column flex-sm-row align-items-center justify-content-between shadow-2xs" style="background: #f8fafc; border: 1.5px dashed #3b82f6 !important; border-radius: 10px;">
                                <div class="d-flex align-items-center mb-2 mb-sm-0">
                                    <div class="bg-white p-2 border rounded-lg mr-3 shadow-xs">
                                        <img id="dynamic_upi_qr_img" src="" alt="UPI QR code for {{ $upiName }}" style="width: 95px; height: 95px; display: block;">
                                    </div>
                                    <div>
                                        <div class="badge badge-primary px-2 py-0.5 mb-1 font-weight-bold"><i class="fas fa-qrcode mr-1"></i> Scan &amp; Pay via UPI</div>
                                        <div class="font-weight-bold text-dark small">
                                            UPI ID: <span class="font-mono text-primary font-weight-bold" id="school_vpa_text">{{ $upiVpa }}</span>
                                            <button type="button" class="btn btn-xs btn-outline-secondary ml-1 py-0 px-1" onclick="copyVpa()" title="Copy UPI ID"><i class="fas fa-copy"></i></button>
                                        </div>
                                        <div class="text-muted text-xs">Pays {{ $upiName }}. Check the money has arrived before saving.</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-muted text-xs d-block font-weight-semibold">QR Amount</span>
                                    <span class="h5 font-mono font-weight-bold text-success mb-0" id="qr_amount_display">₹0.00</span>
                                </div>
                            </div>
                            @else
                            <div class="alert alert-secondary small mb-0 py-2 px-3" style="border-radius: 8px;">
                                <i class="fas fa-qrcode mr-1"></i> No school UPI ID is set up, so no QR is shown. An admin can set <code>FEE_UPI_ID</code> (and optionally <code>FEE_UPI_NAME</code>) in <code>.env</code>.
                            </div>
                            @endif
                        </div>
                    </div>

                    <details class="pay-more">
                        <summary>More options <span class="text-muted">· split payment, receipt number, note</span></summary>
                        <div class="row pt-2">
                        {{-- MULTI-TENDER SPLIT PAYMENT ACCORDION --}}
                        <div class="col-12 mb-2">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enableSplitTender" name="is_split_tender" value="1" onchange="toggleSplitTender(this.checked)">
                                <label class="custom-control-label font-weight-bold small text-dark cursor-pointer" for="enableSplitTender">
                                    <i class="fas fa-columns text-primary mr-1"></i> Enable Split Tender (Mixed Cash + UPI + Card + Cheque + Bank)
                                </label>
                            </div>
                        </div>

                        <div id="split_tender_container" class="col-12 mb-3" style="display: none;">
                            <div class="p-3 border rounded-xl" style="background: #f1f5f9; border-color: #cbd5e1 !important; border-radius: 10px;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small font-weight-bold text-dark"><i class="fas fa-coins text-warning mr-1"></i> Multi-Tender Breakdown:</span>
                                    <span class="text-muted text-xs">Amounts recorded on receipt</span>
                                </div>
                                <div class="form-row">
                                    <div class="col-6 col-md-3 mb-2">
                                        <label class="text-xs text-muted font-weight-bold mb-1">Cash (₹)</label>
                                        <input type="number" step="0.01" min="0" name="tender_cash" id="tender_cash" class="form-control form-control-sm font-mono font-weight-bold text-dark" placeholder="0.00" oninput="calculateSplitBalance()">
                                    </div>
                                    <div class="col-6 col-md-3 mb-2">
                                        <label class="text-xs text-muted font-weight-bold mb-1">UPI / QR (₹)</label>
                                        <input type="number" step="0.01" min="0" name="tender_upi" id="tender_upi" class="form-control form-control-sm font-mono font-weight-bold text-dark" placeholder="0.00" oninput="calculateSplitBalance()">
                                        <input type="text" name="tender_upi_ref" class="form-control form-control-xs mt-1 text-xs" placeholder="UPI Ref / UTR">
                                    </div>
                                    <div class="col-6 col-md-3 mb-2">
                                        <label class="text-xs text-muted font-weight-bold mb-1">Card / POS (₹)</label>
                                        <input type="number" step="0.01" min="0" name="tender_card" id="tender_card" class="form-control form-control-sm font-mono font-weight-bold text-dark" placeholder="0.00" oninput="calculateSplitBalance()">
                                        <input type="text" name="tender_card_ref" class="form-control form-control-xs mt-1 text-xs" placeholder="Card Approval Code">
                                    </div>
                                    <div class="col-6 col-md-3 mb-2">
                                        <label class="text-xs text-muted font-weight-bold mb-1">Cheque (₹)</label>
                                        <input type="number" step="0.01" min="0" name="tender_cheque" id="tender_cheque" class="form-control form-control-sm font-mono font-weight-bold text-dark" placeholder="0.00" oninput="calculateSplitBalance()">
                                        <input type="text" name="tender_cheque_ref" class="form-control form-control-xs mt-1 text-xs" placeholder="Cheque No. / Bank">
                                    </div>
                                    <div class="col-6 col-md-3 mb-2">
                                        <label class="text-xs text-muted font-weight-bold mb-1">Bank Transfer (₹)</label>
                                        <input type="number" step="0.01" min="0" name="tender_bank" id="tender_bank" class="form-control form-control-sm font-mono font-weight-bold text-dark" placeholder="0.00" oninput="calculateSplitBalance()">
                                        <input type="text" name="tender_bank_ref" class="form-control form-control-xs mt-1 text-xs" placeholder="UTR / Reference">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top text-xs">
                                    <div>
                                        Tendered: <strong id="total_split_tendered" class="font-mono text-dark">₹0.00</strong> / Payable: <strong id="split_target_payable" class="font-mono text-primary">₹0.00</strong>
                                    </div>
                                    <div id="split_diff_badge">
                                        <span class="badge badge-warning px-2 py-1">Balance to allocate: <span id="split_remaining_val">₹0.00</span></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group col-md-4">
                            <label class="font-weight-semibold small text-muted mb-1">School Receipt No.</label>
                            <input type="text" name="school_receipt_no" placeholder="Manual Receipt (Optional)" class="form-control form-control-sm font-mono">
                        </div>
                        <div class="form-group col-md-8">
                            <label class="font-weight-semibold small text-muted mb-1">Special Note</label>
                            <textarea name="special_note" rows="1" placeholder="Any remarks... (Optional)" class="form-control form-control-sm"></textarea>
                        </div>
                        </div>
                    </details>

                    {{-- Late Fine Waiver Block (Exact match to demo) --}}
                    <div class="fine-waiver-block alert alert-warning py-2.5 px-3 small" id="collect-fine-waiver" style="display:none; border-radius: 8px;">
                        <div class="mb-1 font-weight-bold">
                            <i class="fas fa-hand-holding-heart mr-1.5"></i>
                            The late fine is <strong id="collect-fine-diff">₹0.00</strong> more than entered.
                        </div>
                        <div class="form-row">
                            <div class="col-md-6 mb-1">
                                <select class="form-control form-control-sm" name="fine_waiver_reason" id="collect_fine_reason">
                                    <option value="">Choose what happens to it…</option>
                                    <option value="later">Collect the fine later (not waived)</option>
                                    <option value="management_approval">Waive it: Approved by principal / management</option>
                                    <option value="payment_delay">Waive it: Bank or online payment delay</option>
                                    <option value="school_error">Waive it: School error (wrong due date or amount)</option>
                                    <option value="first_late">Waive it: First late payment</option>
                                    <option value="hardship">Waive it: Family hardship</option>
                                    <option value="staff_ward">Waive it: Staff child</option>
                                    <option value="other">Waive it: Other (write a note)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-1">
                                <input type="text" name="fine_waiver_note" id="collect_fine_note" placeholder="Note (needed for Other)" class="form-control form-control-sm" maxlength="1000">
                            </div>
                        </div>
                    </div>

                    {{-- CASH HANDOVER: what the parent actually handed over, and what to do with the excess --}}
                    <div class="form-row align-items-end mt-2">
                        <div class="form-group col-md-5 mb-2">
                            <label class="font-weight-semibold small text-muted mb-1" for="collect_tendered">
                                Amount tendered <span class="text-muted">(optional)</span>
                            </label>
                            <input type="number" step="0.01" min="0" name="tendered" id="collect_tendered"
                                   placeholder="What the parent handed over"
                                   class="form-control form-control-sm font-mono" oninput="recalcTendered()">
                        </div>
                        <div class="form-group col-md-7 mb-2">
                            <div class="small text-muted" id="collect-tender-hint">Leave blank unless the parent pays more than the total.</div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2.5 px-3 small" id="collect-change-box" style="display:none; border-radius: 8px;">
                        <div class="mb-1 font-weight-bold">
                            <i class="fas fa-coins mr-1.5"></i>
                            Paid over the total by <strong id="collect-change-amount">₹0.00</strong>. What happens to it?
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" class="custom-control-input" id="collect_change_credit" name="change_action" value="credit" checked onchange="recalcTendered()">
                            <label class="custom-control-label" for="collect_change_credit">Keep as fee credit (advance)</label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" class="custom-control-input" id="collect_change_cash" name="change_action" value="cash" onchange="recalcTendered()">
                            <label class="custom-control-label" for="collect_change_cash">Return it to the parent</label>
                        </div>
                        <div class="mt-1 text-muted" id="collect-change-note"></div>
                    </div>

                    {{-- Set by recalcTendered(); the server decides the amount either way. --}}
                    <input type="hidden" name="advance" id="collect_advance" value="0">

                    {{-- WHATSAPP DIGITAL RECEIPT DISPATCH OPTION --}}
                    @php
                        $waPhone = $selectedStudent?->guardian?->father_phone ?: $selectedStudent?->guardian?->mother_phone;
                        $waLabel = $waPhone ? '(' . (str_starts_with(trim($waPhone), '+') ? '' : '+91 ') . $waPhone . ')' : '(no parent mobile on file)';
                    @endphp
                    <div class="mt-2 mb-2">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="sendWhatsappReceipt" name="send_whatsapp" value="1" checked>
                            <label class="custom-control-label small text-dark font-weight-semibold cursor-pointer" for="sendWhatsappReceipt">
                                <i class="fab fa-whatsapp text-success font-weight-bold mr-1"></i>Queue WhatsApp receipt {{ $waLabel }}
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer pay-footer">
                    <div class="pay-total">
                        Total payable <strong id="total-payable">₹0.00</strong>
                        <span id="receipt-total-wrap" class="d-block small text-muted" style="display:none !important;">
                            Receipt total <strong id="receipt-total" class="font-mono">₹0.00</strong>
                            <span class="text-muted">(incl. <span id="receipt-advance">₹0.00</span> kept as credit)</span>
                        </span>
                    </div>
                    <div class="pay-actions">
                        <button type="button" class="btn btn-sm tpl-btn-ghost px-3 py-1.5" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="action" value="save" class="btn btn-sm tpl-btn-ghost font-weight-semibold px-3 py-1.5 js-collect-submit" disabled>Save payment</button>
                        <button type="submit" name="action" value="save_print" class="btn btn-sm tpl-btn-primary font-weight-bold px-3 py-1.5 js-collect-submit" disabled>
                            <i class="fas fa-print mr-1"></i> Save &amp; print receipt
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 2. APPLY DISCOUNT MODAL --}}
<div class="modal fade" id="applyDiscountModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-dark">
                    <i class="fas fa-percent text-info mr-1.5"></i> Apply Discount
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('fees.apply-discount') }}" method="POST">
                @csrf
                <input type="hidden" name="student_fee_id" id="discount_student_fee_id">
                <div id="discount_selected_items_container"></div>
                <div class="modal-body">
                    <p class="mb-2 text-muted">
                        Applying discount for: <strong id="discount_fee_group_name" class="text-dark">Fee Group</strong>
                    </p>
                    <div id="discount_scope_info" class="alert alert-info py-2 px-3 small mb-3 rounded-lg">
                        <i class="fas fa-info-circle mr-1"></i> Discount will apply to all items in this group.
                    </div>
                    <p class="small text-muted mb-2">The concession is worked out on the full fee and replaces any earlier discount on these items.</p>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold small text-muted mb-1">Select Discount Type</label>
                        <select name="fee_discount_id" id="fee_discount_id" class="form-control" required>
                            <option value="">-- Select Discount --</option>
                            @foreach($discounts as $d)
                                <option value="{{ $d->id }}" data-approval="{{ $d->needs_approval && !Gate::allows('fees.concession.approve') ? 1 : 0 }}">{{ $d->label }}{{ $d->applies_to_head_ids ? ' — ' . $d->scope_label . ' only' : '' }}{{ $d->needs_approval ? ' · needs approval' : '' }}</option>
                            @endforeach
</select>
                    </div>
                    <div id="discount_approval_hint" class="alert alert-warning py-2 px-3 small mt-3 mb-0 rounded-lg d-none">
                        <i class="fas fa-user-check mr-1"></i> This discount needs an approver. It will be sent as a request and applied only once approved.
                    </div>
                    <div class="form-group mt-3 mb-0">
                        <label for="discount_reason" class="font-weight-semibold small text-muted mb-1">Reason <span id="discount_reason_req" class="d-none text-danger">*</span></label>
                        <textarea name="reason" id="discount_reason" rows="2" maxlength="500" class="form-control" placeholder="e.g. Second child in school; scholarship letter on file"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary px-3 py-1.5" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold px-3 py-1.5">Apply Discount</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 3. WAIVE FINE MODAL --}}
<div class="modal fade" id="waiveFineModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-dark">
                    <i class="fas fa-hand-holding-heart text-warning mr-1.5"></i> Waive Late Fine
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('fees.waive-fine') }}" method="POST">
                @csrf
                <input type="hidden" name="student_fee_item_id" id="waive_item_id">
                <div class="modal-body">
                    <p class="mb-2 text-muted">
                        Late fine still to pay on <strong id="waive_fee_name" class="text-dark">Fee Item</strong>: <strong id="waive_fine_text" class="text-danger font-mono">₹0.00</strong>
                    </p>
                    <div class="form-group mb-3">
                        <label class="font-weight-semibold small text-muted mb-1">Amount to waive</label>
                            <input type="number" name="amount" id="waive_amount" step="0.01" min="0.01" value="" class="form-control font-mono" required>
                        <small class="form-text text-muted mt-1">Waive all of it, or part.</small>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-semibold small text-muted mb-1">Reason</label>
                        <select name="reason" id="waive_reason" class="form-control" required>
                            <option value="management_approval">Approved by principal / management</option>
                            <option value="payment_delay">Bank or online payment delay</option>
                            <option value="school_error">School error (wrong due date or amount)</option>
                            <option value="first_late">First late payment</option>
                            <option value="hardship">Family hardship</option>
                            <option value="staff_ward">Staff child</option>
                            <option value="other">Other (write a note)</option>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold small text-muted mb-1">Note</label>
                        <input type="text" name="note" id="waive_note" placeholder="Needed for Other" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm tpl-btn-ghost px-3 py-1.5" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm tpl-btn-primary font-weight-bold px-3 py-1.5">Waive Fine</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 4. REVERT PAYMENT MODAL --}}
<div class="modal fade" id="revertPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="" id="revertPaymentForm" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-danger">
                        <i class="fas fa-trash-restore mr-1.5"></i> Revert Payment
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger py-2.5 px-3 small" style="border-radius: 8px;">
                        <i class="fas fa-exclamation-triangle mr-1.5"></i>
Reverting receipt <strong id="revertReceiptNo" class="font-mono"></strong> (<strong id="revertAmount" class="font-mono"></strong>) restores the dues and takes the amount off the cashier shift if it is still open. The receipt stays on record marked <strong>VOID</strong>. <strong>This cannot be undone.</strong>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-semibold small text-muted mb-1">Reason <span class="text-danger">*</span></label>
                        <select name="revert_reason" id="revert_reason" class="form-control" required>
                            <option value="">-- Select a reason --</option>
                            <option value="wrong_amount">Wrong amount entered</option>
                            <option value="wrong_student">Posted to the wrong student</option>
                            <option value="duplicate">Duplicate entry</option>
                            <option value="cheque_bounced">Cheque bounced / payment failed</option>
                            <option value="wrong_mode">Wrong payment mode or account</option>
                            <option value="wrong_fee_head">Applied to the wrong fee head</option>
                            <option value="parent_request">Cancelled at parent's request</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold small text-muted mb-1">Note <span id="revertNoteHint" class="text-muted">(optional)</span></label>
                        <textarea name="revert_note" id="revert_note" rows="2" placeholder="Anything the school should know later" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary px-3 py-1.5" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="revertSubmitBtn" class="btn btn-sm btn-danger font-weight-bold px-3 py-1.5">
                        <i class="fas fa-trash-restore mr-1.5"></i> Revert Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- REMOVE FEE ITEM (FEES_UPGRADE_PLAN U1) --}}
<div class="modal fade" id="removeItemModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="" id="removeItemForm" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-danger"><i class="fas fa-trash-alt mr-1.5"></i> Remove fee</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body small">
                    <p>Remove <strong id="removeItemName"></strong> from this student? Use this only for a fee given by mistake. Nothing has been paid on it.</p>
                    <label class="font-weight-semibold text-muted mb-1" for="removeItemReason">Reason *</label>
                    <input type="text" name="reason" id="removeItemReason" required minlength="3" maxlength="255" class="form-control form-control-sm" placeholder="e.g. Student does not use the school bus">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger font-weight-bold">Remove fee</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 5. QUICK FIFO LUMP-SUM ALLOCATION MODAL --}}
<div class="modal fade" id="fifoLumpSumModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-dark">
                    <i class="fas fa-bolt text-warning mr-1.5"></i> Quick FIFO Lump-Sum Allocation
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">
                    Enter the total lump-sum cash/online payment tendered by parent. The system will automatically allocate it across the oldest pending installments (First In, First Out).
                </p>
                <div class="form-group">
                    <label class="font-weight-semibold small text-muted mb-1">Lump-Sum Amount to Pay (₹)</label>
<input type="number" step="0.01" min="1" id="fifo_lump_sum_input" value="" placeholder="0.00" class="form-control form-control-lg font-mono font-weight-bold text-primary">
                </div>
                <div class="alert alert-info py-2 px-3 small rounded-lg">
<i class="fas fa-info-circle mr-1"></i> Total Balance Due for Student: <strong>₹{{ number_format($balanceDue, 2) }}</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary px-3 py-1.5" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary font-weight-bold px-3 py-1.5" onclick="applyFifoLumpSum()">
                    <i class="fas fa-check mr-1"></i> Distribute &amp; Proceed to Pay
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Interactive POS JavaScript Engine --}}
