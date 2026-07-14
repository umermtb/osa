<?php
require_once 'config.php';
requireLogin();

$payment_id = $_GET['payment_id'] ?? 0;

// Get payment details
$payment = $conn->query("
    SELECT fp.*, s.name, s.father_name, s.phone, c.class_name
    FROM fee_payments fp
    JOIN students s ON fp.student_id = s.id
    JOIN classes c ON s.class_id = c.id
    WHERE fp.id = $payment_id
")->fetch_assoc();

if (!$payment) {
    header('Location: fee_management.php');
    exit;
}

ob_start();
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card" id="receipt" style="position: relative; max-width: 600px; margin: 0 auto;">
                <div class="card-body p-3" style="position: relative; font-size: 14px;">
                    <!-- Watermark Stamp -->
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-25deg); opacity: 0.15; z-index: 1; font-size: 60px; font-weight: 900; color: #28a745; text-align: center; pointer-events: none; border: 8px solid #28a745; border-radius: 50%; width: 200px; height: 200px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-family: 'Impact', 'Arial Black', sans-serif; letter-spacing: 2px;">
                        <div>PAID</div>
                        <div style="font-size: 30px;">Rs. <?= number_format($payment['amount_paid'], 0) ?></div>
                    </div>
                    
                    <!-- Content with higher z-index -->
                    <div style="position: relative; z-index: 2;">

                    <!-- Header -->
                    <div class="d-flex align-items-center mb-3">
                        <img src="images/orientLogo.png" alt="Logo" style="width: 80px; height: 80px;">
                        <div class="text-center flex-grow-1">
                            <h4 class="mb-1" style="font-family: 'Times New Roman', serif; font-weight: bold; color: #2c3e50;">Orient Science Academy</h4>
                            <p class="text-muted mb-0" style="font-size: 12px;">MTB Schools & Colleges, Sadiqabad</p>
                            <p class="text-muted mb-0" style="font-size: 12px;">Fee Payment Receipt</p>
                        </div>
                    </div>
                    <hr style="margin: 10px 0;">

                    <!-- Receipt Details -->
                    <div class="row mb-3" style="font-size: 12px;">
                        <div class="col-6">
                            <strong>Receipt No:</strong> OSA-<?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?><br>
                            <strong>Date:</strong> <?= date('d M Y', strtotime($payment['payment_date'])) ?><br>
                            <strong>Session:</strong> <?= $payment['session'] ?>
                        </div>
                        <div class="col-6 text-end">
                            <strong>Payment Method:</strong> <?= ucfirst($payment['payment_method']) ?><br>
                            <strong>Status:</strong> <span style="background: #28a745; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px;"><?= ucfirst($payment['status']) ?></span>
                        </div>
                    </div>

                    <!-- Student Details -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <h6 style="margin-bottom: 8px;">Student Details</h6>
                            <table class="table table-borderless" style="font-size: 12px; margin-bottom: 0;">
                                <tr>
                                    <td style="padding: 2px 0;"><strong>Name:</strong> <?= htmlspecialchars($payment['name']) ?></td>
                                    <td style="padding: 2px 0;"><strong>Father Name:</strong> <?= htmlspecialchars($payment['father_name']) ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 2px 0;"><strong>Class:</strong> <?= $payment['class_name'] ?></td>
                                    <td style="padding: 2px 0;"><strong>Phone:</strong> <?= htmlspecialchars($payment['phone']) ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Payment Details -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <h6 style="margin-bottom: 8px;">Payment Details</h6>
                            <table class="table table-bordered" style="font-size: 12px; margin-bottom: 0;">
                                <tr>
                                    <td style="padding: 4px 8px;"><strong>Month/Year:</strong></td>
                                    <td style="padding: 4px 8px;"><?= date('F Y', strtotime($payment['month_year'] . '-01')) ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 8px;"><strong>Amount Paid:</strong></td>
                                    <td class="text-end" style="padding: 4px 8px;"><strong>Rs. <?= number_format($payment['amount_paid'], 0) ?></strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="text-center mt-3">
                        <p class="text-muted mb-0" style="font-size: 12px;">Thank you for your payment!</p>
                        <small class="text-muted" style="font-size: 10px;">This is a computer generated receipt.</small>
                    </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="text-center mt-3 no-print">
                <button class="btn btn-primary btn-sm" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Receipt
                </button>
                <button class="btn btn-success btn-sm" onclick="generatePDF()">
                    <i class="fas fa-file-pdf"></i> Download PDF
                </button>
                <button class="btn btn-info btn-sm" onclick="shareWhatsApp()">
                    <i class="fab fa-whatsapp"></i> Share on WhatsApp
                </button>
                <a href="fee_management.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Fee Management
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print { display: none !important; }
    .card { border: none !important; box-shadow: none !important; }
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function generatePDF() {
    const receiptElement = document.getElementById('receipt');
    const opt = {
        margin: 0.3,
        filename: 'fee-receipt-<?= $payment['id'] ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 1.5, useCORS: true },
        jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }
    };
    
    html2pdf().set(opt).from(receiptElement).save();
}

function shareWhatsApp() {
    const phone = '<?= $payment['phone'] ?>';
    const studentName = '<?= addslashes($payment['name']) ?>';
    const amount = '<?= $payment['amount_paid'] ?>';
    const month = '<?= date('F Y', strtotime($payment['month_year'] . '-01')) ?>';
    const receiptNo = 'OSA-<?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?>';
    
    const message = `🎓 *Orient Science Academy* 🎓
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

✅ *Fee Payment Confirmation*

👤 *Student:* ${studentName}
📅 *Month:* ${month}
💰 *Amount Paid:* Rs. ${amount}
🧾 *Receipt No:* ${receiptNo}
📆 *Payment Date:* <?= date('d M Y', strtotime($payment['payment_date'])) ?>

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

🙏 *جزاک اللہ خیر* - Thank you for your trust in our institution!

📚 Your child's education is our priority. We are committed to providing quality education and nurturing your child's bright future.

💝 We appreciate your timely payment and continued support.

📞 For any queries: Contact Academy Office
🌟 *Orient Science Academy - Building Tomorrow's Leaders*

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━`;
    
    const whatsappUrl = `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank');
}
</script>

<?php
$content = ob_get_clean();
$page_title = 'Fee Management';
require_once 'layout.php';
?>