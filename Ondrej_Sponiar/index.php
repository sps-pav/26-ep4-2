<?php
session_start();
require_once 'config.php';

// Jednoduché přepínání uživatele pro prezentaci projektu (výchozí ID 1)
if (isset($_POST['switch_user'])) {
    $_SESSION['user_id'] = (int)$_POST['user_id'];
    header("Location: index.php");
    exit;
}
$currentUserId = $_SESSION['user_id'] ?? 1;

// Zpracování formulářů
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Vložení nové poptávky
    if (isset($_POST['action']) && $_POST['action'] === 'create_demand') {
        $stmt = $pdo->prepare("INSERT INTO demands (client_id, category_id, title, description, budget) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $currentUserId,
            (int)$_POST['category_id'],
            trim($_POST['title']),
            trim($_POST['description']),
            (float)$_POST['budget']
        ]);
        header("Location: index.php?msg=Poptavka+vlozena");
        exit;
    }

    // 2. Podání nabídky
    if (isset($_POST['action']) && $_POST['action'] === 'create_offer') {
        $stmt = $pdo->prepare("INSERT INTO offers (demand_id, worker_id, price, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            (int)$_POST['demand_id'],
            $currentUserId,
            (float)$_POST['price'],
            trim($_POST['message'])
        ]);
        header("Location: index.php?msg=Nabidka+odeslana");
        exit;
    }

    // 3. Přijetí nabídky (blokace peněz v peněžence zadavatele)
    if (isset($_POST['action']) && $_POST['action'] === 'accept_offer') {
        $offerId = (int)$_POST['offer_id'];
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT o.*, d.client_id, d.title FROM offers o JOIN demands d ON o.demand_id = d.id WHERE o.id = ? FOR UPDATE");
            $stmt->execute([$offerId]);
            $offer = $stmt->fetch();

            $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ? FOR UPDATE");
            $stmt->execute([$offer['client_id']]);
            $balance = (float)$stmt->fetchColumn();

            if ($balance < $offer['price']) {
                throw new Exception("Nedostatek peněz v peněžence.");
            }

            // Odečtení z peněženky zadavatele do úschovy
            $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?")
                ->execute([$offer['price'], $offer['client_id']]);

            $pdo->prepare("INSERT INTO wallet_transactions (user_id, demand_id, amount, type, note) VALUES (?, ?, ?, 'escrow_hold', ?)")
                ->execute([$offer['client_id'], $offer['demand_id'], -$offer['price'], "Úschova: " . $offer['title']]);

            $pdo->prepare("UPDATE demands SET status = 'in_progress', worker_id = ?, agreed_price = ? WHERE id = ?")
                ->execute([$offer['worker_id'], $offer['price'], $offer['demand_id']]);

            $pdo->prepare("UPDATE offers SET status = 'accepted' WHERE id = ?")->execute([$offerId]);
            $pdo->prepare("UPDATE offers SET status = 'rejected' WHERE demand_id = ? AND id != ?")->execute([$offer['demand_id'], $offerId]);

            $pdo->commit();
            header("Location: index.php?msg=Nabidka+prijata");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            header("Location: index.php?msg=" . urlencode($e->getMessage()));
            exit;
        }
    }

    // 4. Dokončení práce -> převod peněz řešiteli
    if (isset($_POST['action']) && $_POST['action'] === 'complete_demand') {
        $demandId = (int)$_POST['demand_id'];
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM demands WHERE id = ? AND client_id = ? AND status = 'in_progress' FOR UPDATE");
            $stmt->execute([$demandId, $currentUserId]);
            $demand = $stmt->fetch();

            if ($demand) {
                $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")
                    ->execute([$demand['agreed_price'], $demand['worker_id']]);

                $pdo->prepare("INSERT INTO wallet_transactions (user_id, demand_id, amount, type, note) VALUES (?, ?, ?, 'payout', ?)")
                    ->execute([$demand['worker_id'], $demand['id'], $demand['agreed_price'], "Výplata: " . $demand['title']]);

                $pdo->prepare("UPDATE demands SET status = 'completed' WHERE id = ?")
                    ->execute([$demand['id']]);
            }
            $pdo->commit();
            header("Location: index.php?msg=Zakazka+dokoncena+a+penize+prevedeny");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            header("Location: index.php?msg=Chyba+pri+prevodu");
            exit;
        }
    }
}

