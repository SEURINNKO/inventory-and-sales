/**
 * Core Application Javascript Functions
 */

document.addEventListener('DOMContentLoaded', function() {
    // 1. Sidebar Toggle
    const sidebarCollapse = document.getElementById('sidebarCollapse');
    const sidebar = document.getElementById('sidebar');
    if (sidebarCollapse && sidebar) {
        sidebarCollapse.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }

    // Auto-initialize BS tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

/**
 * ==========================================
 * AJAX MODALS HELPER - Categories / Products
 * ==========================================
 */

// Category Modal Fetch Details
function editCategory(id) {
    fetch(`categories.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_description').value = data.description || '';
            
            const editModal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
            editModal.show();
        })
        .catch(err => console.error("Error fetching category details: ", err));
}

// Supplier Modal Fetch Details
function editSupplier(id) {
    fetch(`suppliers.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_contact_name').value = data.contact_name;
            document.getElementById('edit_email').value = data.email;
            document.getElementById('edit_phone').value = data.phone;
            document.getElementById('edit_address').value = data.address || '';
            
            const editModal = new bootstrap.Modal(document.getElementById('editSupplierModal'));
            editModal.show();
        })
        .catch(err => console.error("Error fetching supplier: ", err));
}

// Customer Modal Fetch Details
function editCustomer(id) {
    fetch(`customers.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_email').value = data.email || '';
            document.getElementById('edit_phone').value = data.phone || '';
            document.getElementById('edit_address').value = data.address || '';
            
            const editModal = new bootstrap.Modal(document.getElementById('editCustomerModal'));
            editModal.show();
        })
        .catch(err => console.error("Error fetching customer: ", err));
}

// Product Modal Fetch Details
function editProduct(id) {
    fetch(`products.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_category_id').value = data.category_id;
            document.getElementById('edit_supplier_id').value = data.supplier_id || '';
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_sku').value = data.sku;
            document.getElementById('edit_barcode').value = data.barcode || '';
            document.getElementById('edit_description').value = data.description || '';
            document.getElementById('edit_purchase_price').value = data.purchase_price;
            document.getElementById('edit_sale_price').value = data.sale_price;
            document.getElementById('edit_stock_quantity').value = data.stock_quantity;
            document.getElementById('edit_low_stock_threshold').value = data.low_stock_threshold;
            document.getElementById('edit_status').value = data.status;
            
            const editModal = new bootstrap.Modal(document.getElementById('editProductModal'));
            editModal.show();
        })
        .catch(err => console.error("Error fetching product: ", err));
}

// Delete Entity Handler
function deleteEntity(url, id, redirectUrl) {
    if (!confirm("Are you absolutely sure you want to delete this record? This action cannot be undone.")) {
        return;
    }
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const formData = new FormData();
    formData.append('id', id);
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'delete');

    fetch(url, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.href = redirectUrl;
        } else {
            alert(data.error || "An error occurred while deleting.");
        }
    })
    .catch(err => console.error("Deletion error: ", err));
}


/**
 * ==========================================
 * POINT OF SALES (POS) SYSTEM TERMINAL
 * ==========================================
 */

let posCart = [];

// Add Product to POS Cart
function addPosItem(product) {
    const existing = posCart.find(item => item.id === product.id);
    if (existing) {
        if (existing.quantity >= product.stock_quantity) {
            alert(`Cannot sell more than available stock (${product.stock_quantity} in stock)`);
            return;
        }
        existing.quantity += 1;
    } else {
        if (product.stock_quantity <= 0) {
            alert(`Product is out of stock.`);
            return;
        }
        posCart.push({
            id: product.id,
            name: product.name,
            sku: product.sku,
            sale_price: parseFloat(product.sale_price),
            stock_quantity: parseInt(product.stock_quantity),
            quantity: 1
        });
    }
    renderPosCart();
}

// Update Cart Quantity
function updatePosQty(productId, qty) {
    const item = posCart.find(item => item.id === productId);
    if (!item) return;

    if (qty <= 0) {
        removePosItem(productId);
        return;
    }

    if (qty > item.stock_quantity) {
        alert(`Insufficient stock. Maximum available: ${item.stock_quantity}`);
        item.quantity = item.stock_quantity;
    } else {
        item.quantity = qty;
    }
    renderPosCart();
}

