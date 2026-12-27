<?php

function handlePaiementActions(PDO $pdo) {
    $errors = [];

    if (isset($_POST['ajouter_paiement'])) {
        $ref = trim($_POST['ref'] ?? '');
        $ref_reservation = trim($_POST['ref_reservation'] ?? '');
        $date_paiement = $_POST['date_paiement'] ?? '';
        $montant_centimes = $_POST['montant_centimes'] ?? '';
        $mode = $_POST['mode'] ?? '';

        if ($ref === '' || strlen($ref) > 10) {
            $errors['ref'] = 'La référence est obligatoire (10 caractères maximum).';
        }
        if ($ref_reservation === '') {
            $errors['ref_reservation'] = 'Veuillez sélectionner une réservation.';
        }
        if ($date_paiement === '') {
            $errors['date_paiement'] = 'La date de paiement est obligatoire.';
        }
        $montant = filter_var($montant_centimes, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        if ($montant === false) {
            $errors['montant'] = 'Le montant doit être un entier supérieur à zéro.';
        }
        $modes = ['especes', 'carte', 'virement'];
        if (!in_array($mode, $modes, true)) {
            $errors['mode'] = 'Le mode de paiement est invalide.';
        }

        if (empty($errors)) {
            try {
                // Vérifier l'existence de la réservation
                $stmt = $pdo->prepare( "SELECT ref FROM reservation WHERE ref = :ref" );
                $stmt->execute([':ref' => $ref_reservation]);
                if (!$stmt->fetch()) {
                    $errors['ref_reservation'] = 'La réservation sélectionnée n’existe pas.';
                } else {
                    // Calculer le montant restant
                    $stmt = $pdo->prepare("SELECT r.ref,
                            DATEDIFF(r.date_fin, r.date_debut) * r.prix_jour_centimes AS prix_total,
                            COALESCE(SUM(p.montant_centimes), 0) AS total_paye
                        FROM reservation r
                        LEFT JOIN paiement p ON r.ref = p.ref_reservation
                        WHERE r.ref = :ref
                        GROUP BY r.ref, r.date_debut, r.date_fin, r.prix_jour_centimes"
                    );
                    $stmt->execute([':ref' => $ref_reservation]);
                    $reservation = $stmt->fetch();
                    $prix_total = (int) $reservation['prix_total'];
                    $total_paye = (int) $reservation['total_paye'];
                    $reste_du = $prix_total - $total_paye;
                    if ($montant > $reste_du) {
                        $errors['montant'] = 'Le montant dépasse le reste dû. Reste à payer : ' . $reste_du . ' centimes.';
                    }
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors['general'] = 'Une erreur est survenue lors de la vérification du paiement.';
            }
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO paiement ( ref, ref_reservation,date_paiement,montant_centimes,mode)
                    VALUES ( :ref,:ref_reservation,:date_paiement,:montant_centimes,:mode)"
                );
                $stmt->execute([
                    ':ref' => $ref,
                    ':ref_reservation' => $ref_reservation,
                    ':date_paiement' => $date_paiement,
                    ':montant_centimes' => $montant,
                    ':mode' => $mode
                ]);
                redirect('index.php');
            } catch (PDOException $e) {
                error_log($e->getMessage());
                if ($e->getCode() === '23000') {
                    $errors['general'] = 'Cette référence de paiement existe déjà ou les données sont invalides.';
                } else {
                    $errors['general'] = 'Une erreur est survenue lors de l’ajout du paiement.';
                }
            }
        }
    }

    return $errors;
}