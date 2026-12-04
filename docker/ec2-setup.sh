#!/usr/bin/env bash
set -euo pipefail

if ! swapon --show | grep -q '/swapfile'; then
    echo "Creating 2GB swapfile for 1GB RAM Free Tier..."
    sudo dd if=/dev/zero of=/swapfile bs=128M count=16 status=progress
    sudo chmod 600 /swapfile
    sudo mkswap /swapfile
    sudo swapon /swapfile
    if ! grep -q '^/swapfile ' /etc/fstab; then
        echo '/swapfile swap swap defaults 0 0' | sudo tee -a /etc/fstab > /dev/null
    fi
fi

echo "Installing git and docker..."
sudo dnf update -y
sudo dnf install -y git docker

sudo systemctl enable --now docker
sudo usermod -aG docker "$USER"

echo "Installing Docker Compose v2 plugin..."
ARCH="$(uname -m)"
case "$ARCH" in
    x86_64|aarch64) ;;
    *)
        echo "Unsupported architecture: $ARCH" >&2
        exit 1
        ;;
esac

sudo mkdir -p /usr/local/lib/docker/cli-plugins
sudo curl -fsSL "https://github.com/docker/compose/releases/latest/download/docker-compose-linux-${ARCH}" \
    -o /usr/local/lib/docker/cli-plugins/docker-compose
sudo chmod +x /usr/local/lib/docker/cli-plugins/docker-compose

echo ""
echo "Setup complete!"
echo "IMPORTANT: Log out and log back in (or run 'newgrp docker') before running 'docker compose'."
