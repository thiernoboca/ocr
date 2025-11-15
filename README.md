# 📄 Système de Capture et OCR de Documents

Système complet de capture et reconnaissance optique de caractères (OCR) combinant **Dynamsoft JavaScript SDK** (frontend) avec **PassportEye** et **Tesseract** via PHP (backend).

## ✨ Caractéristiques

### Frontend (JavaScript avec Dynamsoft SDK)
- 📷 **Capture en Direct** - Utilisation de la webcam avec détection automatique de documents
- 📁 **Upload de Fichiers** - Support des formats JPG, PNG, GIF, BMP, TIFF
- 🎯 **Détection Automatique** - Détection et normalisation intelligente des documents
- 🔄 **Changement de Caméra** - Support multi-caméras
- 💻 **Interface Moderne** - Design responsive et intuitif

### Backend (PHP)
- 🔐 **PassportEye** - OCR spécialisé pour passeports et cartes d'identité (lecture MRZ)
- 📝 **Tesseract** - OCR général pour tous types de documents
- 🛡️ **Sécurité** - Validation stricte des fichiers uploadés
- 🔒 **Conformité RGPD** - Suppression sécurisée et anonymisation des données
- 📊 **Logging** - Traçabilité complète des opérations

### Protection des Données (RGPD/GDPR)
- ✅ Suppression automatique des fichiers après traitement
- ✅ Chiffrement AES-256-CBC pour données sensibles
- ✅ Anonymisation automatique des informations personnelles
- ✅ Logs d'audit pour conformité
- ✅ Aucun stockage permanent des données
- ✅ Politique de rétention configurable

## 🚀 Installation

### Prérequis

- PHP 7.4 ou supérieur
- Extensions PHP : `gd`, `fileinfo`, `openssl`
- Tesseract OCR
- Python 3 avec PassportEye
- Composer (gestionnaire de dépendances PHP)
- Serveur web (Apache, Nginx, ou PHP built-in server)

### Installation Automatique

```bash
# Cloner le dépôt
git clone <repository-url>
cd ocr

# Exécuter le script d'installation
chmod +x install.sh
./install.sh
```

Le script d'installation va :
1. Vérifier et installer PHP si nécessaire
2. Installer Composer
3. Installer Tesseract OCR avec les langues française et anglaise
4. Installer Python 3 et PassportEye
5. Installer les dépendances PHP
6. Créer le fichier .env avec une clé de chiffrement sécurisée
7. Configurer les permissions des dossiers

### Installation Manuelle

#### 1. Installer les dépendances système

**Ubuntu/Debian:**
```bash
sudo apt-get update
sudo apt-get install -y php php-gd php-cli php-mbstring php-curl
sudo apt-get install -y tesseract-ocr tesseract-ocr-fra tesseract-ocr-eng
sudo apt-get install -y python3 python3-pip
```

**macOS (avec Homebrew):**
```bash
brew install php
brew install tesseract tesseract-lang
brew install python3
```

#### 2. Installer PassportEye

```bash
pip3 install passporteye
```

#### 3. Installer les dépendances PHP

```bash
composer install --no-dev --optimize-autoloader
```

#### 4. Configuration

```bash
# Copier le fichier d'environnement
cp .env.example .env

# Générer une clé de chiffrement
php -r "echo base64_encode(random_bytes(32));" >> key.txt

# Éditer .env et mettre à jour ENCRYPTION_KEY avec la valeur générée
nano .env
```

#### 5. Obtenir une clé Dynamsoft

1. Visitez : https://www.dynamsoft.com/customer/license/trialLicense
2. Inscrivez-vous pour obtenir une clé d'essai gratuite
3. Mettez à jour la clé dans `.env` et `frontend/app.js`

## 🎮 Utilisation

### Démarrage Rapide

#### Avec le serveur PHP intégré :

```bash
# Démarrer le serveur
php -S localhost:8000 -t frontend/

# Ouvrir dans le navigateur
# http://localhost:8000
```

#### Avec Apache :

