<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('includes/dbconnection.php');

// Vérifier si l'admin est connecté
if (strlen($_SESSION['imsaid']) == 0) {
  header('location:logout.php');
  exit;
}

// Log pour débogage
function debug_log($message) {
  $logFile = 'debug_suppression.log';
  $timestamp = date('Y-m-d H:i:s');
  file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

// ==========================
// 1) Gérer la suppression d'une facture COMPLÈTE
// ==========================
if (isset($_GET['delete_id']) && !empty($_GET['delete_id']) && isset($_GET['action']) && $_GET['action'] == 'delete_invoice') {
  debug_log("=== DÉBUT SUPPRESSION FACTURE ===");
  debug_log("BillingId reçu: " . $_GET['delete_id']);
  debug_log("Type: " . (isset($_GET['type']) ? $_GET['type'] : 'non défini'));

  $billingId  = mysqli_real_escape_string($con, $_GET['delete_id']);
  $type       = isset($_GET['type']) ? $_GET['type'] : 'cart';
  $tableToUse = ($type == 'credit') ? 'tblcreditcart' : 'tblcart';

  debug_log("BillingId: $billingId — Table: $tableToUse");

  mysqli_autocommit($con, FALSE);
  debug_log("Transaction démarrée");

  try {
    // ── 1. Vérifier que la facture existe ──────────────────────────────────
    $checkResult = mysqli_query($con, "SELECT COUNT(*) as count FROM $tableToUse WHERE BillingId = '$billingId'");
    $checkData   = mysqli_fetch_assoc($checkResult);
    debug_log("Nombre d'articles trouvés: " . $checkData['count']);
    if ($checkData['count'] == 0) {
      throw new Exception("Aucune facture trouvée avec l'ID $billingId dans $tableToUse");
    }

    // ── 2. Récupérer les articles pour restaurer le stock ──────────────────
    $cartQuery = mysqli_query($con, "SELECT ProductId, ProductQty FROM $tableToUse WHERE BillingId = '$billingId'");
    if (!$cartQuery) throw new Exception('Échec récupération articles: ' . mysqli_error($con));

    $itemsRestored = 0;
    while ($item = mysqli_fetch_assoc($cartQuery)) {
      $productId = $item['ProductId'];
      $quantity  = $item['ProductQty'];
      debug_log("Restauration produit $productId: +$quantity");
      if (!mysqli_query($con, "UPDATE tblproducts SET Stock = Stock + $quantity WHERE ID = $productId")) {
        throw new Exception('Échec mise à jour stock produit ' . $productId . ': ' . mysqli_error($con));
      }
      $itemsRestored++;
    }
    debug_log("Total produits restaurés: $itemsRestored");

    // ── 3. Récupérer les informations du client ────────────────────────────
    $customerMasterId  = null;
    $customerName      = null;
    $customerMobile    = null;
    
    $custRes = mysqli_query($con, "SELECT customer_master_id, CustomerName, MobileNumber FROM tblcustomer WHERE BillingNumber = '$billingId' LIMIT 1");
    if ($custRes && mysqli_num_rows($custRes) > 0) {
      $custRow          = mysqli_fetch_assoc($custRes);
      $customerMasterId = intval($custRow['customer_master_id']);
      $customerName     = $custRow['CustomerName'];
      $customerMobile   = $custRow['MobileNumber'];
      debug_log("customer_master_id: $customerMasterId, Nom: $customerName, Mobile: $customerMobile");
    }

    // ── 4. ★ NOUVEAU : Gérer les RETOURS de cette facture ──────────────────
    $returnsRestored = 0;
    $returnsAmount = 0;
    
    $returnsQuery = mysqli_query($con, "SELECT ProductID, Quantity FROM tblreturns WHERE BillingNumber = '$billingId'");
    if ($returnsQuery) {
      while ($ret = mysqli_fetch_assoc($returnsQuery)) {
        $prodId = $ret['ProductID'];
        $retQty = $ret['Quantity'];
        // Les retours avaient AJOUTÉ au stock, on doit RETIRER maintenant
        mysqli_query($con, "UPDATE tblproducts SET Stock = Stock - $retQty WHERE ID = $prodId");
        $returnsRestored++;
        debug_log("Stock retour annulé: Produit $prodId -$retQty");
      }
      
      // Compter le montant total des retours
      $retAmtQuery = mysqli_query($con, "SELECT SUM(ReturnPrice) as total FROM tblreturns WHERE BillingNumber = '$billingId'");
      if ($retAmtQuery) {
        $retAmtRow = mysqli_fetch_assoc($retAmtQuery);
        $returnsAmount = floatval($retAmtRow['total']);
        debug_log("Montant total des retours: $returnsAmount GNF");
      }
      
      // Supprimer les retours
      mysqli_query($con, "DELETE FROM tblreturns WHERE BillingNumber = '$billingId'");
      debug_log("Retours supprimés: $returnsRestored");
    }

    // ── 5. Restaurer les avances UTILISÉES pour cette facture ──────────────
    $advanceRestored   = 0;
    $advanceMontant    = 0;

    if ($customerMasterId) {
      // Récupérer le total des avances utilisées
      $advUsageQuery = mysqli_query($con,
        "SELECT SUM(ABS(Amount)) as total_used
         FROM tbl_customer_advances
         WHERE CustomerMasterID = '$customerMasterId'
           AND RelatedInvoice   = '$billingId'
           AND AdvanceType      = 'usage'
           AND Status           = 'active'"
      );

      if ($advUsageQuery && mysqli_num_rows($advUsageQuery) > 0) {
        $advRow       = mysqli_fetch_assoc($advUsageQuery);
        $advanceMontant = floatval($advRow['total_used']);
        debug_log("Montant d'avance USAGE à restituer: $advanceMontant GNF");

        if ($advanceMontant > 0) {
          // Restituer l'avance dans tblcustomer_master
          if (!mysqli_query($con,
            "UPDATE tblcustomer_master
             SET AdvanceBalance = AdvanceBalance + $advanceMontant
             WHERE id = '$customerMasterId'")) {
            throw new Exception('Échec restauration AdvanceBalance: ' . mysqli_error($con));
          }

          // Supprimer les lignes d'utilisation d'avance
          if (!mysqli_query($con,
            "DELETE FROM tbl_customer_advances
             WHERE CustomerMasterID = '$customerMasterId'
               AND RelatedInvoice   = '$billingId'
               AND AdvanceType      = 'usage'")) {
            throw new Exception('Échec suppression mouvements avance usage: ' . mysqli_error($con));
          }

          $advanceRestored = 1;
          debug_log("Avance USAGE restituée: $advanceMontant GNF");
        }
      }
    }

    // ── 6. ★ NOUVEAU : Supprimer les avances EXCÉDENTAIRES (EXC-) ──────────
    $excessAdvanceDeleted = 0;
    $excessAdvanceAmount = 0;
    
    // Récupérer les IDs de paiements liés à cette facture
    $paymentIdsQuery = mysqli_query($con, "SELECT ID FROM tblpayments WHERE BillingNumber = '$billingId'");
    if ($paymentIdsQuery) {
      $paymentIds = [];
      while ($pRow = mysqli_fetch_assoc($paymentIdsQuery)) {
        $paymentIds[] = intval($pRow['ID']);
      }
      
      if (!empty($paymentIds) && $customerMasterId) {
        foreach ($paymentIds as $payId) {
          // Chercher les avances EXC- liées à ce paiement
          $excQuery = mysqli_query($con, 
            "SELECT ID, Amount FROM tbl_customer_advances 
             WHERE CustomerMasterID = '$customerMasterId' 
             AND ReferenceNumber = 'EXC-$payId' 
             AND AdvanceType = 'deposit' 
             AND Status = 'active'"
          );
          
          if ($excQuery && mysqli_num_rows($excQuery) > 0) {
            $excRow = mysqli_fetch_assoc($excQuery);
            $excId = $excRow['ID'];
            $excAmt = floatval($excRow['Amount']);
            
            // Retirer l'avance excédentaire du solde
            mysqli_query($con, 
              "UPDATE tblcustomer_master 
               SET AdvanceBalance = GREATEST(0, AdvanceBalance - $excAmt) 
               WHERE id = '$customerMasterId'"
            );
            
            // Supprimer l'avance excédentaire
            mysqli_query($con, "DELETE FROM tbl_customer_advances WHERE ID = $excId");
            
            $excessAdvanceDeleted++;
            $excessAdvanceAmount += $excAmt;
            debug_log("Avance excédentaire EXC-$payId supprimée: $excAmt GNF");
          }
        }
      }
    }

    // ── 7. ★ NOUVEAU : Supprimer les distributions de paiements ────────────
    $distributionsDeleted = 0;
    $distQuery = mysqli_query($con, "DELETE FROM tblpayment_invoice_distribution WHERE BillingNumber = '$billingId'");
    if ($distQuery) {
      $distributionsDeleted = mysqli_affected_rows($con);
      debug_log("Distributions supprimées: $distributionsDeleted");
    }

    // ── 8. Supprimer les PAIEMENTS liés ────────────────────────────────────
    $deletedPayments = 0;
    $deletePaymentsResult = mysqli_query($con, "DELETE FROM tblpayments WHERE BillingNumber = '$billingId'");
    if ($deletePaymentsResult) {
      $deletedPayments = mysqli_affected_rows($con);
      debug_log("Paiements supprimés: $deletedPayments");
    }

    // ── 9. Supprimer les articles du panier ────────────────────────────────
    $deleteCartResult = mysqli_query($con, "DELETE FROM $tableToUse WHERE BillingId = '$billingId'");
    if (!$deleteCartResult) throw new Exception('Échec suppression articles panier: ' . mysqli_error($con));
    $deletedCartItems = mysqli_affected_rows($con);
    debug_log("Articles supprimés: $deletedCartItems");

    // ── 10. Supprimer le dossier CLIENT ────────────────────────────────────
    $deletedCustomer = 0;
    $deleteCustomerResult = mysqli_query($con, "DELETE FROM tblcustomer WHERE BillingNumber = '$billingId'");
    if ($deleteCustomerResult) {
      $deletedCustomer = mysqli_affected_rows($con);
      debug_log("Client supprimé: $deletedCustomer");
    }

    // ── 11. Mettre à jour les stats customer_master ────────────────────────
    if ($customerMasterId) {
      mysqli_query($con,
        "UPDATE tblcustomer_master cm SET
           TotalPurchases   = COALESCE((SELECT SUM(FinalAmount) FROM tblcustomer WHERE customer_master_id = cm.id), 0),
           TotalDues        = COALESCE((SELECT SUM(Dues)        FROM tblcustomer WHERE customer_master_id = cm.id), 0),
           LastPurchaseDate = COALESCE((SELECT MAX(BillingDate) FROM tblcustomer WHERE customer_master_id = cm.id), cm.LastPurchaseDate)
         WHERE cm.id = '$customerMasterId'"
      );
      debug_log("Stats customer_master mises à jour pour id=$customerMasterId");
    }

    // ── Commit ─────────────────────────────────────────────────────────────
    mysqli_commit($con);
    mysqli_autocommit($con, TRUE);
    debug_log("Transaction committée avec succès");

    $successMsg  = "✅ Facture $billingId supprimée avec succès!\n\n";
    $successMsg .= "📦 Articles supprimés: $deletedCartItems\n";
    $successMsg .= "♻️ Stock restauré: $itemsRestored produit(s)\n";
    $successMsg .= "👤 Client supprimé: $deletedCustomer\n";
    $successMsg .= "💳 Paiements supprimés: $deletedPayments\n";
    $successMsg .= "📋 Distributions supprimées: $distributionsDeleted";
    
    if ($returnsRestored > 0) {
      $successMsg .= "\n🔄 Retours annulés: $returnsRestored (" . number_format($returnsAmount, 0, ',', ' ') . " GNF)";
    }
    
    if ($advanceMontant > 0) {
      $successMsg .= "\n💰 Avance restituée: " . number_format($advanceMontant, 0, ',', ' ') . " GNF";
    }
    
    if ($excessAdvanceDeleted > 0) {
      $successMsg .= "\n🗑️ Avances excédent supprimées: $excessAdvanceDeleted (" . number_format($excessAdvanceAmount, 0, ',', ' ') . " GNF)";
    }

    $_SESSION['success_message'] = $successMsg;
    debug_log("=== FIN SUPPRESSION FACTURE (SUCCÈS) ===\n");
    header('Location: factures.php');
    exit;

  } catch (Exception $e) {
    mysqli_rollback($con);
    mysqli_autocommit($con, TRUE);
    debug_log("ERREUR: " . $e->getMessage());
    $_SESSION['error_message'] = "❌ Erreur lors de la suppression: " . $e->getMessage();
    debug_log("=== FIN SUPPRESSION FACTURE (ERREUR) ===\n");
    header('Location: factures.php');
    exit;
  }
}

// ==========================
// 2) Gérer la suppression d'une transaction de caisse
// ==========================
if (isset($_GET['delete_transaction_id']) && !empty($_GET['delete_transaction_id']) && isset($_GET['action']) && $_GET['action'] == 'delete_transaction') {
  debug_log("=== DÉBUT SUPPRESSION TRANSACTION ===");
  debug_log("Transaction ID: " . $_GET['delete_transaction_id']);

  $transactionId = intval($_GET['delete_transaction_id']);

  mysqli_autocommit($con, FALSE);

  try {
    $transactionQuery = mysqli_query($con, "SELECT * FROM tblcashtransactions WHERE ID = $transactionId");
    if (!$transactionQuery || mysqli_num_rows($transactionQuery) == 0) throw new Exception('Transaction introuvable');

    $transactionData  = mysqli_fetch_assoc($transactionQuery);
    $deletedTransDate = $transactionData['TransDate'];
    $deletedAmount    = $transactionData['Amount'];
    $deletedTransType = $transactionData['TransType'];

    debug_log("Transaction trouvée: Type=$deletedTransType, Montant=$deletedAmount");

    if (!mysqli_query($con, "DELETE FROM tblcashtransactions WHERE ID = $transactionId")) {
      throw new Exception('Échec suppression transaction: ' . mysqli_error($con));
    }
    debug_log("Transaction supprimée");

    // Recalculer les soldes postérieurs
    $balanceQuery = mysqli_query($con,
      "SELECT ID, Amount, TransType FROM tblcashtransactions
       WHERE (TransDate > '$deletedTransDate') OR (TransDate = '$deletedTransDate' AND ID > $transactionId)
       ORDER BY TransDate ASC, ID ASC"
    );
    if (!$balanceQuery) throw new Exception('Échec récupération transactions pour recalcul: ' . mysqli_error($con));

    $previousBalanceQuery = mysqli_query($con,
      "SELECT BalanceAfter FROM tblcashtransactions
       WHERE (TransDate < '$deletedTransDate') OR (TransDate = '$deletedTransDate' AND ID < $transactionId)
       ORDER BY TransDate DESC, ID DESC LIMIT 1"
    );
    $currentBalance = ($previousBalanceQuery && mysqli_num_rows($previousBalanceQuery) > 0)
      ? floatval(mysqli_fetch_assoc($previousBalanceQuery)['BalanceAfter'])
      : 0;
    debug_log("Solde de base pour recalcul: $currentBalance");

    $updatedTransactions = 0;
    while ($transaction = mysqli_fetch_assoc($balanceQuery)) {
      $ttype = strtolower($transaction['TransType']);
      if ($ttype == 'in' || $ttype == 'credit' || $ttype == 'deposit') {
        $currentBalance += $transaction['Amount'];
      } else {
        $currentBalance -= $transaction['Amount'];
      }
      if (!mysqli_query($con, "UPDATE tblcashtransactions SET BalanceAfter = $currentBalance WHERE ID = " . $transaction['ID'])) {
        throw new Exception('Échec mise à jour solde: ' . mysqli_error($con));
      }
      $updatedTransactions++;
    }
    debug_log("Soldes recalculés: $updatedTransactions transactions");

    mysqli_commit($con);
    mysqli_autocommit($con, TRUE);

    $successMsg  = "✅ Transaction supprimée avec succès!\n";
    $successMsg .= "📋 Type: $deletedTransType\n";
    $successMsg .= "💰 Montant: " . number_format($deletedAmount, 2) . " GNF\n";
    $successMsg .= "🔄 Soldes recalculés: $updatedTransactions transactions";

    $_SESSION['success_message'] = $successMsg;
    debug_log("=== FIN SUPPRESSION TRANSACTION (SUCCÈS) ===\n");
    header('Location: factures.php');
    exit;

  } catch (Exception $e) {
    mysqli_rollback($con);
    mysqli_autocommit($con, TRUE);
    debug_log("ERREUR: " . $e->getMessage());
    $_SESSION['error_message'] = "❌ Erreur lors de la suppression: " . $e->getMessage();
    debug_log("=== FIN SUPPRESSION TRANSACTION (ERREUR) ===\n");
    header('Location: factures.php');
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <title>Gestion des stocks | Factures et Transactions</title>
  <?php include_once('includes/cs.php'); ?>
  <?php include_once('includes/responsive.php'); ?>
</head>
<body>

<?php include_once('includes/header.php'); ?>
<?php include_once('includes/sidebar.php'); ?>

<div id="content">
  <div id="content-header">
    <div id="breadcrumb">
      <a href="dashboard.php" title="Aller à l'accueil" class="tip-bottom">
        <i class="icon-home"></i> Accueil
      </a>
      <a href="factures.php" class="current">Factures & Transactions</a>
    </div>
    <h1>Gérer les factures et transactions</h1>
  </div>

  <div class="container-fluid">
    <hr>

    <?php
    if (isset($_SESSION['success_message'])) {
      echo '<div class="alert alert-success">
              <button type="button" class="close" data-dismiss="alert">&times;</button>
              <strong>✅ Succès!</strong><br>' . nl2br(htmlspecialchars($_SESSION['success_message'])) . '
            </div>';
      unset($_SESSION['success_message']);
    }
    if (isset($_SESSION['error_message'])) {
      echo '<div class="alert alert-error">
              <button type="button" class="close" data-dismiss="alert">&times;</button>
              <strong>❌ Erreur!</strong><br>' . nl2br(htmlspecialchars($_SESSION['error_message'])) . '
            </div>';
      unset($_SESSION['error_message']);
    }
    ?>

    <div class="widget-box">
      <div class="widget-title">
        <ul class="nav nav-tabs">
          <li class="active"><a data-toggle="tab" href="#tab-comptant">Factures Comptant</a></li>
          <li><a data-toggle="tab" href="#tab-credit">Factures à Terme</a></li>
          <li><a data-toggle="tab" href="#tab-transactions">Transactions de Caisse</a></li>
        </ul>
      </div>
      <div class="widget-content tab-content">

        <!-- ═══ ONGLET FACTURES COMPTANT ═══ -->
        <div id="tab-comptant" class="tab-pane active">
          <div class="widget-box">
            <div class="widget-title">
              <span class="icon"><i class="icon-th"></i></span>
              <h5>Liste des factures comptant</h5>
            </div>
            <div class="widget-content nopadding">
              <table class="table table-bordered data-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Numéro de facture</th>
                    <th>Date</th>
                    <th>Nombre d'articles</th>
                    <th>Total</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $factureComptantQuery = mysqli_query($con,
                    "SELECT BillingId, CartDate, COUNT(*) as ItemCount, SUM(Price * ProductQty) as Total
                     FROM tblcart WHERE IsCheckOut = 1
                     GROUP BY BillingId, CartDate
                     ORDER BY CartDate DESC"
                  );
                  $cnt = 1;
                  while ($row = mysqli_fetch_assoc($factureComptantQuery)):
                  ?>
                  <tr>
                    <td><?= $cnt++; ?></td>
                    <td><?= htmlspecialchars($row['BillingId']); ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['CartDate'])); ?></td>
                    <td><?= htmlspecialchars($row['ItemCount']); ?></td>
                    <td><?= number_format($row['Total'], 2); ?> GNF</td>
                    <td>
                      <a href="facture-details.php?id=<?= urlencode($row['BillingId']); ?>&type=cart" class="btn btn-info btn-mini">
                        <i class="icon-eye-open"></i> Détails
                      </a>
                      <a href="factures.php?delete_id=<?= urlencode($row['BillingId']); ?>&type=cart&action=delete_invoice"
                         class="btn btn-danger btn-mini"
                         onclick="return confirm('⚠️ SUPPRESSION COMPLÈTE DE LA FACTURE\n\nCette action va supprimer:\n• Articles de la facture\n• Client associé\n• Paiements liés\n• Distributions\n• Retours effectués\n• Avances excédentaires\n\nLe stock sera restauré.\n\n✋ Cette action est IRRÉVERSIBLE!\n\nConfirmer?')">
                        <i class="icon-trash"></i> Supprimer
                      </a>
                    </td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ═══ ONGLET FACTURES À TERME ═══ -->
        <div id="tab-credit" class="tab-pane">
          <div class="widget-box">
            <div class="widget-title">
              <span class="icon"><i class="icon-th"></i></span>
              <h5>Liste des factures à terme</h5>
            </div>
            <div class="widget-content nopadding">
              <table class="table table-bordered data-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Numéro de facture</th>
                    <th>Date</th>
                    <th>Nombre d'articles</th>
                    <th>Total</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $factureCreditQuery = mysqli_query($con,
                    "SELECT c.BillingId, c.CartDate,
                            COUNT(c.ID) as ItemCount,
                            SUM(c.Price * c.ProductQty) as Total,
                            cust.CustomerName,
                            cust.Dues,
                            cm.AdvanceBalance,
                            adv.total_advance_used
                     FROM tblcreditcart c
                     LEFT JOIN tblcustomer cust ON cust.BillingNumber = c.BillingId
                     LEFT JOIN tblcustomer_master cm ON cm.id = cust.customer_master_id
                     LEFT JOIN (
                       SELECT RelatedInvoice, SUM(ABS(Amount)) as total_advance_used
                       FROM tbl_customer_advances
                       WHERE AdvanceType = 'usage' AND Status = 'active'
                       GROUP BY RelatedInvoice
                     ) adv ON adv.RelatedInvoice = c.BillingId
                     WHERE c.IsCheckOut = 1
                     GROUP BY c.BillingId, c.CartDate, cust.CustomerName, cust.Dues, cm.AdvanceBalance, adv.total_advance_used
                     ORDER BY c.CartDate DESC"
                  );
                  $cnt = 1;
                  while ($row = mysqli_fetch_assoc($factureCreditQuery)):
                    $duesClass   = ($row['Dues'] > 0) ? 'text-warning' : 'text-success';
                    $duesText    = ($row['Dues'] > 0) ? 'Impayé: ' . number_format($row['Dues'], 2) . ' GNF' : 'Soldé';
                    $advUsed     = floatval($row['total_advance_used']);
                    
                    $confirmMsg  = "⚠️ SUPPRESSION COMPLÈTE DE LA FACTURE\n\n"
                                 . "Cette action va supprimer:\n"
                                 . "• " . $row['ItemCount'] . " article(s)\n"
                                 . "• Client: " . addslashes($row['CustomerName']) . "\n"
                                 . "• Paiements et distributions\n"
                                 . "• Retours effectués\n"
                                 . "• Stock sera restauré";
                    if ($advUsed > 0) {
                      $confirmMsg .= "\n• Avance restituée: " . number_format($advUsed, 0, ',', '.') . " GNF";
                    }
                    $confirmMsg .= "\n\n✋ Cette action est IRRÉVERSIBLE!\n\nConfirmer?";
                  ?>
                  <tr>
                    <td><?= $cnt++; ?></td>
                    <td><?= htmlspecialchars($row['BillingId']); ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['CartDate'])); ?></td>
                    <td><?= htmlspecialchars($row['ItemCount']); ?></td>
                    <td>
                      <?= number_format($row['Total'], 2); ?> GNF
                      <br><small class="<?= $duesClass; ?>"><?= htmlspecialchars($duesText); ?></small>
                      <?php if ($row['CustomerName']): ?>
                        <br><small class="text-muted">Client: <?= htmlspecialchars($row['CustomerName']); ?></small>
                      <?php endif; ?>
                      <?php if ($advUsed > 0): ?>
                        <br><small class="text-info">
                          <i class="icon-arrow-left"></i> Avance utilisée: <?= number_format($advUsed, 0, ',', ' '); ?> GNF
                        </small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <a href="facture-details.php?id=<?= urlencode($row['BillingId']); ?>&type=credit" class="btn btn-info btn-mini">
                        <i class="icon-eye-open"></i> Détails
                      </a>
                      <a href="factures.php?delete_id=<?= urlencode($row['BillingId']); ?>&type=credit&action=delete_invoice"
                         class="btn btn-danger btn-mini"
                         onclick="return confirm(<?= htmlspecialchars(json_encode($confirmMsg)); ?>)">
                        <i class="icon-trash"></i> Supprimer
                      </a>
                    </td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ═══ ONGLET TRANSACTIONS DE CAISSE ═══ -->
        <div id="tab-transactions" class="tab-pane">
          <div class="widget-box">
            <div class="widget-title">
              <span class="icon"><i class="icon-th"></i></span>
              <h5>Liste des transactions de caisse</h5>
            </div>
            <div class="widget-content nopadding">
              <table class="table table-bordered data-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Solde après</th>
                    <th>Commentaires</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $transactionQuery = mysqli_query($con,
                    "SELECT ID, TransDate, TransType, Amount, BalanceAfter, Comments
                     FROM tblcashtransactions
                     ORDER BY TransDate DESC, ID DESC"
                  );
                  $cnt = 1;
                  while ($row = mysqli_fetch_assoc($transactionQuery)):
                    $ttype         = strtolower($row['TransType']);
                    $isCredit      = in_array($ttype, ['in','credit','deposit','dépôt']);
                    $typeClass     = $isCredit ? 'label label-success' : 'label label-important';
                    $amountClass   = $isCredit ? 'text-success' : 'text-error';
                  ?>
                  <tr>
                    <td><?= $cnt++; ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['TransDate'])); ?></td>
                    <td><span class="<?= $typeClass; ?>"><?= htmlspecialchars($row['TransType']); ?></span></td>
                    <td class="<?= $amountClass; ?>"><?= number_format($row['Amount'], 2); ?> GNF</td>
                    <td><strong><?= number_format($row['BalanceAfter'], 2); ?> GNF</strong></td>
                    <td><?= !empty($row['Comments']) ? htmlspecialchars($row['Comments']) : '<em class="text-muted">Aucun</em>'; ?></td>
                    <td>
                      <a href="factures.php?delete_transaction_id=<?= $row['ID']; ?>&action=delete_transaction"
                         class="btn btn-danger btn-mini"
                         onclick="return confirm('⚠️ SUPPRESSION DE TRANSACTION\n\nCette action va:\n• Supprimer la transaction\n• Recalculer tous les soldes suivants\n\nType: <?= addslashes($row['TransType']); ?>\nMontant: <?= number_format($row['Amount'], 2); ?> GNF\n\n✋ Cette action est IRRÉVERSIBLE!\n\nConfirmer?')">
                        <i class="icon-trash"></i> Supprimer
                      </a>
                    </td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div><!-- tab-content -->
    </div><!-- widget-box -->
  </div><!-- container-fluid -->
</div><!-- content -->

<?php include_once('includes/footer.php'); ?>

<script src="js/jquery.min.js"></script>
<script src="js/jquery.ui.custom.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.uniform.js"></script>
<script src="js/select2.min.js"></script>
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/matrix.js"></script>
<script src="js/matrix.tables.js"></script>
</body>
</html>