// Remove from POS Cart
function removePosItem(productId) {
    posCart = posCart.filter(item => item.id !== productId);
    renderPosCart();
}

// Render POS cart lines and calculate totals
function renderPosCart() {
    const tbody = document.getElementById('pos-cart-body');
    if (!tbody) return;

    tbody.innerHTML = '';
    
    if (posCart.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No items added to sale.</td></tr>';
        updatePosTotals(0.00);
        return;
    }

    let subtotal = 0.00;

    posCart.forEach(item => {
        const itemSubtotal = item.quantity * item.sale_price;
        subtotal += itemSubtotal;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div><strong>${item.name}</strong></div>
                <small class="text-muted">${item.sku}</small>
            </td>
            <td class="text-end">$${item.sale_price.toFixed(2)}</td>
            <td>
                <input type="number" class="form-control form-control-sm text-center" style="width: 70px; margin:0 auto;" value="${item.quantity}" min="1" max="${item.stock_quantity}" onchange="updatePosQty(${item.id}, parseInt(this.value))">
            </td>
            <td class="text-end font-weight-bold">$${itemSubtotal.toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removePosItem(${item.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    updatePosTotals(subtotal);
}

// Recalculate totals (Discount, tax rates)
function updatePosTotals(subtotal) {
    const taxRate = parseFloat(document.getElementById('pos-tax-rate')?.value || 15.00);
    const discountInput = document.getElementById('pos-discount') || { value: 0 };
    let discount = parseFloat(discountInput.value || 0);

    if (discount < 0) discount = 0;
    if (discount > subtotal) discount = subtotal;

    const taxableAmount = subtotal - discount;
    const taxAmount = (taxableAmount * taxRate) / 100;
    const netTotal = taxableAmount + taxAmount;

    document.getElementById('pos-subtotal').innerText = `$${subtotal.toFixed(2)}`;
    document.getElementById('pos-tax').innerText = `$${taxAmount.toFixed(2)}`;
    document.getElementById('pos-net-total').innerText = `$${netTotal.toFixed(2)}`;
}

// Complete checkout submission via AJAX
function checkoutPosSale() {
    if (posCart.length === 0) {
        alert("Please add at least one product to check out.");
        return;
    }

    const customerId = document.getElementById('pos-customer')?.value || 1;
    const discountAmount = parseFloat(document.getElementById('pos-discount')?.value || 0);
    const paymentMethod = document.getElementById('pos-payment-method')?.value || 'Cash';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('customer_id', customerId);
    formData.append('discount_amount', discountAmount.toString());
    formData.append('payment_method', paymentMethod);
    formData.append('action', 'create');

    posCart.forEach((item, index) => {
        formData.append(`items[${index}][product_id]`, item.id.toString());
        formData.append(`items[${index}][quantity]`, item.quantity.toString());
    });

    fetch('sales.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Success! Load Invoice data, clear cart, trigger printing modal
            printInvoiceReceipt(data.sale_id);
            posCart = [];
            renderPosCart();
            if(document.getElementById('pos-discount')) document.getElementById('pos-discount').value = 0;
        } else {
            alert(data.error || "POS checkout failed.");
        }
    })
    .catch(err => console.error("Checkout POS Error: ", err));
}

// Fetch invoice and trigger printing dialog layout
function printInvoiceReceipt(saleId) {
    fetch(`sales.php?action=get&id=${saleId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            
            // Build Printable Receipt content in Modal
            document.getElementById('rec-invoice-no').innerText = data.invoice_no;
            document.getElementById('rec-date').innerText = data.sale_date;
            document.getElementById('rec-customer').innerText = data.customer_name;
            document.getElementById('rec-payment').innerText = data.payment_method;
            
            const itemContainer = document.getElementById('rec-items-list');
            itemContainer.innerHTML = '';
            
            data.items.forEach(item => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${item.product_name}<br><small class="text-muted">${item.sku}</small></td>
                    <td class="text-center">${item.quantity}</td>
                    <td class="text-end">$${item.unit_price.toFixed(2)}</td>
                    <td class="text-end">$${item.subtotal.toFixed(2)}</td>
                `;
                itemContainer.appendChild(tr);
            });

            document.getElementById('rec-subtotal').innerText = `$${data.total_amount.toFixed(2)}`;
            document.getElementById('rec-discount').innerText = `-$${data.discount_amount.toFixed(2)}`;
            document.getElementById('rec-tax').innerText = `$${data.tax_amount.toFixed(2)}`;
            document.getElementById('rec-net-total').innerText = `$${data.net_amount.toFixed(2)}`;

            const receiptModal = new bootstrap.Modal(document.getElementById('invoiceReceiptModal'));
            receiptModal.show();
        })
        .catch(err => console.error("Invoice fetching error: ", err));
}


