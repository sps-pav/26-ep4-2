<?php
// Každá stránka před načtením nastaví $titulek a $stranka.
// $stranka určuje, která položka v navigaci bude zvýrazněná.
?>
<!DOCTYPE html>
<html lang="cs">
<head>
<title><?php echo $titulek; ?> – Coin Hunt</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Montserrat">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Boční navigace (velké obrazovky) -->
<nav class="sidebar">
  <a href="index.php" <?php if ($stranka == "uvod") echo 'class="aktivni"'; ?>>
    <i class="fa fa-home"></i>
    <p>ÚVOD</p>
  </a>
  <a href="pravidla.php" <?php if ($stranka == "pravidla") echo 'class="aktivni"'; ?>>
    <i class="fa fa-book"></i>
    <p>PRAVIDLA</p>
  </a>
  <a href="vysledky.php" <?php if ($stranka == "vysledky") echo 'class="aktivni"'; ?>>
    <i class="fa fa-trophy"></i>
    <p>VÝSLEDKY</p>
  </a>
  <a href="o_autorovi.php" <?php if ($stranka == "autor") echo 'class="aktivni"'; ?>>
    <i class="fa fa-user"></i>
    <p>O AUTOROVI</p>
  </a>
</nav>

<!-- Horní navigace (mobily) -->
<div class="topbar">
  <a href="index.php">ÚVOD</a>
  <a href="pravidla.php">PRAVIDLA</a>
  <a href="vysledky.php">VÝSLEDKY</a>
  <a href="o_autorovi.php">O AUTOROVI</a>
</div>

<!-- Obsah stránky -->
<div id="main">