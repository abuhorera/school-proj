/* Collect Fees page behaviour (moved out of collect.blade.php). Server values arrive in window.COLLECT. */

    // --- Money ---------------------------------------------------------------
    // Every amount on this page is held as an integer number of paise and formatted
    // only when it is written to the screen. Nothing is ever read back out of a
    // formatted string: PAY is the single source for the totals.
    var PAY = { feeLines: 0, advance: 0, linesValid: false };   // amounts in paise

    function paise(v) {
        var n = parseFloat(v);
        return isNaN(n) ? 0 : Math.round(n * 100);
    }

    function rupees(p) {
        return (p / 100).toFixed(2);
    }

    function money(p) {
        return '₹' + rupees(p);
    }

    /** What the receipt will say: the fee lines plus anything kept as fee credit. */
    function receiptTotal() {
        return PAY.feeLines + PAY.advance;
    }
    // --- Expand / Collapse Single Fee Group ---
    function toggleFeeGroupBody(idx) {
        var body = document.getElementById('feeGroupBody' + idx);
        var chevron = document.getElementById('chevron' + idx);
        var header = document.getElementById('feeGroupHeader' + idx);
        if (body.style.display === 'none') {
            body.style.display = 'block';
            if (chevron) chevron.style.transform = 'rotate(90deg)';
            if (header) header.classList.add('expanded');
        } else {
            body.style.display = 'none';
            if (chevron) chevron.style.transform = 'rotate(0deg)';
            if (header) header.classList.remove('expanded');
        }
    }

    // --- Expand All Groups ---
    function expandAllGroups() {
        var bodies = document.querySelectorAll('.fee-group-body');
        var chevrons = document.querySelectorAll('.group-chevron');
        var headers = document.querySelectorAll('.fee-group-header');
        bodies.forEach(function(b) { b.style.display = 'block'; });
        chevrons.forEach(function(c) { c.style.transform = 'rotate(90deg)'; });
        headers.forEach(function(h) { h.classList.add('expanded'); });
    }

    // --- Collapse All Groups ---
    function collapseAllGroups() {
        var bodies = document.querySelectorAll('.fee-group-body');
        var chevrons = document.querySelectorAll('.group-chevron');
        var headers = document.querySelectorAll('.fee-group-header');
        bodies.forEach(function(b) { b.style.display = 'none'; });
        chevrons.forEach(function(c) { c.style.transform = 'rotate(0deg)'; });
        headers.forEach(function(h) { h.classList.remove('expanded'); });
    }

    // --- Toggle Nested Deposit History Rows ---
    function toggleDepositRows(allocId) {
        var rows = document.querySelectorAll('.deposit-history-' + allocId);
        rows.forEach(function(row) {
            row.style.display = (row.style.display === 'none' || row.style.display === '') ? 'table-row' : 'none';
        });
    }

    // --- Checkbox & Collect Button Sync ---
    function toggleGroupCheckboxes(masterCheckbox, groupIdx) {
        var checkboxes = document.querySelectorAll('.group-item-' + groupIdx);
        checkboxes.forEach(function(cb) {
            cb.checked = masterCheckbox.checked;
        });
        updateCollectButtonState();
    }

    function updateCollectButtonState() {
        var checked = document.querySelectorAll('.fee-item-checkbox:checked');
        var total = 0;   // paise
        checked.forEach(function(cb) {
            total += paise(cb.getAttribute('data-due-amount')) + paise(cb.getAttribute('data-fine'));
        });
        var btn = document.getElementById('collect-selected-btn');
        var count = document.getElementById('paybar-count');
        var sum = document.getElementById('paybar-total');
        if (btn) {
            btn.disabled = checked.length === 0;
            btn.innerHTML = '<i class="fas fa-check-double mr-1"></i> Pay selected' + (checked.length ? ' (' + checked.length + ')' : '');
        }
        document.querySelectorAll('.fee-row').forEach(function(tr) {
            var box = tr.querySelector('.fee-item-checkbox');
            tr.classList.toggle('is-selected', !!(box && box.checked));
        });
        if (count) count.textContent = checked.length ? checked.length + (checked.length === 1 ? ' fee ticked' : ' fees ticked') : 'No fees ticked';
        if (sum) sum.textContent = money(total);
    }

    // Keeps the pay bar on screen while the fee list is scrolled. CSS "sticky" does not work here because
    // the app shell wraps the page in a container that never scrolls itself, so the bar is floated by hand.
    function initPayBar() {
        var bar = document.getElementById('pos-paybar');
        var wrap = document.getElementById('pos-dues');
        if (!bar || !wrap) return;
        var holder = document.createElement('div');
        bar.parentNode.insertBefore(holder, bar);
        var queued = false;

        function place() {
            queued = false;
            var barH = bar.offsetHeight;
            var floating = bar.classList.contains('is-floating');
            // Where the bar would sit in the normal flow.
            var natural = holder.getBoundingClientRect().top + (floating ? 0 : 0);
            var wr = wrap.getBoundingClientRect();
            var shouldFloat = natural + barH > window.innerHeight - 8 && wr.top < window.innerHeight - barH - 24;
            if (shouldFloat) {
                holder.style.height = (barH + 20) + 'px';
                bar.classList.add('is-floating');
                bar.style.left = wr.left + 'px';
                bar.style.width = wr.width + 'px';
            } else {
                holder.style.height = '0px';
                bar.classList.remove('is-floating');
                bar.style.left = '';
                bar.style.width = '';
            }
        }
        function queue() {
            if (!queued) { queued = true; window.requestAnimationFrame(place); }
        }
        window.addEventListener('scroll', queue, { passive: true, capture: true });
        window.addEventListener('resize', queue);
        document.addEventListener('click', queue);   // opening or closing a group changes the height
        place();
    }

    // Clicking anywhere on a fee row ticks it; the "⋯" menu opens under its button and closes on any other click.
    function initFeeRows() {
        document.addEventListener('click', function(e) {
            var openMenu = e.target.closest('.row-menu');
            document.querySelectorAll('.row-menu[open]').forEach(function(m) { if (m !== openMenu) m.removeAttribute('open'); });
            if (openMenu && e.target.closest('.row-menu-list button')) openMenu.removeAttribute('open');

            var row = e.target.closest('tr.fee-row');
            if (!row || e.target.closest('a, button, input, select, textarea, summary, details, label')) return;
            var box = row.querySelector('.fee-item-checkbox');
            if (!box) return;
            box.checked = !box.checked;
            updateCollectButtonState();
        });
        document.querySelectorAll('.row-menu').forEach(function(m) {
            m.addEventListener('toggle', function() {
                var list = m.querySelector('.row-menu-list');
                if (!m.open || !list) return;
                var r = m.querySelector('summary').getBoundingClientRect();
                list.style.top = Math.min(r.bottom + 4, window.innerHeight - list.offsetHeight - 8) + 'px';
                list.style.left = Math.max(8, r.right - list.offsetWidth) + 'px';
            });
        });
        window.addEventListener('scroll', function() {
            document.querySelectorAll('.row-menu[open]').forEach(function(m) { m.removeAttribute('open'); });
        }, { passive: true, capture: true });
    }

    // Tick everything that is owed and open the payment form.
    function payAllDue() {
        document.querySelectorAll('.fee-item-checkbox').forEach(function(cb) { cb.checked = true; });
        updateCollectButtonState();
        prepareCollectModal();
        $('#collectFeeModal').modal('show');
    }

    // --- Payment Mode and Txn Reference Box ---
    function toggleTxnRef(mode) {
        document.querySelectorAll('.pay-mode').forEach(function(b) {
            var on = b.getAttribute('data-mode') === mode;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        var c = document.getElementById('transaction_id_container');
        var upiBox = document.getElementById('upi_qr_container');
        var isDigital = ['Card / POS', 'QR / UPI', 'Cheque', 'Bank Transfer', 'Other'].includes(mode);
        if (c) {
            c.style.display = (mode === 'Cash') ? 'none' : 'block';
        }
        if (upiBox) {
            upiBox.style.display = (mode === 'QR / UPI') ? 'block' : 'none';
            if (mode === 'QR / UPI') {
                updateQrCode();
            }
        }
    }

    // --- Dynamic UPI QR Engine ---
    function updateQrCode() {
        var amt = receiptTotal();
        var qrImg = document.getElementById('dynamic_upi_qr_img');
        var qrDisplay = document.getElementById('qr_amount_display');
        if (qrDisplay) qrDisplay.innerText = money(amt);
        if (qrImg && UPI_VPA) {
            var upi = 'upi://pay?pa=' + encodeURIComponent(UPI_VPA) + '&pn=' + encodeURIComponent(UPI_NAME) + '&am=' + rupees(amt) + '&cu=INR';
            qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=' + encodeURIComponent(upi);
        }
    }

    var UPI_VPA = COLLECT.upiVpa;
    var UPI_NAME = COLLECT.upiName;

    function copyVpa() {
        if (!UPI_VPA) return;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(UPI_VPA).then(function() { posNotice('UPI ID ' + UPI_VPA + ' copied.', 'success'); });
        } else {
            posNotice('UPI ID: ' + UPI_VPA, 'info');
        }
    }

    // --- Split Tender Engine ---
    function toggleSplitTender(enabled) {
        var box = document.getElementById('split_tender_container');
        if (box) box.style.display = enabled ? 'block' : 'none';
        if (enabled) {
            var tenderCash = document.getElementById('tender_cash');
            if (tenderCash && (!tenderCash.value || paise(tenderCash.value) === 0)) {
                tenderCash.value = rupees(receiptTotal());
            }
        }
        recalcModalTotal(); // re-evaluates submit buttons for both states
    }

    function calculateSplitBalance() {
        var totalTendered = ['cash', 'upi', 'card', 'cheque', 'bank'].reduce(function (sum, key) {
            return sum + paise(document.getElementById('tender_' + key)?.value);
        }, 0);

        // The split must add up to the whole receipt, fee credit included — that is
        // what FeeCollectionService checks.
        var target = receiptTotal();

        var elTendered = document.getElementById('total_split_tendered');
        var elPayable = document.getElementById('split_target_payable');
        var elBadge = document.getElementById('split_diff_badge');

        if (elTendered) elTendered.innerText = money(totalTendered);
        if (elPayable) elPayable.innerText = money(target);

        var diff = target - totalTendered;
        var splitOn = document.getElementById('enableSplitTender')?.checked;
        if (diff === 0) {
            if (elBadge) elBadge.innerHTML = '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Exact match (100% Allocated)</span>';
        } else if (diff > 0) {
            if (elBadge) elBadge.innerHTML = '<span class="badge badge-warning px-2 py-1">Balance to allocate: ' + money(diff) + '</span>';
        } else {
            if (elBadge) elBadge.innerHTML = '<span class="badge badge-danger px-2 py-1">Over by ' + money(-diff) + ' — split must equal the receipt total</span>';
        }

        // Server rejects split payments whose parts don't add up to the receipt total.
        return !splitOn || diff === 0;
    }

    // --- Quick FIFO Lump-Sum Engine ---
    function openFifoLumpSumModal() {
        $('#fifoLumpSumModal').modal('show');
    }

    /**
     * Oldest due date first, then fee item id — the same order FeeCredit::apply and
     * ExternalPaymentService::splitDues use, so a given amount lands on the same heads
     * whichever channel it arrives through. Heads with no due date sort last.
     */
    function fifoOrder(a, b) {
        var da = a.getAttribute('data-due-date') || '9999-12-31';
        var db = b.getAttribute('data-due-date') || '9999-12-31';
        if (da !== db) return da < db ? -1 : 1;
        return (parseInt(a.getAttribute('data-item-id'), 10) || 0) - (parseInt(b.getAttribute('data-item-id'), 10) || 0);
    }

    /**
     * Spreads a lump sum over the student's open heads, oldest first, and returns what each
     * head takes. Both the fee AND the late fine come out of the lump sum: the parent handed
     * over one amount and the receipt must not exceed it.
     *
     * @return an object with `plan` (allocation id => an amount and a fine, in paise)
     *         and `left`, the part of the lump sum that nothing owed could absorb.
     */
    function planLumpSum(heads, lumpPaise) {
        var left = lumpPaise;
        var plan = {};
        var fineFirst = (COLLECT.waterfall || 'fee_first') === 'fine_first';

        heads.forEach(function (cb) {
            if (left <= 0) return;
            var fee = paise(cb.getAttribute('data-due-amount'));
            var fine = paise(cb.getAttribute('data-fine'));
            var takeFee = 0;
            var takeFine = 0;

            if (fineFirst) {
                takeFine = Math.min(fine, left); left -= takeFine;
                takeFee = Math.min(fee, left); left -= takeFee;
            } else {
                takeFee = Math.min(fee, left); left -= takeFee;
                takeFine = Math.min(fine, left); left -= takeFine;
            }

            if (takeFee > 0 || takeFine > 0) {
                plan[cb.getAttribute('data-item-id')] = { amount: takeFee, fine: takeFine };
            }
        });

        return { plan: plan, left: left };
    }

    function applyFifoLumpSum() {
        var lumpSum = paise(document.getElementById('fifo_lump_sum_input').value);
        if (lumpSum <= 0) {
            posNotice('Enter a lump-sum amount greater than zero.', 'danger');
            return;
        }
        $('#fifoLumpSumModal').modal('hide');

        var heads = Array.prototype.slice.call(document.querySelectorAll('.fee-item-checkbox')).sort(fifoOrder);
        var result = planLumpSum(heads, lumpSum);

        // Tick exactly the heads the lump sum reaches, and untick the rest.
        heads.forEach(function (cb) {
            cb.checked = Object.prototype.hasOwnProperty.call(result.plan, cb.getAttribute('data-item-id'));
        });

        updateCollectButtonState();
        prepareCollectModal();

        // prepareCollectModal() fills every row at its full fee and full fine. Write the
        // plan over both inputs so the receipt totals the lump sum and nothing more.
        document.querySelectorAll('#payment-details-body tr').forEach(function (tr) {
            var id = tr.querySelector('input[name$="[item_id]"]')?.value;
            var amountInput = tr.querySelector('.payment-amount-input');
            var fineInput = tr.querySelector('.payment-fine-input');
            if (!id || !amountInput) return;
            var line = result.plan[id] || { amount: 0, fine: 0 };
            amountInput.value = rupees(line.amount);
            if (fineInput) fineInput.value = rupees(line.fine);
        });
        recalcModalTotal();

        // More than everything owed: hold the excess as the amount tendered so the cashier
        // decides whether to return it or keep it as fee credit, on this one receipt.
        if (result.left > 0) {
            var tendered = document.getElementById('collect_tendered');
            if (tendered) {
                tendered.value = rupees(lumpSum);
                recalcTendered();
                posNotice(money(result.left) + ' is more than everything owed. Choose whether to return it or keep it as fee credit.', 'warning');
            } else {
                posNotice(money(result.left) + ' is more than the total due and was not applied.', 'warning');
            }
        }
        $('#collectFeeModal').modal('show');
    }

    // --- Discounts that need an approver: show the hint, require a reason ---
    (function () {
        var sel = document.getElementById('fee_discount_id');
        if (!sel) return;
        sel.addEventListener('change', function () {
            var opt = sel.options[sel.selectedIndex];
            var needs = opt && opt.getAttribute('data-approval') === '1';
            document.getElementById('discount_approval_hint').classList.toggle('d-none', !needs);
            document.getElementById('discount_reason_req').classList.toggle('d-none', !needs);
            document.getElementById('discount_reason').required = needs;
        });
    })();

    function escHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // --- Quick Sibling Concession Shortcut ---
    function quickApplySiblingConcession(discountId) {
        var firstGroupBtn = document.querySelector('.apply-discount-btn');
        if (firstGroupBtn) {
            firstGroupBtn.click();
        } else {
            $('#applyDiscountModal').modal('show');
        }
        setTimeout(function() {
            var discountSelect = document.getElementById('fee_discount_id');
            if (discountSelect) {
                // Pick the school's sibling discount type
                if (discountId) discountSelect.value = String(discountId);
                discountSelect.dispatchEvent(new Event('change'));
            }
        }, 300);
    }

    // --- Populate Modal with Selected Items ---
    function prepareCollectModal() {
        var checked = document.querySelectorAll('.fee-item-checkbox:checked');
        var tbody = document.getElementById('payment-details-body');

        // The ticked fees have changed, so last time's tendered amount no longer means
        // anything. Clear it rather than carry a stale advance onto this receipt.
        var tendered = document.getElementById('collect_tendered');
        if (tendered) tendered.value = '';
        var keepCredit = document.getElementById('collect_change_credit');
        if (keepCredit) keepCredit.checked = true;
        var fineReason = document.getElementById('collect_fine_reason');
        if (fineReason) fineReason.value = '';
        var fineNote = document.getElementById('collect_fine_note');
        if (fineNote) fineNote.value = '';
        var splitToggle = document.getElementById('enableSplitTender');
        if (splitToggle && splitToggle.checked) {
            splitToggle.checked = false;
            if (typeof toggleSplitTender === 'function') toggleSplitTender();
        }
        document.querySelectorAll('.split-tender-input').forEach(function(inp) { inp.value = ''; });

        if (checked.length > 0) {
            tbody.innerHTML = '';
            checked.forEach(function(cb, index) {
                var feeName = escHtml(cb.getAttribute('data-fee-name') || 'Fee Item');
                var dueAmt = parseFloat(cb.getAttribute('data-due-amount') || 0);
                var fineAmt = parseFloat(cb.getAttribute('data-fine') || 0);
                var allocId = escHtml(cb.getAttribute('data-item-id'));

                var tr = document.createElement('tr');
                tr.setAttribute('data-base-due', dueAmt.toFixed(2));
                tr.innerHTML = `
                    <td class="font-weight-semibold" data-label="Fee">
                        ${feeName}
                        <input type="hidden" name="fees[${index}][item_id]" value="${allocId}">
                    </td>
                    <td class="font-mono text-right" data-label="Due">₹${dueAmt.toFixed(2)}</td>
                    <td data-label="Paying now">
                        <input type="number" name="fees[${index}][amount]" value="${dueAmt.toFixed(2)}" step="0.01" max="${dueAmt.toFixed(2)}" min="0" class="form-control form-control-sm font-weight-bold text-success font-mono payment-amount-input" style="width: 120px;" oninput="recalcModalTotal()">
                    </td>
                    <td data-label="Late fine">
                        <input type="number" name="fees[${index}][fine]" value="${fineAmt.toFixed(2)}" step="0.01" min="0" max="${fineAmt.toFixed(2)}" data-alloc="${allocId}" class="form-control form-control-sm font-mono payment-fine-input" style="width: 90px;" oninput="recalcModalTotal()" ${fineAmt > 0 ? '' : 'readonly'}>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        } else {
            tbody.innerHTML = `
                <tr id="payment-details-empty">
                    <td colspan="4" class="text-center text-muted small">
                        <i class="fas fa-hand-pointer mr-1"></i> Tick the fee items to collect in the list first.
                    </td>
                </tr>`;
        }
        recalcModalTotal();
    }

    /**
     * Works out what the parent handed over beyond the fee lines, and whether that excess
     * is kept as fee credit (an advance on this same receipt) or returned as change.
     * The hidden `advance` field is the only thing the server reads; it re-derives the rest.
     */
    function recalcTendered() {
        var input = document.getElementById('collect_tendered');
        var advField = document.getElementById('collect_advance');
        var box = document.getElementById('collect-change-box');
        var hint = document.getElementById('collect-tender-hint');

        PAY.advance = 0;
        if (advField) advField.value = '0';

        if (!input || !input.value.trim()) {
            if (box) box.style.display = 'none';
            if (hint) hint.innerText = 'Leave blank unless the parent pays more than the total.';
            updateReceiptTotal();
            return;
        }

        var over = paise(input.value) - PAY.feeLines;

        if (over < 0) {
            if (box) box.style.display = 'none';
            if (hint) hint.innerHTML = '<span class="text-danger">Short of the total by ' + money(-over)
                + ' — lower the amounts above, or tick fewer fees.</span>';
            updateReceiptTotal();
            return;
        }

        if (hint) hint.innerText = over === 0 ? 'Exactly the total. Nothing to return.' : '';

        if (over === 0) {
            if (box) box.style.display = 'none';
            updateReceiptTotal();
            return;
        }

        var keep = document.getElementById('collect_change_credit')?.checked;
        if (keep) {
            PAY.advance = over;
            if (advField) advField.value = rupees(over);
        }

        if (box) {
            box.style.display = 'block';
            document.getElementById('collect-change-amount').innerText = money(over);
            document.getElementById('collect-change-note').innerText = keep
                ? 'The receipt will be ' + money(receiptTotal()) + ', with ' + money(over) + ' held as fee credit for this student.'
                : 'The receipt will be ' + money(PAY.feeLines) + '. Hand ' + money(over) + ' back to the parent.';
        }

        updateReceiptTotal();
    }

    function updateReceiptTotal() {
        var wrap = document.getElementById('receipt-total-wrap');
        if (wrap) {
            wrap.style.setProperty('display', PAY.advance > 0 ? 'block' : 'none', 'important');
            document.getElementById('receipt-total').innerText = money(receiptTotal());
            document.getElementById('receipt-advance').innerText = money(PAY.advance);
        }
        updateQrCode();
        refreshSubmitState();
    }

    /**
     * The only place the submit buttons are enabled or disabled. The fee lines must be
     * valid AND — when splitting — the parts must add up to the receipt total, which is
     * what the server checks. calculateSplitBalance() reports whether they do.
     */
    function refreshSubmitState() {
        var balanced = calculateSplitBalance();
        var ok = PAY.linesValid && balanced;
        document.querySelectorAll('.js-collect-submit').forEach(function(b) { b.disabled = !ok; });
    }

    function recalcModalTotal() {
        var inputs = document.querySelectorAll('#payment-details-body .payment-amount-input, #payment-details-body .payment-fine-input');
        var sum = 0;        // paise
        var fineShort = 0;  // paise
        var valid = inputs.length > 0;
        inputs.forEach(function(inp) {
            var v = paise(inp.value);
            var max = paise(inp.getAttribute('max'));
            var bad = inp.value.trim() !== '' && isNaN(parseFloat(inp.value));
            bad = bad || v < 0 || v > max;
            inp.classList.toggle('is-invalid', bad);
            if (bad) valid = false;
            else sum += v;
            if (!bad && inp.classList.contains('payment-fine-input')) fineShort += Math.max(0, max - v);
        });
        if (sum <= 0) valid = false;

        PAY.feeLines = sum;
        document.getElementById('total-payable').innerText = money(sum);

        // A late fine left unpaid needs a decision: collect later, or waive with a reason.
        var waiverBlock = document.getElementById('collect-fine-waiver');
        var reasonSel = document.getElementById('collect_fine_reason');
        if (waiverBlock) {
            waiverBlock.style.display = fineShort > 0 ? 'block' : 'none';
            document.getElementById('collect-fine-diff').innerText = money(fineShort);
            if (reasonSel) reasonSel.required = fineShort > 0;
            if (fineShort > 0 && reasonSel && !reasonSel.value) valid = false;
        }

        PAY.linesValid = valid;

        // Recomputes PAY.advance against the new fee total, then redraws the receipt
        // total, the QR amount, the split target and the submit buttons.
        recalcTendered();
    }

    // --- Modal Openers ---
    function openDiscountModal(groupName, feeId, groupIdx) {
        document.getElementById('discount_fee_group_name').innerText = groupName;
        document.getElementById('discount_student_fee_id').value = feeId;
        var selector = (typeof groupIdx !== 'undefined' && groupIdx !== null)
            ? '.fee-item-checkbox.group-item-' + groupIdx + ':checked'
            : '.fee-item-checkbox:checked';
        var checked = document.querySelectorAll(selector);
        var container = document.getElementById('discount_selected_items_container');
        var info = document.getElementById('discount_scope_info');
        container.innerHTML = '';
        if (checked.length > 0) {
            checked.forEach(function(cb) {
                container.innerHTML += `<input type="hidden" name="item_ids[]" value="${escHtml(cb.getAttribute('data-item-id'))}">`;
            });
            info.innerHTML = `<i class="fas fa-check-circle mr-1"></i> Applying discount to <strong>${checked.length}</strong> selected item(s).`;
        } else {
            info.innerHTML = `<i class="fas fa-info-circle mr-1"></i> Discount will apply to all items in this group.`;
        }
        $('#applyDiscountModal').modal('show');
    }

    function openWaiveModal(itemId, feeName, fineAmount) {
        var amt = parseFloat(fineAmount || 0);
        document.getElementById('waive_item_id').value = itemId;
        document.getElementById('waive_fee_name').innerText = feeName;
        document.getElementById('waive_fine_text').innerText = '₹' + amt.toFixed(2);
        document.getElementById('waive_amount').value = amt.toFixed(2);
        document.getElementById('waive_amount').max = amt.toFixed(2);
        $('#waiveFineModal').modal('show');
    }

    // --- Late fines follow the payment date ---
    function refreshFinesForDate() {
        var dateEl = document.getElementById('collect-payment-date');
        var studentEl = document.querySelector('#collectFeeModal input[name="student_id"]');
        if (!dateEl || !studentEl || !studentEl.value) return;
        fetch(COLLECT.fineQuoteUrl + '?student_id=' + encodeURIComponent(studentEl.value) + '&date=' + encodeURIComponent(dateEl.value), { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var fines = data.fines || {};
                document.querySelectorAll('.fee-item-checkbox').forEach(function(cb) {
                    cb.setAttribute('data-fine', fines[cb.getAttribute('data-item-id')] || 0);
                });
                document.querySelectorAll('#payment-details-body .payment-fine-input').forEach(function(inp) {
                    var f = parseFloat(fines[inp.getAttribute('data-alloc')] || 0);
                    inp.max = f.toFixed(2);
                    inp.value = f.toFixed(2);
                    inp.readOnly = f <= 0;
                });
                recalcModalTotal();
            })
            .catch(function(e) { console.log(e); });
    }

    // --- Revert Payment Modal Listener ---
    document.addEventListener('DOMContentLoaded', function() {
        updateCollectButtonState();
        initPayBar();
        initFeeRows();
        initStudentFinder();
        document.querySelectorAll('.pay-mode').forEach(function(b) {
            b.addEventListener('click', function() {
                var sel = document.getElementById('payment_mode_select');
                sel.value = b.getAttribute('data-mode');
                toggleTxnRef(sel.value);
            });
        });
        var payDate = document.getElementById('collect-payment-date');
        if (payDate) payDate.addEventListener('change', refreshFinesForDate);
        var fineReason = document.getElementById('collect_fine_reason');
        if (fineReason) fineReason.addEventListener('change', recalcModalTotal);

        // Choosing a class shows only that class's sections; the old section choice is dropped.
        var classSel = document.getElementById('class_id');
        if (classSel) {
            classSel.addEventListener('change', function() {
                var cId = this.value;
                var secSel = document.getElementById('section_id');
                if (!secSel) return;
                secSel.innerHTML = '<option value="">-- All Sections --</option>';
                if (!cId) return;
                fetch(COLLECT.sectionsUrl + '/' + encodeURIComponent(cId), { headers: { 'Accept': 'application/json' } })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        data.forEach(function(item) {
                            var o = document.createElement('option');
                            o.value = item.id;
                            o.textContent = item.name;
                            secSel.appendChild(o);
                        });
                    }).catch(function() {});
            });
        }

        document.querySelectorAll('.js-remove-item').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                document.getElementById('removeItemForm').action = this.getAttribute('data-action');
                document.getElementById('removeItemName').innerText = this.getAttribute('data-name');
                document.getElementById('removeItemReason').value = '';
                $('#removeItemModal').modal('show');
            });
        });

        // Handle .js-revert-deposit button clicks
        document.querySelectorAll('.js-revert-deposit').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var action = this.getAttribute('data-action');
                var receipt = this.getAttribute('data-receipt');
                var amount = this.getAttribute('data-amount');
                document.getElementById('revertPaymentForm').action = action;
                document.getElementById('revertReceiptNo').innerText = receipt;
                document.getElementById('revertAmount').innerText = amount;
                $('#revertPaymentModal').modal('show');
            });
        });

        // Note requirement for 'other'
        var revReason = document.getElementById('revert_reason');
        if (revReason) {
            revReason.addEventListener('change', function() {
                var isOther = this.value === 'other';
                document.getElementById('revert_note').required = isOther;
                document.getElementById('revertNoteHint').innerText = isOther ? '(required)' : '(optional)';
            });
        }

        // Double submit protection
        var revForm = document.getElementById('revertPaymentForm');
        if (revForm) {
            revForm.addEventListener('submit', function() {
                var sBtn = document.getElementById('revertSubmitBtn');
                if (sBtn) {
                    sBtn.disabled = true;
                    sBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Reverting…';
                }
            });
        }
    });

    // --- Rapid Mode Keyboard Engine ---
    function toggleRapidMode() {
        var btn = document.getElementById('rapidModeBtn');
        var help = document.getElementById('rapid-help');
        if (!btn || !help) return;
        var show = help.style.display === 'none';
        help.style.display = show ? '' : 'none';
        btn.classList.toggle('btn-warning', show);
        btn.setAttribute('aria-expanded', show ? 'true' : 'false');
    }

    // A short message in the corner (replaces the browser's alert() box); fades after a few seconds.
    function posNotice(message, kind) {
        var box = document.getElementById('pos-toasts');
        if (!box) return;
        var el = document.createElement('div');
        el.className = 'pos-toast alert alert-' + (kind || 'info');
        var text = document.createElement('span');
        text.textContent = message;
        var close = document.createElement('button');
        close.type = 'button';
        close.setAttribute('aria-label', 'Dismiss');
        close.innerHTML = '&times;';
        close.onclick = function() { el.remove(); };
        el.appendChild(text);
        el.appendChild(close);
        box.appendChild(el);
        setTimeout(function() { el.remove(); }, 6000);
    }

    // --- Find a student: suggestions while typing (scoped to the chosen class / section) ---
    function initStudentFinder() {
        var input = document.getElementById('admission_no_input');
        var list = document.getElementById('find-results');
        var status = document.getElementById('find-status');
        if (!input || !list) return;
        var timer = null, seq = 0, items = [], active = -1;

        function close() {
            list.hidden = true;
            list.innerHTML = '';
            items = [];
            active = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }
        function mark(i) {
            var rows = list.children;
            for (var k = 0; k < rows.length; k++) {
                rows[k].classList.toggle('is-active', k === i);
                rows[k].setAttribute('aria-selected', k === i ? 'true' : 'false');
            }
            active = i;
            if (i >= 0) input.setAttribute('aria-activedescendant', 'find-opt-' + i);
        }
        function go(s) {
            window.location.href = COLLECT.collectUrl + '?admission_no=' + encodeURIComponent(s.admission_no);
        }
        function render(data, term) {
            close();
            items = data;
            if (!data.length) {
                status.textContent = 'No active student matches "' + term + '" in this class or section.';
                return;
            }
            status.textContent = data.length + (data.length === 1 ? ' student' : ' students') + ' found. Use the arrow keys and Enter.';
            data.forEach(function(s, i) {
                var li = document.createElement('li');
                li.id = 'find-opt-' + i;
                li.setAttribute('role', 'option');
                li.className = 'find-opt';
                var who = document.createElement('span');
                who.className = 'find-who';
                who.textContent = s.name;
                var meta = document.createElement('span');
                meta.className = 'find-meta';
                meta.textContent = s.admission_no + (s['class'] ? ' · ' + s['class'] + (s.section ? ' (' + s.section + ')' : '') : '');
                var due = document.createElement('span');
                due.className = 'find-due' + (s.due > 0.004 ? ' owes' : '');
                due.textContent = s.due > 0.004 ? '₹' + s.due.toLocaleString('en-IN', {minimumFractionDigits: 2}) + ' due' : 'No dues';
                li.appendChild(who); li.appendChild(meta); li.appendChild(due);
                li.addEventListener('mousedown', function(ev) { ev.preventDefault(); go(s); });
                list.appendChild(li);
            });
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
        function search() {
            var term = input.value.trim();
            if (term.length < 2) { close(); status.textContent = ''; return; }
            var mine = ++seq;
            var params = 'q=' + encodeURIComponent(term)
                + '&class_id=' + encodeURIComponent((document.getElementById('class_id') || {}).value || '')
                + '&section_id=' + encodeURIComponent((document.getElementById('section_id') || {}).value || '');
            fetch(COLLECT.suggestUrl + '?' + params, { headers: { 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(data) { if (mine === seq) render(data, term); })
                .catch(function() { if (mine === seq) { close(); status.textContent = 'Could not load suggestions. Press Find to search.'; } });
        }

        input.addEventListener('input', function() { clearTimeout(timer); timer = setTimeout(search, 200); });
        input.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown' && items.length) { e.preventDefault(); mark((active + 1) % items.length); }
            else if (e.key === 'ArrowUp' && items.length) { e.preventDefault(); mark(active <= 0 ? items.length - 1 : active - 1); }
            else if (e.key === 'Enter' && active >= 0 && items[active]) { e.preventDefault(); go(items[active]); }
            else if (e.key === 'Escape' && !list.hidden) { e.preventDefault(); e.stopPropagation(); close(); }
        });
        input.addEventListener('blur', function() { setTimeout(close, 120); });
        ['class_id', 'section_id'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('change', function() { if (input.value.trim().length >= 2) search(); });
        });
    }

    // Keyboard Shortcuts Listener
    document.addEventListener('keydown', function(e) {
        // F2: Focus Search
        if (e.key === 'F2') {
            e.preventDefault();
            var searchInput = document.getElementById('admission_no_input');
            if (searchInput) searchInput.focus();
        }
        // F4: Payment mode = Cash
        if (e.key === 'F4') {
            e.preventDefault();
            var modeSel = document.getElementById('payment_mode_select');
            if (modeSel) { modeSel.value = 'Cash'; toggleTxnRef('Cash'); }
        }
        // F9: Open Collect Modal
        if (e.key === 'F9') {
            e.preventDefault();
            prepareCollectModal();
            $('#collectFeeModal').modal('show');
        }
    });
