# RSForm - Intégration Scanner MRZ Passeport

Intégration de la librairie [mrz-scanner](https://github.com/alsenet-labs/mrz-scanner) pour RSForm permettant l'extraction automatique des informations de passeport à partir d'images.

## 📋 Table des matières

- [Fonctionnalités](#fonctionnalités)
- [Installation](#installation)
- [Utilisation](#utilisation)
- [API](#api)
- [Exemples](#exemples)
- [Formats supportés](#formats-supportés)
- [Licence](#licence)

## ✨ Fonctionnalités

- ✅ Détection automatique de la zone MRZ (Machine Readable Zone) sur les passeports
- ✅ OCR et parsing des informations du passeport
- ✅ Remplissage automatique des champs RSForm
- ✅ Support des formats PNG, JPEG et TIFF
- ✅ Traitement côté client (navigateur) - aucune donnée uploadée
- ✅ Callbacks de progression pour suivre le traitement
- ✅ Gestion d'erreurs complète
- ✅ API simple et intuitive

## 🚀 Installation

### 1. Structure du projet

```
ocr/
├── public/              # Fichiers statiques de mrz-scanner
│   ├── index.html       # Démo standalone de mrz-scanner
│   └── js/              # Scripts de la librairie
├── src/                 # Code source de l'intégration
│   └── rsform-mrz-integration.js
├── examples/            # Exemples d'utilisation
│   └── rsform-integration.html
└── package.json
```

### 2. Inclure les scripts nécessaires

```html
<!-- Librairie mrz-scanner -->
<script src="public/js/mrz-worker.bundle-min-wrapped.js"></script>
<script src="public/js/demo.bundle-min.js"></script>

<!-- Intégration RSForm -->
<script src="src/rsform-mrz-integration.js"></script>
```

## 📖 Utilisation

### Utilisation basique

```javascript
// Initialiser le scanner MRZ
const mrzScanner = new RSFormMRZScanner({
    debug: true,
    autoPopulateFields: true
});

// Attacher au champ de fichier
mrzScanner.attachToFileInput('#passport_photo');
```

### Utilisation avancée avec callbacks

```javascript
const mrzScanner = new RSFormMRZScanner({
    debug: true,
    autoPopulateFields: true,

    // Callback de progression
    onProgress: (status) => {
        console.log('Statut:', status);
        // status peut être: 'loading', 'detecting', 'ocrizing', 'parsing'
    },

    // Callback de succès
    onSuccess: (result) => {
        console.log('Données extraites:', result);
        // result contient: detected, ocrized, parsed
    },

    // Callback d'erreur
    onError: (error) => {
        console.error('Erreur:', error);
    }
});

// Mapping personnalisé des champs
mrzScanner.attachToFileInput('#passport_photo', {
    documentNumber: 'passport_number',
    firstName: 'first_name',
    lastName: 'last_name',
    nationality: 'nationality',
    birthDate: 'date_of_birth',
    sex: 'gender',
    expirationDate: 'expiry_date'
});
```

### Utilisation manuelle (sans auto-population)

```javascript
const mrzScanner = new RSFormMRZScanner({
    autoPopulateFields: false
});

const fileInput = document.getElementById('passport_photo');

fileInput.addEventListener('change', async (e) => {
    const file = e.target.files[0];

    try {
        const result = await mrzScanner.processImage(file);

        // Traiter les données manuellement
        console.log('Numéro de passeport:', result.parsed.fields.documentNumber);
        console.log('Nom:', result.parsed.fields.lastName);
        console.log('Prénom:', result.parsed.fields.firstName);

        // Remplir les champs manuellement
        document.getElementById('passport_number').value = result.parsed.fields.documentNumber;

    } catch (error) {
        console.error('Erreur:', error);
    }
});
```

## 🔧 API

### Classe `RSFormMRZScanner`

#### Constructeur

```javascript
new RSFormMRZScanner(options)
```

**Options:**

| Option | Type | Défaut | Description |
|--------|------|--------|-------------|
| `debug` | Boolean | `false` | Active les logs de debug |
| `autoPopulateFields` | Boolean | `true` | Rempli automatiquement les champs RSForm |
| `onProgress` | Function | `null` | Callback appelé pendant le traitement |
| `onSuccess` | Function | `null` | Callback appelé en cas de succès |
| `onError` | Function | `null` | Callback appelé en cas d'erreur |
| `workerScriptPath` | String | `'js/mrz-worker.bundle-min-wrapped.js'` | Chemin du script worker |

#### Méthodes

##### `processImage(file)`

Traite un fichier image et extrait les données MRZ.

**Paramètres:**
- `file` (File): Fichier image à traiter

**Retourne:** Promise<Object> - Résultat contenant les données détectées, OCR et parsées

**Exemple:**
```javascript
const result = await mrzScanner.processImage(file);
console.log(result.parsed.fields);
```

##### `attachToFileInput(selector, fieldMapping)`

Attache le scanner à un champ de fichier avec remplissage automatique.

**Paramètres:**
- `selector` (String|HTMLElement): Sélecteur CSS ou élément HTML
- `fieldMapping` (Object): Mapping personnalisé des champs (optionnel)

**Exemple:**
```javascript
mrzScanner.attachToFileInput('#passport_photo', {
    documentNumber: 'passport_number',
    firstName: 'first_name',
    lastName: 'last_name'
});
```

##### `mapToRSFormFields(mrzData, fieldMapping)`

Convertit les données MRZ en format compatible RSForm.

**Paramètres:**
- `mrzData` (Object): Données MRZ parsées
- `fieldMapping` (Object): Mapping personnalisé (optionnel)

**Retourne:** Object - Données formatées pour RSForm

##### `populateRSForm(mrzData, fieldMapping)`

Remplit automatiquement les champs du formulaire RSForm.

**Paramètres:**
- `mrzData` (Object): Données MRZ parsées
- `fieldMapping` (Object): Mapping personnalisé (optionnel)

### Structure des données retournées

```javascript
{
    detected: {
        crop: Canvas,           // Image de la zone MRZ détectée
        angle: Number          // Angle de rotation détecté
    },
    ocrized: {
        lines: Array<String>   // Lignes de texte extraites par OCR
    },
    parsed: {
        format: String,        // Format du document (TD1, TD2, TD3)
        valid: Boolean,        // Validité des checksums
        fields: {
            documentNumber: String,
            firstName: String,
            lastName: String,
            nationality: String,
            birthDate: String,      // Format: YYMMDD
            sex: String,            // M, F ou X
            expirationDate: String, // Format: YYMMDD
            personalNumber: String
        }
    }
}
```

## 📚 Exemples

### Exemple complet - Formulaire RSForm

Voir le fichier [examples/rsform-integration.html](examples/rsform-integration.html) pour un exemple complet avec:
- Interface utilisateur complète
- Gestion de la progression
- Affichage des erreurs
- Prévisualisation de l'image
- Formulaire RSForm stylisé

### Exemple basique - HTML minimal

```html
<!DOCTYPE html>
<html>
<head>
    <title>Scanner MRZ</title>
</head>
<body>
    <input type="file" id="passport_photo" accept="image/png, image/jpeg">

    <input type="text" id="passport_number" name="passport_number">
    <input type="text" id="first_name" name="first_name">
    <input type="text" id="last_name" name="last_name">

    <script src="public/js/mrz-worker.bundle-min-wrapped.js"></script>
    <script src="public/js/demo.bundle-min.js"></script>
    <script src="src/rsform-mrz-integration.js"></script>

    <script>
        const scanner = new RSFormMRZScanner({ debug: true });
        scanner.attachToFileInput('#passport_photo');
    </script>
</body>
</html>
```

### Tester la démo standalone

Pour tester la librairie mrz-scanner seule sans RSForm:

```bash
# Ouvrir dans un navigateur
firefox public/index.html
# ou
google-chrome public/index.html
# ou simplement double-cliquer sur public/index.html
```

## 🖼️ Formats supportés

Les formats d'image suivants sont supportés:

- **PNG** (8 ou 16 bits, couleur ou niveaux de gris, avec/sans alpha)
- **JPEG**
- **TIFF** (8 ou 16 bits, niveaux de gris)

## 🔍 Mapping des champs par défaut

| Champ MRZ | Champ RSForm par défaut |
|-----------|-------------------------|
| `documentNumber` | `passport_number` |
| `firstName` | `first_name` |
| `lastName` | `last_name` |
| `nationality` | `nationality` |
| `birthDate` | `date_of_birth` |
| `sex` | `gender` |
| `expirationDate` | `expiry_date` |

Vous pouvez personnaliser ce mapping en passant un objet au paramètre `fieldMapping` de `attachToFileInput()`.

## 🛠️ Débogage

Pour activer les logs de debug:

```javascript
const mrzScanner = new RSFormMRZScanner({
    debug: true
});
```

Cela affichera dans la console:
- Les étapes de traitement
- Les champs remplis
- Les erreurs détaillées

## 🔒 Sécurité et confidentialité

- ✅ **Traitement 100% côté client** - Aucune image ou donnée n'est envoyée à un serveur
- ✅ **Aucun stockage** - Les données ne sont pas sauvegardées
- ✅ **Open source** - Code transparent et auditable

## 📝 Licence

Ce projet utilise la librairie [mrz-scanner](https://github.com/alsenet-labs/mrz-scanner) sous licence AGPL-3.0.

### Crédits

- **mrz-scanner**: Copyright (c) 2018-2019 ALSENET SA
- **mrz-detection**: Développé par Daniel Kostro et Michaël Zasso

## 🤝 Contribution

Les contributions sont les bienvenues! N'hésitez pas à:

1. Fork le projet
2. Créer une branche pour votre feature (`git checkout -b feature/AmazingFeature`)
3. Commiter vos changements (`git commit -m 'Add some AmazingFeature'`)
4. Pusher vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

## 📞 Support

Pour toute question ou problème:

- Ouvrir une issue sur GitHub
- Consulter la documentation de [mrz-scanner](https://github.com/alsenet-labs/mrz-scanner)

## 🗺️ Roadmap

- [ ] Support des cartes d'identité
- [ ] Support des permis de conduire
- [ ] Amélioration de la précision OCR
- [ ] Support de plus de formats de documents
- [ ] Mode batch (traitement multiple)
- [ ] Export des données en JSON/CSV
