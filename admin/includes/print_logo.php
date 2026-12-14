<?php
/**
 * Logo BAODA GROUPE pour les impressions / factures / rapports.
 *  baoda_logo_url()  : chemin relatif (pages HTML, relatif au dossier admin/)
 *  baoda_logo_data() : data URI base64 (PDF Dompdf, fenêtres d'impression)
 *  baoda_logo_html() : bloc <div><img></div> prêt à l'emploi
 */
function baoda_logo_url() { return 'includes/img/baoda-logo.jpeg'; }

function baoda_logo_data() {
    static $d = null;
    if ($d === null) {
        $f = __DIR__ . '/img/baoda-logo.jpeg';
        $d = is_file($f) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($f)) : baoda_logo_url();
    }
    return $d;
}

function baoda_logo_html($width = 220, $embed = false) {
    $src = $embed ? baoda_logo_data() : baoda_logo_url();
    return '<div class="baoda-print-logo" style="text-align:left;margin:0 0 4px 0;">'
         . '<img src="' . $src . '" alt="BAODA GROUPE" style="width:' . (int)round($width * 0.75) . 'px;max-width:100%;height:auto;" />'
         . '</div>';
}
