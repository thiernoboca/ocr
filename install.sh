#!/bin/bash

# OCR System Installation Script
# This script installs and configures all dependencies

echo "=========================================="
echo "Installation du Système OCR"
echo "=========================================="
echo ""

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Check if running as root
if [ "$EUID" -ne 0 ]; then
    echo -e "${YELLOW}Note: Certaines installations nécessitent les privilèges root${NC}"
    echo "Continuez-vous sans privilèges root? (y/n)"
    read -r response
    if [[ ! "$response" =~ ^[Yy]$ ]]; then
        exit 1
    fi
fi

# 1. Check PHP installation
echo -e "${YELLOW}[1/7] Vérification de PHP...${NC}"
if command -v php &> /dev/null; then
    PHP_VERSION=$(php -v | head -n 1 | cut -d " " -f 2 | cut -d "." -f 1,2)
    echo -e "${GREEN}✓ PHP $PHP_VERSION installé${NC}"
else
    echo -e "${RED}✗ PHP n'est pas installé${NC}"
    echo "Installation de PHP..."
    sudo apt-get update
    sudo apt-get install -y php php-gd php-cli php-mbstring php-curl
fi

# 2. Check Composer
echo -e "${YELLOW}[2/7] Vérification de Composer...${NC}"
if command -v composer &> /dev/null; then
    echo -e "${GREEN}✓ Composer installé${NC}"
else
    echo -e "${RED}✗ Composer n'est pas installé${NC}"
    echo "Installation de Composer..."
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    php composer-setup.php --install-dir=/usr/local/bin --filename=composer
    php -r "unlink('composer-setup.php');"
fi

# 3. Install Tesseract
echo -e "${YELLOW}[3/7] Vérification de Tesseract OCR...${NC}"
if command -v tesseract &> /dev/null; then
    TESSERACT_VERSION=$(tesseract --version | head -n 1)
    echo -e "${GREEN}✓ $TESSERACT_VERSION installé${NC}"
else
    echo -e "${RED}✗ Tesseract n'est pas installé${NC}"
    echo "Installation de Tesseract..."
    sudo apt-get update
    sudo apt-get install -y tesseract-ocr tesseract-ocr-fra tesseract-ocr-eng
fi

# 4. Check Python and PassportEye
echo -e "${YELLOW}[4/7] Vérification de Python et PassportEye...${NC}"
if command -v python3 &> /dev/null; then
    PYTHON_VERSION=$(python3 --version)
    echo -e "${GREEN}✓ $PYTHON_VERSION installé${NC}"

    # Check PassportEye
    if python3 -c "import passporteye" 2>/dev/null; then
        echo -e "${GREEN}✓ PassportEye installé${NC}"
    else
        echo -e "${RED}✗ PassportEye n'est pas installé${NC}"
        echo "Installation de PassportEye..."
        sudo apt-get install -y python3-pip
        pip3 install passporteye
    fi
else
    echo -e "${RED}✗ Python3 n'est pas installé${NC}"
    echo "Installation de Python3 et PassportEye..."
    sudo apt-get update
    sudo apt-get install -y python3 python3-pip
    pip3 install passporteye
fi

# 5. Install PHP dependencies
echo -e "${YELLOW}[5/7] Installation des dépendances PHP...${NC}"
if [ -f "composer.json" ]; then
    composer install --no-dev --optimize-autoloader
    echo -e "${GREEN}✓ Dépendances PHP installées${NC}"
else
    echo -e "${RED}✗ composer.json introuvable${NC}"
fi

# 6. Setup environment
echo -e "${YELLOW}[6/7] Configuration de l'environnement...${NC}"
if [ ! -f ".env" ]; then
    cp .env.example .env

    # Generate encryption key
    ENCRYPTION_KEY=$(php -r "echo base64_encode(random_bytes(32));")

    # Update .env file with generated key
    if [[ "$OSTYPE" == "darwin"* ]]; then
        sed -i '' "s/ENCRYPTION_KEY=.*/ENCRYPTION_KEY=$ENCRYPTION_KEY/" .env
    else
        sed -i "s/ENCRYPTION_KEY=.*/ENCRYPTION_KEY=$ENCRYPTION_KEY/" .env
    fi

    echo -e "${GREEN}✓ Fichier .env créé avec clé de chiffrement${NC}"
else
    echo -e "${YELLOW}! Fichier .env existe déjà${NC}"
fi

# 7. Set permissions
echo -e "${YELLOW}[7/7] Configuration des permissions...${NC}"
chmod -R 755 backend/
chmod -R 777 backend/uploads/
chmod -R 777 backend/logs/
echo -e "${GREEN}✓ Permissions configurées${NC}"

# Summary
echo ""
echo "=========================================="
echo -e "${GREEN}Installation terminée!${NC}"
echo "=========================================="
echo ""
echo "Prochaines étapes:"
echo ""
echo "1. Obtenir une clé de licence Dynamsoft:"
echo "   https://www.dynamsoft.com/customer/license/trialLicense"
echo ""
echo "2. Mettre à jour le fichier .env avec votre clé Dynamsoft"
echo ""
echo "3. Configurer votre serveur web (Apache/Nginx) pour pointer vers le dossier frontend/"
echo ""
echo "4. Tester l'installation avec:"
echo "   php -S localhost:8000 -t frontend/"
echo ""
echo "5. Ouvrir votre navigateur à:"
echo "   http://localhost:8000"
echo ""
echo "=========================================="
echo ""

# Check requirements
echo "Vérification des prérequis:"
composer check-requirements

echo ""
echo -e "${GREEN}Installation complète!${NC}"
