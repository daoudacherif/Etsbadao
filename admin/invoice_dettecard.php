<?php
session_start();
error_reporting(0);
include('includes/dbconnection.php');
if (strlen($_SESSION['imsaid']==0)) {
  header('location:logout.php');
} else {
  $printAutomatically = isset($_GET['print']) && $_GET['print'] == 'auto';
  
  $billingid = $_SESSION['invoiceid'];
  
  // Vérifier si la facture a été signée
  $signQuery = mysqli_query($con, "SELECT * FROM tbl_invoice_signatures 
                                   WHERE billing_number='$billingid' AND signed_at IS NOT NULL 
                                   ORDER BY signed_at DESC LIMIT 1");
  $signature = mysqli_num_rows($signQuery) > 0 ? mysqli_fetch_assoc($signQuery) : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Système de Gestion d'Inventaire || Facture à Terme</title>
<?php include_once('includes/cs.php');?>
<?php include_once('includes/responsive.php'); ?>
<style>
  /* Reset de base */
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }
  
  /* Styles pour l'interface normale */
  body {
    font-family: Arial, sans-serif;
    font-size: 14px;
    line-height: 1.6;
  }
  
  .invoice-box {
    background-color: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 20px;
  }
  
  .invoice-header {
    border-bottom: 1px solid #eee;
    padding-bottom: 10px;
    margin-bottom: 15px;
  }
  
  .invoice-total {
    font-weight: bold;
    color: #d9534f;
  }
  
  .customer-info td, .customer-info th {
    padding: 8px;
    font-size: 13px;
  }
  
  .print-header {
    display: none;
  }
  
  .company-header {
    text-align: center;
    margin-bottom: 20px;
    border-bottom: 2px solid #0066cc;
    padding-bottom: 15px;
  }
  
  .company-title {
    font-size: 20px;
    font-weight: bold;
    margin-bottom: 5px;
    text-transform: uppercase;
    color: #0066cc;
  }
  
  .company-subtitle {
    font-size: 15px;
    margin-bottom: 10px;
    font-weight: bold;
  }
  
  .company-contact {
    font-size: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    max-width: 800px;
    margin: 0 auto;
    flex-wrap: wrap;
  }
  
  .company-contact .left-info {
    text-align: left;
    flex: 1;
    min-width: 200px;
  }
  
  .company-contact .right-info {
    background-color: #0066cc;
    color: white;
    padding: 8px 12px;
    border-radius: 3px;
    font-weight: bold;
    margin-top: 5px;
  }
  
  .invoice-footer {
    text-align: center;
    margin-top: 30px;
    padding-top: 15px;
    border-top: 1px solid #ddd;
    font-size: 12px;
    color: #666;
  }
  
  .dues-info {
    background-color: #fff3cd;
    padding: 15px;
    border: 1px solid #ffeeba;
    border-radius: 4px;
    margin-top: 10px;
    margin-bottom: 10px;
  }
  
  .payment-label {
    font-weight: bold;
    color: #856404;
    font-size: 12px;
    display: block;
    margin-bottom: 3px;
  }

  .payment-value {
    font-weight: bold;
    font-size: 13px;
    display: block;
  }

  .signature-section {
    margin-top: 40px;
    margin-bottom: 30px;
    padding: 20px 0;
    border-top: 1px solid #ddd;
  }
  
  .signature-container {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    width: 100%;
    flex-wrap: wrap;
  }
  
  .signature-box {
    text-align: center;
    padding: 15px;
    flex: 1;
    margin: 0 10px;
    min-width: 150px;
  }
  
  .signature-label {
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 30px;
    color: #333;
  }
  
  .signature-date {
    font-size: 12px;
    color: #666;
    margin-top: 10px;
  }
  
  .signature-image {
    max-width: 200px;
    border: 1px solid #ddd;
    padding: 5px;
    margin: 10px auto;
    display: block;
  }
  
  .signature-alert {
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
  }
  
  .signature-alert h4 {
    margin: 0 0 10px 0;
    font-size: 16px;
  }
  
  .btn-whatsapp {
    background-color: #25D366 !important;
    border-color: #25D366 !important;
    color: white !important;
  }
  
  .btn-whatsapp:hover {
    background-color: #128C7E !important;
  }
  
  .btn-signature {
    background-color: #6c757d !important;
    border-color: #6c757d !important;
    color: white !important;
  }
  
  .btn-signature:hover {
    background-color: #5a6268 !important;
  }
  
  .pdf-loader {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    z-index: 9999;
    text-align: center;
  }
  
  .pdf-loader.active {
    display: block;
  }
  
  .overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 9998;
  }
  
  .overlay.active {
    display: block;
  }
  
  /* Tableaux responsive */
  .table {
    width: 100%;
    margin-bottom: 20px;
    border-collapse: collapse;
  }
  
  .table td, .table th {
    border: 1px solid #ddd;
    padding: 8px;
  }
  
  .invoice-table {
    width: 100%;
    font-size: 14px;
  }
  
  .invoice-table thead th {
    background-color: #f0f0f0;
    font-weight: bold;
  }
  
  /* Media query pour mobile */
  @media screen and (max-width: 768px) {
    body {
      font-size: 12px;
    }
    
    #content {
      margin-left: 0 !important;
      padding: 10px !important;
    }
    
    .container-fluid {
      padding: 5px !important;
    }
    
    .company-title {
      font-size: 16px;
    }
    
    .company-subtitle {
      font-size: 13px;
    }
    
    .company-contact {
      flex-direction: column;
      text-align: center;
      font-size: 11px;
    }
    
    .company-contact .left-info {
      text-align: center;
      margin-bottom: 10px;
    }
    
    .company-contact .right-info {
      width: 100%;
      text-align: center;
    }
    
    .invoice-box {
      padding: 10px;
    }
    
    .customer-info td, .customer-info th {
      padding: 6px;
      font-size: 11px;
    }
    
    /* Table des paiements responsive */
    .dues-info table {
      font-size: 11px;
    }
    
    .dues-info td {
      padding: 5px 3px !important;
    }
    
    .payment-label {
      font-size: 10px;
    }
    
    .payment-value {
      font-size: 11px;
    }
    
    /* Tableau produits responsive */
    .invoice-table {
      font-size: 11px;
    }
    
    .invoice-table th,
    .invoice-table td {
      padding: 5px 3px;
    }
    
    /* Signatures empilées sur mobile */
    .signature-container {
      flex-direction: column;
    }
    
    .signature-box {
      width: 100%;
      margin: 10px 0;
    }
    
    /* Boutons pleine largeur sur mobile */
    .btn {
      width: 100%;
      margin: 5px 0 !important;
      display: block;
    }
  }
  
  @media screen and (max-width: 480px) {
    .company-title {
      font-size: 14px;
    }
    
    .company-subtitle {
      font-size: 12px;
    }
    
    .invoice-table {
      font-size: 10px;
    }
    
    .invoice-table th,
    .invoice-table td {
      padding: 4px 2px;
    }
    
    /* Cacher certaines colonnes sur très petit écran */
    .invoice-table th:nth-child(3),
    .invoice-table td:nth-child(3) {
      display: none;
    }
  }
  
  /* Styles d'impression */
  @media print {
    /* Masquer les en-têtes et pieds de page du navigateur */
    @page {
      margin: 0;
      size: auto;
    }
    
    /* Cacher tous les éléments de navigation */
    header, #header, .header, 
    #sidebar, .sidebar, 
    #user-nav, #search, .navbar, 
    footer, #footer, .footer,
    .no-print, #breadcrumb, 
    #content-header, .widget-title,
    .signature-alert,
    .btn, .btn-print, .btn-whatsapp, .btn-signature {
      display: none !important;
    }
    
    .print-header {
      display: block;
      text-align: center;
      margin-bottom: 20px;
    }
    
    body {
      background: white !important;
      margin: 0 !important;
      padding: 0 !important;
    }
    
    #content {
      margin: 0 !important;
      padding: 15px !important;
      width: 100% !important;
      left: 0 !important;
      position: relative !important;
    }
    
    .container-fluid {
      padding: 0 !important;
      margin: 0 !important;
      width: 100% !important;
    }
    
    .row-fluid .span12 {
      width: 100% !important;
      margin: 0 !important;
      float: none !important;
    }
    
    .widget-box, .invoice-box {
      border: none !important;
      box-shadow: none !important;
      margin: 0 !important;
      padding: 0 !important;
      background: none !important;
    }
    
    table { 
      page-break-inside: auto;
      width: 100%;
    }
    tr { 
      page-break-inside: avoid;
      page-break-after: auto;
    }
    thead { 
      display: table-header-group;
    }
    tfoot { 
      display: table-footer-group;
    }
    
    hr, br.print-hidden {
      display: none !important;
    }
    
    * {
      color: black !important;
      text-shadow: none !important;
      filter: none !important;
      -ms-filter: none !important;
    }
    
    .invoice-total {
      color: #000 !important;
      font-weight: bold !important;
    }
    
    .company-title {
      color: #000 !important;
    }
    
    .company-contact .right-info {
      background-color: #333 !important;
      color: white !important;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    
    .company-header {
      border-bottom: 2px solid #000 !important;
    }
    
    a, a:visited {
      text-decoration: none !important;
    }
    
    a[href]:after {
      content: "" !important;
    }

    .dues-info {
      background-color: transparent !important;
      border: 1px solid #000 !important;
      padding: 10px !important;
    }
    
    .payment-label {
      color: black !important;
      font-weight: bold !important;
      font-size: 10px !important;
    }
    
    .payment-value {
      color: black !important;
      font-size: 11px !important;
    }
    
    .signature-section {
      margin-top: 30px !important;
      margin-bottom: 20px !important;
      padding: 15px 0 !important;
      border-top: 2px solid #000 !important;
      page-break-inside: avoid;
    }
    
    .signature-container {
      display: flex !important;
      justify-content: space-between !important;
    }
    
    .signature-box {
      padding: 10px !important;
      flex: 1 !important;
    }
    
    .signature-label {
      color: black !important;
      font-weight: bold !important;
      font-size: 12px !important;
      margin-bottom: 20px !important;
    }
    
    .signature-date {
      color: black !important;
      font-size: 10px !important;
    }
  }
