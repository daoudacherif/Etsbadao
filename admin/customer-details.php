<?php
session_start();
error_reporting(0);
include('includes/dbconnection.php');

// Check admin login
if (strlen($_SESSION['imsaid'] == 0)) {
    header('location:logout.php');
    exit;
}

// ==========================
// Configuration de la pagination
// ==========================
$recordsPerPage = 10; // Nombre d'enregistrements par page (modifiable)

// Gestion du nombre d'enregistrements par page personnalisé
if (isset($_GET['perPage']) && is_numeric($_GET['perPage'])) {
    $recordsPerPage = (int)$_GET['perPage'];
}

$currentPage = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($currentPage < 1) $currentPage = 1;

// ==========================
// Filtre de recherche
// ==========================
$searchTerm = '';
$whereClause = '';
if (isset($_GET['searchTerm']) && !empty($_GET['searchTerm'])) {
    $searchTerm = mysqli_real_escape_string($con, $_GET['searchTerm']);
    $whereClause = "WHERE (CustomerName LIKE '%$searchTerm%' OR MobileNumber LIKE '%$searchTerm%' OR BillingNumber LIKE '%$searchTerm%')";
}

// ==========================
// Calcul du nombre total d'enregistrements
// ==========================
$sqlCount = "SELECT COUNT(*) as total FROM tblcustomer $whereClause";
$resCount = mysqli_query($con, $sqlCount);
$rowCount = mysqli_fetch_assoc($resCount);
$totalRecords = (int)$rowCount['total'];
$totalPages = ceil($totalRecords / $recordsPerPage);

// Ajuster la page courante si elle dépasse le nombre total de pages
if ($currentPage > $totalPages && $totalPages > 0) {
    $currentPage = $totalPages;
}

