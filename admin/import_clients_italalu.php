<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(300); // 5 minutes max

include('includes/dbconnection.php');

// Vérification admin
if (empty($_SESSION['imsaid'])) {
    die("Accès refusé. Veuillez vous connecter.");
}
$currentAdminID = intval($_SESSION['imsaid']);

// =====================================================
// CONFIGURATION
// =====================================================
$genericProductId = 1;          // ID du produit "Dette antérieure" - AJUSTEZ SELON VOTRE BDD
$importDate = '2025-10-01';     // Date de référence du PDF
$defaultEcheance = 30;          // Échéance par défaut (30 jours)

// =====================================================
// DONNÉES CLIENTS (302 lignes du PDF)
// =====================================================
$clients = [
    ['Bakayoko', '', 0, 0, 0, 'C'],
    ['Abdallah Diallo', '622138762', 0, 0, 0, 'C'],
    ['Abdoul Kissosso', '620883000', 0, 0, 0, 'C'],
    ['Abdoul Gadhiry pita', '624853334', 3017000, 3017000, 0, 'C'],
    ['Abdoulaye Coyah', '622091754', 173455000, 165725000, 7730000, 'D'],
    ['Abdoulaye T8', '622747969', 0, 0, 0, 'C'],
    ['Abdoulaye Tely', '628397291', 0, 0, 0, 'C'],
    ['Abdourahmane balde', '628056700', 960945000, 753415000, 207530000, 'D'],
    ['Abdourahmane Bambeto', '624390000', 117252000, 61935000, 55317000, 'D'],
    ['Abdourahmane Bawa', '627879100', 85525000, 85525000, 0, 'C'],
    ['Abdourahmane Diallo', '622662900', 0, 0, 0, 'C'],
    ['Abdourahmane Focidé', '628056700', 115636000, 115636000, 0, 'C'],
    ['Abdourahmane sow', '621032724', 600000, 0, 600000, 'D'],
    ['Ablaye Ital', '', 9405000, 7600000, 1805000, 'D'],
    ['Adama diallo', '624973378', 4000000, 4000000, 0, 'C'],
    ['Adama Tanou', '623487768', 19775000, 19775000, 0, 'C'],
    ['Aladji Bailo Baya', '623341614', 42800000, 27080000, 15720000, 'D'],
    ['Aladji moustapha bah DEP', '626180000', 1508945000, 1588945000, -80000000, 'C'],
    ['Albert', '628150875', 0, 0, 0, 'C'],
    ['Alhassane', '628435645', 15780000, 15780000, 0, 'C'],
    ['Alhassane Djouldé Bah', '621676200', 6435000, 3200000, 3235000, 'D'],
    ['Alimou Baldé', '628243577', 17550000, 17550000, 0, 'C'],
    ['Alinox', '628447791', 39140000, 27130000, 12010000, 'D'],
    ['Aliou bah kipé DEP', '', 126000000, 0, 126000000, 'D'],
    ['Aliou Diallo Kolier', '623211789', 60445000, 61000000, -555000, 'C'],
    ['Aliou Focidai', '623400227', 4500000, 4500000, 0, 'C'],
    ['Aliou Gaoual', '', 0, 0, 0, 'C'],
    ['Aliou Kagbelin', '628587894', 0, 0, 0, 'C'],
    ['Aliou Sangare', '628210505', 1649773500, 1529898500, 119875000, 'D'],
    ['Aliou Yokho', '', 0, 0, 0, 'C'],
    ['Alminium Dionfo', '621367479', 277930000, 275930000, 2000000, 'D'],
    ['Alpha bountouraya', '623199466', 17750000, 17750000, 0, 'C'],
    ['Alpha Abdoulaye Baldé', '622915224', 24000000, 24600000, -600000, 'C'],
    ['Alpha Amadou', '620718963', 88441500, 88441500, 0, 'C'],
    ['Alpha Amadou Baldé', '628038250', 137145000, 137145000, 0, 'C'],
    ['Alpha Amadou Cité', '', 0, 0, 0, 'C'],
    ['Alpha Amadou Diallo Labé', '622450000', 715000, 715000, 0, 'C'],
    ['Alpha amadou lambadji DEP', '', 115218500, 55000000, 60218500, 'D'],
    ['Alpha bintouraya', '623199466', 0, 0, 0, 'C'],
    ['Alpha Hamdallaye Coza', '', 230000, 230000, 0, 'C'],
    ['Alpha oumar barry', '628571690', 0, 0, 0, 'C'],
    ['Alpha Oumar Keitaya', '621220890', 231885000, 222885000, 9000000, 'D'],
    ['Alpha Sonfonia', '', 0, 700000, -700000, 'C'],
    ['Alphadjo Transitere', '', 117890000, 113870000, 4020000, 'D'],
    ['Alphons', '624762685', 0, 0, 0, 'C'],
    ['Alseny Bah', '627265708', 16480000, 11100000, 5380000, 'D'],
    ['Alseny sangaredji', '624096073', 52400000, 52400000, 0, 'C'],
    ['Alsseny kanté', '625078032', 0, 0, 0, 'C'],
    ['Alu-MEFA', '628103689', 3335000, 0, 3335000, 'D'],
    ['Amadou Barry', '622956214', 4750000, 5200000, -450000, 'C'],
    ['Amadou Djoulde Barry', '621971000', 12400000, 12400000, 0, 'C'],
    ['Amadou farmacie', '621163870', 71330000, 69540000, 1790000, 'D'],
    ['Amadou oury', '622179404', 137949000, 137949000, 0, 'C'],
    ['Amadou Oury', '628275386', 5340000, 5340000, 0, 'C'],
    ['Amadou Oury Balde', '622061380', 150320000, 144110000, 6210000, 'D'],
    ['Amadou saikou', '628833337', 3870000, 0, 3870000, 'D'],
    ['Ambassadeur', '', 10340000, 10340000, 0, 'C'],
    ['Amiatop', '628725550', 557010000, 557010000, 0, 'C'],
    ['Ammara T7', '', 0, 0, 0, 'C'],
    ['Amoss', '664584943', 0, 0, 0, 'C'],
    ['Arabiou', '628229723', 126855000, 126855000, 0, 'C'],
    ['Aziz kagbelen', '628970253', 96020000, 96020000, 0, 'C'],
    ['Aziz T5', '622300509', 147090000, 145850000, 1240000, 'D'],
    ['Bachir Timbi', '625360173', 1339172000, 1349302000, -10130000, 'C'],
    ['Badamassiou', '660062111', 57490000, 57490000, 0, 'C'],
    ['Bah Mamadou Diao', '628539086', 30500000, 30500000, 0, 'C'],
    ['Bailo bah', '620282358', 131200000, 111900000, 19300000, 'D'],
    ['Bailo Sow', '621226806', 17240000, 17240000, 0, 'C'],
    ['Bakayoko', '669202355', 88595000, 79510000, 9085000, 'D'],
    ['Balde Adama', '628311170', 245808000, 245808000, 0, 'C'],
    ['Baldé Fataco', '622215576', 33500000, 82020000, -48520000, 'C'],
    ['Baldé T8', '628001223', 1946941000, 1890100000, 56841000, 'D'],
    ['Baldé Yattayah', '620984683', 9450000, 9450000, 0, 'C'],
    ['Bangaly', '', 0, 0, 0, 'C'],
    ['Bano', '628217467', 127280000, 122575000, 4705000, 'D'],
    ['Bappa Ousmane', '628038224', 146750000, 146750000, 0, 'C'],
    ['Barry Boubacar', '622477472', 1120000, 1120000, 0, 'C'],
    ['Barry kobaya', '622745406', 143480000, 143480000, 0, 'C'],
    ['Bella', '622695535', 88415000, 86480000, 1935000, 'D'],
    ['Bemba Kindia', '623267444', 1375117000, 1342337000, 32780000, 'D'],
    ['Berete', '622101240', 0, 0, 0, 'C'],
    ['Bhoye cosa', '622554054', 202724000, 127994000, 74730000, 'D'],
    ['Big-Decor', '', 0, 1000000, -1000000, 'C'],
    ['Billo Kantin', '621153925', 27880000, 27880000, 0, 'C'],
    ['Blaise', '', 10555000, 10555000, 0, 'C'],
    ['Blaise N\'zerekoré', '628849661', 0, 10965000, -10965000, 'C'],
    ['Blaise2', '623142298', 172248000, 172248000, 0, 'C'],
    ['Blde Mamadou Sidy Labe Dep', '621000000', 103840000, 103840000, 0, 'C'],
    ['Bobo Dixinn', '', 91113000, 90758000, 355000, 'D'],
    ['Boubacar bah', '622080909', 0, 0, 0, 'C'],
    ['Boubacar Barry', '622117952', 21940000, 22000000, -60000, 'C'],
    ['Boubacar Focidé', '626443400', 86650000, 101860000, -15210000, 'C'],
    ['Boubacar hamdallaye', '622477400', 32900000, 33000000, -100000, 'C'],
    ['Boubacar kagbelen', '622000000', 1840000, 1840000, 0, 'C'],
    ['Boubacar Keitaya', '622220285', 344310000, 344310000, 0, 'C'],
    ['Camus Doré T7', '622016275', 3260000, 1135000, 2125000, 'D'],
    ['Cellou cobaya', '628127174', 135035000, 119170000, 15865000, 'D'],
    ['Cherif', '622148483', 0, 0, 0, 'C'],
    ['Cherif Sangaredji', '620048693', 921087500, 921087500, 0, 'C'],
    ['Chinois T8', '', 0, 0, 0, 'C'],
    ['Cissé Kindia', '623647093', 1935280000, 1888530000, 46750000, 'D'],
    ['Coleah safayou DEP', '', 165200000, 32925000, 132275000, 'D'],
    ['Colonel Keita Fadensen', '622292000', 24800000, 24800000, 0, 'C'],
    ['Condé', '628250668', 19105000, 19235000, -130000, 'C'],
    ['Diaby touba', '627021414', 38630000, 38630000, 0, 'C'],
    ['Diallo et frere', '628915392', 160500000, 160500000, 0, 'C'],
    ['Diallo et frere DEP', '', 446960000, 444960000, 2000000, 'D'],
    ['Diallo ibrahima sory', '621171790', 37430000, 35000000, 2430000, 'D'],
    ['Diop', '', 0, 0, 0, 'C'],
    ['Diop Kobaya', '620226045', 0, 5000, -5000, 'C'],
    ['Directeur general douane colonel', '', 40000000, 40000000, 0, 'C'],
    ['Djibi', '622157492', 14414000, 14414000, 0, 'C'],
    ['Djouma', '622974051', 39970000, 47100000, -7130000, 'C'],
    ['Djouma kindia', '620700386', 93916000, 79870000, 14046000, 'D'],
    ['DMD-Imogerie', '610059897', 7525000, 7525000, 0, 'C'],
    ['Docteur garaya DEP', '', 625250000, 620900000, 4350000, 'D'],
    ['Doré T6', '622266114', 12200000, 10200000, 2000000, 'D'],
    ['Dore Kissosso', '628522013', 0, 0, 0, 'C'],
    ['Doumbouya', '622419145', 12250000, 12250000, 0, 'C'],
    ['ECOMEB', '622463326', 49304000, 29705000, 19599000, 'D'],
    ['Elby', '621701391', 0, 0, 0, 'C'],
    ['Elh Abdourahmane galerie', '', 204102000, 204102000, 0, 'C'],
    ['Elh Aliou Kasonyah', '621171710', 264600000, 235500000, 29100000, 'D'],
    ['Elh Amadou Bailo Bah Telemele', '620000000', 191970000, 0, 191970000, 'D'],
    ['Elh Boubacar Diallo', '622214603', 34250000, 22600000, 11650000, 'D'],
    ['Elh Marouf bah', '', 46620000, 46620000, 0, 'C'],
    ['Elh Moustapha', '626189893', 69350000, 69350000, 0, 'C'],
    ['Elh Ousmane', '628201380', 864228000, 875268000, -11040000, 'C'],
    ['Elh.Alpha Amadou Bah', '620222200', 77600000, 77600000, 0, 'C'],
    ['Elh.Alpha en ville', '622236791', 13600000, 13600000, 0, 'C'],
    ['Elh.Baillo', '620282358', 79200000, 79200000, 0, 'C'],
    ['Elh.Boubacar Dixinn', '', 0, 0, 0, 'C'],
    ['Elh.Dem', '', 215950000, 111950000, 104000000, 'D'],
    ['Elh.Guissé Dixinn', '', 0, 0, 0, 'C'],
    ['Elh.Lamine', '622463528', 42925000, 42925000, 0, 'C'],
    ['Elh.Madiou Labé', '664291457', 0, 0, 0, 'C'],
    ['Elh.Samir', '622401818', 36010000, 23400000, 12610000, 'D'],
    ['Elh.Sory Konkasseur', '', 0, 342000, -342000, 'C'],
    ['elhadj amdou sangoyah', '622292700', 7560000, 7560000, 0, 'C'],
    ['Elhadj kabou DEP', '', 53635000, 18400000, 35235000, 'D'],
    ['Elhadj Mamadou 2 Bah', '628345600', 0, 0, 0, 'C'],
    ['Elhadje Balde', '', 48520000, 0, 48520000, 'D'],
    ['Elhj Baillo baya', '623341614', 60410000, 56300000, 4110000, 'D'],
    ['Elhj Oumar Ital Alu Dixmn', '628080000', 42955000, 36940000, 6015000, 'D'],
    ['EPI BTP Diallo Amadou', '620424000', 112800000, 112800000, 0, 'C'],
    ['ETS Alu -Bodje De Guinee', '627100000', 169910000, 169910000, 0, 'C'],
    ['ETS Dmot DEP', '623171742', 273000000, 273000000, 0, 'C'],
    ['ETS TMS', '627550767', 672700000, 740000000, -67300000, 'C'],
    ['Falilou', '628126092', 0, 0, 0, 'C'],
    ['Felix', '622644867', 25270000, 24370000, 900000, 'D'],
    ['Fossidel DEP', '', 850050000, 745000000, 105050000, 'D'],
    ['Fouda', '622300509', 0, 0, 0, 'C'],
    ['Fougnouya-Alu', '620491616', 87805000, 87625000, 180000, 'D'],
    ['G.T.Z', '628345672', 0, 0, 0, 'C'],
    ['Galo Keitaya', '620662011', 92022500, 83617500, 8405000, 'D'],
    ['George', '', 0, 0, 0, 'C'],
    ['Haba', '', 0, 441000, -441000, 'C'],
    ['haba kokoly', '623799260', 266687000, 258317000, 8370000, 'D'],
    ['Hadja Adama Fofana', '628637280', 47400000, 47400000, 0, 'C'],
    ['Hadja aissatou bah', '622057014', 15545000, 15545000, 0, 'C'],
    ['Hadja Aissatou Samatara Dixinn', '', 0, 0, 0, 'C'],
    ['Hadja Binta Diallo Mamadou diall', '', 35340000, 35340000, 0, 'C'],
    ['Hady Lambanyi', '622370842', 949872000, 932387000, 17485000, 'D'],
    ['Hady T8', '628102311', 0, 0, 0, 'C'],
    ['Hafisiou', '626779454', 7665000, 7000000, 665000, 'D'],
    ['Hamidou Kountia', '628989553', 0, 0, 0, 'C'],
    ['Hassane', '620616691', 249181000, 183766000, 65415000, 'D'],
    ['Ibrahim bafana', '628175180', 50030000, 41340000, 8690000, 'D'],
    ['Ibrahim Bah Pita', '627829088', 19480000, 19520000, -40000, 'C'],
    ['Ibrahim Bailobaya', '625410493', 635910000, 601760000, 34150000, 'D'],
    ['Ibrahim Bano2', '622343460', 64255000, 64255000, 0, 'C'],
    ['Ibrahim Diallo', '621347954', 7700000, 7700000, 0, 'C'],
    ['Ibrahim Heriko', '621492930', 24700000, 24700000, 0, 'C'],
    ['Ibrahim pita', '622440110', 9319000, 0, 9319000, 'D'],
    ['Ibrahim Sory Barry', '628771877', 74190000, 74190000, 0, 'C'],
    ['Ibrahim Sory Kaba', '629161654', 938965000, 932410000, 6555000, 'D'],
    ['Ibrahim Sory Sow', '622203255', 124435000, 122610000, 1825000, 'D'],
    ['Ibrahima Baldé T8', '622574129', 634195000, 634195000, 0, 'C'],
    ['Ibrahima enta', '621289424', 5500000, 5500000, 0, 'C'],
    ['Ibrahima Kaporo', '628240101', 128920000, 100645000, 28275000, 'D'],
    ['Ibrahima Sory Barry', '', 6500000, 6500000, 0, 'C'],
    ['Ibrahima sory barry dixinn', '628340000', 0, 0, 0, 'C'],
    ['Ibrahima Sory Kankan', '629161600', 100850000, 100850000, 0, 'C'],
    ['Ibrahima télémélé', '620250188', 83759000, 83639000, 120000, 'D'],
    ['Idrissa balde sangaredji', '620591000', 59023000, 0, 59023000, 'D'],
    ['Ignace', '620545879', 23180000, 23100000, 80000, 'D'],
    ['Ismael T6', '622369898', 124430000, 124430000, 0, 'C'],
    ['Issagha Diallo', '621164396', 0, 0, 0, 'C'],
    ['Ital-Alu Dixinn', '', 5947847000, 5545427235, 402419765, 'D'],
    ['Junior T6', '628885741', 0, 0, 0, 'C'],
    ['K.M.C.O', '622473860', 32000000, 32000000, 0, 'C'],
    ['Kabou', '', 0, 0, 0, 'C'],
    ['Kakoly', '627501171', 900000, 1020000, -120000, 'C'],
    ['Karamo', '624091987', 325000, 325000, 0, 'C'],
    ['Kevin Loua', '622016216', 4360000, 4360000, 0, 'C'],
    ['KMCO DEP', '', 941940000, 941940000, 0, 'C'],
    ['Koly', '', 0, 230000, -230000, 'C'],
    ['Kourouma', '623164800', 0, 0, 0, 'C'],
    ['Lamarana sangaredji', '621065110', 596357000, 612497000, -16140000, 'C'],
    ['Lamarana Sow', '', 31940000, 27650000, 4290000, 'D'],
    ['Lamine N\'Diaye', '622494727', 1990000, 1990000, 0, 'C'],
    ['Lamine Senegalais', '629826579', 64000000, 64000000, 0, 'C'],
    ['Loora Multi-Industries', '622043200', 67150000, 67150000, 0, 'C'],
    ['LOORA-MULTI-INDUSTRIE DEP', '', 44000000, 44000000, 0, 'C'],
    ['Mack', '623099507', 248970000, 202670000, 46300000, 'D'],
    ['Mackiou sall', '622015815', 25500000, 25500000, 0, 'C'],
    ['Madame Bah', '622529992', 35810000, 35810000, 0, 'C'],
    ['Madame bah douane', '622666100', 6259000, 0, 6259000, 'D'],
    ['Madame Barry', '622384200', 0, 71350000, -71350000, 'C'],
    ['Madame Diallo M-A-A-B', '623122000', 87095000, 85235000, 1860000, 'D'],
    ['Madame Kaba', '628512486', 38000000, 38000000, 0, 'C'],
    ['Mahmoud coza', '624491855', 12040000, 12040000, 0, 'C'],
    ['Makiou fossidel DEP', '', 1444169000, 1434044000, 10125000, 'D'],
    ['Makiou madina DEP', '', 87500000, 0, 87500000, 'D'],
    ['Makiou Sall DEP', '', 157500000, 152170000, 5330000, 'D'],
    ['Mamadjan labé', '623855511', 514084000, 504289000, 9795000, 'D'],
    ['Mamadjan Sanoyah', '', 37065000, 35635000, 1430000, 'D'],
    ['Mamadou Alimou balde', '628243000', 11960000, 11960000, 0, 'C'],
    ['Mamadou Aliou Sow', '629376520', 10915000, 9000000, 1915000, 'D'],
    ['Mamadou Alpha', '625483989', 52800000, 52500000, 300000, 'D'],
    ['Mamadou Alpha', '628423243', 14630000, 14630000, 0, 'C'],
    ['Mamadou barry DEP', '', 56000000, 0, 56000000, 'D'],
    ['Mamadou Bhoye', '628273758', 0, 0, 0, 'C'],
    ['Mamadou Ciré Bah', '628022903', 0, 0, 0, 'C'],
    ['Mamadou Dadhi', '620382953', 0, 0, 0, 'C'],
    ['Mamadou Dixinn', '', 0, 0, 0, 'C'],
    ['Mamadou Dixinn', '628345672', 3586284026, 1869193026, 1717091000, 'D'],
    ['Mamadou djibril Diallo', '628291400', 385000000, 374180000, 10820000, 'D'],
    ['Mamadou Enco5', '623856382', 60070000, 64230000, -4160000, 'C'],
    ['Mamadou Kenda', '621958432', 16025000, 16025000, 0, 'C'],
    ['Mamadou lamarana', '', 0, 0, 0, 'C'],
    ['Mamadou lamarana', '625551473', 240520000, 168850000, 71670000, 'D'],
    ['Mamadou Lamarana Sy', '627516000', 0, 105000000, -105000000, 'C'],
    ['Mamadou Moussa Timbi', '624060000', 366479000, 280039000, 86440000, 'D'],
    ['Mamadou Oury', '621401466', 35472000, 35472000, 0, 'C'],
    ['Mamadou Pathé Sow', '622111800', 0, 0, 0, 'C'],
    ['Mamadou saidou Balde', '622444000', 8300000, 8300000, 0, 'C'],
    ['Mamadou Saidou Diallo Labe Dep', '', 311088000, 318000000, -6912000, 'C'],
    ['Mamadou Saidou Kouly', '622090000', 207245000, 206905000, 340000, 'D'],
    ['Mamadou Saliou Baldé', '628362600', 40985000, 50120000, -9135000, 'C'],
    ['Mamadou Saliou Konkasseur Dixi', '', 0, 0, 0, 'C'],
    ['Mamadou Samba Labé', '622534000', 89654000, 83784000, 5870000, 'D'],
    ['Mamadou sow Focidé', '622441400', 0, 0, 0, 'C'],
    ['Mamoudou', '', 1000000, 800000, 200000, 'D'],
    ['Mamoudou balde', '620971158', 26280000, 26280000, 0, 'C'],
    ['Mamoudou Marah', '622460588', 60730000, 54750000, 5980000, 'D'],
    ['Manquant pour le mois', '', 8032500, 8032500, 0, 'C'],
    ['Marcel bamba', '626817320', 35390000, 35040000, 350000, 'D'],
    ['Marouf', '622495525', 36629000, 0, 36629000, 'D'],
    ['Metalux', '620226045', 0, 0, 0, 'C'],
    ['MGP Sarl', '621230456', 25990000, 26890000, -900000, 'C'],
    ['Mm Djenabou Souaré Dixinn', '', 0, 0, 0, 'C'],
    ['Mm Françoise N\'niagassa', '628340000', 0, 0, 0, 'C'],
    ['Mohamed Coza', '622981326', 164775000, 129600000, 35175000, 'D'],
    ['Mohamed Enta', '622275883', 975000, 975000, 0, 'C'],
    ['Mohamed Sidy', '', 0, 0, 0, 'C'],
    ['Moris', '621838768', 0, 0, 0, 'C'],
    ['Mouctar Sow', '629098763', 0, 0, 0, 'C'],
    ['Mouminy', '620666181', 1120000, 1120000, 0, 'C'],
    ['Mountagha Hamdallaye', '', 13672500, 13672500, 0, 'C'],
    ['Moussa Bafana', '628338018', 5465000, 5465000, 0, 'C'],
    ['Moustapha', '626437647', 0, 0, 0, 'C'],
    ['Moustapha Baldé', '627225417', 25261000, 25261000, 0, 'C'],
    ['Moustapha Gueye', '628156451', 155000000, 155000000, 0, 'C'],
    ['Mr Abdoul Aziz Nongo', '628116500', 19225000, 19225000, 0, 'C'],
    ['Mr Abdoulaye diallo tombolia', '622000000', 313387500, 296722500, 16665000, 'D'],
    ['Mr Abdoulaye T7', '621874107', 30890000, 30890000, 0, 'C'],
    ['Mr Abdourahime T6', '623092901', 30000000, 20000000, 10000000, 'D'],
    ['Mr Abdourahmane Coza', '624399000', 109561000, 96310000, 13251000, 'D'],
    ['Mr Abou Solo', '623968750', 1315000, 0, 1315000, 'D'],
    ['Mr Aboubacar Sow', '629367146', 262645000, 194330000, 68315000, 'D'],
    ['Mr Aboubacar Sylla', '622268381', 17645000, 0, 17645000, 'D'],
    ['Mr Alimou Kourouma', '628491310', 78050000, 57800000, 20250000, 'D'],
    ['Mr Aliou Bah', '620414519', 23600000, 23600000, 0, 'C'],
    ['Mr Aliou Fossidel', '627474648', 58860000, 47905000, 10955000, 'D'],
    ['Mr Alpha Fosidel', '620612866', 21030000, 18000000, 3030000, 'D'],
    ['Mr Alpha ibrahima DEM', '627223000', 49900000, 49900000, 0, 'C'],
    ['Mr alpha oumar diallo', '628635600', 80900000, 56410000, 24490000, 'D'],
    ['Mr Alpha Oumar Diallo Boke', '624000000', 117150000, 89460000, 27690000, 'D'],
    ['Mr Alpha Yaya Sow', '627409497', 10180000, 9380000, 800000, 'D'],
    ['Mr Amadou Bella Diallo', '628482600', 37480000, 37480000, 0, 'C'],
    ['Mr Amadou Diallo', '628482642', 26000000, 26000000, 0, 'C'],
    ['Mr Amadou Oury Diallo', '612492900', 90665000, 90665000, 0, 'C'],
    ['Mr Amadou Sow', '620337671', 105215000, 240000000, -134785000, 'C'],
    ['Mr Ataoulaye Diallo', '620574156', 0, 8400000, -8400000, 'C'],
    ['Mr Baba Berete', '611490798', 15740000, 21000000, -5260000, 'C'],
    ['Mr Bachir T6', '622503571', 2440940000, 2350750000, 90190000, 'D'],
    ['Mr Bakary', '625698038', 0, 0, 0, 'C'],
    ['Mr Balde cellou', '624494521', 27900000, 37500000, -9600000, 'C'],
    ['Mr Balde Cobaya', '628445542', 19500000, 0, 19500000, 'D'],
    ['Mr Balde Ibrahima', '622343460', 354122500, 326925000, 27197500, 'D'],
    ['Mr Balde Ibrahima', '624178321', 19270000, 18465000, 805000, 'D'],
    ['Mr Bangoura', '620257485', 0, 0, 0, 'C'],
    ['Mr Barry T5', '620266557', 102717000, 100097000, 2620000, 'D'],
    ['Mr Bavogui', '628166136', 0, 0, 0, 'C'],
    ['Mr Boubacar Bah', '622264968', 32475000, 32475000, 0, 'C'],
    ['Mr Boubacar Diallo', '624357586', 15950000, 15950000, 0, 'C'],
    ['Mr Boubacar Diallo', '627914230', 48800000, 48800000, 0, 'C'],
    ['Mr Boubacar Moro Diallo', '622340000', 42104000, 41800000, 304000, 'D'],
    ['Mr Cacias', '628345672', 150000, 0, 150000, 'D'],
    ['Mr Camara', '657432894', 0, 0, 0, 'C'],
    ['Mr cavar Inoc-o', '628839962', 384940000, 384440000, 500000, 'D'],
    ['Mr Cellou', '624454545', 35470000, 35470000, 0, 'C'],
    ['Mr Cire Lambanyi', '622593101', 2203341000, 2165431000, 37910000, 'D'],
    ['Mr Ciré Sonfonia', '', 4095000, 0, 4095000, 'D'],
    ['Mr Dem', '628780201', 187050000, 185145000, 1905000, 'D'],
    ['Mr Demba ital', '', 0, 0, 0, 'C'],
    ['Mr Diaby Sangaredji', '626272380', 0, 5040000, -5040000, 'C'],
    ['Mr Diakite Aboubacar', '623436700', 180000000, 180000000, 0, 'C'],
    ['Mr diallo Mamadou bailo', '622555800', 13100000, 13100000, 0, 'C'],
    ['Mr Diallo Oumar', '622946621', 50000000, 50000000, 0, 'C'],
    ['Mr Elh Mamadou Oury Bah', '628200000', 41075000, 35300000, 5775000, 'D'],
    ['Mr Elh Mamoudou Diallo', '622548000', 6640000, 6640000, 0, 'C'],
    ['Mr Fadja', '639556211', 16690000, 16690000, 0, 'C'],
    ['Mr Fofana', '628229045', 88720000, 79350000, 9370000, 'D'],
    ['Mr fofana Mohamed', '626971173', 13545000, 13550000, -5000, 'C'],
    ['Mr Haba Goumou', '624762685', 122360300, 118265300, 4095000, 'D'],
    ['Mr Haba Theophile', '622717473', 117705000, 120000000, -2295000, 'C'],
    ['Mr Ibrahim Lambanyi', '628240100', 75985000, 87235000, -11250000, 'C'],
    ['Mr Ibrahim T.V.S', '620988962', 9680000, 9180000, 500000, 'D'],
    ['Mr Ibrahim T5', '620382615', 264205000, 252335000, 11870000, 'D'],
    ['Mr Ibrahima Sorey Fofana', '623120000', 391270000, 406270000, -15000000, 'C'],
    ['Mr Idrissa Lambanyi', '622652710', 28765000, 28765000, 0, 'C'],
    ['Mr Ismael', '622251191', 15740000, 15740000, 0, 'C'],
    ['Mr Joseph', '623241634', 6960000, 6960000, 0, 'C'],
    ['Mr Kaba', '629161654', 9600000, 0, 9600000, 'D'],
    ['Mr Kanne', '622661741', 40197000, 33545000, 6652000, 'D'],
    ['Mr Keita', '', 0, 0, 0, 'C'],
    ['Mr keita Mohamed', '628882191', 6000000, 2000000, 4000000, 'D'],
    ['Mr kerfala camara', '628533872', 3000000, 3000000, 0, 'C'],
    ['Mr Khai', '625121819', 391656000, 391656000, 0, 'C'],
    ['Mr Kourouma', '628464644', 21550000, 21550000, 0, 'C'],
    ['Mr lamarana sow platres', '622542000', 116910000, 112400000, 4510000, 'D'],
    ['Mr Ly', '622712228', 0, 0, 0, 'C'],
    ['Mr Madjiou camara', '625143907', 57845000, 57845000, 0, 'C'],
    ['Mr Mamadou Aliou Diallo', '626680000', 100000000, 100000000, 0, 'C'],
    ['Mr Mamadou Aliou Diallo', '626680000', 878220000, 795470000, 82750000, 'D'],
    ['Mr Mamadou Bella Blade', '622560000', 7920000, 7920000, 0, 'C'],
    ['Mr Mamadou Cire Bah', '628022900', 4800000, 4800000, 0, 'C'],
    ['Mr Mamadou Dian Diallo', '623855000', 1203475000, 1161130000, 42345000, 'D'],
    ['Mr Mamadou Djan', '620626401', 48880000, 48880000, 0, 'C'],
    ['Mr mamadou djoldé barry DEP', '', 31734000, 6000000, 25734000, 'D'],
    ['Mr Mamadou djouma barry', '622900000', 0, 0, 0, 'C'],
    ['Mr Mamadou Korka Diallo', '628360000', 86813000, 86813000, 0, 'C'],
    ['Mr Mamadou Oury Barry', '620266000', 2645000, 0, 2645000, 'D'],
    ['Mr Mamadou Oury Labe', '622381000', 76920000, 76920000, 0, 'C'],
    ['Mr Mamadou saidou Diallo', '628410000', 74000000, 74000000, 0, 'C'],
    ['Mr Mamadou Salle', '628095549', 18100000, 18100000, 0, 'C'],
    ['Mr Mamadou Tanou Balde', '620700000', 50200000, 30500000, 19700000, 'D'],
    ['Mr mamoudou baldé', '622451230', 44180000, 42200000, 1980000, 'D'],
    ['Mr Michel Bamba', '', 1585000, 300000, 1285000, 'D'],
    ['Mr millimono tamba kamil', '628240000', 57420000, 62900000, -5480000, 'C'],
    ['Mr Neno Audre', '622381902', 47750000, 47750000, 0, 'C'],
    ['MR OMER', '628006476', 615120000, 550025000, 65095000, 'D'],
    ['Mr Oumar Bambeto', '629346316', 1440000, 0, 1440000, 'D'],
    ['Mr Papa', '621680983', 24910000, 22910000, 2000000, 'D'],
    ['Mr Saidou Coza', '624632507', 27300000, 25000000, 2300000, 'D'],
    ['Mr Saidouba Sylla', '628063401', 11065000, 11065000, 0, 'C'],
    ['Mr Salife Sylla', '622529991', 0, 10330000, -10330000, 'C'],
    ['Mr Sidy Baldé', '626259040', 292875000, 202875000, 90000000, 'D'],
    ['Mr sidy mamadou baldé', '627941000', 192375000, 192375000, 0, 'C'],
    ['Mr Souleymane Bah', '623496300', 18700000, 16000000, 2700000, 'D'],
    ['Mr Sow', '', 0, 4200000, -4200000, 'C'],
    ['Mr Sow Mamadou Lamarana', '622000000', 26250000, 26250000, 0, 'C'],
    ['Mr Sylla CIT', '622334208', 5025000, 5550000, -525000, 'C'],
    ['Mr Sylla Inox', '', 41870000, 41780000, 90000, 'D'],
    ['Mr sylla salif', '622529991', 19200000, 17900000, 1300000, 'D'],
    ['Mr Talibé Baldé', '623486767', 0, 0, 0, 'C'],
    ['Mr Thierno Mamoudou Labé', '628000000', 1880358000, 1880358000, 0, 'C'],
    ['Mr Thierno Moussa Diallo', '622330000', 129230000, 129230000, 0, 'C'],
    ['Mr Thierno souleymane Diallo', '628000000', 421080000, 421080000, 0, 'C'],
    ['Mr Yaya', '628799699', 170000, 170000, 0, 'C'],
    ['Mr Yidhi Sall', '628095549', 93135000, 92585000, 550000, 'D'],
    ['Mt Aliou', '623400227', 0, 0, 0, 'C'],
    ['N\'Bayla Kindia', '620409899', 2744201000, 2605960000, 138241000, 'D'],
    ['Nouvelle Entreprise Guinée', '620000000', 64680000, 70000000, -5320000, 'C'],
    ['Oumar nongo', '621754228', 507337000, 493527000, 13810000, 'D'],
    ['Oury', '621401466', 115265000, 113815000, 1450000, 'D'],
    ['Ousmane', '624353349', 4205000, 0, 4205000, 'D'],
    ['Ousmane Bah Pita', '628715975', 869955000, 806105000, 63850000, 'D'],
    ['Ousmane Dalaba', '628205914', 0, 0, 0, 'C'],
    ['Ousmane diallo', '622329620', 0, 0, 0, 'C'],
    ['Ousmane Diallo', '628676721', 899939000, 888384000, 11555000, 'D'],
    ['Ousmane djibril barry DEP', '', 758239000, 591335000, 166904000, 'D'],
    ['Ousmane Elhadji Amadou', '620170000', 595157000, 587534000, 7623000, 'D'],
    ['Ousmane Keitayah', '', 0, 0, 0, 'C'],
    ['Ousmane tabé', '660894390', 21000000, 21000000, 0, 'C'],
    ['P.D.G', '', 502232000, 386765000, 115467000, 'D'],
    ['Raphiou Sow', '622553735', 0, 0, 0, 'C'],
    ['Reflet Inox Aluminium', '628447700', 53265000, 46565000, 6700000, 'D'],
    ['Remon', '', 0, 45000, -45000, 'C'],
    ['Remy', '623908687', 0, 0, 0, 'C'],
    ['Ridjighou', '623325828', 985000, 0, 985000, 'D'],
    ['SAAF- Aluminiun Bailobaya', '621100000', 91920000, 84180000, 7740000, 'D'],
    ['Sadou Kolié', '628291913', 1728711000, 1585044000, 143667000, 'D'],
    ['Safaiou', '628004281', 0, 0, 0, 'C'],
    ['Safoulaye Labe Dep', '622253700', 178400000, 89400000, 89000000, 'D'],
    ['Saikou T6', '622704563', 16530000, 0, 16530000, 'D'],
    ['Saikou Yaya Dieng', '622290568', 0, 0, 0, 'C'],
    ['Saliou Platre', '622172651', 359147000, 368955000, -9808000, 'C'],
    ['Samoura', '', 7620000, 7620000, 0, 'C'],
    ['Samoura', '623712371', 8620000, 5280000, 3340000, 'D'],
    ['Sangaré', '', 5935000, 5935000, 0, 'C'],
    ['Sanoussy bah', '624054306', 25500000, 10000000, 15500000, 'D'],
    ['Sarafou Diallo', '623215892', 68225000, 63825000, 4400000, 'D'],
    ['Service Prior Alu-Glass', '', 0, 220000, -220000, 'C'],
    ['Siba', '623421510', 3675000, 3675000, 0, 'C'],
    ['SMG Diao', '624710307', 65100000, 65100000, 0, 'C'],
    ['Sobagui DEP', '', 2709580000, 2589580000, 120000000, 'D'],
    ['Sonfonia ITAL DEP', '', 1899886000, 0, 1899886000, 'D'],
    ['souadou barry', '', 1250000, 0, 1250000, 'D'],
    ['Souleymane', '620510307', 21035000, 21035000, 0, 'C'],
    ['Souleymane koyam', '621841567', 102527000, 88687000, 13840000, 'D'],
    ['souleymane', '624102735', 4110000, 3300000, 810000, 'D'],
    ['Souleymane', '625604279', 185091000, 185091000, 0, 'C'],
    ['Souleymane balde kountia', '626040000', 29200000, 29200000, 0, 'C'],
    ['Souleymane Ital Alu', '627340257', 29000000, 29000000, 0, 'C'],
    ['Souleymane Kalo', '620106418', 0, 840000, -840000, 'C'],
    ['Souleymane Keita', '620597534', 16500000, 16500000, 0, 'C'],
    ['Souleymane S.O.S DEP', '', 858376000, 834701000, 23675000, 'D'],
    ['Souleymane staff', '624102735', 51705000, 51480000, 225000, 'D'],
    ['Souleymane T6', '620574976', 331889000, 331889000, 0, 'C'],
    ['Souleymane T6', '622232422', 326702500, 306492500, 20210000, 'D'],
    ['Souleymane T8 DEP', '', 1010100000, 1010100000, 0, 'C'],
    ['Sylla Fodecaria Dixinn', '', 0, 0, 0, 'C'],
    ['Tahirou T8', '622422110', 180000, 0, 180000, 'D'],
    ['Talle Mamadou Moussa', '622220000', 7340000, 7340000, 0, 'C'],
    ['Tanou', '622146152', 481485000, 465705000, 15780000, 'D'],
    ['Thierno amadou bah', '624397980', 56815000, 56000000, 815000, 'D'],
    ['thierno mamadou', '628405044', 19210000, 19210000, 0, 'C'],
    ['Thierno Mamadou Granmoulin', '620000000', 2054339500, 2050409500, 3930000, 'D'],
    ['Thierno Mamadou Sonfonia', '662400000', 0, 1200000, -1200000, 'C'],
    ['Thierno Oumar Labe', '620296150', 4684620000, 4505595000, 179025000, 'D'],
    ['Thierno Sadou Barry', '628352510', 125750000, 125750000, 0, 'C'],
    ['Thierno Yero', '', 0, 0, 0, 'C'],
    ['Traoré', '610110591', 11345000, 11345000, 0, 'C'],
    ['U.T.C', '628137528', 24860000, 24860000, 0, 'C'],
    ['Wanssan', '628652610', 48000000, 48000000, 0, 'C'],
    ['Yaya', '628925732', 5350000, 5350000, 0, 'C'],
    ['Youssoufa hamdallaye', '621559300', 757878000, 756528000, 1350000, 'D']
];

