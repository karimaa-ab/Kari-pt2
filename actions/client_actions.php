<?php
 function handleClientActions(PDO $pdo){

    $errors =[];
    if(isset($_POST['ajouter_client'])){
        $ref_carnet = $_POST['ref_carnet'];
        $ancienne_ref = $_POST['ancienne_ref'] ?? '';

        $nom =trim( $_POST['nom']);
        if(mb_strlen($nom) < 2 || mb_strlen($nom) > 40){
            $errors['nom'] = 'Le nom doit contenir entre 2 et 40 caractères.';
        }
        $prenom = $_POST['prenom'];
        $telephone = trim($_POST['telephone']);
        if(!preg_match('/^06[0-9]{8}$/', $telephone)){
            $errors['telephone'] = 'Le téléphone doit contenir 10 chiffres et commencer par 06.';
        }
        $email = $_POST['email'];
        $ville = $_POST['ville'];
        $date_permis = $_POST['date_permis'];
        $source = $_POST['source'];
        $remarque = $_POST['remarque'];
      if(empty($errors)){
        if($ancienne_ref === ''){
            $sql = "INSERT INTO client (ref_carnet, nom, prenom, telephone, email, ville, date_permis, source, remarque)
                VALUES ( :ref_carnet, :nom, :prenom, :telephone, :email, :ville, :date_permis, :source, :remarque)";
        }else{   
            $sql = "UPDATE client SET ref_carnet = :ref_carnet, nom = :nom, prenom = :prenom, telephone = :telephone, email = :email, ville = :ville, date_permis = :date_permis, source = :source, remarque = :remarque WHERE ref_carnet = :ancienne_ref";
        }    

        $stmt = $pdo->prepare($sql);
        $values= [
            ':ref_carnet' => $ref_carnet,
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':telephone' => $telephone,
            ':email' => $email,
            ':ville' => $ville,
            ':date_permis' => $date_permis,
            ':source' => $source,
            ':remarque' => $remarque
        ];
        if($ancienne_ref !== ''){
            $values[':ancienne_ref'] = $ancienne_ref;
        }
        $stmt->execute($values);
        redirect('index.php');
        }else{
            $_SESSION['errors'] = $errors;
            redirect('index.php');
      }
    }
    return $errors;
 }   