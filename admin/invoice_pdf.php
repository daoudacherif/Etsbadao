<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include('includes/dbconnection.php');

if (strlen($_SESSION['imsaid']) == 0) {
    die(json_encode(['success' => false, 'message' => 'Session expirée']));
}

$billingId = isset($_GET['id']) ? mysqli_real_escape_string($con, $_GET['id']) : '';

if (empty($billingId)) {
    die(json_encode(['success' => false, 'message' => 'ID invalide']));
}

// Récupérer les détails de la facture
$invoiceQuery = mysqli_query($con, "SELECT 
                                    tblcustomer.*,
                                    tblcustomer_master.TotalDues as CustomerTotalDues
                                  FROM tblcustomer 
                                  LEFT JOIN tblcustomer_master ON tblcustomer_master.id = tblcustomer.customer_master_id
                                  WHERE BillingNumber='$billingId'");

if (!$invoiceQuery || mysqli_num_rows($invoiceQuery) === 0) {
    die(json_encode(['success' => false, 'message' => 'Facture introuvable']));
}

$invoice = mysqli_fetch_assoc($invoiceQuery);

// Vérifier si la facture a été signée
$signQuery = mysqli_query($con, "SELECT * FROM tbl_invoice_signatures 
                                 WHERE billing_number='$billingId' AND signed_at IS NOT NULL 
                                 ORDER BY signed_at DESC LIMIT 1");
$signature = mysqli_num_rows($signQuery) > 0 ? mysqli_fetch_assoc($signQuery) : null;

// Récupérer les articles
$itemsQuery = mysqli_query($con, "SELECT 
                                  tblproducts.ProductName,
                                  tblproducts.ModelNumber,
                                  tblproducts.Price,
                                  tblcreditcart.ProductQty,
                                  tblcreditcart.Price as CartPrice
                                FROM 
                                  tblcreditcart
                                JOIN 
                                  tblproducts ON tblproducts.ID=tblcreditcart.ProductId
                                WHERE 
                                  tblcreditcart.BillingId='$billingId'");
$items = [];
while ($row = mysqli_fetch_assoc($itemsQuery)) {
    $items[] = $row;
}

// Récupérer la date d'échéance
$echeanceQuery = mysqli_query($con, "SELECT DateEcheance FROM tblcreditcart 
                                     WHERE BillingId = '$billingId' AND IsCheckOut = 1 
                                     AND DateEcheance IS NOT NULL 
                                     ORDER BY DateEcheance ASC LIMIT 1");
$dateEcheance = '';
if ($echeanceQuery && mysqli_num_rows($echeanceQuery) > 0) {
    $echeanceRow = mysqli_fetch_assoc($echeanceQuery);
    $dateEcheance = date('d/m/Y', strtotime($echeanceRow['DateEcheance']));
}

$formattedDate = date("d/m/Y", strtotime($invoice['BillingDate']));
$finalAmount = floatval($invoice['FinalAmount']);
$paid = floatval($invoice['Paid']);
$dues = floatval($invoice['Dues']);
$customerTotalDues = floatval($invoice['CustomerTotalDues'] ?? 0);

// Créer le contenu HTML du PDF
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.4;
            padding: 10px;
            background: white;
        }
        
        .header { 
            text-align: center;
            border-bottom: 3px solid #0066cc;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        
        .header h1 { 
            font-size: 18px;
            color: #0066cc;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .header .subtitle {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .header .contact {
            font-size: 11px;
            line-height: 1.6;
        }
        
        .invoice-title { 
            color: #d9534f;
            font-size: 16px;
            font-weight: bold;
            margin: 15px 0;
            text-align: center;
        }
        
        .signed-badge { 
            background-color: #28a745;
            color: white;
            padding: 6px 12px;
            border-radius: 4px;
            display: inline-block;
            font-size: 11px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 12px;
        }
        
        .info-table td, .info-table th {
            padding: 8px;
            border: 1px solid #333;
            text-align: left;
        }
        
        .info-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            width: 35%;
        }
        
        .payment-info {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
            padding: 12px;
            margin: 15px 0;
            border-radius: 5px;
        }
        
        .payment-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px dotted #ccc;
        }
        
        .payment-row:last-child {
            border-bottom: none;
        }
        
        .payment-label {
            font-weight: bold;
            color: #856404;
            font-size: 11px;
        }
        
        .payment-value {
            font-weight: bold;
            font-size: 12px;
            text-align: right;
        }
        
        .total-debt {
            background-color: #f8d7da;
            border: 2px solid #f5c6cb;
            padding: 10px;
            margin-top: 10px;
            text-align: center;
            border-radius: 5px;
        }
        
        .total-debt .label {
            color: #d9534f;
            font-size: 12px;
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }
        
        .total-debt .value {
            color: #d9534f;
            font-size: 16px;
            font-weight: bold;
        }
        
        .products-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 11px;
        }
        
        .products-table th, .products-table td {
            padding: 6px 4px;
            border: 1px solid #333;
        }
        
        .products-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            font-size: 10px;
        }
        
        .products-table .text-right {
            text-align: right;
        }
        
        .products-table .text-center {
            text-align: center;
        }
        
        .total-row {
            background-color: #ffe0e0;
            font-weight: bold;
        }
        
        .signature-section {
            margin-top: 25px;
            padding-top: 15px;
            border-top: 2px solid #333;
        }
        
        .signature-container {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }
        
        .signature-box {
            flex: 1;
            text-align: center;
        }
        
        .signature-box .label {
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 8px;
        }
        
        .signature-image {
            max-width: 100%;
            max-height: 80px;
            border: 1px solid #333;
            padding: 3px;
            margin: 8px auto;
            display: block;
        }
        
        .signature-line {
            height: 60px;
            border-bottom: 1px solid #333;
            margin: 8px 0;
        }
        
        .signature-date {
            font-size: 9px;
            color: #666;
            margin-top: 5px;
        }
        
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
        }
        
        .note {
            background-color: #e7f3ff;
            border: 1px solid #b8daff;
            padding: 8px;
            border-radius: 4px;
            margin-top: 15px;
            font-size: 10px;
        }
        
        /* Media query pour très petits écrans */
        @media screen and (max-width: 400px) {
            body {
                font-size: 12px;
                padding: 5px;
            }
            
            .header h1 {
                font-size: 16px;
            }
            
            .header .subtitle {
                font-size: 12px;
            }
            
            .products-table {
                font-size: 10px;
            }
            
            .products-table th {
                font-size: 9px;
            }
            
            .signature-container {
                flex-direction: column;
            }
            
            .signature-box {
                margin-bottom: 15px;
            }
        }
        
        /* Style d'impression */
        @media print {
            body {
                padding: 0;
            }
            
            .payment-info {
                background-color: transparent !important;
                border: 1px solid #000 !important;
            }
            
            .total-debt {
                background-color: transparent !important;
                border: 2px dashed #000 !important;
            }
        }
    </style>
