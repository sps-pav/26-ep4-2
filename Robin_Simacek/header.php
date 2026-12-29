<?php
// Zapne přísnou kontrolu typů v PHP
declare(strict_types=1);

// Spustí session, pokud ještě neběží
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Zjistí název a adresář aktuálně spuštěného skriptu pro výpočet relativní cesty ($baseUrl)
$scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir = dirname($scriptName);
$baseUrl = rtrim($scriptDir, '/');
// Pokud je stránka ve složce /tests/, posune základní URL o úroveň výš
if (basename($baseUrl) === 'tests') {
    $baseUrl = dirname($baseUrl);
}
// Ošetří kořenový adresář
if ($baseUrl === '/' || $baseUrl === '.') {
    $baseUrl = '';
}

// Název aktuálního souboru pro zvýraznění aktivní položky v menu
$currentPage = basename((string)($_SERVER['PHP_SELF'] ?? ''));
// Zjistí, zda jsme v sekci testů
$isTestsPage = strpos($scriptName, '/tests/') !== false;

// Zjistí stav přihlášení, roli administrátora a jméno uživatele ze session
$jePrihlasen = !empty($_SESSION['id_uzivatele']) || !empty($_SESSION['user_id']);
$jeAdmin = (
    (int)($_SESSION['id_role'] ?? 0) === 2 ||
    ($_SESSION['role'] ?? '') === 'admin' ||
    !empty($_SESSION['is_admin'])
);
$jmenoUzivatele = (string)($_SESSION['jmeno'] ?? $_SESSION['username'] ?? '');

// Seznam již vykreslených odkazů, aby se v navigaci nic neduplikovalo
$renderedHrefs = [];
// Pomocná funkce pro bezpečné vykreslení jednoho odkazu v navigaci
$renderNavLink = static function (string $href, string $label, bool $isActive = false) use (&$renderedHrefs): void {
    // Pokud už stejný odkaz existuje, nevykreslí ho znovu
    if (in_array($href, $renderedHrefs, true)) {
        return;
    }
    $renderedHrefs[] = $href;
    // Přidá třídu active pro aktuální stránku
    $classAttr = $isActive ? ' class="active"' : '';
    echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . $classAttr . '>'
        . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
        . '</a>';
};
?>
<!-- Načte hlavní CSS stylopis podle vypočítané cesty $baseUrl -->
<link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/css/style.css', ENT_QUOTES, 'UTF-8') ?>">

<header class="site-header">
    <div class="header-inner">
        <span class="brand">Cech dobrodruhů</span>

        <nav class="main-nav" aria-label="Hlavní navigace">
            <?php
            // Základní odkazy pro všechny návštěvníky
            $renderNavLink($baseUrl . '/index.php', 'Úvod', !$isTestsPage && $currentPage === 'index.php');
            $renderNavLink($baseUrl . '/obchod.php', 'Obchod', !$isTestsPage && $currentPage === 'obchod.php');
            $renderNavLink($baseUrl . '/kosik.php', 'Košík', !$isTestsPage && $currentPage === 'kosik.php');
            $renderNavLink($baseUrl . '/objednavka.php', 'Objednávky', !$isTestsPage && $currentPage === 'objednavka.php');
            $renderNavLink($baseUrl . '/o-projektu.php', 'O projektu', !$isTestsPage && $currentPage === 'o-projektu.php');

            // Odkazy viditelné pouze pro administrátora
            if ($jeAdmin) {
                $renderNavLink($baseUrl . '/admin.php', 'Produkty', !$isTestsPage && $currentPage === 'admin.php');
                $renderNavLink($baseUrl . '/tests/', 'Testy', $isTestsPage);
            }

            // Přepínání mezi odhlášením a přihlášením/registrací
            if ($jePrihlasen) {
                if ($jmenoUzivatele !== '') {
                    echo '<span class="nav-user">' . htmlspecialchars($jmenoUzivatele, ENT_QUOTES, 'UTF-8') . '</span>';
                }
                $renderNavLink($baseUrl . '/odhlaseni.php', 'Odhlásit', false);
            } else {
                $renderNavLink($baseUrl . '/prihlaseni_form.php', 'Přihlášení', !$isTestsPage && $currentPage === 'prihlaseni_form.php');
                $renderNavLink($baseUrl . '/registrace_form.php', 'Registrace', !$isTestsPage && $currentPage === 'registrace_form.php');
            }
            ?>
        </nav>
    </div>
</header>