// =====================================================
// TRAITEMENT IMPORT
// =====================================================
mysqli_autocommit($con, false);
$success = 0;
$skipped = 0;
$errors = [];
$duplicates = [];

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Import Clients</title>";
echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;} .warning{color:orange;} table{border-collapse:collapse;width:100%;margin-top:20px;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#f2f2f2;}</style></head><body>";
echo "<h1>🔄 Import des 302 clients - Italalu</h1>";
echo "<p><strong>Date d'import :</strong> " . date('d/m/Y H:i:s') . "</p>";
echo "<p><strong>Admin :</strong> ID $currentAdminID</p>";
echo "<hr>";

foreach ($clients as $index => $client) {
    list($name, $contact, $debit, $credit, $solde, $sens) = $client;
    
    // Nettoyer le nom
    $name = trim($name);
    if (empty($name)) {
        $errors[] = "Ligne " . ($index + 1) . " : Nom vide";
        continue;
    }
    
    // Nettoyer et valider le contact
    $contact = preg_replace('/[^0-9]/', '', trim($contact));
    if (strlen($contact) < 8) {
        if ($solde == 0) {
            $skipped++;
            continue; // Ignorer les clients sans dette et sans contact
        }
        $contact = '000000000'; // Contact par défaut pour clients sans numéro
    }
    
    // Convertir les montants
    $debit = floatval($debit);
    $credit = floatval($credit);
    $solde = floatval($solde);
    
    // Vérifier si client existe déjà
    $checkQuery = "SELECT id, CustomerName, TotalDues FROM tblcustomer_master WHERE CustomerContact = '$contact' LIMIT 1";
    $checkResult = mysqli_query($con, $checkQuery);
    
    if (mysqli_num_rows($checkResult) > 0) {
        $existing = mysqli_fetch_assoc($checkResult);
        $duplicates[] = [
            'ligne' => $index + 1,
            'nom_nouveau' => $name,
            'nom_existant' => $existing['CustomerName'],
            'contact' => $contact,
            'dette_existante' => $existing['TotalDues'],
            'dette_nouvelle' => $solde
        ];
        
        // Mettre à jour en additionnant les soldes
        $customerId = $existing['id'];
        $updateQuery = "UPDATE tblcustomer_master SET
            TotalPurchases = TotalPurchases + $debit,
            TotalDues = TotalDues + " . ($sens == 'D' ? $solde : 0) . ",
            AdvanceBalance = AdvanceBalance + " . ($sens == 'C' ? abs($solde) : 0) . "
            WHERE id = $customerId";
        
        if (!mysqli_query($con, $updateQuery)) {
            $errors[] = "Ligne " . ($index + 1) . " : Erreur mise à jour $name";
            continue;
        }
    } else {
        // ÉTAPE 1 : Nouveau client
        $custQuery = "INSERT INTO tblcustomer_master (
            CustomerName,
            CustomerContact,
            CustomerEmail,
            CustomerAddress,
            Status,
            TotalPurchases,
            TotalDues,
            AdvanceBalance,
            CreditLimit,
            CustomerRegdate
        ) VALUES (
            '" . mysqli_real_escape_string($con, $name) . "',
            '$contact',
            'import@italalu.com',
            'À renseigner',
            'active',
            $debit,
            " . ($sens == 'D' ? $solde : 0) . ",
            " . ($sens == 'C' ? abs($solde) : 0) . ",
            0,
            '$importDate'
        )";
        
        if (!mysqli_query($con, $custQuery)) {
            $errors[] = "Ligne " . ($index + 1) . " : Erreur insertion $name - " . mysqli_error($con);
            continue;
        }
        
        $customerId = mysqli_insert_id($con);
    }
    
    // ÉTAPE 2 : Créer facture SI solde débiteur > 0
    if ($solde > 0 && $sens == 'D') {
        $billingNum = 'IMPORT-' . str_pad($index + 1, 4, '0', STR_PAD_LEFT);
        
        $invoiceQuery = "INSERT INTO tblcustomer (
            BillingNumber,
            CustomerName,
            MobileNumber,
            ModeofPayment,
            BillingDate,
            FinalAmount,
            Paid,
            Dues,
            customer_master_id
        ) VALUES (
            '$billingNum',
            '" . mysqli_real_escape_string($con, $name) . "',
            '$contact',
            'credit',
            '$importDate',
            $debit,
            $credit,
            $solde,
            $customerId
        )";
        
        if (!mysqli_query($con, $invoiceQuery)) {
            $errors[] = "Ligne " . ($index + 1) . " : Erreur facture $name";
            continue;
        }
        
        $billingRecordId = mysqli_insert_id($con);
        
        // ÉTAPE 3 : Créer échéance
        $dateEcheance = date('Y-m-d', strtotime($importDate . " +{$defaultEcheance} days"));
        
        $creditCartQuery = "INSERT INTO tblcreditcart (
            ProductId,
            BillingId,
            ProductQty,
            Price,
            IsCheckOut,
            TypeEcheance,
            NombreJours,
            DateEcheance,
            StatutEcheance,
            AdminID
        ) VALUES (
            $genericProductId,
            $billingRecordId,
            1,
            $solde,
            1,
            '30_jours',
            $defaultEcheance,
            '$dateEcheance',
            'en_cours',
            $currentAdminID
        )";
        
        if (!mysqli_query($con, $creditCartQuery)) {
            $errors[] = "Ligne " . ($index + 1) . " : Erreur échéance $name";
            continue;
        }
    }
    
    // ÉTAPE 4 : Avance client (créditeur)
    if ($solde < 0 && $sens == 'C') {
        $avanceAmount = abs($solde);
        $advanceQuery = "INSERT INTO tbl_customer_advances (
            CustomerMasterID,
            AdvanceType,
            Amount,
            BalanceAfter,
            PaymentMethod,
            Comments,
            ProcessedBy,
            ProcessedDate,
            Status
        ) VALUES (
            $customerId,
            'deposit',
            $avanceAmount,
            $avanceAmount,
            'cash',
            'Import solde créditeur du $importDate',
            $currentAdminID,
            NOW(),
            'active'
        )";
        
        mysqli_query($con, $advanceQuery);
    }
    
    $success++;
}

