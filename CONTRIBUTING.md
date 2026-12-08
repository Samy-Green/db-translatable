# Contribuer

Merci de votre intérêt pour DB-Translatable !

## Mise en place

```bash
git clone https://github.com/Samy-Green/db-translatable.git
cd db-translatable
composer install
```

## Avant d'ouvrir une Pull Request

1. **Tests** : toute correction ou fonctionnalité est accompagnée d'un test Pest dans `tests/Features`.

   ```bash
   composer test
   ```

2. **Style** : le code suit le preset Laravel de Pint (PSR-12, indentation de 4 espaces).

   ```bash
   composer format
   ```

3. **Commentaires** : les commentaires du code et la documentation sont rédigés en français.

4. **Changelog** : décrivez votre changement dans la section « Non publié » de `CHANGELOG.md`.

5. **Compatibilité** : le package supporte PHP 8.2+ et Laravel 11, 12 et 13 ; la CI vérifie toute la matrice. Le SQL brut doit rester portable (SQLite, MySQL, PostgreSQL) et passer ses valeurs en bindings.

## Signaler une faille de sécurité

Ne créez pas d'issue publique : écrivez à bouleluciole@gmail.com.
