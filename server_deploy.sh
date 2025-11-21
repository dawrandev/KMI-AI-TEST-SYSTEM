#!/bin/bash
echo "➡ Starting deployment..."

# 1) Obfuscate qilingan fayllarni asl papkalardan o'chiramiz
echo "➡ Removing original Services and Repositories..."
rm -rf app/Services
rm -rf app/Repositories

# 2) build ichidagi obfuscate qilingan fayllarni o'z o'rniga ko'chiramiz
echo "➡ Moving obfuscated files..."
cp -r app/build/Services app/Services
cp -r app/build/Repositories app/Repositories

# 3) Composer autoloadni yangilaymiz
echo "➡ Running composer dump-autoload..."
composer dump-autoload --optimize

echo "➡ Deployment finished!"
