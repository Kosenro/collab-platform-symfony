## **Fiche Projet – Plateforme Collaborative de Projets**

### **Résumé du projet**

Ce projet est une plateforme web collaborative permettant à chaque utilisateur de proposer un projet ou de contribuer aux projets d'autres utilisateurs. L'objectif est de faciliter la mise en relation autour de projets numériques open-source ou collaboratifs. Chaque projet comprend un lien vers un dépôt (Git, GitLab, etc.), une description, une liste de technologies utilisées, et éventuellement une date de rendu.

Les utilisateurs peuvent commenter les projets ou répondre à d'autres commentaires. Un système de modération permet aux administrateurs et modérateurs de désactiver des contenus problématiques. Lorsqu’un projet, un commentaire ou un utilisateur est désactivé, le contenu devient invisible pour les utilisateurs classiques (ROLE\_USER) mais reste accessible aux modérateurs et administrateurs, avec une indication spécifique.

---

### **Liste des fonctionnalités par rôle**

#### **Utilisateur non connecté**

* ✅ Consulter la liste publique des projets visibles
* ✅ Accéder aux fiches projets non désactivés
* ❌ Pas d’interactions (pas de commentaire, pas de contribution)

#### **ROLE\_USER**

* ✅ Créer un compte / se connecter
* ✅ Créer un projet
* ✅ Modifier/supprimer ses propres projets
* ✅ Commenter un projet ou un autre commentaire
* ✅ Modifier/supprimer ses propres commentaires
* ❌ Voir ou interagir avec les projets/commentaires désactivés
* ❌ Accéder aux utilisateurs désactivés

#### **ROLE\_MODERATEUR**

* ✅ Toutes les actions de ROLE\_USER
* ✅ Désactiver un projet ou un commentaire
* ✅ Voir tous les contenus désactivés avec indication
* ❌ Modifier/supprimer les projets/commentaires des autres

#### **ROLE\_ADMIN**

* ✅ Toutes les actions de ROLE\_MODERATEUR
* ✅ Modifier/supprimer n'importe quel contenu
* ✅ Désactiver un utilisateur (tous ses projets/commentaires deviennent invisibles aux autres)

---

### Tables

![Table schema](table.png)

### Schéma SQL

```sql
Table User (
  id UUID PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('ROLE_USER', 'ROLE_MODERATEUR', 'ROLE_ADMIN') DEFAULT 'ROLE_USER',
  is_disabled BOOLEAN DEFAULT FALSE
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

Table Project (
  id UUID PRIMARY KEY,
  owner_id UUID NOT NULL REFERENCES User(id),
  title VARCHAR(100) NOT NULL,
  description TEXT,
  repo_link VARCHAR(255),
  due_date DATE NULL,
  technologies TEXT,
  is_disabled BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

Table Comment (
  id UUID PRIMARY KEY,
  author_id UUID NOT NULL REFERENCES User(id),
  project_id UUID REFERENCES Project(id),
  parent_comment_id UUID REFERENCES Comment(id),
  content TEXT NOT NULL,
  is_disabled BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```


