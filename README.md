# WooCommerce Stock Update Email Notifier

WooCommerce Stock Update Email Notifier est un plugin WordPress qui surveille en continu les variations de stock de vos produits WooCommerce et envoie des emails modernes aux destinataires de votre choix. Il fonctionne avec les modifications effectuées depuis l'interface d'administration, l'application mobile, l'API REST ou les automatisations basées sur les commandes.

## Fonctionnalités

- **Surveillance approfondie du stock** : détection des changements via `includes/class-wsu-stock-monitor.php`, pour les produits simples et les variations.
- **Emails WooCommerce personnalisés** : gérés par `includes/class-wsu-email-stock-update.php` avec modèles HTML et texte (`templates/emails/`).
- **Page de configuration dédiée** : `includes/class-wsu-admin-settings.php` ajoute un écran dans WooCommerce pour définir les destinataires.
- **Contexte riche dans les notifications** : ancien et nouveau stock, différence, source de la modification, acteur, liens rapides vers le produit.
- **Hooks & filtres** : personnalisation via le hook `wsu_stock_notifier_stock_changed` et les filtres de couleur `wsu_stock_notifier_brand_color`, `wsu_stock_notifier_border_color`, `wsu_stock_notifier_accent_color`.

## Prérequis

- WordPress ≥ 5.8
- WooCommerce activé
- PHP ≥ 7.4

## Installation

1. Copier le dossier `woocommerce-stock-update-email-notifier` dans `wp-content/plugins/`.
2. Activer le plugin dans **Extensions → Extensions installées**.
3. Ouvrir **WooCommerce → Stock – Notifications** pour saisir les adresses email de destination.

## Configuration

- **Destinataires** : entrez une ou plusieurs adresses (séparées par virgule, point-virgule ou retour à la ligne). Les adresses sont validées avant enregistrement.
- **Emails WooCommerce** : dans **WooCommerce → Réglages → Emails**, ajustez l'activation, le sujet ou le titre de « Notification de mise à jour du stock ».

## Personnalisation

- **Couleurs** : appliquez vos couleurs de marque via les filtres :
  ```php
  add_filter( 'wsu_stock_notifier_brand_color', fn() => '#1d4ed8' );
  add_filter( 'wsu_stock_notifier_border_color', fn() => '#bfdbfe' );
  add_filter( 'wsu_stock_notifier_accent_color', fn() => '#22c55e' );
  ```
- **Traitement personnalisé** : écoutez `wsu_stock_notifier_stock_changed` pour déclencher d'autres intégrations :
  ```php
  add_action( 'wsu_stock_notifier_stock_changed', function( array $context, WC_Product $product ) {
      // Votre logique additionnelle (ex : webhook, log personnalisé, etc.).
  }, 10, 2 );
  ```

## Tests recommandés

- **Mise à jour manuelle** du stock dans l'admin WooCommerce.
- **Commande client** provoquant une réduction automatique du stock.
- **App ou API REST** pour vérifier la détection via `REST_REQUEST`.
- **Variations** pour confirmer que les attributs apparaissent correctement dans les emails.

## Développement

- Initialisation principale : `woocommerce-stock-update-email-notifier.php` instancie `WSU_Plugin`.
- Textes traduisibles : text-domain `wsu-stock-notifier`. Les fichiers de langue peuvent être placés dans `languages/`.
- Licence : [GPL v3](LICENSE).

## Auteur

Développé par **Louis Isaac DIOUF** — [github.com/i2sac](https://github.com/i2sac)
