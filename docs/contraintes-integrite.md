# Contraintes d'intégrité

La dernière colonne indique où la règle est appliquée : **Base** (clé, CHECK, ENUM), **Trigger** ou **Application**. L'application vérifie aussi les règles de la base avant l'envoi, pour afficher l'erreur sous le champ concerné. Si une requête est faite directement dans phpMyAdmin, la base refuse quand même.

## 1. Contraintes de domaine
| Règle | Appliquée par |
|---|---|
| avancement d'une tâche entre 0 et 100 | Base (CHECK) |
| budget d'un projet positif ou nul | Base (CHECK) |
| statut d'un projet : En planification, En cours, En pause, Terminé | Base (ENUM) |
| statut d'une tâche : À faire, En cours, Terminé, Bloqué | Base (ENUM) |
| priorité d'un projet ou d'une tâche : Haute, Moyenne, Basse | Base (ENUM) |
| rôle d'un utilisateur : Admin, Chef de projet, Membre | Base (ENUM) |
| rôle dans un projet : Chef, Membre | Base (ENUM) |
| type d'activité : Commentaire, Mise à jour du statut, Ajout de document, Réassignation, Autre | Base (ENUM) |
| statut d'une notification : Lu, Non lu | Base (ENUM) |
| email de la forme nom@domaine.ext | Base (CHECK) |
| téléphone : chiffres et espaces, avec un + facultatif | Base (CHECK) |
| nom et prénom d'au moins 2 caractères, titre d'un projet ou d'une tâche d'au moins 3 | Base (CHECK) |
| contenu d'une activité non vide | Base (CHECK) |
| taille d'un document entre 1 Ko et 10 Mo | Base (CHECK) |
| compte actif ou désactivé (1 ou 0) | Base (CHECK) |
| type de fichier autorisé, mot de passe d'au moins 8 caractères avec lettre et chiffre | Application |

## 2. Contraintes d'unicité
| Règle | Appliquée par |
|---|---|
| email d'un utilisateur unique | Base (UNIQUE) |
| nom d'une équipe unique | Base (UNIQUE) |
| un utilisateur n'est assigné qu'une fois à une tâche | Base (clé primaire composée) |
| un utilisateur ne participe qu'une fois à un projet | Base (clé primaire composée) |
| un utilisateur n'appartient qu'une fois à une équipe | Base (clé primaire composée) |

## 3. Contraintes de non-nullité
- nom, prénom, email et rôle d'un utilisateur
- titre, budget, dates, statut, priorité et équipe d'un projet
- titre, dates, avancement, statut, priorité et projet d'une tâche
- type, contenu, date et tâche d'une activité
- nom, type, taille et date d'un document

Toutes sont appliquées par la base (NOT NULL). Le mot de passe est facultatif : un compte sans mot de passe existe mais ne peut pas se connecter.

## 4. Contraintes référentielles
| Règle | À la suppression du parent |
|---|---|
| un projet appartient à une équipe existante | refusée si l'équipe a des projets |
| une équipe a un créateur existant | refusée si l'utilisateur a créé une équipe |
| une tâche appartient à un projet existant | les tâches sont supprimées avec le projet |
| une activité appartient à une tâche existante | les activités sont supprimées avec la tâche |
| une activité ou un document a un auteur existant | conservés, l'auteur devient NULL |
| un document est joint à un projet ou une tâche existants | supprimé avec le projet ou la tâche |
| une notification concerne un utilisateur existant | supprimée avec l'utilisateur |

## 5. Contraintes temporelles
| Règle | Appliquée par |
|---|---|
| date_fin_prevue >= date_debut pour un projet | Base (CHECK) |
| date_fin_prevue >= date_debut_prevue pour une tâche | Base (CHECK) |
| les dates d'une tâche restent dans les dates de son projet | Trigger |
| les dates d'un projet ne changent pas si des tâches en sortiraient | Trigger |
| une activité n'est pas datée dans le futur | Trigger |

## 6. Contraintes métier

### Projet
| Règle | Appliquée par |
|---|---|
| le statut suit un cycle : En planification, En cours, En pause, Terminé, avec réouverture possible | Trigger |
| un projet se termine s'il a au moins une tâche et que toutes sont terminées | Trigger |
| un projet ne change pas d'équipe | Trigger |
| un projet garde au moins un chef | Trigger |
| un chef de projet a le rôle Chef de projet ou Admin | Trigger |
| un participant est un membre actif de l'équipe du projet | Trigger |
| un participant qui a des tâches ouvertes ne quitte pas le projet | Trigger |
| seul un chef du projet ou un admin peut modifier le projet | Application |

### Tâche
| Règle | Appliquée par |
|---|---|
| À faire = 0 %, Terminé = 100 %, En cours et Bloqué entre 0 et 99 % | Base (CHECK) |
| une nouvelle tâche commence au statut À faire | Trigger |
| une tâche avance seulement si son projet est En cours | Trigger |
| une tâche sans personne assignée ne démarre pas | Trigger |
| une tâche n'est assignée qu'à un participant de son projet | Trigger |
| une tâche commencée garde au moins une personne assignée | Trigger |
| une tâche ne change pas de projet, et ne change plus quand le projet est terminé | Trigger |
| un blocage est accompagné d'un motif | Application |
| un membre ne fait avancer que ses propres tâches | Application |
| un document est supprimé par son auteur, un chef du projet ou un admin, jamais dans un projet terminé | Application |
| une équipe est gérée par son créateur ou un admin | Application |

### Équipe et utilisateur
| Règle | Appliquée par |
|---|---|
| on ne quitte pas une équipe tant qu'on participe à un de ses projets non terminés | Trigger |
| la plateforme garde au moins un administrateur actif | Trigger |
| un compte qui a des tâches ouvertes ou dirige un projet non terminé ne peut pas être désactivé | Trigger |
| un compte désactivé ne peut pas se connecter | Application |

### Historique, documents et notifications
| Règle | Appliquée par |
|---|---|
| un document est joint à un projet OU une tâche, exactement un des deux | Trigger |
| l'auteur d'une activité participe au projet ou est admin | Trigger |
| une activité ne peut être ni modifiée ni effacée | Trigger |
| tout changement de statut d'une tâche est inscrit dans l'historique | Trigger |
| nouvelle tâche, changement de statut, commentaire et document créent une notification | Trigger |

Les 19 triggers sont dans [sql/triggers.sql](../sql/triggers.sql). Chacun renvoie un message en français quand il refuse une action.