</style>
</head>
<body>
<!-- Loader PDF -->
<div class="overlay" id="pdfOverlay"></div>
<div class="pdf-loader" id="pdfLoader">
  <h4>Génération en cours...</h4>
  <p>Veuillez patienter</p>
</div>

<div class="no-print">
  <?php include_once('includes/header.php');?>
  <?php include_once('includes/sidebar.php');?>
</div>

<div id="content">
  <div id="content-header" class="no-print">
    <div id="breadcrumb"> 
      <a href="dashboard.php" title="Aller à l'accueil" class="tip-bottom">
        <i class="icon-home"></i> Accueil
      </a> 
      <a href="dettecart.php" class="current">Facture à Terme</a>
    </div>
    <h1>Facture à Terme</h1>
  </div>
  
  <div class="container-fluid">
    <hr class="no-print">
    <div class="row-fluid">
      <div class="span12">
        
        <!-- Alerte si signature reçue -->
        <?php if ($signature): ?>
        <div class="signature-alert no-print">
          <h4>✅ Facture signée par le client</h4>
          <p><strong>Date de signature :</strong> <?php echo date('d/m/Y à H:i', strtotime($signature['signed_at'])); ?></p>
          <p><strong>Signature :</strong></p>
          <img src="<?php echo htmlspecialchars($signature['signature_data']); ?>" 
               alt="Signature client" class="signature-image">
        </div>
        <?php endif; ?>
        
        <div id="printArea">
