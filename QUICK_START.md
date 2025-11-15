# 🚀 Guide de Démarrage Rapide

## Installation en 5 Minutes

### Option 1 : Installation Automatique (Recommandé)

```bash
# 1. Cloner le dépôt
git clone <votre-repo>
cd ocr

# 2. Exécuter le script d'installation
chmod +x install.sh
./install.sh

# 3. Obtenir une clé Dynamsoft gratuite
# Visitez: https://www.dynamsoft.com/customer/license/trialLicense
# Copiez votre clé de licence

# 4. Mettre à jour la configuration
nano frontend/app.js
# Remplacez DYNAMSOFT_LICENSE par votre clé

# 5. Démarrer le serveur
php -S localhost:8000 -t frontend/

# 6. Ouvrir dans le navigateur
# http://localhost:8000
```

### Option 2 : Docker (À venir)

```bash
docker-compose up -d
```

## Premier Test

### Test avec Upload

1. Ouvrez http://localhost:8000
2. Cliquez sur "📁 Télécharger un Fichier"
3. Sélectionnez une image de test
4. Choisissez "Document Général (Tesseract)"
5. Cliquez sur "🔍 Traiter avec OCR"
6. Les résultats apparaissent en JSON

### Test avec Caméra

1. Ouvrez http://localhost:8000
2. Restez sur "📷 Capture en Direct"
3. Autorisez l'accès à la caméra
4. Positionnez un document devant la caméra
5. Cliquez sur "📸 Capturer le Document"
6. Choisissez le type d'OCR
7. Cliquez sur "🔍 Traiter avec OCR"

## Configuration Minimale

### .env (essentiel)

```env
DYNAMSOFT_LICENSE=VOTRE_CLE_ICI
ENCRYPTION_KEY=GENERER_UNE_CLE_SECURISEE
BACKEND_URL=http://localhost:8000/backend/api
```

Générer une clé de chiffrement :
```bash
php -r "echo base64_encode(random_bytes(32));"
```

## Vérification de l'Installation

```bash
# Vérifier PHP
php -v

# Vérifier Tesseract
tesseract --version

# Vérifier PassportEye
python3 -c "from passporteye import read_mrz; print('OK')"

# Vérifier les dépendances PHP
composer check-requirements
```

## Dépannage Rapide

### La caméra ne s'affiche pas
- Utilisez `http://localhost` (pas `http://127.0.0.1`)
- HTTPS requis pour domaines distants
- Autorisez l'accès caméra dans le navigateur

### Erreur OCR
- Vérifiez que Tesseract est installé : `which tesseract`
- Vérifiez PassportEye : `pip3 list | grep passporteye`
- Consultez les logs : `tail -f backend/logs/*.log`

### Upload échoue
```bash
chmod 777 backend/uploads/
chmod 777 backend/logs/
```

## Architecture Simple

```
Utilisateur
    ↓
[Frontend HTML/JS + Dynamsoft]
    ↓ (Upload image via API)
[Backend PHP]
    ↓
[PassportEye ou Tesseract]
    ↓
[Résultats JSON]
    ↓
[Suppression sécurisée RGPD]
```

## Commandes Utiles

```bash
# Démarrer le serveur
php -S localhost:8000 -t frontend/

# Voir les logs en temps réel
tail -f backend/logs/*.log

# Nettoyer les fichiers temporaires
rm -rf backend/uploads/*

# Vérifier la configuration
composer check-requirements

# Tester l'API
curl -X POST http://localhost:8000/backend/api/process.php \
  -F "image=@test.jpg" \
  -F "type=general"
```

## Support

- Documentation complète : voir README.md
- Problèmes : Vérifiez `backend/logs/`
- Issues : GitHub Issues

## Prochaines Étapes

1. ✅ Installer et tester
2. 📖 Lire la documentation complète (README.md)
3. 🔧 Personnaliser la configuration (.env)
4. 🚀 Déployer en production

Bon OCR ! 🎉
