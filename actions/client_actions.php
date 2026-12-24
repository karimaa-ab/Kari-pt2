<?php
 function handleClientActions(PDO $pdo){

     if(isset($_POST['ajouter_client'])){
        $ref_carnet = $_POST['ref_carnet'];
        $nom = $_POST['nom'];
        $prenom = $_POST['prenom'];
        $telephone = $_POST['telephone'];
        $email = $_POST['email'];
        $ville = $_POST['ville'];
        $date_permis = $_POST['date_permis'];
        $source = $_POST['source'];
        $remarque = $_POST['remarque'];

        $sql = "INSERT INTO client (ref_carnet, nom, prenom, telephone, email, ville, date_permis, source, remarque)
            VALUES ( :ref_carnet, :nom, :prenom, :telephone, :email, :ville, :date_permis, :source, :remarque)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':ref_carnet' => $ref_carnet,
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':telephone' => $telephone,
            ':email' => $email,
            ':ville' => $ville,
            ':date_permis' => $date_permis,
            ':source' => $source,
            ':remarque' => $remarque
        ]);
        redirect('index.php');
    }
 }   