</head>
<body>
<?php include_once __DIR__ . '/includes/print_logo.php'; echo baoda_logo_html(240, true); ?>
    <div class="header">
        <h1>ETS DABAO</h1>
        <div class="subtitle">Vente de matériaux de construction</div>
        <div class="contact">
            Tel: 621 72 88 93 / 628 93 26 36 / 622 33 38 13<br>
            Gombiah près du Carrefour - Conakry, Guinée
        </div>
    </div>

    <div class="invoice-title">Facture #<?php echo htmlspecialchars($billingId); ?></div>

    <?php if ($signature): ?>
    <div style="text-align: center;">
        <span class="signed-badge">✓ SIGNÉ PAR LE CLIENT</span>
    </div>
    <?php endif; ?>

    <table class="info-table">
        <tr>
            <th>Nom du client:</th>
            <td><?php echo htmlspecialchars($invoice['CustomerName']); ?></td>
        </tr>
        <tr>
            <th>Téléphone:</th>
            <td><?php echo htmlspecialchars($invoice['MobileNumber']); ?></td>
        </tr>
        <tr>
            <th>Mode de paiement:</th>
            <td><?php echo htmlspecialchars($invoice['ModeofPayment']); ?></td>
        </tr>
        <tr>
            <th>Date:</th>
            <td><?php echo $formattedDate; ?></td>
        </tr>
    </table>

    <div class="payment-info">
        <div class="payment-row">
            <span class="payment-label">Montant total:</span>
            <span class="payment-value"><?php echo number_format($finalAmount, 0, ',', ' '); ?> GNF</span>
        </div>
        <div class="payment-row">
            <span class="payment-label">Montant payé:</span>
            <span class="payment-value"><?php echo number_format($paid, 0, ',', ' '); ?> GNF</span>
        </div>
        <div class="payment-row">
            <span class="payment-label">Reste à payer:</span>
            <span class="payment-value"><?php echo number_format($dues, 0, ',', ' '); ?> GNF</span>
        </div>
        <?php if ($dateEcheance): ?>
        <div class="payment-row">
            <span class="payment-label">Échéance:</span>
            <span class="payment-value"><?php echo $dateEcheance; ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($customerTotalDues > 0): ?>
        <div class="total-debt">
            <span class="label">DETTE TOTALE DU CLIENT</span>
            <span class="value"><?php echo number_format($customerTotalDues, 0, ',', ' '); ?> GNF</span>
        </div>
        <?php endif; ?>
    </div>

    <table class="products-table">
        <thead>
            <tr>
                <th style="width: 8%;">N°</th>
                <th style="width: 37%;">Article</th>
                <th style="width: 15%;">Qté</th>
                <th style="width: 20%;">P.U.</th>
                <th style="width: 20%;">Total</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $cnt = 1;
        $subtotal = 0;
        foreach ($items as $item):
            $qty = floatval($item['ProductQty']);
            $price = $item['CartPrice'] ?: $item['Price'];
            $lineTotal = $qty * $price;
            $subtotal += $lineTotal;
        ?>
            <tr>
                <td class="text-center"><?php echo $cnt; ?></td>
                <td><?php echo htmlspecialchars($item['ProductName']); ?></td>
                <td class="text-center"><?php echo $qty; ?></td>
                <td class="text-right"><?php echo number_format($price, 0, ',', ' '); ?></td>
                <td class="text-right"><?php echo number_format($lineTotal, 0, ',', ' '); ?></td>
            </tr>
        <?php 
            $cnt++;
        endforeach;
        ?>
        <tr class="total-row">
            <th colspan="4" class="text-right">TOTAL GÉNÉRAL</th>
            <th class="text-right"><?php echo number_format($subtotal, 0, ',', ' '); ?></th>
        </tr>
        <?php if ($paid > 0): ?>
        <tr style="background-color: #e0f0ff;">
            <th colspan="4" class="text-right">Payé</th>
            <th class="text-right"><?php echo number_format($paid, 0, ',', ' '); ?></th>
        </tr>
        <?php endif; ?>
        <?php if ($dues > 0): ?>
        <tr style="background-color: #fff3cd;">
            <th colspan="4" class="text-right">Reste à payer</th>
            <th class="text-right"><?php echo number_format($dues, 0, ',', ' '); ?></th>
        </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <p style="margin-top: 15px; text-align: center; font-size: 12px;">Merci pour votre confiance!</p>

    <!-- Section Signatures -->
    <div class="signature-section">
        <div class="signature-container">
            <div class="signature-box">
                <div class="label">Vendeur</div>
                <div class="signature-line"></div>
                <div class="signature-date"><?php echo date("d/m/Y"); ?></div>
            </div>
            <div class="signature-box">
                <div class="label">Client</div>
                <?php if ($signature): ?>
                    <img src="<?php echo htmlspecialchars($signature['signature_data']); ?>" 
                         alt="Signature" 
                         class="signature-image">
                    <div class="signature-date">
                        Signé le: <?php echo date("d/m/Y H:i", strtotime($signature['signed_at'])); ?>
                    </div>
                <?php else: ?>
                    <div class="signature-line"></div>
                    <div class="signature-date"><?php echo date("d/m/Y"); ?></div>
                <?php endif; ?>
            </div>
            <div class="signature-box">
                <div class="label">Chauffeur</div>
                <div class="signature-line"></div>
                <div class="signature-date"><?php echo date("d/m/Y"); ?></div>
            </div>
        </div>
    </div>

    <?php if ($signature): ?>
    <div class="note">
        <strong>Note:</strong> Ce document a été signé électroniquement par le client. 
        La signature peut être vérifiée dans notre système.
    </div>
    <?php endif; ?>

    <div class="footer">
        <strong>ETS DABAO- RCCM </strong>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

// Créer le dossier temp s'il n'existe pas
if (!is_dir('temp')) {
    mkdir('temp', 0755, true);
}

// Sauvegarder le HTML comme fichier
$pdfFileName = 'Facture_' . $billingId . '.html';
$pdfPath = 'temp/' . $pdfFileName;

file_put_contents($pdfPath, $html);

// Retourner l'URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$fullUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . '/admin/' . $pdfPath;

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'filename' => $pdfFileName,
    'path' => $pdfPath,
    'fullUrl' => $fullUrl,
    'signed' => ($signature ? true : false)
]);
?>