<?php
    session_start();
    require_once __DIR__ . '/config/db.php';
    $pdo = db();
    require_once __DIR__ . '/actions/client_actions.php';
    $errors = handleClientActions($pdo);
    if (isset($_SESSION['errors'])) {
        $errors = $_SESSION['errors'];
        unset($_SESSION['errors']);
    }
    require_once __DIR__ . '/actions/vehicule_actions.php';
    $errorsV = handleVehiculeActions($pdo);
    if (isset($_SESSION['errorsV'])) {
        $errorsV = $_SESSION['errorsV'];
        unset($_SESSION['errorsV']);
    }
    require_once __DIR__ . '/actions/reservation_actions.php';
    $errorsR = handleReservationActions($pdo);
    if (isset($_SESSION['errorsR'])) {
        $errorsR = $_SESSION['errorsR'];
        unset($_SESSION['errorsR']);
    }
    require_once __DIR__ . '/actions/paiement_actions.php';
    $errorsP = handlePaiementActions($pdo);
    if (isset($_SESSION['errorsP'])) {
        $errorsP = $_SESSION['errorsP'];
        unset($_SESSION['errorsP']);
    }
    require_once __DIR__ . '/actions/entretien_actions.php';
    $errorsE = handleEntretienActions($pdo);
    if (isset($_SESSION['errorsE'])) {
        $errorsE = $_SESSION['errorsE'];
        unset($_SESSION['errorsE']);
    }
    $recherche = trim($_GET['recherche'] ?? '');
    $clients = [];
    $vehicules = [];
    $reservations = [];
    $paiements = [];
    $reservationsPaiement = [];
    $entretiens = [];
    try {
        if ($recherche !== '') {
            $stmt = $pdo->prepare(" SELECT * FROM client WHERE nom LIKE :recherche OR prenom LIKE :recherche");
            $stmt->execute([ ':recherche' => '%' . $recherche . '%' ]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM client");
            $stmt->execute();
        }
        $clients = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT * FROM vehicule");
        $stmt->execute();
        $vehicules = $stmt->fetchAll();
        $stmt = $pdo->prepare(" SELECT r.*,DATEDIFF(r.date_fin, r.date_debut) * r.prix_jour_centimes AS prix_total_centimes, c.nom, c.prenom, v.marque, v.modele
            FROM reservation r
            INNER JOIN client c ON r.telephone_client = c.telephone
            INNER JOIN vehicule v ON r.immatriculation = v.immatriculation
            ORDER BY r.date_creation DESC");
        $stmt->execute();
        $reservations = $stmt->fetchAll();

        $stmt = $pdo->prepare(" SELECT * FROM paiement ORDER BY date_paiement DESC");
        $stmt->execute();
        $paiements = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT ref, telephone_client, immatriculation FROM reservation ORDER BY date_creation DESC ");
        $stmt->execute();
        $reservationsPaiement = $stmt->fetchAll();

        $stmt = $pdo->prepare(" SELECT e.*, v.marque, v.modele FROM entretien e
            INNER JOIN vehicule v ON e.immatriculation = v.immatriculation
            ORDER BY e.date_prevue DESC ");
        $stmt->execute();
        $entretiens = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $erreurChargement = "Une erreur est survenue lors du chargement des données.";
    }

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kraya - Gestion de location</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">
    <div class="flex min-h-screen">
        <aside id="sidebar" class="fixed md:sticky top-0 left-0 z-50 bg-[#10264B] text-white w-72 md:w-64 h-screen p-4 md:p-6 shrink-0 overflow-y-auto -translate-x-full md:translate-x-0 transition-transform duration-300">
            <div class="p-6 text-center">
                <h1 class="text-3xl font-bold italic">Kraya</h1>
                <p class="text-sm text-slate-300 mt-2"> Agence de Location de Voitures </p>
            </div>
            <nav class="px-4 mt-6">
                <a href="#clients" class="block px-4 py-3 mb-2 hover:bg-blue-600 rounded-xl">Clients</a>

                <a href="#vehicules" class="block px-4 py-3 mb-2 hover:bg-blue-600 rounded-xl"> Véhicules</a>

                <a href="#reservations" class="block px-4 py-3 mb-2 hover:bg-blue-600 rounded-xl"> Réservations</a>

                <a href="#paiements" class="block px-4 py-3 mb-2 hover:bg-blue-600 rounded-xl"> Paiements</a>

                <a href="#entretiens" class="block px-4 py-3 mb-2 hover:bg-blue-600 rounded-xl"> Entretiens</a>
            </nav>
        </aside>
        <button type="button" id="sidebar-overlay" class="hidden fixed inset-0 bg-black/50 z-40 md:hidden"></button>


        <main class="flex-1 p-6">
            <div class="md:hidden mb-4">
                <button type="button" id="open-sidebar" class="bg-[#10264B] text-white px-4 py-2 rounded-lg text-xl">☰</button>
            </div>
            <section class="relative min-h-[180px] sm:min-h-[200px] flex items-center rounded-xl overflow-hidden p-5 sm:p-10">
                    <div class="absolute inset-0 z-0 ">
                        <img src="images/kari bienvenue.jpeg" alt="bienvenue" class="w-full h-full rounded-lg object-cover shrink-0">
                    </div>
                    <div class="relative z-10 w-full sm:w-1/2 flex flex-col justify-center items-start">
                        <h1 class="text-xl sm:text-3xl font-bold text-[#10264B]"> Bienvenue à <span class="text-blue-600">Kraya</span> </h1>
                        <p class="text-[#10264B] mt-3 font-bold text-sm sm:text-base"> Votre agence de location de voitures à  Nador</p>
                        <a href="#reservations" class="mt-2 py-2 px-4 bg-blue-600 rounded-full text-white text-base  ">Nouvelle réservation </a>
                    </div>
                </section>

                <!-- Clients -->
                <section id="clients" class="bg-white rounded-xl p-6 shadow-sm mb-6 mt-8">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-[#10264B]">Gestion des clients</h2>
                        <button type="button" id="open-client-dialog" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700"> + Ajouter un client</button>
                    </div>
                    <?php if (isset($errors['suppression'])): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 rounded-lg p-4 mb-4"><?= e($errors['suppression']) ?></div>
                    <?php endif; ?>

                    <form method="GET" action="#clients" class="mb-5 flex gap-3">
                        <input type="text" name="recherche" value="<?= e($recherche) ?>" placeholder="Rechercher un client par nom..." class="border border-gray-300 rounded-lg p-3 flex-1" >
                        <button type="submit" class="bg-blue-600 text-white px-5 py-3 rounded-lg"> Rechercher</button>
                        <a href="index.php#clients" class="bg-gray-200 px-5 py-3 rounded-lg"> Réinitialiser</a>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1000px] text-sm text-left">
                            <thead class="bg-slate-100 text-slate-600">
                                <tr>
                                    <th class="px-3 py-3">Référence</th>
                                    <th class="px-3 py-3">Nom complet</th>
                                    <th class="px-3 py-3">Téléphone</th>
                                    <th class="px-3 py-3">Email</th>
                                    <th class="px-3 py-3">Ville</th>
                                    <th class="px-3 py-3">Date permis</th>
                                    <th class="px-3 py-3">Source</th>
                                    <th class="px-3 py-3">Remarque</th>
                                    <th class="px-3 py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clients as $client): ?>
                                    <tr class="border-b border-slate-200 hover:bg-slate-50">
                                        <td class="px-3 py-3 whitespace-nowrap"><?= e($client['ref_carnet']) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap"> <?= e($client['nom'] . ' ' . $client['prenom']) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap"><?= e($client['telephone']) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap"> <?= e($client['email']) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap"><?= e($client['ville']) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap"><?= e($client['date_permis']) ?> </td>
                                        <td class="px-3 py-3"> <?= e($client['source']) ?></td>
                                        <td class="px-3 py-3"><?= e($client['remarque']) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap">

                                            <button type="button" class="edit-client text-blue-600 hover:text-blue-800"
                                                data-ref="<?= e($client['ref_carnet']) ?>"
                                                data-nom="<?= e($client['nom']) ?>"
                                                data-prenom="<?= e($client['prenom']) ?>"
                                                data-telephone="<?= e($client['telephone']) ?>"
                                                data-email="<?= e($client['email']) ?>"
                                                data-ville="<?= e($client['ville']) ?>"
                                                data-date="<?= e($client['date_permis']) ?>"
                                                data-source="<?= e($client['source']) ?>"
                                                data-remarque="<?= e($client['remarque']) ?>"
                                              >Modifier
                                            </button>
                                            <form method="POST" action="">
                                                <input type="hidden" name="ref_suppression" value="<?= e($client['ref_carnet']) ?>">
                                                <button type="submit" name="supprimer_client" class="text-red-600 hover:text-red-800">Supprimer</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <dialog id="client-dialog" class="w-full max-w-2xl rounded-2xl p-6 m-auto shadow-xl backdrop:bg-black/50">
                    <div class="flex justify-between items-center mb-6">
                       <h2 id="client-dialog-title" class="text-xl font-bold text-[#10264B]"> Ajouter un client</h2>
                    </div>

                    <form method="POST" action="" class="space-y-4">
                        <input type="hidden" name="ancienne_ref" id="ancienne_ref">
                        <?php if (!empty($errors) && !isset($errors['suppression'])): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 rounded-lg p-4">
                                <ul class="list-disc pl-5">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= e($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ref_carnet" class="block text-sm font-medium mb-2">Référence client *</label>
                                <input type="text" id="ref_carnet" name="ref_carnet" maxlength="10" required placeholder="Ex: C011" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="nom" class="block text-sm font-medium mb-2">Nom *</label>
                                <input type="text" id="nom" name="nom" maxlength="100" required placeholder="Nom" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="prenom" class="block text-sm font-medium mb-2">Prénom * </label>
                                <input type="text" id="prenom" name="prenom" maxlength="100" required placeholder="Prénom" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="telephone" class="block text-sm font-medium mb-2"> Téléphone *</label>
                                <input type="tel" id="telephone" name="telephone" maxlength="20" required placeholder="06XXXXXXXX" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium mb-2"> Email</label>
                                <input type="email" id="email" name="email" maxlength="150" placeholder="exemple@email.com" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="ville" class="block text-sm font-medium mb-2">Ville</label>
                                <input type="text" id="ville" name="ville" maxlength="100" placeholder="Ville" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="date_permis" class="block text-sm font-medium mb-2">Date de permis</label>
                                <input type="date" id="date_permis" name="date_permis" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="source" class="block text-sm font-medium mb-2">Source</label>
                                <input type="text" id="source" name="source" maxlength="50" placeholder="Ex: Réseaux sociaux" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                        </div>

                        <div>
                            <label for="remarque" class="block text-sm font-medium mb-2"> Remarque</label>
                            <textarea id="remarque" name="remarque" rows="3" class="w-full border border-gray-200 rounded-lg p-3" placeholder="Ajouter une remarque..."></textarea>
                        </div>

                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" id="cancel-client-dialog" class="px-5 py-3 rounded-lg border border-gray-300 hover:bg-gray-100"> Annuler </button>
                            <button type="submit" name="ajouter_client" class="px-5 py-3 rounded-lg bg-blue-600 text-white hover:bg-blue-700"> Enregistrer</button>
                        </div>

                    </form>
                </dialog>
                <?php if (!empty($errors) && !isset($errors['suppression'])): ?>
                    <script> document.getElementById('client-dialog').showModal();</script>
                <?php endif; ?>

                <!-- Véhicules -->
                <section id="vehicules" class="bg-white rounded-xl p-6 shadow-sm mb-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-[#10264B]">Gestion des véhicules</h2>
                        <button type="button" id="open-vehicule-dialog" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">+ Ajouter un véhicule</button>
                    </div>

                    <div class="overflow-x-auto">
                        <?php if (isset($errorsV['suppression'])): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 rounded-lg p-4 mb-4"><?= e($errorsV['suppression']) ?></div>
                        <?php endif; ?>
                        <table class="w-full text-left">
                           <thead class="bg-slate-100 text-slate-600">
                                <tr>
                                    <th class="p-3">Immatriculation</th>
                                    <th class="p-3">Marque</th>
                                    <th class="p-3">Modèle</th>
                                    <th class="p-3">Année</th>
                                    <th class="p-3">Carburant</th>
                                    <th class="p-3">Couleur</th>
                                    <th class="p-3">Prix / jour</th>
                                    <th class="p-3">Kilométrage</th>
                                    <th class="p-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicules as $vehicule): ?>
                                    <tr class="border-b border-slate-200 hover:bg-slate-50">
                                            <td class="p-3"><?= e($vehicule['immatriculation']) ?></td>
                                            <td class="p-3"><?= e($vehicule['marque']) ?></td>
                                            <td class="p-3"><?= e($vehicule['modele']) ?></td>
                                            <td class="p-3"><?= e($vehicule['annee']) ?></td>
                                            <td class="p-3"><?= e($vehicule['carburant']) ?></td>
                                            <td class="p-3"><?= e($vehicule['couleur']) ?></td>
                                            <td class="p-3"><?= e($vehicule['prix_jour_centimes']) ?></td>
                                            <td class="p-3"><?= e($vehicule['kilometrage']) ?></td>
                                            <td class="p-3">
                                                <button type="button" class="edit-vehicule-button text-blue-600 hover:text-blue-800"
                                                    data-immatriculation="<?= e($vehicule['immatriculation']) ?>"
                                                    data-marque="<?= e($vehicule['marque']) ?>"
                                                    data-modele="<?= e($vehicule['modele']) ?>"
                                                    data-annee="<?= e($vehicule['annee']) ?>"
                                                    data-carburant="<?= e($vehicule['carburant']) ?>"
                                                    data-couleur="<?= e($vehicule['couleur'] ?? '') ?>"
                                                    data-prix="<?= e($vehicule['prix_jour_centimes']) ?>"
                                                    data-kilometrage="<?= e($vehicule['kilometrage']) ?>"
                                                >Modifier
                                                </button>
                                                <form method="POST" onsubmit="return confirm('Voulez-vous vraiment supprimer ce véhicule ?');">
                                                    <input type="hidden" name="immatriculation_supprimer" value="<?= e($vehicule['immatriculation']) ?>">
                                                    <button type="submit" name="supprimer_vehicule" class="text-red-600 hover:text-red-800"> Supprimer</button>
                                                </form>
                                            </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                                
                            
                        </table>
                    </div>
                </section>

                <dialog id="vehicule-dialog" class="w-full max-w-2xl rounded-2xl p-6 m-auto shadow-xl backdrop:bg-black/50">
                    <div class="flex justify-between items-center mb-6">
                        <h2 id="vehicule-dialog-title" class="text-xl font-bold text-[#10264B]"> Ajouter un véhicule </h2>
                    </div>

                    <form method="POST" action="" class="space-y-4">
                        <input type="hidden" name="ancienne_immatriculation" id="ancienne_immatriculation">
                        <?php if (!empty($errorsV)): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 rounded-lg p-4">
                                <ul class="list-disc pl-5">
                                    <?php foreach ($errorsV as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="immatriculation" class="block text-sm font-medium mb-2"> Immatriculation * </label>
                                <input type="text" id="immatriculation" name="immatriculation" required placeholder="12345-A-6" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="marque" class="block text-sm font-medium mb-2"> Marque *</label>
                                <input type="text" id="marque" name="marque" maxlength="50" required placeholder="Ex: Dacia" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="modele" class="block text-sm font-medium mb-2"> Modèle * </label>
                                <input type="text" id="modele" name="modele" maxlength="100" required placeholder="Ex: Logan" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="annee" class="block text-sm font-medium mb-2"> Année *</label>
                                <input type="number" id="annee" name="annee" required placeholder="Ex: 2022" class="w-full border border-gray-200 rounded-lg p-3"> 
                            </div>
                            <div>
                                <label for="carburant" class="block text-sm font-medium mb-2"> Carburant *</label>
                                <input type="text" id="carburant" name="carburant" maxlength="30" required placeholder="Ex: Diesel" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="couleur" class="block text-sm font-medium mb-2"> Couleur</label>
                                <input type="text" id="couleur" name="couleur" maxlength="30" placeholder="Ex: Blanc" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="prix_jour_centimes" class="block text-sm font-medium mb-2"> Prix par jour (centimes) *</label>
                                <input type="number" id="prix_jour_centimes" name="prix_jour_centimes" required placeholder="Ex: 30000" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="kilometrage" class="block text-sm font-medium mb-2"> Kilométrage * </label>
                                <input type="number" id="kilometrage" name="kilometrage" min="0" required placeholder="Ex: 45000" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" id="cancel-vehicule-dialog" class="px-5 py-3 rounded-lg border border-gray-300 hover:bg-gray-100"> Annuler</button>
                            <button type="submit" name="ajouter_vehicule" class="px-5 py-3 rounded-lg bg-blue-600 text-white hover:bg-blue-700"> Enregistrer</button>

                        </div>

                    </form>
                </dialog>
                <?php if (!empty($errorsV) && !isset($errorsV['suppression'])): ?>
                    <script>
                        window.addEventListener('DOMContentLoaded', () => {
                            document.getElementById('vehicule-dialog').showModal();
                        });
                    </script>
                <?php endif; ?>

                <!-- Réservations -->
                <section id="reservations" class="bg-white rounded-xl p-6 shadow-sm mb-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-[#10264B]">Gestion des réservations</h2>
                        <button type="button" id="open-reservation-dialog" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">+ Nouvelle réservation</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-100 text-slate-600">
                                <tr>
                                    <th class="p-3">Référence</th>
                                    <th class="p-3">Client</th>
                                    <th class="p-3">Véhicule</th>
                                    <th class="p-3">Date début</th>
                                    <th class="p-3">Date fin</th>
                                    <th class="p-3">Prix / jour</th>
                                    <th class="p-3">Prix total</th>
                                    <th class="p-3">Caution</th>
                                    <th class="p-3">Statut</th>
                                    <th class="p-3">Date création</th>
                                    <th class="p-3">Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $reservation): ?>
                                    <tr class="border-b">
                                        <td class="p-3"><?= e($reservation['ref']) ?></td>
                                        <td class="p-3"><?= e($reservation['nom'] . ' ' . $reservation['prenom']) ?></td>
                                        <td class="p-3"><?= e($reservation['marque'] . ' ' . $reservation['modele'] . ' - ' . $reservation['immatriculation']) ?></td>
                                        <td class="p-3"><?= e($reservation['date_debut']) ?></td>
                                        <td class="p-3"><?= e($reservation['date_fin']) ?></td>
                                        <td class="p-3"><?= e($reservation['prix_jour_centimes']) ?> centimes</td>
                                        <td class="p-3"> <?= e($reservation['prix_total_centimes']) ?> centimes</td>
                                        <td class="p-3"><?= e($reservation['caution_centimes']) ?> centimes</td>
                                        <td class="p-3">
                                            <form method="POST" action="" class="flex flex-col gap-2">
                                                <input type="hidden" name="ref" value="<?= e($reservation['ref']) ?>" >
                                                <select name="statut" class="border rounded-lg p-2" onchange="this.form.submit()">
                                                    <option value="en_attente" <?= $reservation['statut'] === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                                                    <option value="confirmee" <?= $reservation['statut'] === 'confirmee' ? 'selected' : '' ?>>Confirmée</option>
                                                    <option value="en_cours" <?= $reservation['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                                    <option value="terminee" <?= $reservation['statut'] === 'terminee' ? 'selected' : '' ?>>Terminée</option>
                                                    <option value="annulee" <?= $reservation['statut'] === 'annulee' ? 'selected' : '' ?>>Annulée</option>
                                                </select>
                                                <input type="hidden" name="modifier_statut" value="1">
                                            </form>
                                        </td>
                                        <td class="p-3"><?= e($reservation['date_creation']) ?></td>
                                        <td class="p-3"><?= e($reservation['note'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($reservations)): ?>
                                    <tr>
                                        <td colspan="11" class="p-4 text-center text-gray-500"> Aucune réservation trouvée.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <dialog id="reservation-dialog" class="w-full max-w-2xl rounded-2xl p-6 m-auto shadow-xl backdrop:bg-black/50">
                    <div class="flex justify-between items-center mb-6">
                        <h2 id="reservation-dialog-title" class="text-xl font-bold text-[#10264B]"> Ajouter une réservation </h2>
                    </div>

                    <form method="POST" action="" class="space-y-4">
                        <?php if (!empty($errorsR)): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 rounded-lg p-4 mb-4">
                                <ul class="list-disc pl-5">
                                    <?php foreach ($errorsR as $error): ?>
                                        <li><?= e($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ref_reservation" class="block text-sm font-medium mb-2"> Référence réservation *</label>
                                <input type="text" id="ref_reservation" name="ref" maxlength="10" required placeholder="Ex: R023" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="telephone_client" class="block text-sm font-medium mb-2"> Client *</label>
                                <select id="telephone_client" name="telephone_client" required class="w-full border border-gray-200 rounded-lg p-3">
                                    <option value="">Sélectionner un client</option>
                                    <?php foreach ($clients as $client): ?>
                                        <option value="<?= e($client['telephone']) ?>">
                                            <?= e($client['nom'] . ' ' . $client['prenom'] . ' - ' . $client['telephone']) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>
                            <div>
                                <label for="immatriculation_reservation" class="block text-sm font-medium mb-2"> Véhicule *</label>
                                <select id="immatriculation_reservation" name="immatriculation" required class="w-full border border-gray-200 rounded-lg p-3">
                                    <option value="">Sélectionner un véhicule</option>
                                    <?php foreach ($vehicules as $vehicule): ?>
                                        <option value="<?= e($vehicule['immatriculation']) ?>">
                                            <?= e($vehicule['marque'] . ' ' . $vehicule['modele'] . ' - ' . $vehicule['immatriculation']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="date_debut" class="block text-sm font-medium mb-2">Date début *</label>
                                <input type="date" id="date_debut" name="date_debut" required class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="date_fin" class="block text-sm font-medium mb-2">Date fin *</label>
                                <input type="date" id="date_fin" name="date_fin" required class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="prix_reservation" class="block text-sm font-medium mb-2"> Prix par jour (centimes) *</label>
                                <input type="number" id="prix_reservation" name="prix_jour_centimes" min="20000" max="80000" required placeholder="Ex: 30000" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="caution_centimes" class="block text-sm font-medium mb-2"> Caution (centimes) *</label>
                                <input type="number" id="caution_centimes" name="caution_centimes" min="0" max="500000" required placeholder="Ex: 100000" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="statut_reservation" class="block text-sm font-medium mb-2"> Statut *</label>
                                <select id="statut_reservation" name="statut" required class="w-full border border-gray-200 rounded-lg p-3">
                                    <option value="en_attente">En attente</option>
                                    <option value="confirmee">Confirmée</option>
                                    <option value="en_cours">En cours</option>
                                    <option value="terminee">Terminée</option>
                                    <option value="annulee">Annulée</option>
                                </select>
                            </div>

                        </div>

                        <div>
                            <label for="note_reservation" class="block text-sm font-medium mb-2"> Note</label>
                            <textarea id="note_reservation" name="note" rows="3" class="w-full border border-gray-200 rounded-lg p-3" placeholder="Ajouter une note..."></textarea>
                        </div>
                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" id="cancel-reservation-dialog" class="px-5 py-3 rounded-lg border border-gray-300 hover:bg-gray-100"> Annuler </button>
                            <button type="submit" name="ajouter_reservation" class="px-5 py-3 rounded-lg bg-blue-600 text-white hover:bg-blue-700"> Enregistrer</button>
                         </div>

                    </form>
                </dialog>
                <?php if (!empty($errorsR)): ?>
                    <script>
                        window.addEventListener('DOMContentLoaded', () => {
                            document.getElementById('reservation-dialog').showModal();
                        });
                    </script>
                <?php endif; ?>

                <!-- Paiements -->
                <section id="paiements" class="bg-white rounded-xl p-6 shadow-sm mb-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-[#10264B]">Gestion des paiements</h2>
                        <button type="button" id="open-paiement-dialog" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">+ Ajouter un paiement</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-100 text-slate-600">
                                <tr>
                                    <th class="p-3">Référence</th>
                                    <th class="p-3">Réservation</th>
                                    <th class="p-3">Date paiement</th>
                                    <th class="p-3">Montant (centimes)</th>
                                    <th class="p-3">Mode de paiement</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paiements as $paiement): ?>
                                    <tr class="border-b">
                                        <td class="p-3"> <?= e($paiement['ref']) ?></td>
                                        <td class="p-3"><?= e($paiement['ref_reservation']) ?></td>
                                        <td class="p-3"><?= e($paiement['date_paiement']) ?></td>
                                        <td class="p-3"><?= e($paiement['montant_centimes']) ?></td>
                                        <td class="p-3"><?= e($paiement['mode']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($paiements)): ?>
                                    <tr>
                                        <td colspan="5" class="p-4 text-center text-gray-500">Aucun paiement trouvé.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <dialog id="paiement-dialog" class="w-full max-w-2xl rounded-2xl p-6 m-auto shadow-xl backdrop:bg-black/50">
                    <div class="flex justify-between items-center mb-6">
                        <h2 id="paiement-dialog-title" class="text-xl font-bold text-[#10264B]"> Ajouter un paiement</h2>
                    </div>

                    <form method="POST" action="" class="space-y-4">
                        <?php if (!empty($errorsP)): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 rounded-lg p-4 mb-4">
                                <ul class="list-disc pl-5">
                                    <?php foreach ($errorsP as $error): ?>
                                        <li><?= e($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ref_paiement" class="block text-sm font-medium mb-2"> Référence paiement *</label>
                                <input type="text" id="ref_paiement" name="ref" maxlength="10" required placeholder="Ex: P019" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="reservation_paiement" class="block text-sm font-medium mb-2">Réservation *</label>
                                <select id="reservation_paiement" name="ref_reservation" required class="w-full border border-gray-200 rounded-lg p-3">
                                    <option value="">Sélectionner une réservation</option>
                                    <?php foreach ($reservationsPaiement as $reservation): ?>
                                        <option value="<?= e($reservation['ref']) ?>">
                                            <?= e($reservation['ref'] . ' - ' . $reservation['telephone_client'] . ' - ' . $reservation['immatriculation']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="date_paiement" class="block text-sm font-medium mb-2"> Date paiement *</label>
                                <input type="date" id="date_paiement" name="date_paiement" required class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="montant_centimes" class="block text-sm font-medium mb-2"> Montant (centimes) * </label>
                                <input type="number" id="montant_centimes" name="montant_centimes" min="1" required placeholder="Ex: 150000" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="mode_paiement" class="block text-sm font-medium mb-2">Mode de paiement *</label>
                                <select id="mode_paiement" name="mode" required class="w-full border border-gray-200 rounded-lg p-3">
                                    <option value="">Sélectionner un mode</option>
                                    <option value="especes">Espèces</option>
                                    <option value="carte">Carte</option>
                                    <option value="virement">Virement</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" id="cancel-paiement-dialog" class="px-5 py-3 rounded-lg border border-gray-300 hover:bg-gray-100"> Annuler</button>
                            <button type="submit" name="ajouter_paiement" class="px-5 py-3 rounded-lg bg-blue-600 text-white hover:bg-blue-700"> Enregistrer</button>
                        </div>

                    </form>
                </dialog>
                <?php if (!empty($errorsP)): ?>
                    <script>
                        window.addEventListener('DOMContentLoaded', () => {
                            document.getElementById('paiement-dialog').showModal();
                        });
                    </script>
                <?php endif; ?>

                <!-- Entretiens -->
                <section id="entretiens" class="bg-white rounded-xl p-6 shadow-sm mb-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-[#10264B]">Gestion des entretiens</h2>
                        <button type="button" id="open-entretien-dialog" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700"> + Ajouter un entretien</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-100 text-slate-600">
                                <tr>
                                    <th class="p-3">Référence</th>
                                    <th class="p-3">Véhicule</th>
                                    <th class="p-3">Type</th>
                                    <th class="p-3">Date prévue</th>
                                    <th class="p-3">Date réalisée</th>
                                    <th class="p-3">Coût (centimes)</th>
                                    <th class="p-3">Détails</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entretiens as $entretien): ?>
                                    <tr class="border-b">
                                        <td class="p-3"><?= e($entretien['ref']) ?></td>
                                        <td class="p-3">
                                            <?= e($entretien['immatriculation']) ?>
                                            - <?= e($entretien['marque']) ?>
                                            <?= e($entretien['modele']) ?>
                                        </td>
                                        <td class="p-3"><?= e($entretien['type']) ?></td>
                                        <td class="p-3"><?= e($entretien['date_prevue']) ?></td>
                                        <td class="p-3"><?= e($entretien['date_realisee'] ?? '') ?: '-' ?></td>
                                        <td class="p-3"><?= e($entretien['cout_centimes']) ?></td>
                                        <td class="p-3"><?= e($entretien['detail'] ?? '') ?: '-' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($entretiens)): ?>
                                    <tr>
                                        <td colspan="7" class="p-4 text-center text-gray-500"> Aucun entretien trouvé.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <dialog id="entretien-dialog" class="w-full max-w-2xl rounded-2xl p-6 m-auto shadow-xl backdrop:bg-black/50">
                    <div class="flex justify-between items-center mb-6">
                        <h2 id="entretien-dialog-title" class="text-xl font-bold text-[#10264B]"> Ajouter un entretien</h2>
                    </div>
                    <form method="POST" action="" class="space-y-4" novalidate>
                        <?php if (!empty($errorsE)): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 rounded-lg p-4 mb-4">
                                <ul class="list-disc pl-5">
                                    <?php foreach ($errorsE as $error): ?>
                                        <li><?= e($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ref_entretien" class="block text-sm font-medium mb-2">Référence entretien *</label>
                                <input type="text" id="ref_entretien" name="ref" maxlength="10" required placeholder="Ex: E010" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="immatriculation_entretien" class="block text-sm font-medium mb-2"> Véhicule *</label>
                                <select id="immatriculation_entretien" name="immatriculation" required class="w-full border border-gray-200 rounded-lg p-3">
                                    <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicules as $vehicule): ?>
                                            <option value="<?= e($vehicule['immatriculation']) ?>">
                                                <?= e($vehicule['immatriculation']) ?>
                                                - <?= e($vehicule['marque']) ?>
                                                <?= e($vehicule['modele']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="type_entretien" class="block text-sm font-medium mb-2">Type d'entretien *</label>
                                <input type="text" id="type_entretien" name="type" maxlength="100" required placeholder="Ex: Vidange" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="date_prevue" class="block text-sm font-medium mb-2"> Date prévue *</label>
                                <input type="date" id="date_prevue" name="date_prevue" required class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="date_realisee" class="block text-sm font-medium mb-2"> Date réalisée</label>
                                <input type="date" id="date_realisee" name="date_realisee" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                            <div>
                                <label for="cout_centimes" class="block text-sm font-medium mb-2"> Coût (centimes) * </label>
                                <input type="number" id="cout_centimes" name="cout_centimes" min="0" required placeholder="Ex: 50000" class="w-full border border-gray-200 rounded-lg p-3">
                            </div>
                        </div>
                        <div>
                            <label for="detail_entretien" class="block text-sm font-medium mb-2"> Détails</label>
                            <textarea id="detail_entretien" name="detail" rows="3" class="w-full border border-gray-200 rounded-lg p-3" placeholder="Ajouter des détails..."></textarea>
                        </div>

                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" id="cancel-entretien-dialog" class="px-5 py-3 rounded-lg border border-gray-300 hover:bg-gray-100"> Annuler</button>
                            <button type="submit" name="ajouter_entretien" class="px-5 py-3 rounded-lg bg-blue-600 text-white hover:bg-blue-700"> Enregistrer </button>

                        </div>

                    </form>
                </dialog>
                <?php if (!empty($errorsE)): ?>
                    <script>
                        window.addEventListener('DOMContentLoaded', () => {
                            document.getElementById('entretien-dialog').showModal();
                        });
                    </script>
                <?php endif; ?>

                <footer class="mt-10 border-t border-slate-200 py-6 text-center">
                    <p class="text-sm text-slate-500">© 2026 <span class="font-semibold text-[#10264B]">Kraya</span>.Tous droits réservés.</p>
                    <p class="text-xs text-slate-400 mt-2">Agence de location de voitures à Nador</p>
                </footer>
        </main>
    </div>
    <script>
        // Récupérer les boutons et les dialogs
        const dialogs = [
            {
                openButton: "open-client-dialog",
                dialog: "client-dialog",
                cancelButton: "cancel-client-dialog"
            },
            {
                openButton: "open-vehicule-dialog",
                dialog: "vehicule-dialog",
                cancelButton: "cancel-vehicule-dialog"
            },
            {
                openButton: "open-reservation-dialog",
                dialog: "reservation-dialog",
                cancelButton: "cancel-reservation-dialog"
            },
            {
                openButton: "open-paiement-dialog",
                dialog: "paiement-dialog",
                cancelButton: "cancel-paiement-dialog"
            },
            {
                openButton: "open-entretien-dialog",
                dialog: "entretien-dialog",
                cancelButton: "cancel-entretien-dialog"
            }
        ];
        // Ouvrir et fermer chaque dialog
        dialogs.forEach(function(item) {
            const openButton = document.getElementById(item.openButton);
            const dialog = document.getElementById(item.dialog);
            const cancelButton = document.getElementById(item.cancelButton);
            openButton.addEventListener("click", function() {
                if (item.dialog === "client-dialog") {
                    document.getElementById("client-dialog-title").textContent = "Ajouter un client";
                    document.getElementById("ancienne_ref").value = "";
                }
                dialog.showModal();
            });
            cancelButton.addEventListener("click", function() {
                dialog.close();
            });
        });
        const editButtons = document.querySelectorAll(".edit-client");
        editButtons.forEach(function(button) {
            button.addEventListener("click", function() {
                const reference = button.dataset.ref;
                document.getElementById("ancienne_ref").value = reference;
                document.getElementById("ref_carnet").value = button.dataset.ref;
                document.getElementById("nom").value = button.dataset.nom;
                document.getElementById("prenom").value = button.dataset.prenom;
                document.getElementById("telephone").value = button.dataset.telephone;
                document.getElementById("email").value = button.dataset.email;
                document.getElementById("ville").value = button.dataset.ville;
                document.getElementById("date_permis").value = button.dataset.date;
                document.getElementById("source").value = button.dataset.source;
                document.getElementById("remarque").value = button.dataset.remarque;
                document.getElementById("ancienne_ref").value = reference;
                document.getElementById("client-dialog-title").textContent = "Modifier un client";
                document.getElementById("client-dialog").showModal();
            });
        });
        const sidebar = document.getElementById("sidebar");
        const openSidebar = document.getElementById("open-sidebar");
        const overlay = document.getElementById("sidebar-overlay");

        openSidebar.addEventListener("click", function() {
            sidebar.classList.remove("-translate-x-full");
            overlay.classList.remove("hidden");
        });

        overlay.addEventListener("click", function() {
            sidebar.classList.add("-translate-x-full");
            overlay.classList.add("hidden");
        });

        const editVehiculeButtons = document.querySelectorAll('.edit-vehicule-button');
        editVehiculeButtons.forEach(button => {
            button.addEventListener('click', () => {
                const dialog = document.getElementById('vehicule-dialog');
                document.getElementById('vehicule-dialog-title').textContent = 'Modifier un véhicule';
                document.getElementById('ancienne_immatriculation').value = button.dataset.immatriculation;

                document.getElementById('immatriculation').value = button.dataset.immatriculation;
                document.getElementById('marque').value = button.dataset.marque;
                document.getElementById('modele').value = button.dataset.modele;
                document.getElementById('annee').value = button.dataset.annee;
                document.getElementById('carburant').value = button.dataset.carburant;
                document.getElementById('couleur').value = button.dataset.couleur;
                document.getElementById('prix_jour_centimes').value = button.dataset.prix;
                document.getElementById('kilometrage').value = button.dataset.kilometrage;

                dialog.showModal();
            });
        });
    </script>

</body>
</html>