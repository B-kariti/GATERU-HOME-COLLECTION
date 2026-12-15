
document.addEventListener('DOMContentLoaded', function () {
    const cart = document.getElementById('cart');
    const saleForm = document.getElementById('saleForm');
    const barcodeInput = document.getElementById('barcodeInput');
    const barcodeAddButton = document.getElementById('barcodeAddButton');
    const barcodeMessage = document.getElementById('barcodeMessage');
    const discountInput = document.getElementById('discount');
    const amountReceivedInput = document.getElementById('amountReceived');

    if (!cart || !saleForm) return;

    function showBarcodeMessage(message, type = '') {
        barcodeMessage.textContent = message;
        barcodeMessage.className = 'barcode-message ' + type;
    }

    function getRows() {
        return Array.from(cart.querySelectorAll('.cart-row'));
    }

    function updateTotals() {
        let subtotal = 0;

        getRows().forEach(row => {
            const select = row.querySelector('.product-select');
            const quantityInput = row.querySelector('.quantity');
            const selected = select.options[select.selectedIndex];

            const price = Number(selected?.dataset.price || 0);
            const stock = Number(selected?.dataset.stock || 0);
            const quantity = Number(quantityInput.value || 0);

            if (selected?.value && quantity > stock) {
                quantityInput.setCustomValidity(
                    'Only ' + stock + ' units are available.'
                );
            } else if (selected?.value && quantity < 1) {
                quantityInput.setCustomValidity(
                    'Quantity must be at least 1.'
                );
            } else {
                quantityInput.setCustomValidity('');
            }

            const lineTotal = price * quantity;
            subtotal += lineTotal;

            row.querySelector('.line-total').textContent =
                'KES ' + lineTotal.toFixed(2);
        });

        const discount = Number(discountInput.value || 0);
        const total = Math.max(0, subtotal - discount);

        document.getElementById('subtotal').value =
            subtotal.toFixed(2);

        document.getElementById('total').value =
            total.toFixed(2);
    }

    function updateProductOptions() {
        const selects = getRows().map(row =>
            row.querySelector('.product-select')
        );

        const chosen = selects.map(select => select.value)
            .filter(Boolean);

        selects.forEach(select => {
            Array.from(select.options).forEach(option => {
                if (!option.value) return;

                option.disabled =
                    chosen.includes(option.value) &&
                    select.value !== option.value;
            });
        });
    }

    function attachRowEvents(row) {
        row.querySelector('.product-select')
            .addEventListener('change', function () {
                updateProductOptions();
                updateTotals();
            });

        row.querySelector('.quantity')
            .addEventListener('input', updateTotals);

        row.querySelector('.remove-row')
            .addEventListener('click', function () {
                if (getRows().length > 1) {
                    row.remove();
                } else {
                    row.querySelector('.product-select').value = '';
                    row.querySelector('.quantity').value = 1;
                }

                updateProductOptions();
                updateTotals();
            });
    }

    function createCartRow() {
        const firstRow = cart.querySelector('.cart-row');
        const newRow = firstRow.cloneNode(true);

        newRow.querySelector('.product-select').value = '';
        newRow.querySelector('.quantity').value = 1;
        newRow.querySelector('.quantity').setCustomValidity('');
        newRow.querySelector('.line-total').textContent = 'KES 0.00';

        cart.appendChild(newRow);
        attachRowEvents(newRow);

        return newRow;
    }

    function findProductByBarcodeOrSku(value) {
        const searchValue = value.trim().toLowerCase();

        const select = cart.querySelector('.product-select');

        return Array.from(select.options).find(option => {
            if (!option.value) return false;

            const barcode = (option.dataset.barcode || '')
                .trim().toLowerCase();

            const sku = (option.dataset.sku || '')
                .trim().toLowerCase();

            return barcode === searchValue ||
                   sku === searchValue;
        }) || null;
    }

    function addProductToCart(option) {
        const productId = option.value;
        const stock = Number(option.dataset.stock || 0);

        if (!productId || stock <= 0) {
            showBarcodeMessage(
                'This product is out of stock.',
                'error'
            );
            return;
        }

        let existingRow = getRows().find(row =>
            row.querySelector('.product-select').value === productId
        );

        if (existingRow) {
            const quantityInput =
                existingRow.querySelector('.quantity');

            const currentQuantity =
                Number(quantityInput.value || 0);

            if (currentQuantity + 1 > stock) {
                showBarcodeMessage(
                    'Insufficient stock. Available: ' + stock,
                    'error'
                );
                return;
            }

            quantityInput.value = currentQuantity + 1;

        } else {
            let targetRow = getRows().find(row =>
                row.querySelector('.product-select').value === ''
            );

            if (!targetRow) {
                targetRow = createCartRow();
            }

            const select =
                targetRow.querySelector('.product-select');

            select.value = productId;

            if (select.value !== productId) {
                showBarcodeMessage(
                    'Unable to add this product.',
                    'error'
                );
                return;
            }

            targetRow.querySelector('.quantity').value = 1;
        }

        updateProductOptions();
        updateTotals();

        showBarcodeMessage(
            'Product added: ' + option.textContent.trim(),
            'success'
        );
    }

    function processBarcode() {
        const value = barcodeInput.value.trim();

        if (!value) {
            showBarcodeMessage(
                'Scan or enter a barcode first.',
                'error'
            );
            barcodeInput.focus();
            return;
        }

        const product = findProductByBarcodeOrSku(value);

        if (!product) {
            showBarcodeMessage(
                'Product not found. Check the barcode or SKU.',
                'error'
            );
            barcodeInput.select();
            return;
        }

        addProductToCart(product);

        barcodeInput.value = '';
        barcodeInput.focus();
    }

    // Activate the first cart row.
    const firstRow = cart.querySelector('.cart-row');

    if (firstRow) {
        attachRowEvents(firstRow);
    }

    // Add another product manually.
    document.getElementById('addProduct')
        .addEventListener('click', function () {
            createCartRow();
            updateProductOptions();
            updateTotals();
        });

    // USB scanner normally sends Enter after scanning.
    barcodeInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            processBarcode();
        }
    });

    // Manual barcode entry button.
    barcodeAddButton.addEventListener('click', processBarcode);

    discountInput.addEventListener('input', updateTotals);

    // Validate before completing a sale.
    saleForm.addEventListener('submit', function (event) {
        updateTotals();

        const total = Number(
            document.getElementById('total').value
        );

        const received = Number(amountReceivedInput.value);
        const discount = Number(discountInput.value);
        const subtotal = Number(
            document.getElementById('subtotal').value
        );

        const hasProduct = getRows().some(row =>
            row.querySelector('.product-select').value !== ''
        );

        if (!hasProduct) {
            event.preventDefault();
            alert('Please add at least one product.');
            return;
        }

        if (discount < 0 || discount > subtotal) {
            event.preventDefault();
            alert('Discount cannot exceed subtotal.');
            return;
        }

        if (received < 0 || received > total) {
            event.preventDefault();
            alert('Amount received cannot exceed total.');
            return;
        }

        const invalidQuantity = getRows().some(row => {
            const select = row.querySelector('.product-select');
            const quantity = Number(
                row.querySelector('.quantity').value
            );

            const stock = Number(
                select.options[select.selectedIndex]?.dataset.stock || 0
            );

            return select.value &&
                (!Number.isInteger(quantity) ||
                 quantity < 1 ||
                 quantity > stock);
        });

        if (invalidQuantity) {
            event.preventDefault();
            alert('Check product quantities against available stock.');
        }
    });

    updateTotals();
    barcodeInput.focus();
});