/**
 * ==========================================
 * SUPPLIER PURCHASES MODULE
 * ==========================================
 */

let purchaseCart = [];

function addPurchaseProduct() {
    const productSelect = document.getElementById('p-product');
    const qtyInput = document.getElementById('p-qty');
    const priceInput = document.getElementById('p-price');

    if (!productSelect || !qtyInput || !priceInput) return;

    const productId = parseInt(productSelect.value);
    const qty = parseInt(qtyInput.value);
    const price = parseFloat(priceInput.value);

    if (isNaN(productId) || productId <= 0) {
        alert("Please select a product.");
        return;
    }
    if (isNaN(qty) || qty <= 0) {
        alert("Please enter a valid quantity.");
        return;
    }
    if (isNaN(price) || price < 0) {
        alert("Please enter a valid unit price.");
        return;
    }

    const selectedOption = productSelect.options[productSelect.selectedIndex];
    const name = selectedOption.getAttribute('data-name');
    const sku = selectedOption.getAttribute('data-sku');

    // Add or update cart
    const existing = purchaseCart.find(item => item.product_id === productId);
    if (existing) {
        existing.quantity += qty;
        existing.unit_price = price;
    } else {
        purchaseCart.push({
            product_id: productId,
            name: name,
            sku: sku,
            quantity: qty,
            unit_price: price
        });
    }

    // Reset fields
    qtyInput.value = 1;
    priceInput.value = '';
    productSelect.value = '';

    renderPurchaseCart();
}

function removePurchaseItem(index) {
    purchaseCart.splice(index, 1);
    renderPurchaseCart();
}

function renderPurchaseCart() {
    const tbody = document.getElementById('purchase-items-body');
    if (!tbody) return;

    tbody.innerHTML = '';
    
    if (purchaseCart.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No products added.</td></tr>';
        document.getElementById('purchase-total').innerText = '$0.00';
        return;
    }

    let total = 0.00;

    purchaseCart.forEach((item, index) => {
        const subtotal = item.quantity * item.unit_price;
        total += subtotal;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${item.name}</strong><br><small class="text-muted">${item.sku}</small></td>
            <td class="text-center">${item.quantity}</td>
            <td class="text-end">$${item.unit_price.toFixed(2)}</td>
            <td class="text-end font-weight-bold">$${subtotal.toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removePurchaseItem(${index})">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('purchase-total').innerText = `$${total.toFixed(2)}`;
}

function submitPurchaseOrder() {
    if (purchaseCart.length === 0) {
        alert("Please add at least one product.");
        return;
    }

    const supplierId = document.getElementById('p-supplier').value;
    const purchaseDate = document.getElementById('p-date').value;
    const status = document.getElementById('p-status').value;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    if (!supplierId) {
        alert("Please select a supplier.");
        return;
    }

    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('supplier_id', supplierId);
    formData.append('purchase_date', purchaseDate);
    formData.append('status', status);
    formData.append('action', 'create');

    purchaseCart.forEach((item, index) => {
        formData.append(`items[${index}][product_id]`, item.product_id.toString());
        formData.append(`items[${index}][quantity]`, item.quantity.toString());
        formData.append(`items[${index}][unit_price]`, item.unit_price.toString());
    });

    fetch('purchases.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.href = 'purchases.php';
        } else {
            alert(data.error || "Purchase order failed.");
        }
    })
    .catch(err => console.error("Procurement order error: ", err));
}
