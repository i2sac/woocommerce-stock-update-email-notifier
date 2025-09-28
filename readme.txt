=== WooCommerce Stock Update Email Notifier ===
Contributors: i2sac
Donate link: https://github.com/i2sac
Tags: woocommerce, stock, inventory, email, notifications, admin
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Notifier de mise à jour du stock pour WooCommerce qui envoie des emails modernes aux destinataires configurés dès qu'un stock est modifié.

== Description ==

WooCommerce Stock Update Email Notifier surveille les modifications de stock de vos produits (dans l'admin, via l'application mobile, l'API REST, les commandes WooCommerce, etc.) et envoie une notification email élégante avec les détails suivants :

* Produit concerné (supporte les produits simples et variations)
* Ancien stock, nouveau stock et différence (positive ou négative)
* Source de la modification (dashboard, commande, API REST...)
* Acteur ayant déclenché la mise à jour (administrateur, client via commande, automatisation)
* Liens rapides pour voir ou modifier le produit et gérer les destinataires

Les destinataires sont configurables dans une page dédiée accessible depuis le menu WooCommerce.

== Installation ==

1. Téléchargez le dossier `woocommerce-stock-update-email-notifier` dans le répertoire `wp-content/plugins/` de votre site.
2. Activez le plugin via le menu « Extensions » de WordPress.
3. Rendez-vous dans **WooCommerce → Stock – Notifications** pour définir la liste des adresses email qui recevront les alertes.

== Configuration ==

* **Destinataires** : saisissez une ou plusieurs adresses séparées par des virgules, points-virgules ou retours à la ligne. Seules les adresses valides sont enregistrées.
* **WooCommerce → Réglages → Emails** : ajustez l'activation, le sujet et le titre de l'email personnalisé "Notification de mise à jour du stock" si nécessaire.

== Tests recommandés ==

Pour valider le bon fonctionnement :

1. **Mise à jour manuelle** : modifiez le stock d'un produit simple depuis l'admin WooCommerce et observez la réception de l'email.
2. **Commande client** : passez une commande et marquez-la comme terminée pour vérifier la réduction automatique du stock et l'envoi de l'email.
3. **API / Application mobile** : mettez à jour le stock via l'application WooCommerce ou l'API REST. L'email doit préciser que la source est l'API.
4. **Variations** : ajustez le stock d'une variation pour confirmer que les attributs sont présents dans l'email.

== Frequently Asked Questions ==

= Où définir les destinataires ? =
Dans le menu **WooCommerce → Stock – Notifications**. Les adresses saisies ici remplacent l'adresse email administrateur par défaut.

= Puis-je personnaliser les couleurs de l'email ? =
Oui, utilisez les filtres `wsu_stock_notifier_brand_color`, `wsu_stock_notifier_border_color` et `wsu_stock_notifier_accent_color` pour surcharger les couleurs.

= Le plugin gère-t-il les stocks désactivés ? =
Il ignore les produits pour lesquels la gestion de stock n'est pas activée ou lorsque la quantité reste inchangée.

== Changelog ==

= 1.0.0 =
* Première version publique.
* Surveillance des modifications de stock (admin, commandes, API, automatisations).
* Notification email WooCommerce HTML + texte avec résumé détaillé.
* Page de réglages pour la gestion des destinataires.

== Credits ==

Développé par Louis Isaac DIOUF (https://github.com/i2sac).
