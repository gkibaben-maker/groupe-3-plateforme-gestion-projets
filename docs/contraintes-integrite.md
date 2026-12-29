# Contraintes d'intégrité

## 1. Contraintes de domaine
- progression d'une tâche : entre 0 et 100
- budget d'un projet : positif ou nul
- statut d'un projet : en_cours, termine, en_pause, annule
- statut d'une tâche : a_faire, en_cours, en_revue, terminee
- priorité d'une tâche : basse, moyenne, haute, urgente
- rôle d'un utilisateur : admin, chef_projet, membre, client
- email : format valide

## 2. Contraintes d'unicité
- email d'un utilisateur unique
- un utilisateur ne peut pas être assigné deux fois à la même tâche
- un utilisateur ne peut pas participer deux fois au même projet
- un utilisateur ne peut pas appartenir deux fois à la même équipe

## 3. Contraintes de non-nullité
- titre d'un projet, d'une activité et d'une tâche obligatoires
- nom, prénom, email et mot de passe d'un utilisateur obligatoires
- contenu d'un commentaire obligatoire
- nom et chemin d'un document obligatoires

## 4. Contraintes référentielles
- le chef d'un projet doit exister dans UTILISATEUR
- une activité doit appartenir à un projet existant
- une tâche doit appartenir à une activité existante
- un commentaire doit être écrit par un utilisateur existant
- un document doit être déposé par un utilisateur existant
- on ne supprime pas un utilisateur chef de projet sans réassigner ses projets

## 5. Contraintes temporelles
- date_fin_prevue >= date_debut pour un projet
- date_fin >= date_debut pour une activité
- date_echeance d'une tâche >= date_creation
- les dates d'une tâche doivent rester dans les dates du projet

## 6. Contraintes métier
- un commentaire concerne un projet OU une tâche, pas les deux à la fois
- un document est joint à un projet OU une tâche, pas les deux à la fois
- une tâche terminée doit avoir une progression de 100
- un projet terminé doit avoir toutes ses tâches terminées
- seul le chef de projet ou un admin peut clôturer un projet
