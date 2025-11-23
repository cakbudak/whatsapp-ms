#!/bin/bash

# WhatsApp Docker Service Management Script

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

function print_status() {
    echo -e "${GREEN}[✓]${NC} $1"
}

function print_error() {
    echo -e "${RED}[✗]${NC} $1"
}

function print_warning() {
    echo -e "${YELLOW}[!]${NC} $1"
}

function check_env() {
    if [ ! -f .env ]; then
        print_error ".env file not found!"
        print_warning "Please copy .env.docker to .env and configure it:"
        echo "    cp .env.docker .env"
        echo "    nano .env"
        exit 1
    fi
}

function start() {
    print_status "Starting WhatsApp service..."
    check_env
    docker compose up -d
    print_status "Service started successfully!"
    print_status "Running database migrations..."
    docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
    print_status "WhatsApp service is ready!"
}

function stop() {
    print_status "Stopping WhatsApp service..."
    docker compose down
    print_status "Service stopped."
}

function restart() {
    stop
    start
}

function logs() {
    docker compose logs -f "$@"
}

function status() {
    docker compose ps
}

function shell() {
    docker compose exec app /bin/bash
}

function rebuild() {
    print_status "Rebuilding containers..."
    docker compose down
    docker compose build --no-cache
    start
}

function migrate() {
    print_status "Running database migrations..."
    docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
    print_status "Migrations completed."
}

function console() {
    docker compose exec app php bin/console "$@"
}

# Show usage
function usage() {
    echo "WhatsApp Docker Service Manager"
    echo ""
    echo "Usage: $0 {start|stop|restart|status|logs|shell|rebuild|migrate|console}"
    echo ""
    echo "Commands:"
    echo "  start       - Start all containers"
    echo "  stop        - Stop all containers"
    echo "  restart     - Restart all containers"
    echo "  status      - Show container status"
    echo "  logs        - Show container logs (use -f to follow)"
    echo "  shell       - Open bash shell in app container"
    echo "  rebuild     - Rebuild containers from scratch"
    echo "  migrate     - Run database migrations"
    echo "  console     - Run Symfony console command"
    echo ""
}

# Main script logic
case "$1" in
    start)
        start
        ;;
    stop)
        stop
        ;;
    restart)
        restart
        ;;
    logs)
        shift
        logs "$@"
        ;;
    status)
        status
        ;;
    shell)
        shell
        ;;
    rebuild)
        rebuild
        ;;
    migrate)
        migrate
        ;;
    console)
        shift
        console "$@"
        ;;
    *)
        usage
        exit 1
        ;;
esac
