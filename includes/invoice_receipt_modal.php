<!-- POS Invoice Receipt Modal -->
<div class="modal fade" id="invoiceReceiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="receiptModalLabel"><i class="fas fa-file-invoice me-2"></i>Invoice Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="print-invoice-area">
                <!-- Receipt Header -->
                <div class="text-center mb-4">
                    <h4 class="fw-bold mb-1" id="rec-store-name">Alpha Store</h4>
                    <p class="text-muted small mb-0" id="rec-store-address">100 Tech Lane, Silicon Valley</p>
                    <p class="text-muted small" id="rec-store-phone">Tel: +1 (555) 123-4567</p>
                    <hr class="border-secondary border-dashed">
                </div>

                <!-- Invoice Metadata -->
                <div class="row g-2 small mb-3">
                    <div class="col-6">
                        <strong>Invoice No:</strong> <span id="rec-invoice-no">N/A</span>
                    </div>
                    <div class="col-6 text-end">
                        <strong>Date:</strong> <span id="rec-date">N/A</span>
                    </div>
                    <div class="col-6">
                        <strong>Customer:</strong> <span id="rec-customer">Walk-in Customer</span>
                    </div>
                    <div class="col-6 text-end">
                        <strong>Payment:</strong> <span id="rec-payment">Cash</span>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle small">
                        <thead>
                            <tr class="border-bottom border-dark">
                                <th>Product Item</th>
                                <th class="text-center" style="width: 60px;">Qty</th>
                                <th class="text-end" style="width: 80px;">Price</th>
                                <th class="text-end" style="width: 90px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="rec-items-list" class="border-0">
                            <!-- Injected dynamically via JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Receipt Summary -->
                <div class="row justify-content-end text-end small font-monospace g-1 mb-4">
                    <div class="col-6 text-muted">Subtotal:</div>
                    <div class="col-4 fw-bold" id="rec-subtotal">$0.00</div>
                    
                    <div class="col-6 text-muted">Discount:</div>
                    <div class="col-4 fw-bold text-danger" id="rec-discount">-$0.00</div>

                    <div class="col-6 text-muted">VAT/Tax:</div>
                    <div class="col-4 fw-bold" id="rec-tax">$0.00</div>

                    <div class="col-6 text-dark font-weight-bold fs-6">Net Total:</div>
                    <div class="col-4 fw-bold fs-6 text-primary" id="rec-net-total">$0.00</div>
                </div>

                <!-- Receipt Footer -->
                <div class="text-center mt-3 pt-3 border-top border-secondary border-dashed small text-muted">
                    <p class="mb-0">Thank you for your business!</p>
                    <p class="mb-0">Goods sold are non-refundable.</p>
                </div>
            </div>
            <div class="modal-footer bg-light no-print">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fas fa-print me-2"></i>Print Invoice</button>
            </div>
        </div>
    </div>
</div>
