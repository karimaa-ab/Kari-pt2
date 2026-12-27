<?php

function handleEntretienActions(PDO $pdo) {
    $errors = [];

    if (isset($_POST['ajouter_entretien'])) {
        $ref = trim($_POST['ref'] ?? '');
        $immatriculation = trim($_POST['immatriculation'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $date_prevue = $_POST['date_prevue'] ?? '';
        $date_realisee = $_POST['date_realisee'] ?? '';
        $cout_centimes = $_POST['cout_centimes'] ?? '';
        $detail = trim($_POST['detail'] ?? '');

        // Validation de la référence
        if ($ref === '' || strlen($ref) > 10) {
            $errors['ref'] = 'La référence est obligatoire (10 caractères maximum).';
        }
        // Validation du véhicule
        if ($immatriculation === '') {
            $errors['immatriculation'] = 'Veuillez sélectionner un véhicule.';
        }
        // Validation du type
        if ($type === '' || mb_strlen($type) > 100) {
            $errors['type'] = 'Le type est obligatoire (100 caractères maximum).';
        }
        // Validation de la date prévue
        if ($date_prevue === '') {
            $errors['date_prevue'] = 'La date prévue est obligatoire.';
        }
        // Validation du coût
        $cout = filter_var($cout_centimes, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0]
        ]);
        if ($cout === false) {
            $errors['cout_centimes'] = 'Le coût doit être un entier positif ou égal à zéro.';
        } 

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM vehicule WHERE immatriculation = :immatriculation");
                $stmt->execute([':immatriculation' => $immatriculation]);
                if ($stmt->fetchColumn() == 0) {
                    $errors['immatriculation'] = 'Le véhicule sélectionné n’existe pas.';
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors['general'] = 'Une erreur est survenue lors de la vérification du véhicule.';
            }
        }
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO entretien (ref,immatriculation, type,date_prevue,date_realisee, cout_centimes, detail )
                VALUES ( :ref, :immatriculation, :type,:date_prevue, :date_realisee,:cout_centimes, :detail)"
                );
                $stmt->execute([
                    ':ref' => $ref,
                    ':immatriculation' => $immatriculation,
                    ':type' => $type,
                    ':date_prevue' => $date_prevue,
                    ':date_realisee' => $date_realisee !== '' ? $date_realisee : null,
                    ':cout_centimes' => $cout,
                    ':detail' => $detail !== '' ? $detail : null
                ]);
                redirect('index.php');
            } catch (PDOException $e) {
                error_log($e->getMessage());
                if ($e->getCode() === '23000') {
                    $errors['general'] = 'Cette référence existe déjà ou les données sont invalides.';
                } else {
                    $errors['general'] = 'Une erreur est survenue lors de l’ajout de l’entretien.';
                }
            }
        }
    }
    return $errors;
}