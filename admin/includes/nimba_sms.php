<?php
// ============================================================
//  Intégration API Nimba SMS (https://api.nimbasms.com/v1)
//  Remplace l'ancien module includes/orange_sms.php
//  Utilisé par :
//   - client-account-details.php : versements (client + NIMBA_ADMIN_NUMBERS)
//   - dettecart.php              : nouvelles factures (NIMBA_INVOICE_NUMBERS)
// ============================================================

// --- CONFIG : à remplir depuis ton dashboard Nimba SMS, onglet "API KEYS" ---
define('NIMBA_SERVICE_ID',   '1608e90e20415c7edf0226bf86e7effd');    // service_id
define('NIMBA_SECRET_TOKEN', 'z-CGraFPHVC3Yx4ET-c1HD4qt9Udohz94_epflnFBSpHXHxm-_Pyut0jFmMu7hDBkT21XGBJgFIN6IUhzRxOLUJEdZYcSMJctf5G_qTa3O0');  // secret_token (ne jamais le partager)
define('NIMBA_SENDER_NAME',  'ETSDABAO');             // sender name VALIDÉ sur ton compte (sensible à la casse)
define('NIMBA_API_URL',      'https://api.nimbasms.com/v1');
define('NIMBA_LOG_FILE',     __DIR__ . '/nimba_sms.log'); // journal des envois (dossier accessible en écriture)

// --- Responsables à prévenir à chaque versement client ---
// Pour ajouter/retirer quelqu'un, modifie simplement cette liste.
define('NIMBA_ADMIN_NUMBERS', [
    '+224621217722',   // DG Au Bureau
    '+224628543583',   // PDG Algassimou
]);

// --- Destinataires des détails de chaque NOUVELLE FACTURE (dettecart.php) ---
// Le client ne reçoit rien ; seul le PDG est prévenu.
define('NIMBA_INVOICE_NUMBERS', [
    '+224628543583',   // PDG Algassimou
    '+224621217722',   // DG Au Bureau
]);

// --- Prévenir les destinataires des factures (liste NIMBA_INVOICE_NUMBERS) ---
function nimba_notify_invoice($message) {
    return nimba_send_sms_many(NIMBA_INVOICE_NUMBERS, nimba_ascii($message));
}

// --- Normalisation numéro guinéen -> +224XXXXXXXXX ---
// Nimba accepte 623XXXXXX, 224623XXXXXX ou +224623XXXXXX ; on envoie toujours le format complet.
function nimba_normalize_phone($raw) {
    $p = preg_replace('/\D/', '', (string)$raw);          // garde uniquement les chiffres
    if (strpos($p, '00224') === 0) $p = substr($p, 2);    // 00224... -> 224...
    if (strlen($p) == 10 && $p[0] === '0') $p = substr($p, 1); // 0623... -> 623...
    if (strlen($p) == 9) $p = '224' . $p;                 // 623XXXXXX -> 224623XXXXXX
    if (strlen($p) != 12 || strpos($p, '224') !== 0) return ''; // numéro non reconnu
    return '+' . $p;
}

// --- Journalisation simple (utile pour comprendre un échec) ---
function nimba_log($line) {
    @file_put_contents(NIMBA_LOG_FILE, '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL, FILE_APPEND);
}

// --- Appel HTTP générique vers l'API Nimba (auth Basic + retry sur limite de débit) ---
function nimba_request($method, $path, $body = null) {
    $auth = 'Basic ' . base64_encode(NIMBA_SERVICE_ID . ':' . NIMBA_SECRET_TOKEN);
    $attempts = 0;
    do {
        $attempts++;
        $ch = curl_init(NIMBA_API_URL . $path);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $auth,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ];
        if ($body !== null) $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        // 420 / 429 = trop de requêtes : on attend un peu et on réessaie (2 essais max en plus)
        $rateLimited = ($code == 420 || $code == 429);
        if ($rateLimited && $attempts < 3) sleep(1);
    } while ($rateLimited && $attempts < 3);

    return [
        'http'  => $code,
        'data'  => $resp ? json_decode($resp, true) : null,
        'raw'   => $resp,
        'error' => $err,
    ];
}