```apache
<VirtualHost *:80>
    ServerName ocr.local
    DocumentRoot /path/to/ocr/frontend

    <Directory /path/to/ocr/frontend>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    Alias /backend /path/to/ocr/backend
    <Directory /path/to/ocr/backend>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

#### Avec Nginx :

```nginx
server {
    listen 80;
    server_name ocr.local;
    root /path/to/ocr/frontend;
    index index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    location /backend/ {
        alias /path/to/ocr/backend/;
        location ~ \.php$ {
            fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
            fastcgi_index index.php;
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $request_filename;
        }
    }
}
```

### Mode d'Emploi

#### 1. Capture en Direct
1. Cliquez sur "📷 Capture en Direct"
2. Autorisez l'accès à votre caméra
3. Positionnez le document dans le cadre
4. Cliquez sur "📸 Capturer le Document"
5. Le système détecte et normalise automatiquement le document

#### 2. Upload de Fichier
1. Cliquez sur "📁 Télécharger un Fichier"
2. Glissez-déposez une image ou cliquez pour sélectionner
3. Formats supportés : JPG, PNG, GIF, BMP, TIFF
4. Taille maximum : 10MB

#### 3. Traitement OCR
1. Après capture ou upload, choisissez le type de traitement :
   - **Passeport / ID (PassportEye)** : Pour passeports, cartes d'identité
   - **Document Général (Tesseract)** : Pour tous autres documents
2. Cliquez sur "🔍 Traiter avec OCR"
3. Les résultats s'affichent en JSON
4. Options : Télécharger JSON ou Copier dans le presse-papiers

## 📁 Structure du Projet

```
ocr/
├── frontend/                 # Application frontend
│   ├── index.html           # Interface principale
│   ├── styles.css           # Styles CSS
│   └── app.js               # Logique JavaScript + Dynamsoft SDK
│
├── backend/                 # Backend PHP
│   ├── api/
│   │   └── process.php      # Endpoint API principal
│   ├── lib/
│   │   ├── OCRProcessor.php # Classe de traitement OCR
│   │   ├── DataProtection.php # Gestion RGPD
│   │   └── Logger.php       # Système de logging
│   ├── uploads/             # Fichiers temporaires (auto-nettoyage)
│   └── logs/                # Logs d'application
│
├── config/                  # Configuration
├── .env.example             # Template de configuration
├── .gitignore               # Fichiers à ignorer
├── composer.json            # Dépendances PHP
├── install.sh               # Script d'installation
└── README.md                # Cette documentation
```

## 🔧 Configuration

### Variables d'Environnement (.env)

```env
# Clé de licence Dynamsoft (Frontend)
DYNAMSOFT_LICENSE=YOUR_LICENSE_KEY

# URL du backend
BACKEND_URL=http://localhost/ocr/backend/api

# Chemins OCR
TESSERACT_PATH=/usr/bin/tesseract
PASSPORTEYE_PATH=/usr/local/bin/mrz

# Sécurité
ENCRYPTION_KEY=base64_encoded_key_here

# Upload
MAX_UPLOAD_SIZE=10485760  # 10MB

# Rétention des données (secondes)
FILE_RETENTION_TIME=3600  # 1 heure

# Logging
LOG_LEVEL=INFO
LOG_MAX_SIZE=10485760  # 10MB
LOG_MAX_FILES=5

# RGPD
ENABLE_ANONYMIZATION=true
ENABLE_SECURE_DELETE=true
ENABLE_ACCESS_LOGGING=true

# Langues Tesseract
TESSERACT_LANGUAGES=fra+eng

# Environnement
ENVIRONMENT=production
```

## 🔐 Sécurité et RGPD

### Mesures de Sécurité

1. **Validation stricte des fichiers**
   - Type MIME vérifié
   - Taille limitée
   - Détection de contenu malveillant

2. **Chiffrement des données sensibles**
   - AES-256-CBC
   - Clés générées aléatoirement

3. **Suppression sécurisée**
   - Écrasement multiple avant suppression
   - Nettoyage automatique des fichiers temporaires

4. **Protection contre les injections**
   - Échappement de toutes les commandes shell
   - Validation de toutes les entrées utilisateur

### Conformité RGPD

✅ **Minimisation des données** : Seules les données nécessaires sont traitées

✅ **Limitation de la finalité** : Traitement uniquement pour OCR

✅ **Limitation de la conservation** : Suppression automatique après traitement

✅ **Intégrité et confidentialité** : Chiffrement et sécurisation

✅ **Droit à l'effacement** : Suppression immédiate et sécurisée

✅ **Portabilité** : Export JSON disponible

✅ **Traçabilité** : Logs complets des opérations

### Rapport de Conformité

Accessible via l'API :
```bash
curl http://localhost/ocr/backend/api/compliance.php
```

## 📊 API Backend

### POST /backend/api/process.php

Traite une image avec OCR.

**Paramètres :**
- `image` (file) : Fichier image à traiter
- `type` (string) : Type d'OCR - "passport" ou "general"

**Réponse Succès :**
```json
{
  "success": true,
  "data": {
    "document_type": "P",
    "country": "FRA",
    "surname": "D******T",
    "passport_number": "1******9",
    "confidence": 95.5,
    "_anonymized": true
  },
  "type": "passport",
  "timestamp": "2025-11-15T19:30:00+00:00",
  "privacy_notice": "Image traitée et supprimée de manière sécurisée. Conformité RGPD."
}
```

**Réponse Erreur :**
```json
{
  "success": false,
  "error": "Type de fichier non autorisé",
  "timestamp": "2025-11-15T19:30:00+00:00"
}
```

## 🧪 Tests

### Vérifier les Prérequis

```bash
composer check-requirements
```

### Test de Tesseract

```bash
tesseract --version
tesseract test_image.jpg output -l fra+eng
```

### Test de PassportEye

```bash
python3 -c "from passporteye import read_mrz; print('PassportEye OK')"
```

### Test du Backend

```bash
# Upload un fichier de test
curl -X POST http://localhost:8000/backend/api/process.php \
  -F "image=@test_document.jpg" \
  -F "type=general"