// Calcul de l'offset
$offset = ($currentPage - 1) * $recordsPerPage;

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Gestion des Stocks | Détails Client</title>
    <?php include_once('includes/cs.php'); ?>
    <?php include_once('includes/responsive.php'); ?>
    
    <!-- jQuery UI CSS pour l'autocomplétion -->
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    
    <style>
        .status-paid { background-color:#dff0d8;color:#3c763d;padding:5px 10px;border-radius:3px;font-weight:bold; }
        .status-pending { background-color:#fcf8e3;color:#8a6d3b;padding:5px 10px;border-radius:3px;font-weight:bold; }
        .btn-action { margin-right:5px; }
        .customer-summary { background-color:#f9f9f9;border-radius:5px;padding:15px;margin-bottom:20px; }
        .summary-box { text-align:center;padding:15px;border-radius:5px;margin-bottom:15px; }
        .summary-box h4 { margin-top:0; }
        .summary-box h3 { margin:5px 0;font-size:24px; }
        .total-sales { background-color:#d9edf7; }
        .total-paid { background-color:#dff0d8; }
        .total-pending { background-color:#fcf8e3; }
        .search-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        /* Styles de pagination */
        .pagination-container {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .pagination-info {
            display: inline-block;
            margin-right: 20px;
            line-height: 30px;
            color: #666;
        }
        .pagination {
            display: inline-block;
            margin: 0;
            padding: 0;
        }
        .pagination li {
            display: inline;
            margin: 0 2px;
        }
        .pagination a, .pagination span {
            padding: 5px 12px;
            border: 1px solid #ddd;
            background: #fff;
            text-decoration: none;
            color: #333;
            border-radius: 3px;
            display: inline-block;
        }
        .pagination a:hover {
            background: #0088cc;
            color: #fff;
            border-color: #0088cc;
        }
        .pagination .active span {
            background: #0088cc;
            color: #fff;
            border-color: #0088cc;
        }
        .pagination .disabled a {
            color: #999;
            cursor: not-allowed;
            background: #f5f5f5;
        }
        .pagination .disabled a:hover {
            background: #f5f5f5;
            color: #999;
            border-color: #ddd;
        }
        .records-per-page {
            display: inline-block;
            margin-left: 20px;
        }
        .records-per-page select {
            padding: 5px 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        
        /* Styles pour l'autocomplétion */
        .ui-autocomplete {
            max-height: 300px;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1000 !important;
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            font-family: Arial, sans-serif;
        }
        .ui-autocomplete .ui-menu-item {
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            list-style: none;
        }
        .ui-autocomplete .ui-menu-item:last-child {
            border-bottom: none;
        }
        .ui-autocomplete .ui-menu-item div {
            padding: 8px 12px;
        }
        .ui-autocomplete .ui-menu-item:hover div,
        .ui-autocomplete .ui-state-focus {
            background-color: #f5f5f5;
        }
        .ui-helper-hidden-accessible {
            display: none;
        }
        #customerSearch {
            position: relative;
        }
    </style>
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
      <a href="customer-details.php" class="current">Détails Client</a>
    </div>
    <h1>Clients / Factures</h1>
  </div>

  <div class="container-fluid">
    <hr>
    
    <!-- Bandeau récap -->
    <div class="row-fluid">
        <div class="span12 customer-summary">
            <div class="row-fluid">
                <?php
                $sqlTotals = "SELECT 
                    COUNT(*) as totalCustomers,
                    COALESCE(SUM(FinalAmount),0) as totalSales,
                    COALESCE(SUM(Paid),0) as totalPaid,
                    COALESCE(SUM(Dues),0) as totalDues,
                    COUNT(CASE WHEN Dues = 0 THEN 1 END) as paidCustomers,
                    COUNT(CASE WHEN Dues > 0 THEN 1 END) as pendingCustomers
                FROM tblcustomer";
                $resTotals = mysqli_query($con, $sqlTotals);
                $rowTotals = $resTotals ? mysqli_fetch_assoc($resTotals) : [
                    'totalCustomers'=>0,'totalSales'=>0,'totalPaid'=>0,'totalDues'=>0,'paidCustomers'=>0,'pendingCustomers'=>0
                ];
                ?>
                <div class="span3">
                    <div class="summary-box total-sales">
                        <h4>Total Factures</h4>
                        <h3><?php echo number_format($rowTotals['totalSales'], 0, ',', ' '); ?></h3>
                        <p><?php echo (int)$rowTotals['totalCustomers']; ?> factures</p>
                    </div>
                </div>
                <div class="span3">
                    <div class="summary-box total-paid">
                        <h4>Montants Payés</h4>
                        <h3><?php echo number_format($rowTotals['totalPaid'], 0, ',', ' '); ?></h3>
                        <p><?php echo (int)$rowTotals['paidCustomers']; ?> factures soldées</p>
                    </div>
                </div>
                <div class="span3">
                    <div class="summary-box total-pending">
                        <h4>Montants Dus (Différence)</h4>
                        <h3><?php echo number_format($rowTotals['totalDues'], 0, ',', ' '); ?></h3>
                        <p><?php echo (int)$rowTotals['pendingCustomers']; ?> factures en attente</p>
                    </div>
                </div>
                <div class="span3">
                    <div class="summary-box">
                        <h4>Actions Rapides</h4>
                        <a href="payment-history.php" class="btn btn-info btn-block">
                            <i class="icon-time"></i> Historique des Paiements
                        </a>
                        <a href="daily-repport.php" class="btn btn-success btn-block" style="margin-top: 5px;">
                            <i class="icon-signal"></i> Rapport Financier
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Section de recherche avec autocomplétion -->
    <div class="search-section">
      <form method="get" action="customer-details.php" class="form-inline" id="searchForm">
        <div class="row-fluid">
          <div class="span8">
            <label>Rechercher une facture :</label>
            <input type="text" 
                   name="searchTerm" 
                   id="customerSearch"
                   placeholder="Tapez le nom, téléphone ou n° facture..." 
                   value="<?php echo htmlspecialchars($searchTerm); ?>" 
                   class="span12"
                   autocomplete="off" />
            <input type="hidden" id="selectedCustomerId" name="customerId" />
          </div>
          <div class="span2">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary span12">
              <i class="icon-search"></i> Rechercher
            </button>
          </div>
          <div class="span2">
            <label>&nbsp;</label>
            <a href="customer-details.php" class="btn btn-default span12">
              <i class="icon-refresh"></i> Réinitialiser
            </a>
          </div>
        </div>
      </form>
    </div>
    
    <!-- Liste des factures -->
    <div class="row-fluid">
      <div class="span12">
        <div class="widget-box">
          <div class="widget-title">
            <span class="icon"><i class="icon-th"></i></span>
            <h5>Liste des Factures
              <?php if($searchTerm): ?>
                <small class="text-muted">(Résultats pour "<?php echo htmlspecialchars($searchTerm); ?>")</small>
              <?php endif; ?>
              <small class="text-muted">
                - Affichage de <?php echo min($offset + 1, $totalRecords); ?> à <?php echo min($offset + $recordsPerPage, $totalRecords); ?> sur <?php echo $totalRecords; ?> factures
              </small>
            </h5>
          </div>
          <div class="widget-content nopadding">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th width="5%">N°</th>
                  <th width="10%">Facture #</th>
                  <th width="20%">Client</th>
                  <th width="10%">Date</th>
                  <th width="10%">Montant</th>
                  <th width="10%">Payé</th>
                  <th width="10%">Différence</th>
                  <th width="10%">Statut</th>
                  <th width="15%">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                // Variables pour accumuler les totaux de la page courante
                $totalPaidFiltered = 0;
                $totalDiffFiltered = 0;

                // Requête avec pagination
                $sql = "SELECT * FROM tblcustomer $whereClause ORDER BY ID DESC LIMIT $recordsPerPage OFFSET $offset";
                $ret = mysqli_query($con, $sql);
                $cnt = $offset + 1; // Numérotation continue
                
                if (mysqli_num_rows($ret) > 0) {
                    while ($row = mysqli_fetch_array($ret)) {
                        $paid = floatval($row['Paid']);
                        $amount = floatval($row['FinalAmount']);
                        $diff = floatval($row['Dues']);
                        
                        // Accumuler dans les variables
                        $totalPaidFiltered += $paid;
                        $totalDiffFiltered += $diff;
                ?>
                    <tr>
                      <td><?php echo $cnt; ?></td>
                      <td><?php echo htmlspecialchars($row['BillingNumber']); ?></td>
                      <td>
                        <strong><?php echo htmlspecialchars($row['CustomerName']); ?></strong>
                        <?php if(!empty($row['MobileNumber'])) { ?>
                            <br><small><?php echo htmlspecialchars($row['MobileNumber']); ?></small>
                        <?php } ?>
                      </td>
                      <td><?php echo date('d/m/Y', strtotime($row['BillingDate'])); ?></td>
                      <td><?php echo number_format($amount, 0, ',', ' '); ?></td>
                      <td><?php echo number_format($paid, 0, ',', ' '); ?></td>
                      <td><?php echo number_format($diff, 0, ',', ' '); ?></td>
                      <td>
                        <?php if ($diff <= 0) { ?>
                            <span class="status-paid">Soldé</span>
                        <?php } else { ?>
                            <span class="status-pending">En attente</span>
                        <?php } ?>
                      </td>
                      <td>
                        <a href="make-payment.php?id=<?php echo (int)$row['ID']; ?>" class="btn btn-info btn-mini btn-action" title="Effectuer un paiement">
                            <i class="icon-money"></i>
                        </a>
                        <a href="view-customer.php?id=<?php echo (int)$row['ID']; ?>" class="btn btn-success btn-mini btn-action" title="Voir les détails">
                            <i class="icon-eye-open"></i>
                        </a>
                        <a href="payment-history.php?cid=<?php echo (int)$row['ID']; ?>" class="btn btn-primary btn-mini btn-action" title="Historique des paiements">
                            <i class="icon-time"></i>
                        </a>
                      </td>
                    </tr>
                <?php
                        $cnt++;
                    } // end while
                } else {
                ?>
                    <tr>
                      <td colspan="9" class="text-center">
                        <em>Aucune facture trouvée<?php if($searchTerm): ?> pour "<?php echo htmlspecialchars($searchTerm); ?>"<?php endif; ?>.</em>
                      </td>
                    </tr>
                <?php
                }
                ?>
              </tbody>
              <tfoot>
                <tr style="font-weight:bold;background-color:#f5f5f5;">
                  <th colspan="5" style="text-align:right;">
                    Totaux de cette page:
                  </th>
                  <th><?php echo number_format($totalPaidFiltered, 0, ',', ' '); ?></th>
                  <th><?php echo number_format($totalDiffFiltered, 0, ',', ' '); ?></th>
                  <th colspan="2"></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
        
        <!-- Section de pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination-container">
          <div class="pagination-info">
            Page <?php echo $currentPage; ?> sur <?php echo $totalPages; ?>
          </div>
          
          <ul class="pagination">
            <!-- Bouton Première page -->
            <li class="<?php echo ($currentPage == 1) ? 'disabled' : ''; ?>">
              <a href="<?php echo ($currentPage == 1) ? '#' : '?page=1' . ($searchTerm ? '&searchTerm=' . urlencode($searchTerm) : '') . (isset($_GET['perPage']) ? '&perPage=' . (int)$_GET['perPage'] : ''); ?>">
                &laquo;&laquo;
              </a>
            </li>
            
            <!-- Bouton Précédent -->
            <li class="<?php echo ($currentPage == 1) ? 'disabled' : ''; ?>">
              <a href="<?php echo ($currentPage == 1) ? '#' : '?page=' . ($currentPage - 1) . ($searchTerm ? '&searchTerm=' . urlencode($searchTerm) : '') . (isset($_GET['perPage']) ? '&perPage=' . (int)$_GET['perPage'] : ''); ?>">
                &laquo; Précédent
              </a>
            </li>
            
            <?php
            // Logique d'affichage des numéros de page
            $range = 2; // Nombre de pages à afficher de chaque côté de la page courante
            $startPage = max(1, $currentPage - $range);
            $endPage = min($totalPages, $currentPage + $range);
            
            // Afficher "..." au début si nécessaire
            if ($startPage > 1) {
                echo '<li><a href="?page=1' . ($searchTerm ? '&searchTerm=' . urlencode($searchTerm) : '') . (isset($_GET['perPage']) ? '&perPage=' . (int)$_GET['perPage'] : '') . '">1</a></li>';
                if ($startPage > 2) {
                    echo '<li class="disabled"><span>...</span></li>';
                }
            }
            
            // Afficher les numéros de page
            for ($i = $startPage; $i <= $endPage; $i++) {
                if ($i == $currentPage) {
                    echo '<li class="active"><span>' . $i . '</span></li>';
                } else {
                    echo '<li><a href="?page=' . $i . ($searchTerm ? '&searchTerm=' . urlencode($searchTerm) : '') . (isset($_GET['perPage']) ? '&perPage=' . (int)$_GET['perPage'] : '') . '">' . $i . '</a></li>';
                }
            }
            
            // Afficher "..." à la fin si nécessaire
            if ($endPage < $totalPages) {
                if ($endPage < $totalPages - 1) {
                    echo '<li class="disabled"><span>...</span></li>';
                }
                echo '<li><a href="?page=' . $totalPages . ($searchTerm ? '&searchTerm=' . urlencode($searchTerm) : '') . (isset($_GET['perPage']) ? '&perPage=' . (int)$_GET['perPage'] : '') . '">' . $totalPages . '</a></li>';
            }
            ?>
            
            <!-- Bouton Suivant -->
            <li class="<?php echo ($currentPage == $totalPages) ? 'disabled' : ''; ?>">
              <a href="<?php echo ($currentPage == $totalPages) ? '#' : '?page=' . ($currentPage + 1) . ($searchTerm ? '&searchTerm=' . urlencode($searchTerm) : '') . (isset($_GET['perPage']) ? '&perPage=' . (int)$_GET['perPage'] : ''); ?>">
                Suivant &raquo;
              </a>
            </li>
            
            <!-- Bouton Dernière page -->
            <li class="<?php echo ($currentPage == $totalPages) ? 'disabled' : ''; ?>">
              <a href="<?php echo ($currentPage == $totalPages) ? '#' : '?page=' . $totalPages . ($searchTerm ? '&searchTerm=' . urlencode($searchTerm) : '') . (isset($_GET['perPage']) ? '&perPage=' . (int)$_GET['perPage'] : ''); ?>">
                &raquo;&raquo;
              </a>
            </li>
          </ul>
          
          <!-- Sélecteur du nombre d'enregistrements par page -->
          <div class="records-per-page">
            <form method="get" action="" style="display:inline;">
              <?php if($searchTerm): ?>
                <input type="hidden" name="searchTerm" value="<?php echo htmlspecialchars($searchTerm); ?>" />
              <?php endif; ?>
              <label style="display:inline;">
                Afficher 
                <select name="perPage" onchange="this.form.submit()">
                  <option value="10" <?php echo ($recordsPerPage == 10) ? 'selected' : ''; ?>>10</option>
                  <option value="25" <?php echo ($recordsPerPage == 25) ? 'selected' : ''; ?>>25</option>
                  <option value="50" <?php echo ($recordsPerPage == 50) ? 'selected' : ''; ?>>50</option>
                  <option value="100" <?php echo ($recordsPerPage == 100) ? 'selected' : ''; ?>>100</option>
                </select>
                par page
              </label>
            </form>
          </div>
        </div>
        <?php endif; ?>
        
      </div>
    </div>
  </div>
</div>

<?php include_once('includes/footer.php'); ?>

<script src="js/jquery.min.js"></script>
<script src="js/jquery.ui.custom.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.uniform.js"></script>
<script src="js/select2.min.js"></script>
<script src="js/matrix.js"></script>

<!-- jQuery UI JS pour l'autocomplétion -->
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>

<script>
$(document).ready(function() {
    // ===================================
    // AUTOCOMPLÉTION POUR LA RECHERCHE
    // ===================================
    $("#customerSearch").autocomplete({
        source: function(request, response) {
            $.ajax({
                url: "search-customer-ajax.php",
                dataType: "json",
                data: {
                    term: request.term
                },
                success: function(data) {
                    if (data.length === 0) {
                        response([{
                            label: 'Aucun résultat trouvé',
                            value: '',
                            disabled: true
                        }]);
                    } else {
                        response(data);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("Erreur AJAX:", error);
                    response([]);
                }
            });
        },
        minLength: 2, // Commence à chercher après 2 caractères
        delay: 300, // Délai de 300ms avant la recherche
        select: function(event, ui) {
            if (ui.item.disabled) {
                return false;
            }
            
            // Quand un client est sélectionné
            $("#customerSearch").val(ui.item.value);
            $("#selectedCustomerId").val(ui.item.id);
            
            // Soumettre automatiquement le formulaire
            $("#searchForm").submit();
            
            return false;
        },
        focus: function(event, ui) {
            if (ui.item.disabled) {
                return false;
            }
            $("#customerSearch").val(ui.item.value);
            return false;
        }
    }).autocomplete("instance")._renderItem = function(ul, item) {
        // Personnalisation de l'affichage des suggestions
        if (item.disabled) {
            return $("<li class='ui-state-disabled'>")
                .append("<div style='padding: 8px; text-align: center; color: #999;'>" + item.label + "</div>")
                .appendTo(ul);
        }
        
        return $("<li>")
            .append("<div style='padding: 8px;'>" +
                    "<strong style='color: #333; font-size: 14px;'>" + item.value + "</strong><br>" +
                    "<small style='color: #666;'>" + 
                    "<i class='icon-phone'></i> " + item.mobileNumber + " | " +
                    "<i class='icon-file'></i> " + item.billingNumber + 
                    "</small></div>")
            .appendTo(ul);
    };
    
    // Message d'aide au survol
    $("#customerSearch").on('focus', function() {
        if ($(this).val() === '') {
            $(this).attr('placeholder', 'Tapez au moins 2 caractères...');
        }
    }).on('blur', function() {
        $(this).attr('placeholder', 'Tapez le nom, téléphone ou n° facture...');
    });
});
</script>
</body>
</html>