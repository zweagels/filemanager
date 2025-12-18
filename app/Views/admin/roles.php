<div class="mb-20">
    <h2 class="m-0 text-main">Rollen & Rechten</h2>
    <p class="text-muted small mt-5">Overzicht van gebruikersrollen en toegangsniveaus.</p>
</div>

<div class="chart-box p-0 overflow-hidden">
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Rol Naam</th>
                    <th>Beschrijving</th>
                    <th class="text-right">Acties</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($roles)): ?>
                    <?php foreach($roles as $role): ?>
                    <tr>
                        <td>#<?= $role['id'] ?></td>
                        <td>
                            <span class="badge <?= ($role['name'] === 'admin') ? 'badge-admin' : 'badge-user' ?>">
                                <?= ucfirst($role['name']) ?>
                            </span>
                        </td>
                        <td class="text-muted">
                            <?php 
                                if ($role['name'] === 'admin') echo 'Volledige toegang tot het systeem.';
                                elseif ($role['name'] === 'user') echo 'Standaard gebruiker met eigen opslag.';
                                else echo 'Beperkte toegang.';
                            ?>
                        </td>
                        <td class="text-right">
                            <button class="btn btn-secondary btn-sm disabled" title="Bewerken (Binnenkort)" disabled>
                                <i class="fa-solid fa-pen"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center p-20">Geen rollen gevonden.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>