<?php include_once __DIR__ . '/includes/print_logo.php'; echo baoda_logo_html(260); ?>
          <div class="company-header">
            <div class="company-title">ETS DABAO KOULA & FRERES</div>
            <div class="company-subtitle">COMMERCE GÉNÉRAL TOUT POUR BÂTIMENT</div>
            <div class="company-contact">
              <div class="left-info">
                Sis à Gombiah près du Carrefour<br>
                République de Guinée
              </div>
              <div class="right-info">
                Tél: 621 72 88 93<br>
                628 93 26 36 / 622 33 38 13
              </div>
            </div>
          </div>
          
          <div class="invoice-box">
            <div class="invoice-header">
              <h3>Facture à Terme N°<?php echo $billingid; ?></h3>
            </div>

            <?php     
            $ret = mysqli_query($con, "SELECT DISTINCT 
                                      tblcustomer.CustomerName,
                                      tblcustomer.MobileNumber,
                                      tblcustomer.ModeofPayment,
                                      tblcustomer.BillingDate,
                                      tblcustomer.FinalAmount,
                                      tblcustomer.Paid,
                                      tblcustomer.Dues,
                                      tblcustomer_master.TotalDues as CustomerTotalDues,
                                      tblcustomer_master.TotalPurchases as CustomerTotalPurchases,
                                      tblcustomer_master.CreditLimit as CustomerCreditLimit
                                    FROM 
                                      tblcreditcart 
                                    JOIN 
                                      tblcustomer ON tblcustomer.BillingNumber=tblcreditcart.BillingId 
                                    LEFT JOIN 
                                      tblcustomer_master ON tblcustomer_master.id = tblcustomer.customer_master_id
                                    WHERE 
                                      tblcustomer.BillingNumber='$billingid'");

            while ($row = mysqli_fetch_array($ret)) {
              $formattedDate = date("d/m/Y", strtotime($row['BillingDate']));
              $finalAmount = $row['FinalAmount'];
              $paidAmount = $row['Paid'];
              $duesAmount = $row['Dues'];
              $customerName = $row['CustomerName'];
              $customerMobile = $row['MobileNumber'];
              
              $customerTotalDues = $row['CustomerTotalDues'] ?? 0;
              $customerTotalPurchases = $row['CustomerTotalPurchases'] ?? 0;
              $customerCreditLimit = $row['CustomerCreditLimit'] ?? 0;
            ?>
            <div class="customer-info">
              <table class="table" width="100%" border="1">
                <tr>
                  <th width="25%">Nom du client:</th>
                  <td width="25%"><?php echo htmlspecialchars($row['CustomerName']); ?></td>
                  <th width="25%">Numéro du client:</th>
                  <td width="25%"><?php echo htmlspecialchars($row['MobileNumber']); ?></td>
                </tr>
                <tr>
                  <th>Mode de paiement:</th>
                  <td colspan="3"><?php echo htmlspecialchars($row['ModeofPayment']); ?></td>
                </tr>
                <tr>
                  <th>Date:</th>
                  <td colspan="3"><?php echo $formattedDate; ?></td>
                </tr>
              </table>
            </div>
            
            <div class="dues-info">
              <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px;">
                <tr>
                  <td style="width: 25%; text-align: left; vertical-align: top; padding: 5px;">
                    <div class="payment-label">Montant total:</div>
                    <div class="payment-value"><?php echo number_format($finalAmount, 0, ',', ' '); ?> GNF</div>
                  </td>
                  <td style="width: 25%; text-align: left; vertical-align: top; padding: 5px;">
                    <div class="payment-label">Montant payé:</div>
                    <div class="payment-value"><?php echo number_format($paidAmount, 0, ',', ' '); ?> GNF</div>
                  </td>
                  <td style="width: 25%; text-align: left; vertical-align: top; padding: 5px;">
                    <div class="payment-label">Reste à payer:</div>
                    <div class="payment-value"><?php echo number_format($duesAmount, 0, ',', ' '); ?> GNF</div>
                  </td>
                  <td style="width: 25%; text-align: left; vertical-align: top; padding: 5px;">
                    <div class="payment-label">Échéance:</div>
                    <div class="payment-value">
                      <?php
                      $sqlEcheance = "SELECT DateEcheance FROM tblcreditcart 
                                     WHERE BillingId = '$billingid' AND IsCheckOut = 1 
                                     AND DateEcheance IS NOT NULL 
                                     ORDER BY DateEcheance ASC LIMIT 1";
                      $resEcheance = mysqli_query($con, $sqlEcheance);
                      if (mysqli_num_rows($resEcheance) > 0) {
                        $echeanceRow = mysqli_fetch_assoc($resEcheance);
                        $dateEcheance = $echeanceRow['DateEcheance'];
                        echo date('d/m/Y', strtotime($dateEcheance));
                      } else {
                        echo '—';
                      }
                      ?>
                    </div>
                  </td>
                </tr>
              </table>
              
              <div style="border-top: 2px dotted #856404; margin: 15px 0;"></div>
              
              <div style="text-align: center;">
                <span class="payment-label" style="color: #d9534f; font-size: 14px;">DETTE TOTALE DU CLIENT:</span><br>
                <span class="payment-value" style="color: #d9534f; font-weight: bold; font-size: 16px; background-color: #f8d7da; padding: 5px 10px; border-radius: 3px; border: 1px solid #f5c6cb;"><?php echo number_format($customerTotalDues, 0, ',', ' '); ?> GNF</span>
              </div>
            </div>
            <?php } ?>
            
            <div class="widget-box">
              <div class="widget-title no-print"> 
                <span class="icon"><i class="icon-th"></i></span>
                <h5>Inventaire des Articles</h5>
              </div>
              <div class="widget-content nopadding">
                <table class="table table-bordered invoice-table">
                  <thead>
                    <tr>
                      <th width="5%">N°</th>
                      <th width="30%">Nom du Article</th>
                      <th width="15%">Numéro de modèle</th>
                      <th width="10%">Quantité</th>
                      <th width="15%">Prix unitaire</th>
                      <th width="15%">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php
                  $ret = mysqli_query($con, "SELECT 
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
                                            tblcreditcart.BillingId='$billingid'");
                  $cnt = 1;
                  $gtotal = 0;

                  while ($row = mysqli_fetch_array($ret)) {
                    $pq = $row['ProductQty'];
                    $ppu = $row['CartPrice'] ?: $row['Price'];
                    $total = $pq * $ppu;
                  ?>
                    <tr>
                      <td><?php echo $cnt; ?></td>
                      <td><?php echo htmlspecialchars($row['ProductName']); ?></td>
                      <td><?php echo htmlspecialchars($row['ModelNumber']); ?></td>
                      <td><?php echo $pq; ?></td>
                      <td><?php echo number_format($ppu, 2); ?></td>
                      <td><?php echo number_format($total, 2); ?></td>
                    </tr>
                  <?php 
                    $cnt++;
                    $gtotal += $total;
                  }
                  ?>
                  </tbody>
                  <tfoot>
                    <tr>
                      <th colspan="5" style="text-align: right; color: #d9534f; font-weight: bold;" class="invoice-total">Total général</th>
                      <th style="text-align: center; color: #d9534f; font-weight: bold;" class="invoice-total"><?php echo number_format($gtotal, 2); ?> GNF</th>
                    </tr>
                  </tfoot>
                </table>
                
                <div class="row-fluid">
                  <div class="span12">
                    <p style="margin-top: 20px;">Merci pour votre confiance!</p>
                    <p><small>Cette facture a été générée automatiquement par le système.</small></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Section des signatures -->
          <div class="signature-section">
            <div class="signature-container">
              <div class="signature-box">
                <p class="signature-label">Signature du Vendeur:</p>
                <p class="signature-date">Date: <?php echo date("d/m/Y"); ?></p>
              </div>
              <div class="signature-box">
                <p class="signature-label">Signature du Client:</p>
                <?php if ($signature): ?>
                  <img src="<?php echo htmlspecialchars($signature['signature_data']); ?>" 
                       alt="Signature" class="signature-image">
                  <p class="signature-date">Signé le: <?php echo date("d/m/Y", strtotime($signature['signed_at'])); ?></p>
                <?php else: ?>
                  <p class="signature-date">Date: <?php echo date("d/m/Y"); ?></p>
                <?php endif; ?>
              </div>
              <div class="signature-box">
                <p class="signature-label">Signature du Chauffeur:</p>
                <p class="signature-date">Date: <?php echo date("d/m/Y"); ?></p>
              </div>
            </div>
          </div>
          
          <div class="invoice-footer">
            <strong>ETS BAODA KOULA & FRERES - Commerce Général</strong>
          </div>
          
          <!-- Boutons d'action -->
          <div class="row-fluid no-print" style="margin-top: 20px;">
            <div class="span12 text-center">
              <button class="btn btn-primary btn-print" onclick="window.print();">
                <i class="icon-print"></i> Imprimer Facture
              </button>
              
              <?php if (!empty($customerMobile)): ?>
              <button class="btn btn-whatsapp" onclick="sendWhatsApp()">
                <i class="icon-comment"></i> Envoyer par WhatsApp
              </button>
              
              <?php if (!$signature): ?>
              <button class="btn btn-signature" onclick="sendSignatureLink()">
                <i class="icon-edit"></i> Demander signature
              </button>
              <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="no-print">
  <?php include_once('includes/footer.php');?>
</div>

<script src="js/jquery.min.js"></script> 
<script src="js/jquery.ui.custom.js"></script> 
<script src="js/bootstrap.min.js"></script> 
<script src="js/jquery.uniform.js"></script> 
<script src="js/select2.min.js"></script> 
<script src="js/jquery.dataTables.min.js"></script> 
<script src="js/matrix.js"></script> 
<script src="js/matrix.tables.js"></script>

<script>
$(document).ready(function() {
    console.log('Page de facture - DataTables désactivé pour éviter les conflits');
});

function sendWhatsApp() {
  var billingId = '<?php echo $billingid; ?>';
  var customerPhone = '<?php echo addslashes($customerMobile ?? ''); ?>';
  var customerName = '<?php echo addslashes($customerName ?? ''); ?>';
  
  document.getElementById('pdfOverlay').classList.add('active');
  document.getElementById('pdfLoader').classList.add('active');
  
  fetch('invoice_pdf.php?id=' + billingId)
    .then(response => response.json())
    .then(data => {
      document.getElementById('pdfOverlay').classList.remove('active');
      document.getElementById('pdfLoader').classList.remove('active');
      
      if (data.success) {
        var cleanPhone = customerPhone.replace(/[\s\-\(\)]/g, '');
        if (!cleanPhone.startsWith('+')) {
          cleanPhone = cleanPhone.startsWith('224') ? '+' + cleanPhone :
                       cleanPhone.startsWith('0') ? '+224' + cleanPhone.substring(1) :
                       '+224' + cleanPhone;
        }
        
        var message = '🎉 *ETS BAODA KOULA - Facture #' + billingId + '*\n\n';
        message += '👤 Client: ' + customerName + '\n';
        message += '💰 Montant: <?php echo number_format($finalAmount ?? 0, 0); ?> GNF\n';
        message += '📅 Date: <?php echo $formattedDate ?? date('d/m/Y'); ?>\n\n';
        message += '📄 *Téléchargez votre facture PDF ici:*\n';
        message += data.fullUrl + '\n\n';
        message += '✅ Cliquez sur le lien ci-dessus\n\n';
        message += '📞 ETS BAODA KOULA - Tel: 621 72 88 93';
        
        var whatsappURL = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(message);
        window.open(whatsappURL, '_blank');
      } else {
        alert('Erreur: ' + (data.message || 'Erreur inconnue'));
      }
    })
    .catch(error => {
      document.getElementById('pdfOverlay').classList.remove('active');
      document.getElementById('pdfLoader').classList.remove('active');
      console.error('Erreur:', error);
      alert('Erreur lors de la génération du PDF');
    });
}

function sendSignatureLink() {
  var billingId = '<?php echo $billingid; ?>';
  var customerPhone = '<?php echo addslashes($customerMobile ?? ''); ?>';
  var customerName = '<?php echo addslashes($customerName ?? ''); ?>';
  
  if (confirm('Envoyer un lien de signature au client par WhatsApp ?')) {
    document.getElementById('pdfOverlay').classList.add('active');
    document.getElementById('pdfLoader').classList.add('active');
    
    fetch('generate_invoice_signature_link.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ billing_number: billingId })
    })
    .then(response => response.json())
    .then(data => {
      document.getElementById('pdfOverlay').classList.remove('active');
      document.getElementById('pdfLoader').classList.remove('active');
      
      if (data.success) {
        var cleanPhone = customerPhone.replace(/[\s\-\(\)]/g, '');
        if (!cleanPhone.startsWith('+')) {
          cleanPhone = cleanPhone.startsWith('224') ? '+' + cleanPhone :
                       cleanPhone.startsWith('0') ? '+224' + cleanPhone.substring(1) :
                       '+224' + cleanPhone;
        }
        
        var message = '📝 *ETS BAODA KOULA - Signature de Facture*\n\n';
        message += 'Bonjour ' + customerName + ',\n\n';
        message += 'Veuillez signer votre facture #' + billingId + ' en cliquant sur ce lien:\n\n';
        message += '✍️ ' + data.signature_url + '\n\n';
        message += 'Montant: <?php echo number_format($finalAmount ?? 0, 0); ?> GNF\n\n';
        message += 'Merci!\nETS BAODA KOULA - Tel: 621 72 88 93';
        
        var whatsappURL = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(message);
        window.open(whatsappURL, '_blank');
        
        alert('Lien de signature généré et envoyé !');
      } else {
        alert('Erreur: ' + data.message);
      }
    })
    .catch(error => {
      document.getElementById('pdfOverlay').classList.remove('active');
      document.getElementById('pdfLoader').classList.remove('active');
      console.error('Erreur:', error);
      alert('Erreur lors de la génération du lien');
    });
  }
}
</script>

<?php if ($printAutomatically): ?>
<script>
  window.onload = function() {
    setTimeout(function() {
      window.print();
    }, 1000);
  };
</script>
<?php endif; ?>

</body>
</html>
<?php } ?>