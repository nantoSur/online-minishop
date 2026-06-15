<?php
session_start();
include("header.php");
include("database.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$order_id) {
    echo "<p>Invalid order.</p>";
    exit();
}

$order_query = "
    SELECT om.order_id, om.order_status, bm.bill_id, bm.payment_method, bm.grand_total, bm.payment_proof
    FROM order_mast om
    JOIN bill_mast bm ON om.order_id = (
        SELECT MAX(om2.order_id) FROM order_mast om2 
        JOIN order_detail od2 ON om2.order_id = od2.order_id 
        WHERE od2.bill_id = bm.bill_id AND om2.user_id = '$user_id'
    )
    WHERE om.order_id = '$order_id' AND om.user_id = '$user_id'
";
$order_result = mysqli_query($conn, $order_query);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    echo "<p>Order not found.</p>";
    exit();
}

if ($order['order_status'] !== 'Awaiting Payment') {
    echo "<p>This order does not require payment proof.</p>";
    exit();
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['payment_proof'])) {
    $file = $_FILES['payment_proof'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
    $max_size = 2 * 1024 * 1024;

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Upload failed. Please try again.';
    } elseif (!in_array($file['type'], $allowed_types)) {
        $message = 'Only JPG, PNG, and GIF files are allowed.';
    } elseif ($file['size'] > $max_size) {
        $message = 'File size must be under 2MB.';
    } else {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'proof_' . $order_id . '_' . time() . '.' . $ext;
        $destination = 'img/bukti/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $update_bill = "UPDATE bill_mast SET payment_proof = '$filename' WHERE bill_id = '{$order['bill_id']}'";
            $update_order = "UPDATE order_mast SET order_status = 'Payment Submitted' WHERE order_id = '$order_id'";

            if (mysqli_query($conn, $update_bill) && mysqli_query($conn, $update_order)) {
                echo "<script>alert('Payment proof uploaded successfully! Your order will be processed after confirmation.'); window.location.href = 'my_orders.php';</script>";
                exit();
            } else {
                $message = 'Database error. Please try again.';
            }
        } else {
            $message = 'Failed to save file. Please try again.';
        }
    }
}
?>

<section class="upload-section">
    <div class="upload-container">
        <div class="upload-card">
            <div class="upload-icon">
                <i class='bx bx-upload'></i>
            </div>
            <h1>Upload Payment Proof</h1>
            <p class="upload-subtitle">Order #<?php echo $order_id; ?></p>

            <?php if ($message): ?>
                <div class="upload-alert error"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="bank-info">
                <h3><i class='bx bx-building'></i> Our Bank Account</h3>
                <div class="bank-detail">
                    <span>Bank</span>
                    <strong>BCA</strong>
                </div>
                <div class="bank-detail">
                    <span>Account Number</span>
                    <strong>1234567890</strong>
                </div>
                <div class="bank-detail">
                    <span>Account Name</span>
                    <strong>PT Veloura Fashion Indonesia</strong>
                </div>
                <div class="bank-detail highlight">
                    <span>Total to Pay</span>
                    <strong class="amount">Rp <?php echo number_format($order['grand_total']); ?></strong>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data" class="upload-form">
                <div class="file-input-wrapper">
                    <div class="file-input-area" id="dropArea">
                        <i class='bx bx-image-alt'></i>
                        <p>Drag & drop your payment proof here</p>
                        <span>or</span>
                        <button type="button" class="browse-btn" onclick="document.getElementById('fileInput').click()">Browse Files</button>
                        <input type="file" id="fileInput" name="payment_proof" accept="image/jpeg,image/png,image/gif" required hidden>
                        <p class="file-hint">Supported: JPG, PNG, GIF (max 2MB)</p>
                    </div>
                    <div id="filePreview" class="file-preview" style="display:none;">
                        <img id="previewImage" src="" alt="Preview">
                        <button type="button" class="remove-file" onclick="removeFile()"><i class='bx bx-x'></i></button>
                    </div>
                </div>

                <button type="submit" class="submit-proof-btn"><i class='bx bx-check-circle'></i> Upload Proof</button>
            </form>

            <a href="my_orders.php" class="back-link"><i class='bx bx-arrow-back'></i> Back to My Orders</a>
        </div>
    </div>
