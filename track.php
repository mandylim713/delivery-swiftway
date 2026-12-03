<?php
$tn = strtoupper(trim((string)($_GET['tn'] ?? '')));
if ($tn !== '') {
    header('Location: /?tn=' . urlencode($tn));
} else {
    header('Location: /');
}
exit;
