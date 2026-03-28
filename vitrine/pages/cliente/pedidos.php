<?php
$pageTitle = 'Meus Pedidos - Vitrine Online';
include __DIR__ . '/../../templates/header.php';

$db = getDB();
$user = currentUser();

$stmt = $db->prepare('SELECT * FROM pedidos WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$pedidos = $stmt->fetchAll();
?>

<h1 class="mb-4"><i class="bi bi-list-check"></i> Meus Pedidos</h1>

<?php if (empty($pedidos)): ?>
    <div class="alert alert-info text-center">
        <i class="bi bi-inbox"></i>
        <p class="mt-2">Você ainda não tem pedidos.</p>
        <a href="<?php echo SITE_URL; ?>/produtos" class="btn btn-primary">
            <i class="bi bi-bag-plus"></i> Fazer Compras
        </a>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Data</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pedidos as $pedido): ?>
                    <tr>
                        <td>#<?php echo $pedido['id']; ?></td>
                        <td><?php echo formatDate($pedido['created_at']); ?></td>
                        <td><?php echo formatMoney($pedido['valor_total']); ?></td>
                        <td><?php echo statusBadge($pedido['status']); ?></td>
                        <td>
                            <a href="#" class="btn btn-sm btn-outline-primary">Ver Detalhes</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../../templates/footer.php'; ?>
