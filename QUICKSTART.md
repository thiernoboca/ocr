# Guide de Démarrage Rapide

Ce guide vous aidera à intégrer rapidement le scanner MRZ dans votre projet RSForm.

## 🚀 Démarrage en 5 minutes

### Étape 1: Tester la démo

1. Ouvrir le fichier `examples/rsform-integration.html` dans votre navigateur:

```bash
# Option 1: Ouvrir directement le fichier
firefox examples/rsform-integration.html

# Option 2: Démarrer un serveur local
npm start
# Puis aller sur http://localhost:8000/examples/rsform-integration.html
```

2. Cliquer sur "Choisir une photo de passeport"
3. Sélectionner une image de passeport (PNG ou JPEG)
4. Observer le formulaire se remplir automatiquement !

### Étape 2: Intégrer dans votre projet RSForm

#### A. Copier les fichiers nécessaires

Copier ces fichiers dans votre projet:

```
votre-projet/
├── js/
│   ├── mrz-worker.bundle-min-wrapped.js  (depuis public/js/)
│   ├── demo.bundle-min.js                 (depuis public/js/)
│   └── rsform-mrz-integration.js          (depuis src/)
```

#### B. Ajouter les scripts dans votre HTML

```html
<!-- Avant la fermeture de </body> -->
<script src="js/mrz-worker.bundle-min-wrapped.js"></script>
<script src="js/demo.bundle-min.js"></script>
<script src="js/rsform-mrz-integration.js"></script>
```

#### C. Ajouter un champ de fichier dans votre formulaire RSForm

```html
<form id="rsform">
    <!-- Champ pour la photo du passeport -->
    <label for="passport_photo">Photo du passeport:</label>
    <input type="file" id="passport_photo" accept="image/png, image/jpeg">

    <!-- Vos champs de formulaire existants -->
    <input type="text" name="passport_number" id="passport_number">
    <input type="text" name="first_name" id="first_name">
    <input type="text" name="last_name" id="last_name">
    <input type="text" name="nationality" id="nationality">
    <input type="text" name="date_of_birth" id="date_of_birth">
    <input type="text" name="gender" id="gender">
    <input type="text" name="expiry_date" id="expiry_date">
</form>
```

#### D. Initialiser le scanner (3 lignes de code)

```html
<script>
    const scanner = new RSFormMRZScanner({ debug: true });
    scanner.attachToFileInput('#passport_photo');
</script>
```

**C'est tout ! Votre formulaire peut maintenant extraire automatiquement les informations du passeport.**

## 📝 Configuration de base

### Activer/Désactiver le remplissage automatique

```javascript
const scanner = new RSFormMRZScanner({
    autoPopulateFields: true,  // true = remplissage auto, false = manuel
    debug: true                // Affiche les logs dans la console
});
```

### Personnaliser le mapping des champs

Si vos champs ont des noms différents:

```javascript
scanner.attachToFileInput('#passport_photo', {
    documentNumber: 'mon_numero_passeport',  // au lieu de 'passport_number'
    firstName: 'prenom',                      // au lieu de 'first_name'
    lastName: 'nom',                          // au lieu de 'last_name'
    // ... etc
});
```

### Ajouter des callbacks

```javascript
const scanner = new RSFormMRZScanner({
    debug: true,
    onProgress: (status) => {
        console.log('Statut:', status);
        // Afficher une barre de progression
    },
    onSuccess: (result) => {
        console.log('Succès!', result);
        // Afficher un message de succès
    },
    onError: (error) => {
        console.error('Erreur:', error);
        // Afficher un message d'erreur
    }
});
```

## 🎨 Améliorer l'interface utilisateur

### Ajouter une barre de progression

```html
<div id="progress" style="display: none;">
    <p>Traitement en cours...</p>
    <progress></progress>
</div>

<script>
const scanner = new RSFormMRZScanner({
    onProgress: (status) => {
        document.getElementById('progress').style.display = 'block';
    },
    onSuccess: () => {
        document.getElementById('progress').style.display = 'none';
    }
});
</script>
```

### Afficher un aperçu de l'image

```html
<img id="preview" style="max-width: 100%; display: none;">

<script>
document.getElementById('passport_photo').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const preview = document.getElementById('preview');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});
</script>
```

## 🔧 Résolution de problèmes

### Les champs ne se remplissent pas

1. Vérifier que les noms des champs correspondent au mapping par défaut
2. Activer le mode debug: `debug: true`
3. Consulter la console du navigateur pour voir les erreurs

### L'image n'est pas reconnue

1. Vérifier que l'image est bien au format PNG ou JPEG
2. S'assurer que la zone MRZ est bien visible et nette
3. Essayer avec une image de meilleure qualité

### Erreurs dans la console

1. Vérifier que tous les scripts sont bien chargés
2. Vérifier les chemins des fichiers JS
3. Consulter la documentation complète dans README.md

## 📚 Ressources

- **Documentation complète**: [README.md](README.md)
- **Exemple complet**: [examples/rsform-integration.html](examples/rsform-integration.html)
- **Démo mrz-scanner**: [public/index.html](public/index.html)
- **Librairie mrz-scanner**: https://github.com/alsenet-labs/mrz-scanner

## 💡 Conseils

1. **Qualité des images**: Utilisez des images nettes et bien éclairées
2. **Format MRZ**: Le scanner fonctionne avec les passeports TD3 (2 lignes de 44 caractères)
3. **Performance**: Le traitement peut prendre quelques secondes selon la taille de l'image
4. **Confidentialité**: Tout est traité côté client, aucune donnée n'est envoyée à un serveur

## 🎯 Prochaines étapes

1. Tester avec différents passeports
2. Personnaliser l'interface utilisateur
3. Ajouter une validation des données extraites
4. Intégrer avec votre workflow RSForm existant

---

**Besoin d'aide ?** Consultez le README.md complet ou la documentation de mrz-scanner.
