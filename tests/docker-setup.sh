#!/bin/bash
# Docker Infrastructure Tests
# 
# Tests the dev container setup to ensure everything works correctly.
# Run from the project root: ./tests/docker-setup.sh
#
# Prerequisites:
# - Docker and Docker Compose installed
# - .devcontainer/.env file exists with required secrets

# Don't exit on error - we want to run all tests
set +e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Counters
PASSED=0
FAILED=0

# Test function
test_case() {
    local name="$1"
    local command="$2"
    local expected="$3"
    
    printf "Testing: %-50s " "$name"
    
    if result=$(eval "$command" 2>&1); then
        if [[ -z "$expected" ]] || [[ "$result" == *"$expected"* ]]; then
            echo -e "${GREEN}PASS${NC}"
            ((PASSED++))
            return 0
        fi
    fi
    
    echo -e "${RED}FAIL${NC}"
    echo "  Command: $command"
    echo "  Expected: $expected"
    echo "  Got: $result"
    ((FAILED++))
    return 1
}

# Change to project root
cd "$(dirname "$0")/.."

echo "=========================================="
echo "Docker Infrastructure Tests"
echo "=========================================="
echo ""

# Pre-flight checks
echo -e "${YELLOW}Pre-flight checks...${NC}"
test_case "Docker is running" "docker info > /dev/null 2>&1 && echo ok" "ok"
test_case ".devcontainer/.env exists" "test -f .devcontainer/.env && echo ok" "ok"
test_case "docker-compose.yml exists" "test -f docker-compose.yml && echo ok" "ok"
test_case "dev.compose.yml exists" "test -f .devcontainer/dev.compose.yml && echo ok" "ok"

echo ""
echo -e "${YELLOW}Compose configuration...${NC}"
COMPOSE_CMD="docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml"
test_case "Compose config is valid" "$COMPOSE_CMD config > /dev/null && echo ok" "ok"
test_case "App service defined" "$COMPOSE_CMD config --services | grep -q app && echo ok" "ok"
test_case "Dev service defined" "$COMPOSE_CMD config --services | grep -q dev && echo ok" "ok"
test_case "DB service defined" "$COMPOSE_CMD config --services | grep -q db && echo ok" "ok"

echo ""
echo -e "${YELLOW}Container status (if running)...${NC}"
if docker ps --filter "name=akaunting-dev-app" --format "{{.Names}}" | grep -q akaunting-dev-app; then
    test_case "App container running" "docker ps --filter 'name=akaunting-dev-app' --format '{{.Status}}'" "Up"
    test_case "Dev container running" "docker ps --filter 'name=akaunting-dev' --format '{{.Status}}'" "Up"
    test_case "DB container healthy" "docker ps --filter 'name=akaunting-dev-db' --format '{{.Status}}'" "healthy"
    
    echo ""
    echo -e "${YELLOW}Service connectivity...${NC}"
    test_case "HTTP responds (any 2xx/3xx)" "curl -s -o /dev/null -w '%{http_code}' http://localhost:8080/ | grep -E '^[23]'" "0"
    test_case "HTTP responds (follow redirects)" "curl -sL -o /dev/null -w '%{http_code}' http://localhost:8080/" "200"
    test_case "Assets accessible" "curl -s -o /dev/null -w '%{http_code}' http://localhost:8080/public/css/app.css" "200"
    test_case "DB port open" "nc -z localhost 3306 && echo ok" "ok"
    
    echo ""
    echo -e "${YELLOW}Container internals...${NC}"
    test_case "Storage dir exists" "docker exec akaunting-dev-app test -d /var/www/html/storage && echo ok" "ok"
    test_case "Bootstrap cache exists" "docker exec akaunting-dev-app test -d /var/www/html/bootstrap/cache && echo ok" "ok"
    test_case "Storage link exists" "docker exec akaunting-dev-app test -L /var/www/html/public/storage && echo ok" "ok"
    test_case "Composer installed" "docker exec akaunting-dev which composer" "/usr/bin/composer"
    test_case "Node installed" "docker exec akaunting-dev which node" "/usr/local/bin/node"
else
    echo -e "${YELLOW}Containers not running - skipping runtime tests${NC}"
    echo "Run: docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml up -d"
fi

echo ""
echo "=========================================="
echo -e "Results: ${GREEN}$PASSED passed${NC}, ${RED}$FAILED failed${NC}"
echo "=========================================="

exit $FAILED