// --- Envoi d'un SMS ---
// Retourne ['success'=>bool, 'http'=>int, 'error'=>string, 'messageid'=>string, 'cost'=>int]
function nimba_send_sms($toPhone, $message) {
    $to = nimba_normalize_phone($toPhone);
    if ($to === '') {
        nimba_log("ECHEC numero invalide : $toPhone");
        return ['success' => false, 'http' => 0, 'error' => 'Numero invalide', 'messageid' => '', 'cost' => 0];
    }

    $r = nimba_request('POST', '/messages', [
        'sender_name' => NIMBA_SENDER_NAME,
        'to'          => [$to],
        'message'     => mb_substr($message, 0, 1071),  // limite API : 1071 caractères
        'channel'     => 'sms',
    ]);

    if ($r['http'] == 201) {
        $mid  = $r['data']['messageid'] ?? '';
        $cost = $r['data']['message_cost'] ?? 0;
        nimba_log("OK $to messageid=$mid cout=$cost");
        return ['success' => true, 'http' => 201, 'error' => '', 'messageid' => $mid, 'cost' => $cost];
    }

    $errMsg = $r['error'] ?: (string)$r['raw'];
    nimba_log("ECHEC $to HTTP {$r['http']} : $errMsg");
    return ['success' => false, 'http' => $r['http'], 'error' => $errMsg, 'messageid' => '', 'cost' => 0];
}

// --- Retire les accents (un seul accent fait passer le SMS de 160 à 70 caractères) ---
function nimba_ascii($s) {
    $map = [
        'à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','í'=>'i',
        'ô'=>'o','ö'=>'o','ó'=>'o','õ'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u','ÿ'=>'y','ñ'=>'n',
        'À'=>'A','Â'=>'A','Ä'=>'A','Á'=>'A','Ç'=>'C','É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E',
        'Î'=>'I','Ï'=>'I','Ô'=>'O','Ö'=>'O','Ù'=>'U','Û'=>'U','Ü'=>'U','Ñ'=>'N',
        '’'=>"'",'‘'=>"'",'“'=>'"','”'=>'"','—'=>'-','–'=>'-','œ'=>'oe','Œ'=>'OE',
    ];
    return strtr((string)$s, $map);
}

// --- Envoi d'un même SMS à plusieurs numéros en UNE requête (max 30) ---
function nimba_send_sms_many(array $phones, $message) {
    $to = [];
    foreach ($phones as $p) {
        $n = nimba_normalize_phone($p);
        if ($n !== '') $to[] = $n; else nimba_log("IGNORE numero invalide : $p");
    }
    $to = array_slice(array_values(array_unique($to)), 0, 30);
    if (empty($to)) {
        return ['success' => false, 'http' => 0, 'error' => 'Aucun numero valide', 'messageid' => '', 'cost' => 0];
    }

    $r = nimba_request('POST', '/messages', [
        'sender_name' => NIMBA_SENDER_NAME,
        'to'          => $to,
        'message'     => mb_substr($message, 0, 1071),
        'channel'     => 'sms',
    ]);

    $list = implode(',', $to);
    if ($r['http'] == 201) {
        $mid  = $r['data']['messageid'] ?? '';
        $cost = $r['data']['message_cost'] ?? 0;
        nimba_log("OK [$list] messageid=$mid cout=$cost");
        return ['success' => true, 'http' => 201, 'error' => '', 'messageid' => $mid, 'cost' => $cost];
    }
    $errMsg = $r['error'] ?: (string)$r['raw'];
    nimba_log("ECHEC [$list] HTTP {$r['http']} : $errMsg");
    return ['success' => false, 'http' => $r['http'], 'error' => $errMsg, 'messageid' => '', 'cost' => 0];
}

// --- Prévenir les responsables (liste NIMBA_ADMIN_NUMBERS) ---
function nimba_notify_admins($message) {
    return nimba_send_sms_many(NIMBA_ADMIN_NUMBERS, nimba_ascii($message));
}

// --- Solde du compte (nombre de SMS restants, etc.) ---
function nimba_get_account() {
    $r = nimba_request('GET', '/accounts');
    return ($r['http'] == 200) ? $r['data'] : null;
}

// --- Liste des sender names validés ---
function nimba_get_sendernames() {
    $r = nimba_request('GET', '/sendernames');
    return ($r['http'] == 200) ? $r['data'] : null;
}