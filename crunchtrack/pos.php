<?php
$pageTitle = 'Point of Sale';
require_once 'includes/db.php';
require_once 'includes/header.php';
require_once 'classes/Product.php';
require_once 'classes/Order.php';

requireLogin();

$productModel = new Product($pdo);
$orderModel = new Order($pdo);
$products = $productModel->all();

$orderIds = [];
$receiptData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart'])) {
    $cart = json_decode($_POST['cart'], true);

    if (!empty($cart)) {
        $pdo->beginTransaction();
        try {
            foreach ($cart as $item) {
                $product = $productModel->find($item['product_id']);

                if (!$product) {
                    throw new Exception('Product not found');
                }

                $quantity = (int)$item['quantity'];

                if ($quantity <= 0) {
                    throw new Exception('Invalid quantity: must be a positive number');
                }

                $totalPrice = $product['price'] * $quantity;

                $orderModel->create(
                    $item['product_id'],
                    $quantity,
                    $totalPrice,
                    getCurrentUserId(),
                    'Completed'
                );

                // Get the last inserted order ID
                $lastId = $pdo->lastInsertId();
                $orderIds[] = $lastId;

                $receiptData[] = [
                    'product_name' => $product['name'],
                    'quantity' => $quantity,
                    'price' => $product['price'],
                    'total' => $totalPrice
                ];
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('POS Order Error: ' . $e->getMessage());
            setFlashMessage('error', 'Failed to process order. Please try again or contact support.');
        }
    }
}
?>