// Validation ou rollback
if (count($errors) > 10) {
    mysqli_rollback($con);
    mysqli_autocommit($con, true);
    
    echo "<div class='error'>";
    echo "<h2>❌ Import annulé - Trop d'erreurs détectées</h2>";
    echo "<p>Nombre d'erreurs : " . count($errors) . "</p>";
    echo "<h3>Premières erreurs :</h3><ul>";
    foreach (array_slice($errors, 0, 20) as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul></div>";
    
} else {
    mysqli_commit($con);
    mysqli_autocommit($con, true);
    
    echo "<div class='success'>";
    echo "<h2>✅ Import réussi !</h2>";
    echo "<p><strong>Clients importés/mis à jour :</strong> $success</p>";
    echo "<p><strong>Clients ignorés (solde 0, pas de contact) :</strong> $skipped</p>";
    echo "</div>";
    
    // Afficher les doublons traités
    if (!empty($duplicates)) {
        echo "<div class='warning'>";
        echo "<h3>⚠️ Doublons détectés et fusionnés (" . count($duplicates) . ")</h3>";
        echo "<table>";
        echo "<tr><th>Ligne</th><th>Nom nouveau</th><th>Nom existant</th><th>Contact</th><th>Dette ajoutée</th></tr>";
        foreach ($duplicates as $dup) {
            echo "<tr>";
            echo "<td>{$dup['ligne']}</td>";
            echo "<td>" . htmlspecialchars($dup['nom_nouveau']) . "</td>";
            echo "<td>" . htmlspecialchars($dup['nom_existant']) . "</td>";
            echo "<td>{$dup['contact']}</td>";
            echo "<td>" . number_format($dup['dette_nouvelle'], 0, ',', ' ') . " GNF</td>";
            echo "</tr>";
        }
        echo "</table></div>";
    }
    
    // Afficher les erreurs mineures
    if (!empty($errors)) {
        echo "<div class='warning'>";
        echo "<h3>⚠️ Erreurs mineures (" . count($errors) . ")</h3>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul></div>";
    }
    
    // Statistiques finales
    $statsQuery = "SELECT 
        COUNT(*) as total_clients,
        SUM(TotalDues) as total_dettes,
        SUM(AdvanceBalance) as total_avances
        FROM tblcustomer_master 
        WHERE Status = 'active'";
    $statsResult = mysqli_query($con, $statsQuery);
    $stats = mysqli_fetch_assoc($statsResult);
    
    echo "<hr>";
    echo "<h3>📊 Statistiques globales après import</h3>";
    echo "<table>";
    echo "<tr><th>Métrique</th><th>Valeur</th></tr>";
    echo "<tr><td>Total clients actifs</td><td>{$stats['total_clients']}</td></tr>";
    echo "<tr><td>Total dettes</td><td>" . number_format($stats['total_dettes'], 0, ',', ' ') . " GNF</td></tr>";
    echo "<tr><td>Total avances clients</td><td>" . number_format($stats['total_avances'], 0, ',', ' ') . " GNF</td></tr>";
    echo "</table>";
    
    echo "<hr>";
    echo "<h3>🔗 Actions suivantes</h3>";
    echo "<ul>";
    echo "<li><a href='manage_customers.php'>Voir tous les clients</a></li>";
    echo "<li><a href='recouvrement.php'>Gérer les recouvrements</a></li>";
    echo "<li><a href='dettecart.php'>Retour aux ventes à terme</a></li>";
    echo "</ul>";
}

echo "</body></html>";
?>