</section>

<style>
.upload-section {
    padding: 40px 10%;
    min-height: 70vh;
    display: flex;
    justify-content: center;
    margin-top: 80px;
}
.upload-container {
    width: 100%;
    max-width: 520px;
}
.upload-card {
    background: var(--card-bg);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border);
    box-shadow: var(--shadow-lg);
    padding: 36px;
    text-align: center;
}
.upload-icon {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    box-shadow: 0 8px 24px rgba(5,150,105,0.3);
}
.upload-icon i {
    font-size: 32px;
    color: #fff;
}
.upload-card h1 {
    font-size: 22px;
    color: var(--text);
    margin-bottom: 4px;
}
.upload-subtitle {
    color: var(--text-muted);
    font-size: 14px;
    margin-bottom: 24px;
}
.upload-alert {
    padding: 10px 16px;
    border-radius: var(--radius-sm);
    font-size: 13px;
    margin-bottom: 16px;
}
.upload-alert.error {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}
.bank-info {
    background: var(--primary-bg);
    border: 1px solid var(--primary-light);
    border-radius: var(--radius);
    padding: 20px;
    text-align: left;
    margin-bottom: 24px;
}
.bank-info h3 {
    font-size: 15px;
    color: var(--primary-dark);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.bank-detail {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(5,150,105,0.15);
    font-size: 13px;
}
.bank-detail:last-child {
    border-bottom: none;
}
.bank-detail span {
    color: var(--text-secondary);
}
.bank-detail strong {
    color: var(--text);
}
.bank-detail.highlight strong.amount {
    color: var(--primary);
    font-size: 18px;
}
.upload-form {
    margin-bottom: 16px;
}
.file-input-wrapper {
    margin-bottom: 20px;
}
.file-input-area {
    border: 2px dashed var(--border);
    border-radius: var(--radius);
    padding: 32px 20px;
    cursor: pointer;
    transition: var(--transition);
    background: var(--bg);
}
.file-input-area:hover {
    border-color: var(--primary);
    background: var(--primary-bg);
}
.file-input-area i {
    font-size: 40px;
    color: var(--text-muted);
    margin-bottom: 8px;
}
.file-input-area p {
    font-size: 14px;
    color: var(--text-secondary);
    margin-bottom: 4px;
}
.file-input-area span {
    font-size: 12px;
    color: var(--text-muted);
    display: block;
    margin: 8px 0;
}
.browse-btn {
    padding: 8px 20px;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
}
.browse-btn:hover {
    background: var(--primary-hover);
}
.file-hint {
    font-size: 11px !important;
    color: var(--text-muted) !important;
    margin-top: 12px !important;
}
.file-preview {
    position: relative;
    margin-top: 12px;
    border-radius: var(--radius-sm);
    overflow: hidden;
    border: 1px solid var(--border);
}
.file-preview img {
    width: 100%;
    max-height: 240px;
    object-fit: contain;
    background: #f9fafb;
}
.remove-file {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: none;
    background: rgba(0,0,0,0.6);
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
}
.remove-file:hover {
    background: rgba(0,0,0,0.8);
}
.submit-proof-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: var(--radius-sm);
    background: var(--primary);
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.submit-proof-btn:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(5,150,105,0.35);
}
.back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--text-muted);
    font-size: 13px;
    transition: var(--transition);
}
.back-link:hover {
    color: var(--primary);
    gap: 10px;
}
</style>

<script>
document.getElementById('fileInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            document.getElementById('previewImage').src = ev.target.result;
            document.getElementById('filePreview').style.display = 'block';
            document.getElementById('dropArea').style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
});
function removeFile() {
    document.getElementById('fileInput').value = '';
    document.getElementById('filePreview').style.display = 'none';
    document.getElementById('dropArea').style.display = 'block';
}
</script>

<?php include("footer.php"); ?>
</body>
</html>
