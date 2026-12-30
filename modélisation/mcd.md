# MCD - Modèle Conceptuel des Données

Schéma : [mcd.png](mcd.png) (version vectorielle : [mcd.svg](mcd.svg))

![MCD](mcd.png)

## Entités
- UTILISATEUR (id_utilisateur, nom, prenom, email, telephone, mot_de_passe, actif, role, date_inscription)
- EQUIPE (id_equipe, nom, description, date_creation)
- PROJET (id_projet, titre, description, budget, date_debut, date_fin_prevue, statut, priorite)
- TACHE (id_tache, titre, description, date_debut_prevue, date_fin_prevue, avancement, statut, priorite)
- ACTIVITE (id_activite, type, contenu, date_heure)
- DOCUMENT (id_document, nom_fichier, type, taille_ko, date_upload)
- NOTIFICATION (id_notification, message, type, statut, date_heure)

## Associations et cardinalités
| Association | Entité 1 | Card. | Entité 2 | Card. | Propriétés |
|---|---|---|---|---|---|
| CREER | UTILISATEUR | 0,n | EQUIPE | 1,1 | |
| APPARTENIR | UTILISATEUR | 0,n | EQUIPE | 0,n | date_adhesion |
| GERER | EQUIPE | 0,n | PROJET | 1,1 | |
| PARTICIPER | UTILISATEUR | 0,n | PROJET | 1,n | role_dans_projet, date_affectation |
| CONTENIR | PROJET | 0,n | TACHE | 1,1 | |
| ASSIGNER | UTILISATEUR | 0,n | TACHE | 0,n | date_assignation |
| GENERER | TACHE | 0,n | ACTIVITE | 1,1 | |
| REALISER | UTILISATEUR | 0,n | ACTIVITE | 0,1 | |
| JOINDRE_PROJET | PROJET | 0,n | DOCUMENT | 0,1 | |
| JOINDRE_TACHE | TACHE | 0,n | DOCUMENT | 0,1 | |
| DEPOSER | UTILISATEUR | 0,n | DOCUMENT | 0,1 | |
| RECEVOIR | UTILISATEUR | 0,n | NOTIFICATION | 1,1 | |

## Choix de modélisation
- ASSIGNER est en 0,n côté TACHE : une tâche peut n'être assignée à personne (backlog).
- Un document est joint à un projet **ou** à une tâche, un seul des deux (contrainte d'exclusion et de totalité entre JOINDRE_PROJET et JOINDRE_TACHE).
- REALISER et DEPOSER sont en 0,1 : à la création, l'auteur est toujours connu, mais l'historique et les documents sont conservés si son compte est supprimé.
- Un commentaire est une ACTIVITE de type « Commentaire ». L'activité est le journal des actions d'une tâche.
- Le rôle est un attribut de UTILISATEUR, car la liste (Admin, Chef de projet, Membre) est fixe.
