#!/bin/bash

# CivicConnect Setup Script
# This script sets up the development environment

set -e

echo "🚀 Setting up CivicConnect Development Environment..."

# Check if .env exists
if [ ! -f .env ]; then
    echo "📝 Creating .env file..."
    cp .env.example .env
    echo "✅ .env file created"
else
    echo "✅ .env file already exists"
fi

# Install PHP dependencies
echo "📦 Installing PHP dependencies..."
if [ -f "composer.json" ]; then
    composer install
    echo "✅ PHP dependencies installed"
else
    echo "❌ composer.json not found"
    exit 1
fi

# Install Node dependencies
echo "📦 Installing Node.js dependencies..."
if [ -f "package.json" ]; then
    npm install
    echo "✅ Node.js dependencies installed"
else
    echo "❌ package.json not found"
    exit 1
fi

# Generate application key
echo "🔑 Generating application key..."
php artisan key:generate
echo "✅ Application key generated"

# Create storage symbolic link
echo "🔗 Creating storage symbolic link..."
php artisan storage:link
echo "✅ Storage link created"

# Run database migrations
echo "🗄️ Running database migrations..."
read -p "Do you want to run migrations? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php artisan migrate
    echo "✅ Migrations completed"
fi

# Seed database
read -p "Do you want to seed the database? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php artisan db:seed
    echo "✅ Database seeded"
fi

# Build frontend assets
echo "🎨 Building frontend assets..."
npm run build
echo "✅ Frontend assets built"

# Set permissions
echo "🔒 Setting permissions..."
chmod -R 755 storage bootstrap/cache
echo "✅ Permissions set"

# Clear cache
echo "🧹 Clearing cache..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
echo "✅ Cache cleared"

echo ""
echo "🎉 Setup complete!"
echo ""
echo "To start the development server, run:"
echo "  php artisan serve"
echo ""
echo "Or use Docker:"
echo "  docker-compose up -d"
echo ""