<style>
.pos-hero-banner {
    background: linear-gradient(135deg, #CE1126 0%, #0038A8 100%);
    border-radius: var(--radius-xl);
    padding: 32px;
    margin-bottom: 24px;
    box-shadow: var(--shadow-lg);
}

.pos-hero-content {
    max-width: 800px;
}

.pos-hero-title {
    font-size: 32px;
    font-weight: 800;
    color: #FFFFFF;
    margin-bottom: 8px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.pos-hero-subtitle {
    font-size: 16px;
    color: rgba(255, 255, 255, 0.95);
    margin-bottom: 0;
}

.pos-grid {
    display: grid;
    grid-template-columns: 1fr 420px;
    gap: 24px;
    min-height: calc(100vh - 300px);
}

.pos-products-section {
    background: var(--bg-primary);
    border-radius: var(--radius-xl);
    border: 1px solid var(--border-light);
    padding: 28px;
    box-shadow: var(--shadow-sm);
}

.pos-section-header {
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 2px solid var(--border-light);
}

.pos-section-title {
    font-size: 20px;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.pos-section-description {
    font-size: 14px;
    color: var(--text-secondary);
    margin: 0;
}

.pos-cart-section {
    background: linear-gradient(180deg, #FFFFFF 0%, #F8F9FB 100%);
    border-radius: var(--radius-xl);
    border: 3px solid transparent;
    background-image: linear-gradient(#FFFFFF, #F8F9FB),
                      linear-gradient(135deg, #CE1126, #0038A8, #FCD116);
    background-origin: border-box;
    background-clip: padding-box, border-box;
    padding: 32px;
    position: sticky;
    top: 88px;
    height: fit-content;
    max-height: calc(100vh - 200px);
    display: flex;
    flex-direction: column;
    box-shadow: 0 16px 48px rgba(206, 17, 38, 0.15), 0 0 0 1px rgba(0, 0, 0, 0.05);
}

.pos-products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
}

.pos-product-card {
    border: 2px solid var(--border-light);
    border-radius: var(--radius-lg);
    overflow: hidden;
    cursor: pointer;
    transition: all var(--transition-base);
    background: var(--bg-primary);
    box-shadow: var(--shadow-xs);
}

.pos-product-card:hover {
    transform: translateY(-6px);
    box-shadow: var(--shadow-lg);
    border-color: var(--filipino-red);
}

.pos-product-card:active {
    transform: translateY(-2px);
}

.pos-product-img {
    width: 100%;
    height: 160px;
    object-fit: cover;
    background: var(--bg-tertiary);
}

.pos-product-details {
    padding: 16px;
}

.pos-product-name {
    font-weight: 600;
    font-size: 15px;
    margin-bottom: 8px;
    line-height: 1.4;
    color: var(--text-primary);
    height: 42px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pos-product-price {
    font-weight: 700;
    color: var(--filipino-red);
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.add-to-cart-icon {
    width: 32px;
    height: 32px;
    background: var(--filipino-red);
    color: white;
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    transition: all var(--transition-fast);
}

.pos-product-card:hover .add-to-cart-icon {
    background: var(--filipino-red-hover);
    transform: scale(1.1);
}

.cart-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 3px solid transparent;
    background-image: linear-gradient(#FFFFFF, #FFFFFF),
                      linear-gradient(90deg, #CE1126, #0038A8, #FCD116);
    background-origin: border-box;
    background-clip: padding-box, border-box;
}

.cart-title {
    font-size: 22px;
    font-weight: 800;
    background: linear-gradient(135deg, #CE1126, #0038A8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 10px;
}

.cart-title i {
    font-size: 24px;
    color: #CE1126;
}

.cart-items-list {
    flex: 1;
    overflow-y: auto;
    margin: 16px 0;
    min-height: 240px;
    max-height: 400px;
}

.cart-item {
    padding: 16px;
    background: var(--bg-secondary);
    border-radius: var(--radius-lg);
    margin-bottom: 12px;
    border: 1px solid var(--border-light);
    transition: all var(--transition-fast);
}

.cart-item:hover {
    box-shadow: var(--shadow-sm);
    border-color: var(--border-color);
}

.cart-item-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.cart-item-name {
    font-weight: 600;
    font-size: 14px;
    color: var(--text-primary);
    flex: 1;
    line-height: 1.4;
}

.btn-remove {
    width: 24px;
    height: 24px;
    border-radius: var(--radius-md);
    border: none;
    background: var(--status-danger);
    color: white;
    cursor: pointer;
    font-size: 18px;
    line-height: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all var(--transition-fast);
    padding: 0;
}

.btn-remove:hover {
    background: #DC2626;
    transform: scale(1.1);
}

.cart-item-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.qty-controls {
    display: flex;
    align-items: center;
    gap: 8px;
    background: white;
    border-radius: var(--radius-md);
    padding: 4px 8px;
    border: 1px solid var(--border-color);
}

.qty-btn {
    width: 28px;
    height: 28px;
    border-radius: var(--radius-sm);
    border: none;
    background: var(--filipino-blue);
    color: white;
    cursor: pointer;
    font-size: 16px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all var(--transition-fast);
    padding: 0;
}

.qty-btn:hover {
    background: var(--filipino-blue-hover);
    transform: scale(1.05);
}

.qty-btn:active {
    transform: scale(0.95);
}

.qty-display {
    font-weight: 700;
    font-size: 15px;
    color: var(--text-primary);
    min-width: 32px;
    text-align: center;
}

.cart-item-price {
    font-weight: 700;
    font-size: 16px;
    color: var(--filipino-red);
}

.cart-summary-section {
    border-top: 2px solid var(--border-light);
    padding-top: 20px;
    margin-top: auto;
}

#complete-order {
    background: linear-gradient(135deg, #00CA72 0%, #00A85A 100%) !important;
    color: white !important;
    font-weight: 700 !important;
    box-shadow: 0 4px 16px rgba(0, 202, 114, 0.35) !important;
    transition: all 0.3s ease !important;
}

#complete-order:not(:disabled):hover {
    background: linear-gradient(135deg, #00A85A 0%, #008A4A 100%) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 20px rgba(0, 202, 114, 0.45) !important;
}

#complete-order:disabled {
    opacity: 0.5 !important;
    cursor: not-allowed !important;
    background: linear-gradient(135deg, #9CA3AF 0%, #6B7280 100%) !important;
    box-shadow: none !important;
}

#clear-cart {
    background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%) !important;
    color: white !important;
    font-weight: 600 !important;
    box-shadow: 0 3px 12px rgba(239, 68, 68, 0.3) !important;
    transition: all 0.3s ease !important;
}

#clear-cart:hover {
    background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 5px 16px rgba(239, 68, 68, 0.4) !important;
}

.cart-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px;
    background: linear-gradient(135deg, rgba(206, 17, 38, 0.12) 0%, rgba(0, 56, 168, 0.12) 100%);
    border-radius: 16px;
    margin-bottom: 20px;
    border: 3px solid transparent;
    background-image: linear-gradient(135deg, rgba(206, 17, 38, 0.12), rgba(0, 56, 168, 0.12)),
                      linear-gradient(90deg, #CE1126, #0038A8);
    background-origin: border-box;
    background-clip: padding-box, border-box;
    box-shadow: 0 8px 24px rgba(206, 17, 38, 0.15);
}

.cart-total-label {
    font-weight: 700;
    font-size: 16px;
    color: #1a1a1a;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.cart-total-amount {
    font-size: 32px;
    font-weight: 900;
    color: #CE1126;
    text-shadow: 0 2px 4px rgba(206, 17, 38, 0.2);
}

.empty-cart-state {
    text-align: center;
    padding: 64px 24px;
    color: var(--text-tertiary);
}

.empty-cart-icon {
    font-size: 64px;
    margin-bottom: 16px;
    opacity: 0.5;
}

.empty-cart-text {
    font-size: 15px;
    color: var(--text-secondary);
}

@media (max-width: 1200px) {
    .pos-grid {
        grid-template-columns: 1fr;
    }

    .pos-cart-section {
        position: static;
        max-height: none;
    }
}
</style>

<div class="pos-hero-banner">
    <div class="pos-hero-content">
        <h1 class="pos-hero-title">
            <i class="fas fa-cash-register"></i> Point of Sale
        </h1>
        <p class="pos-hero-subtitle">
            Select snacks to add to cart, then complete the order to record the transaction
        </p>
    </div>
</div>

<div class="pos-grid">
    <div class="pos-products-section">
        <div class="pos-section-header">
            <h3 class="pos-section-title">
                <i class="fas fa-cookie-bite" style="color: var(--filipino-red);"></i>
                Available Snacks
            </h3>
            <p class="pos-section-description">Click on any snack to add it to the cart</p>
        </div>

        <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">🥨</div>
            <h3 class="empty-state-title">No Products Available</h3>
            <p class="empty-state-description">Add products first before using POS</p>
            <a href="/pages/products.php" class="monday-btn monday-btn-primary">
                <i class="fas fa-plus"></i> Add Products
            </a>
        </div>
        <?php else: ?>
        <div class="pos-products-grid">
            <?php foreach ($products as $product): ?>
            <div class="pos-product-card add-to-cart"
                 data-id="<?php echo $product['id']; ?>"
                 data-name="<?php echo htmlspecialchars($product['name']); ?>"
                 data-price="<?php echo $product['price']; ?>">
                <?php if ($product['image']): ?>
                <img src="<?php echo asset('uploads/' . $product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="pos-product-img">
                <?php else: ?>
                <div class="pos-product-img" style="display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--bg-tertiary) 0%, var(--bg-secondary) 100%);">
                    <span style="font-size: 56px; opacity: 0.3;">🥨</span>
                </div>
                <?php endif; ?>
                <div class="pos-product-details">
                    <div class="pos-product-name">
                        <?php echo htmlspecialchars($product['name']); ?>
                    </div>
                    <div class="pos-product-price">
                        <span><?php echo formatPrice($product['price']); ?></span>
                        <div class="add-to-cart-icon">
                            <i class="fas fa-plus"></i>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="pos-cart-section">
        <div class="cart-header">
            <h3 class="cart-title">
                <i class="fas fa-receipt"></i>
                Add to Order
            </h3>
            <span class="monday-badge badge-info" id="cart-count">0 items</span>
        </div>

        <div class="cart-items-list" id="cart-items">
            <div class="empty-cart-state">
                <div class="empty-cart-icon">🛒</div>
                <p class="empty-cart-text">Cart is empty<br>Click on snacks to add them</p>
            </div>
        </div>

        <div class="cart-summary-section">
            <div class="cart-total-row">
                <span class="cart-total-label">Total Amount</span>
                <span id="cart-total" class="cart-total-amount">₱0.00</span>
            </div>

            <form method="POST" id="checkout-form">
                <input type="hidden" name="cart" id="cart-data">
                <button type="button" id="complete-order" class="monday-btn" style="width: 100%; margin-bottom: 12px; font-size: 16px; padding: 16px;" disabled>
                    <i class="fas fa-check-circle"></i> Complete Order
                </button>
                <button type="button" id="clear-cart" class="monday-btn" style="width: 100%; font-size: 16px; padding: 16px;">
                    <i class="fas fa-trash-alt"></i> Clear Cart
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div id="receiptModal" class="monday-modal" style="display: <?php echo !empty($orderIds) ? 'flex !important' : 'none'; ?>; z-index: 99999;">
    <div class="modal-content" style="max-width: 600px; max-height: 90vh; overflow-y: auto; background: white;">
        <div class="modal-header" style="background: linear-gradient(135deg, #CE1126 0%, #0038A8 100%); color: white !important; padding: 24px; border-radius: 16px 16px 0 0;">
            <h3 class="modal-title" style="color: white !important; margin: 0; font-size: 24px; font-weight: 800; -webkit-text-fill-color: white !important;">
                <i class="fas fa-receipt" style="color: white !important; -webkit-text-fill-color: white !important;"></i> Order Receipt
            </h3>
            <button class="modal-close" onclick="closeReceipt()" style="color: white !important; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.3);">&times;</button>
        </div>

        <div style="padding: 32px;">
            <div style="text-align: center; margin-bottom: 24px; padding-bottom: 20px; border-bottom: 2px dashed #E2E8F0;">
                <h2 style="font-size: 28px; font-weight: 900; background: linear-gradient(135deg, #CE1126, #0038A8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 8px;">
                    CrunchTrack
                </h2>
                <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Filipino Snacks Order System</p>
                <p style="color: var(--text-tertiary); font-size: 12px; margin: 8px 0 0 0;">
                    <?php echo date('F d, Y g:i A'); ?>
                </p>
            </div>

            <?php if (!empty($receiptData)): ?>
            <table style="width: 100%; margin-bottom: 24px;">
                <thead>
                    <tr style="background: var(--bg-tertiary); border-bottom: 2px solid var(--border-light);">
                        <th style="padding: 12px; text-align: left; font-size: 12px; color: var(--text-secondary); text-transform: uppercase;">Product</th>
                        <th style="padding: 12px; text-align: center; font-size: 12px; color: var(--text-secondary); text-transform: uppercase;">Qty</th>
                        <th style="padding: 12px; text-align: right; font-size: 12px; color: var(--text-secondary); text-transform: uppercase;">Price</th>
                        <th style="padding: 12px; text-align: right; font-size: 12px; color: var(--text-secondary); text-transform: uppercase;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grandTotal = 0;
                    foreach ($receiptData as $item):
                        $grandTotal += $item['total'];
                    ?>
                    <tr style="border-bottom: 1px solid var(--border-light);">
                        <td style="padding: 12px; font-size: 14px;"><?php echo htmlspecialchars($item['product_name']); ?></td>
                        <td style="padding: 12px; text-align: center; font-weight: 600;"><?php echo $item['quantity']; ?></td>
                        <td style="padding: 12px; text-align: right;"><?php echo formatPrice($item['price']); ?></td>
                        <td style="padding: 12px; text-align: right; font-weight: 700; color: var(--filipino-red);"><?php echo formatPrice($item['total']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: linear-gradient(135deg, rgba(206, 17, 38, 0.1), rgba(0, 56, 168, 0.1)); border-top: 3px solid var(--filipino-red);">
                        <td colspan="3" style="padding: 16px; font-size: 18px; font-weight: 800; text-align: right; color: var(--text-primary);">GRAND TOTAL:</td>
                        <td style="padding: 16px; font-size: 24px; font-weight: 900; text-align: right; color: var(--filipino-red);"><?php echo formatPrice($grandTotal); ?></td>
                    </tr>
                </tfoot>
            </table>

            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button onclick="printReceipt()" class="monday-btn monday-btn-primary" style="flex: 1; padding: 14px; font-size: 15px;">
                    <i class="fas fa-print"></i> Print Receipt
                </button>
                <a href="receipt.php?export=pdf&order_ids=<?php echo implode(',', $orderIds); ?>" class="monday-btn" style="flex: 1; padding: 14px; font-size: 15px; background: linear-gradient(135deg, #EF4444, #DC2626); color: white; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </a>
            </div>

            <div style="text-align: center; margin-top: 24px; padding-top: 20px; border-top: 2px dashed #E2E8F0;">
                <p style="font-size: 16px; font-weight: 600; color: var(--text-primary); margin-bottom: 4px;">Thank you for your purchase!</p>
                <p style="font-size: 12px; color: var(--text-tertiary);">Cashier: <?php echo getCurrentUsername(); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function closeReceipt() {
    document.getElementById('receiptModal').style.display = 'none';
    window.location.href = BASE_PATH + '/pos.php';
}

function printReceipt() {
    window.print();
}

// Close modal on overlay click
document.getElementById('receiptModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeReceipt();
    }
});
</script>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #receiptModal, #receiptModal * {
        visibility: visible;
    }
    #receiptModal {
        position: fixed;
        left: 0;
        top: 0;
        width: 100%;
    }
    .modal-close, .monday-btn {
        display: none !important;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