// Načtení dat pro zobrazení
$users = $pdo->query("SELECT * FROM users")->fetchAll();
$currentUser = $pdo->query("SELECT * FROM users WHERE id = $currentUserId")->fetch();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$demands = $pdo->query("SELECT d.*, u.name AS client_name, w.name AS worker_name, c.name AS category_name 
                        FROM demands d 
                        JOIN users u ON d.client_id = u.id 
                        LEFT JOIN users w ON d.worker_id = w.id
                        JOIN categories c ON d.category_id = c.id
                        ORDER BY d.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>PráceHned.cz (PHP + MySQL)</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f8fafc; color: #1e293b; max-width: 960px; margin: 0 auto; padding: 1.5rem; }
        header { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; }
        .card { background: #fff; padding: 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 1rem; }
        .btn { background: #2563eb; color: #fff; border: none; padding: 0.5rem 1rem; border-radius: 6px; cursor: pointer; }
        .btn-green { background: #16a34a; }
        input, textarea, select { width: 100%; padding: 0.5rem; margin: 0.3rem 0 0.8rem; border: 1px solid #cbd5e1; border-radius: 4px; box-sizing: border-box; }
        .badge { padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem; background: #dbeafe; color: #1e40af; }
    </style>
</head>
<body>

<header>
    <strong>PráceHned.cz</strong>
    <div>
        Peněženka: <strong><?= number_format($currentUser['wallet_balance'], 0, ',', ' ') ?> Kč</strong> |
        <form method="post" style="display:inline;">
            <select name="user_id" onchange="this.form.submit()" style="width:auto; margin:0;">
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $u['id'] == $currentUserId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="switch_user" value="1">
        </form>
    </div>
</header>

<?php if (!empty($_GET['msg'])): ?>
    <div class="card" style="background:#dcfce7; color:#166534;"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="card">
    <h3>+ Nová poptávka</h3>
    <form method="post">
        <input type="hidden" name="action" value="create_demand">
        <input type="text" name="title" placeholder="Název zakázky" required>
        <select name="category_id">
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="budget" placeholder="Rozpočet v Kč" required>
        <textarea name="description" placeholder="Popis zakázky" required></textarea>
        <button class="btn">Vložit poptávku</button>
    </form>
</div>

<h2>Seznam poptávek</h2>
<?php foreach ($demands as $d): ?>
    <div class="card">
        <span class="badge"><?= $d['status'] ?></span>
        <h3><?= htmlspecialchars($d['title']) ?> (<?= number_format($d['agreed_price'] ?? $d['budget'], 0, ',', ' ') ?> Kč)</h3>
        <p><?= htmlspecialchars($d['description']) ?></p>
        <small>Zadavatel: <?= htmlspecialchars($d['client_name']) ?></small>

        <?php if ($d['status'] === 'in_progress' && $d['client_id'] == $currentUserId): ?>
            <form method="post" style="margin-top:0.8rem;">
                <input type="hidden" name="action" value="complete_demand">
                <input type="hidden" name="demand_id" value="<?= $d['id'] ?>">
                <button class="btn btn-green">Potvrdit dokončení a vyplatit řešitele (<?= htmlspecialchars($d['worker_name']) ?>)</button>
            </form>
        <?php endif; ?>

        <?php
        $stmt = $pdo->prepare("SELECT o.*, u.name AS worker_name FROM offers o JOIN users u ON o.worker_id = u.id WHERE o.demand_id = ?");
        $stmt->execute([$d['id']]);
        $offers = $stmt->fetchAll();
        ?>
        <div style="margin-top:1rem; padding-top:0.8rem; border-top:1px solid #e2e8f0;">
            <strong>Nabídky (<?= count($offers) ?>):</strong>
            <?php foreach ($offers as $o): ?>
                <div style="margin: 0.4rem 0;">
                    <?= htmlspecialchars($o['worker_name']) ?>: <strong><?= number_format($o['price'], 0, ',', ' ') ?> Kč</strong> – <?= htmlspecialchars($o['message']) ?>
                    <?php if ($d['status'] === 'open' && $d['client_id'] == $currentUserId): ?>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="accept_offer">
                            <input type="hidden" name="offer_id" value="<?= $o['id'] ?>">
                            <button class="btn" style="padding:0.2rem 0.6rem; font-size:0.8rem;">Přijmout</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if ($d['status'] === 'open' && $d['client_id'] != $currentUserId): ?>
                <form method="post" style="margin-top:0.6rem;">
                    <input type="hidden" name="action" value="create_offer">
                    <input type="hidden" name="demand_id" value="<?= $d['id'] ?>">
                    <input type="number" name="price" value="<?= $d['budget'] ?>" required style="width:140px; display:inline;">
                    <input type="text" name="message" placeholder="Zpráva zadavateli" required style="width:55%; display:inline;">
                    <button class="btn">Podat nabídku</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

</body>
</html>