```

## 🐛 Dépannage

### Problème : Caméra ne fonctionne pas
- Vérifiez que HTTPS est activé (requis pour l'accès caméra)
- Autorisez l'accès caméra dans les paramètres du navigateur
- Testez avec `http://localhost` qui est autorisé sans HTTPS

### Problème : Erreur "Tesseract not found"
```bash
# Vérifier l'installation
which tesseract

# Mettre à jour le chemin dans .env
TESSERACT_PATH=/usr/local/bin/tesseract
```

### Problème : PassportEye ne fonctionne pas
```bash
# Réinstaller PassportEye
pip3 uninstall passporteye
pip3 install passporteye

# Vérifier les dépendances
pip3 install pillow numpy opencv-python
```

### Problème : Upload échoue
- Vérifier les permissions : `chmod 777 backend/uploads/`
- Vérifier la taille max dans php.ini : `upload_max_filesize` et `post_max_size`
- Vérifier les logs : `tail -f backend/logs/*.log`

### Problème : CORS errors
Si vous utilisez des domaines différents pour frontend et backend :

```php
// Dans backend/api/process.php, ajuster :
header('Access-Control-Allow-Origin: http://your-frontend-domain.com');
```

## 📈 Performance

### Optimisations Recommandées

1. **Cache Tesseract**
   - Précharger les modèles de langue
   - Utiliser un cache Redis pour résultats similaires

2. **Traitement Asynchrone**
   - Implémenter une file d'attente (RabbitMQ, Redis Queue)
   - Traiter les images en arrière-plan

3. **CDN pour le Frontend**
   - Servir les assets statiques via CDN
   - Mettre en cache les bibliothèques Dynamsoft

4. **Compression d'Images**
   - Réduire automatiquement la taille des images uploadées
   - Optimiser avant envoi au backend

## 🤝 Contribution

Les contributions sont les bienvenues ! Pour contribuer :

1. Fork le projet
2. Créez une branche (`git checkout -b feature/amelioration`)
3. Committez vos changements (`git commit -am 'Ajout nouvelle fonctionnalité'`)
4. Pushez vers la branche (`git push origin feature/amelioration`)
5. Ouvrez une Pull Request

## 📝 Licence

MIT License - Voir le fichier LICENSE pour plus de détails.

## 🔗 Liens Utiles

- [Dynamsoft Document Normalizer](https://www.dynamsoft.com/document-normalizer/docs/)
- [Tesseract OCR Documentation](https://tesseract-ocr.github.io/)
- [PassportEye Documentation](https://pypi.org/project/PassportEye/)
- [RGPD - Guide Officiel](https://www.cnil.fr/fr/reglement-europeen-protection-donnees)

## 💡 Support

Pour toute question ou problème :

- Ouvrez une issue sur GitHub
- Consultez la documentation
- Vérifiez les logs : `backend/logs/`

## 🎯 Roadmap

- [ ] Support des PDF multi-pages
- [ ] Interface d'administration
- [ ] API REST complète
- [ ] Support de plus de langues OCR
- [ ] Mode batch pour traiter plusieurs documents
- [ ] Export vers différents formats (CSV, XML)
- [ ] Intégration avec services cloud (AWS, Azure)
- [ ] Application mobile (React Native)

---

Développé avec ❤️ pour la reconnaissance de documents
